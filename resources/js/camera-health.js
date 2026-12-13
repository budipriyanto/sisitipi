const PING_CACHE_TTL = 5000;
const cache = new Map();
const inflight = new Map();

let monitorTimer = null;
let monitorRoot = null;
let monitorInterval = 25000;

function pingDuration(start) {
    return Math.round(performance.now() - start);
}

function isMixedContent(url) {
    return typeof window !== 'undefined'
        && window.location.protocol === 'https:'
        && String(url).toLowerCase().startsWith('http:');
}

async function doPing(pingUrl, timeout) {
    const controller = new AbortController();
    const timer = setTimeout(function () { controller.abort(); }, timeout);
    const started = performance.now();

    try {
        const res = await fetch(pingUrl, {
            method: 'GET',
            mode: 'cors',
            cache: 'no-store',
            credentials: 'omit',
            signal: controller.signal,
        });
        const ok = res.status >= 200 && res.status < 400;

        return { ok: ok, ms: pingDuration(started), status: res.status, error: ok ? null : 'HTTP ' + res.status };
    } catch (e) {
        const aborted = e && e.name === 'AbortError';

        return {
            ok: false,
            ms: pingDuration(started),
            status: 0,
            error: aborted ? 'timeout' : 'network',
        };
    } finally {
        clearTimeout(timer);
    }
}

export function pingOne(pingUrl, timeout = 5000, force = false) {
    if (!pingUrl) {
        return Promise.resolve({ ok: false, ms: 0, status: 0, error: 'no-url' });
    }

    if (isMixedContent(pingUrl)) {
        return Promise.resolve({ ok: null, ms: 0, status: 0, error: 'mixed-content' });
    }

    const cached = cache.get(pingUrl);
    if (!force && cached && Date.now() - cached.at < PING_CACHE_TTL) {
        return Promise.resolve(cached.result);
    }

    if (!force && inflight.has(pingUrl)) {
        return inflight.get(pingUrl);
    }

    const promise = doPing(pingUrl, timeout).then(function (result) {
        cache.set(pingUrl, { result: result, at: Date.now() });
        inflight.delete(pingUrl);

        return result;
    }, function (err) {
        inflight.delete(pingUrl);

        throw err;
    });

    inflight.set(pingUrl, promise);

    return promise;
}

function indicatorClass(ok, existing) {
    const base = (existing || '').split(' ').filter(function (cls) {
        return cls && !/^(text|bg)-(red|green|yellow|orange)-/.test(cls);
    });
    if (ok === true) {
        base.push('text-green-600', 'dark:text-green-400');
    } else if (ok === false) {
        base.push('text-orange-600', 'dark:text-orange-400');
    } else {
        base.push('text-gray-500', 'dark:text-gray-400');
    }

    return base.join(' ');
}

function indicatorText(result) {
    if (result.ok === true) {
        return result.ms + 'ms';
    }
    if (result.ok === null) {
        return 'N/A';
    }
    if (result.error === 'timeout') {
        return 'Timeout';
    }

    return result.ms > 0 ? result.ms + 'ms' : 'Unreachable';
}

function elementDetail(el, result) {
    return {
        result: result,
        cameraId: el.dataset.cameraId || el.querySelector('[data-camera-id]')?.dataset?.cameraId || null,
        pingUrl: el.dataset.cameraPing || null,
    };
}

function applyResult(el, result) {
    const previous = el.dataset.pingOk;
    el.dataset.pingOk = result.ok === true ? '1' : result.ok === null ? 'unknown' : '0';

    const indicator = el.querySelector('[data-ping-indicator]');
    if (indicator) {
        indicator.textContent = indicatorText(result);
        indicator.className = indicatorClass(result.ok, indicator.className);
    }

    const badge = el.querySelector('[data-unreachable-badge]');
    if (badge) {
        if (result.ok === false) {
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    }

    el.dispatchEvent(new CustomEvent('camera:ping', {
        bubbles: true,
        detail: elementDetail(el, result),
    }));

    if (previous === '0' && result.ok === true) {
        document.dispatchEvent(new CustomEvent('camera:recovered', {
            detail: elementDetail(el, result),
        }));
    }
}

export async function checkElement(el, force = false) {
    const url = el.dataset.cameraPing;
    if (!url) {
        return null;
    }

    const timeout = parseInt(el.dataset.pingTimeout || '5000', 10);
    const result = await pingOne(url, isNaN(timeout) ? 5000 : timeout, force);
    applyResult(el, result);

    return result;
}

export function checkAll(root = document, force = false) {
    const els = Array.from(root.querySelectorAll('[data-camera-ping]'));

    return Promise.all(els.map(function (el) {
        return checkElement(el, force);
    }));
}

export function pingNow(cameraId) {
    const selector = '[data-camera-id="' + cameraId + '"]';
    const el = document.querySelector(selector);
    if (!el) {
        return Promise.resolve(null);
    }

    return checkElement(el.closest('[data-camera-ping]') || el, true);
}

export function startMonitor(root = document, interval = 25000) {
    stopMonitor();

    monitorRoot = root;
    monitorInterval = interval;

    const tick = function () {
        if (document.hidden) {
            return;
        }
        checkAll(monitorRoot || document);
    };

    tick();
    monitorTimer = setInterval(tick, monitorInterval);
    document.addEventListener('visibilitychange', onVisibilityChange);
}

function onVisibilityChange() {
    if (!document.hidden) {
        checkAll(monitorRoot || document);
    }
}

export function stopMonitor() {
    if (monitorTimer) {
        clearInterval(monitorTimer);
        monitorTimer = null;
    }
    document.removeEventListener('visibilitychange', onVisibilityChange);
}

const CameraHealth = {
    pingOne: pingOne,
    checkElement: checkElement,
    checkAll: checkAll,
    pingNow: pingNow,
    startMonitor: startMonitor,
    stopMonitor: stopMonitor,
};

if (typeof window !== 'undefined') {
    window.CameraHealth = CameraHealth;
}

export default CameraHealth;
