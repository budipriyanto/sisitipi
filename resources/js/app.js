import { VideoPlayer } from './video-player';
import { Recorder } from './recorder';
import CameraHealth from './camera-health';

window.VideoPlayer = VideoPlayer;
window.Recorder = Recorder;
window.CameraHealth = CameraHealth;

async function readError(res) {
    const text = await res.text();
    try {
        const json = JSON.parse(text);
        if (json.errors) {
            const first = Object.values(json.errors)[0];
            if (Array.isArray(first) && first.length) return first[0];
        }
        return json.message || text;
    } catch (e) {
        return text;
    }
}

window.api = {
    async get(url) {
        const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!res.ok) throw new Error(await readError(res));
        return res.json();
    },
    async post(url, data) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
            },
            credentials: 'same-origin',
            body: JSON.stringify(data),
        });
        if (!res.ok) throw new Error(await readError(res));
        return res.json();
    },
    async put(url, data) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const res = await fetch(url, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
            },
            credentials: 'same-origin',
            body: JSON.stringify(data),
        });
        if (!res.ok) throw new Error(await readError(res));
        return res.json();
    },
    async del(url) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const res = await fetch(url, {
            method: 'DELETE',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error(await readError(res));
        return res.json();
    },
};

// Theme toggle
(function() {
    var theme = localStorage.getItem('theme');
    var isDark = theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme:dark)').matches);
    if (isDark) {
        document.documentElement.classList.add('dark');
    }
    if (isDark) {
        document.querySelectorAll('.theme-icon').forEach(function(el) {
            el.classList.toggle('hidden');
        });
    }
})();

window.toggleTheme = function() {
    var html = document.documentElement;
    html.classList.toggle('dark');
    localStorage.setItem('theme', html.classList.contains('dark') ? 'dark' : 'light');
    var icons = document.querySelectorAll('.theme-icon');
    icons.forEach(function(el) {
        el.classList.toggle('hidden');
    });
};

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

window.__players = [];

var alertRegistry = new Map();

function alertCameraKey(detail) {
    return detail.cameraId || ((detail.name || '') + '|' + (detail.location || ''));
}

function clearAlertsForDetail(detail) {
    var cameraKey = alertCameraKey(detail || {});
    if (!cameraKey) return;
    alertRegistry.forEach(function (el, key) {
        if (key.slice(-(cameraKey.length + 2)) !== '::' + cameraKey) return;
        if (el && el.parentElement) el.parentElement.removeChild(el);
        alertRegistry.delete(key);
    });
}

window.destroyAllPlayers = function () {
    window.__players.forEach(function (p) { p.destroy(); });
    window.__players = [];
    alertRegistry.forEach(function (el) { if (el && el.parentElement) el.parentElement.removeChild(el); });
    alertRegistry.clear();
};

function initPlayer(el) {
    var raw = el.dataset.videoPlayer;
    var colon = raw.indexOf(':');
    var type = raw.substring(0, colon);
    var url = raw.substring(colon + 1);
    var container = el.querySelector('div');
    var name = el.dataset.cameraName || '';
    var location = el.dataset.cameraLocation || '';
    var status = el.dataset.cameraStatus || 'ONLINE';
    var pingHost = el.closest('[data-camera-ping]') || el;
    var pingUrl = pingHost.dataset ? pingHost.dataset.cameraPing : null;
    if (status !== 'ONLINE') {
        var map = {
            DEGRADED: { bg: 'bg-yellow-900/60', text: 'text-yellow-300', label: 'Device Degraded' },
            OFFLINE: { bg: 'bg-red-900/60', text: 'text-red-300', label: 'Device Offline' },
            UNREACHABLE: { bg: 'bg-orange-900/60', text: 'text-orange-300', label: 'Device Unreachable' },
        };
        var s = map[status] || { bg: 'bg-gray-900/60', text: 'text-gray-300', label: status };
        container.innerHTML = '<div class="flex flex-col items-center justify-center h-full ' + s.bg + ' ' + s.text + ' text-xs p-2 text-center">' +
            '<span class="font-semibold">' + s.label + '</span>' +
            (name ? '<span class="mt-1 opacity-80">' + name + '</span>' : '') +
            (location ? '<span class="mt-0.5 opacity-60">' + location + '</span>' : '') +
        '</div>';
        el.dispatchEvent(new CustomEvent('playererror', {
            bubbles: true,
            detail: { message: s.label, cameraId: el.closest('[data-camera-id]')?.dataset?.cameraId || null, name: name, location: location }
        }));
        return;
    }
    window.__players.push(new VideoPlayer(container, { url: url, type: type, name: name, location: location, status: status, pingUrl: pingUrl, muted: true, autoplay: true }));
}

window.initPlayer = initPlayer;

document.addEventListener('playererror', function (e) {
    var detail = e.detail || {};
    var msg = detail.message || 'Stream connection failed';
    var info = detail.name || '';
    if (detail.location) info += ' — ' + detail.location;
    if (info) msg += ' (' + info + ')';
    ['player-alerts', 'wl-player-alerts'].forEach(function (id) {
        var container = document.getElementById(id);
        if (!container) return;
        var key = id + '::' + alertCameraKey(detail);
        var alertEl = alertRegistry.get(key);
        if (!alertEl || !document.body.contains(alertEl) || alertEl.parentElement !== container) {
            alertEl = document.createElement('div');
            alertEl.className = 'flex items-center gap-3 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl';
            alertEl.innerHTML = '<span class="w-3 h-3 bg-red-500 rounded-full animate-pulse shrink-0"></span>' +
                '<p class="text-sm font-medium text-red-800 dark:text-red-200 flex-1"></p>' +
                '<button class="ml-auto text-red-400 hover:text-red-600 text-lg leading-none">&times;</button>';
            alertEl.querySelector('button').onclick = function () {
                alertRegistry.delete(key);
                alertEl.remove();
            };
            container.appendChild(alertEl);
            alertRegistry.set(key, alertEl);
        }
        alertEl.querySelector('p').textContent = msg;
    });
});

document.addEventListener('camera:recovered', function (e) { clearAlertsForDetail(e.detail || {}); });
document.addEventListener('playerrecovered', function (e) { clearAlertsForDetail(e.detail || {}); });

var playerEls = document.querySelectorAll('[data-video-player]');
playerEls.forEach(function (el) { initPlayer(el); });

if (window.CameraHealth && document.querySelector('[data-camera-ping]')) {
    window.CameraHealth.startMonitor();
}
