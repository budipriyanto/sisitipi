import Hls from 'hls.js';
import { pingOne } from './camera-health';

export class VideoPlayer {
    constructor(container, { url, type, poster, name, location, status, pingUrl = null, pingTimeout = 5000, maxRetries = 3, muted = true, autoplay = true, onReady = null } = {}) {
        this.container = typeof container === 'string' ? document.querySelector(container) : container;
        this.cameraId = this.container.closest('[data-camera-id]')?.dataset?.cameraId || null;
        this.pendingUnreachable = false;
        this._onRecovered = this.onCameraRecovered.bind(this);
        this.url = url;
        this.type = type;
        this.name = name || '';
        this.location = location || '';
        this.poster = poster;
        this.pingUrl = pingUrl;
        this.pingTimeout = pingTimeout;
        this.maxRetries = maxRetries;
        this.retryCount = 0;
        this.readyCalled = false;
        this.muted = muted;
        this.autoplay = autoplay;
        this.onReady = onReady;
        this.hls = null;
        this.video = null;
        this.iframe = null;
        this.errorTimer = null;
        this.autoRetryTimer = null;
        this.autoRetryCount = 0;
        this.destroyed = false;
        this.errorActive = false;
        this.lastErrorMsg = null;
        document.addEventListener('camera:recovered', this._onRecovered);
        if (status === 'OFFLINE') {
            this.dispatchError('Device offline');
        } else if (this.pingUrl) {
            this.checkReachability();
        } else {
            this.render();
        }
    }

    onCameraRecovered(e) {
        if (!this.pendingUnreachable) return;
        var id = e && e.detail ? e.detail.cameraId : null;
        if (this.cameraId && id && this.cameraId !== id) return;
        this.pendingUnreachable = false;
        this.softReload();
    }

    callReady() {
        if (this.readyCalled) return;
        this.readyCalled = true;
        if (this.onReady) this.onReady();
    }

    checkReachability(force) {
        var self = this;
        pingOne(this.pingUrl, this.pingTimeout, force === true).then(function (result) {
            if (result && result.ok === false) {
                self.pendingUnreachable = true;
                self.dispatchError('Device unreachable', true);
                self.scheduleAutoRetry();
                self.callReady();
            } else {
                self.pendingUnreachable = false;
                self.render();
            }
        }).catch(function () {
            self.pendingUnreachable = false;
            self.render();
        });
    }

    scheduleAutoRetry() {
        if (this.destroyed || !this.container) return;
        this.clearAutoRetry();
        var delay = Math.min(30000, 6000 * Math.pow(2, this.autoRetryCount));
        this.autoRetryCount++;
        var self = this;
        this.autoRetryTimer = setTimeout(function () {
            self.autoRetryTimer = null;
            if (self.destroyed) return;
            if (self.pingUrl) {
                self.checkReachability(true);
            } else {
                self.softReload();
            }
        }, delay);
    }

    clearAutoRetry() {
        if (this.autoRetryTimer) {
            clearTimeout(this.autoRetryTimer);
            this.autoRetryTimer = null;
        }
    }

    dispatchError(msg, retry = false) {
        var container = this.container;
        var info = this.name;
        if (this.location) info += ' — ' + this.location;
        var btn = retry ? '<button data-player-retry class="mt-2 text-[11px] px-2 py-1 rounded bg-white/10 hover:bg-white/20 text-white transition-colors">Retry</button>' : '';
        
        // Preserve overlay container
        var overlayContainer = container.querySelector('.nvr-overlay-container');
        
        container.innerHTML = '<div class="flex flex-col items-center justify-center h-full bg-gray-900 text-red-400 text-xs p-2 text-center">' +
            '<span class="font-semibold">' + msg + '</span>' +
            (info ? '<span class="mt-1 opacity-80">' + info + '</span>' : '') +
            btn +
        '</div>';
        
        // Restore overlay container
        if (overlayContainer) {
            container.appendChild(overlayContainer);
        }
        
        if (retry) {
            var self = this;
            var button = container.querySelector('[data-player-retry]');
            if (button) button.addEventListener('click', function () { self.retry(); });
        }
        if (!this.errorActive || this.lastErrorMsg !== msg) {
            this.errorActive = true;
            this.lastErrorMsg = msg;
            var evt = new CustomEvent('playererror', { bubbles: true, detail: { message: msg, cameraId: container.closest('[data-camera-id]')?.dataset?.cameraId, name: this.name, location: this.location } });
            container.dispatchEvent(evt);
        }
    }

    dispatchRecovered() {
        var container = this.container;
        if (!container) return;
        this.errorActive = false;
        this.lastErrorMsg = null;
        container.dispatchEvent(new CustomEvent('playerrecovered', { bubbles: true, detail: { cameraId: container.closest('[data-camera-id]')?.dataset?.cameraId, name: this.name, location: this.location } }));
    }

    retry() {
        this.retryCount = 0;
        this.clearAutoRetry();
        if (this.pingUrl && this.pendingUnreachable) {
            this.checkReachability(true);
        } else {
            this.softReload();
        }
    }

    softReload() {
        if (this.hls) {
            this.hls.destroy();
            this.hls = null;
        }
        if (this.video) {
            try { this.video.pause(); } catch (e) {}
            this.video.src = '';
            this.video = null;
        }
        clearTimeout(this.errorTimer);
        this.render();
    }

    startErrorTimer() {
        clearTimeout(this.errorTimer);
        this.errorTimer = setTimeout(function (self) {
            if (self.container && self.container.querySelector('video') && !self.container.querySelector('video').getAttribute('data-played')) {
                self.dispatchError('Stream timeout', true);
                self.scheduleAutoRetry();
                self.callReady();
            }
        }, 15000, this);
    }

    render() {
        this.clearAutoRetry();
        // Preserve overlay container before clearing
        var overlayContainer = this.container.querySelector('.nvr-overlay-container');
        this.container.innerHTML = '';
        // Restore overlay container
        if (overlayContainer) {
            this.container.appendChild(overlayContainer);
        }

        switch (this.type) {
            case 'HLS':
            case 'URL':
                this.renderHls();
                break;
            case 'MP4':
                this.renderMp4();
                break;
            case 'EMBED':
                this.renderEmbed();
                break;
            case 'YOUTUBE':
                this.renderYoutube();
                break;
            default:
                this.container.innerHTML = `<div class="flex items-center justify-center h-full bg-gray-900 text-gray-400 text-sm">Unsupported type: ${this.type}</div>`;
        }
    }

    renderHls() {
        const video = document.createElement('video');
        video.className = 'w-full h-full object-contain';
        video.muted = this.muted;
        video.autoplay = this.autoplay;
        video.playsInline = true;
        video.controls = true;
        if (this.poster) video.poster = this.poster;
        this.container.appendChild(video);
        this.video = video;

        this.startErrorTimer();
        var self = this;

        if (Hls.isSupported()) {
            const hls = new Hls({
                enableWorker: true,
                lowLatencyMode: true,
                liveSyncDurationCount: 3,
                liveMaxLatencyDurationCount: 6,
                maxBufferLength: 10,
                backbufferLength: 5,
                fragLoadingTimeOut: 10000,
                manifestLoadingTimeOut: 10000,
                levelLoadingTimeOut: 10000,
            });
            hls.loadSource(this.url);
            hls.attachMedia(video);
            hls.on(Hls.Events.MANIFEST_PARSED, function () {
                clearTimeout(self.errorTimer);
                self.clearAutoRetry();
                self.autoRetryCount = 0;
                video.addEventListener('playing', function () {
                    video.setAttribute('data-played', '1');
                    self.retryCount = 0;
                    self.pendingUnreachable = false;
                    self.clearAutoRetry();
                    self.autoRetryCount = 0;
                    self.dispatchRecovered();
                });
                if (self.autoplay) video.play().catch(function () {});
                self.callReady();
            });
            hls.on(Hls.Events.ERROR, function (event, data) {
                if (!data.fatal) return;

                if (data.details === Hls.ErrorDetails.MEDIA_ERROR) {
                    self.retryCount++;
                    if (self.retryCount <= self.maxRetries) {
                        try { self.hls.recoverMediaError(); } catch (e) {}
                        return;
                    }
                    self.dispatchError('Playback failed', true);
                    self.scheduleAutoRetry();
                    self.callReady();
                    return;
                }

                if (self.retryCount < self.maxRetries) {
                    self.retryCount++;
                    setTimeout(function () { self.softReload(); }, 1500 * self.retryCount);
                    return;
                }

                if (data.details === Hls.ErrorDetails.MANIFEST_LOAD_ERROR || data.details === Hls.ErrorDetails.MANIFEST_LOAD_TIMEOUT) {
                    self.dispatchError('Stream unreachable', true);
                } else {
                    self.dispatchError('Connection failed', true);
                }
                self.scheduleAutoRetry();
                self.callReady();
            });
            this.hls = hls;
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = this.url;
            video.addEventListener('error', function () {
                self.dispatchError('Failed to load HLS stream', true);
                self.scheduleAutoRetry();
                self.callReady();
            });
            video.addEventListener('playing', function () {
                video.setAttribute('data-played', '1');
                self.retryCount = 0;
                self.pendingUnreachable = false;
                self.clearAutoRetry();
                self.autoRetryCount = 0;
                self.dispatchRecovered();
                clearTimeout(self.errorTimer);
            });
            video.addEventListener('loadedmetadata', function () {
                if (self.autoplay) video.play().catch(function () {});
                self.callReady();
            });
            this.startErrorTimer();
        } else {
            this.dispatchError('HLS not supported in this browser');
        }
    }

    renderMp4() {
        const video = document.createElement('video');
        video.className = 'w-full h-full object-contain';
        video.muted = this.muted;
        video.autoplay = this.autoplay;
        video.playsInline = true;
        video.controls = true;
        video.src = this.url;
        if (this.poster) video.poster = this.poster;
        var self = this;
        video.addEventListener('error', function () {
            self.dispatchError('Failed to load video', true);
            self.scheduleAutoRetry();
            self.callReady();
        });
        video.addEventListener('playing', function () {
            video.setAttribute('data-played', '1');
            self.clearAutoRetry();
            self.autoRetryCount = 0;
            self.dispatchRecovered();
            clearTimeout(self.errorTimer);
        });
        video.addEventListener('loadeddata', function () {
            clearTimeout(self.errorTimer);
            self.callReady();
        });
        video.addEventListener('stalled', function () {
            self.startErrorTimer();
        });
        this.startErrorTimer();
        this.container.appendChild(video);
        this.video = video;
    }

    renderEmbed() {
        const wrapper = document.createElement('div');
        wrapper.className = 'w-full h-full';
        wrapper.innerHTML = this.url;
        this.container.appendChild(wrapper);
        this.iframe = wrapper.querySelector('iframe');
        if (this.iframe) {
            this.iframe.setAttribute('data-played', '1');
        }
        this.callReady();
    }

    renderYoutube() {
        const videoId = this.extractYoutubeId(this.url);
        const embedSrc = videoId
            ? `https://www.youtube.com/embed/${videoId}?autoplay=${this.autoplay ? 1 : 0}&mute=${this.muted ? 1 : 0}`
            : this.url;
        const watchUrl = videoId ? `https://www.youtube.com/watch?v=${videoId}` : this.url;
        const wrapper = document.createElement('div');
        wrapper.className = 'w-full h-full relative';
        wrapper.innerHTML = `<iframe class="w-full h-full" src="${embedSrc}" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>` +
            `<a href="${watchUrl}" target="_blank" rel="noopener" class="absolute bottom-2 right-2 bg-black/70 hover:bg-black/90 text-white text-xs px-2 py-1 rounded no-underline opacity-0 hover:opacity-100 transition-opacity" title="Open on YouTube">YouTube &nearr;</a>`;
        this.container.appendChild(wrapper);
        this.iframe = wrapper.querySelector('iframe');
        this.callReady();
    }

    extractYoutubeId(url) {
        const match = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
        return match ? match[1] : null;
    }

    destroy() {
        this.destroyed = true;
        this.clearAutoRetry();
        document.removeEventListener('camera:recovered', this._onRecovered);
        if (this.hls) {
            this.hls.destroy();
            this.hls = null;
        }
        if (this.video) {
            this.video.pause();
            this.video.src = '';
            this.video.load();
            this.video = null;
        }
        clearTimeout(this.errorTimer);
        this.container.innerHTML = '';
    }
}
