import Hls from 'hls.js';

export class VideoPlayer {
    constructor(container, { url, type, poster, name, location, status, muted = true, autoplay = true, onReady = null } = {}) {
        this.container = typeof container === 'string' ? document.querySelector(container) : container;
        this.url = url;
        this.type = type;
        this.name = name || '';
        this.location = location || '';
        this.poster = poster;
        this.muted = muted;
        this.autoplay = autoplay;
        this.onReady = onReady;
        this.hls = null;
        this.video = null;
        this.iframe = null;
        this.errorTimer = null;
        if (status === 'OFFLINE') {
            this.dispatchError('Device offline');
        } else {
            this.render();
        }
    }

    dispatchError(msg) {
        var container = this.container;
        var info = this.name;
        if (this.location) info += ' — ' + this.location;
        container.innerHTML = '<div class="flex flex-col items-center justify-center h-full bg-gray-900 text-red-400 text-xs p-2 text-center">' +
            '<span class="font-semibold">' + msg + '</span>' +
            (info ? '<span class="mt-1 opacity-80">' + info + '</span>' : '') +
        '</div>';
        var evt = new CustomEvent('playererror', { bubbles: true, detail: { message: msg, cameraId: container.closest('[data-camera-id]')?.dataset?.cameraId, name: this.name, location: this.location } });
        container.dispatchEvent(evt);
    }

    startErrorTimer() {
        clearTimeout(this.errorTimer);
        this.errorTimer = setTimeout(function (self) {
            if (self.container && self.container.querySelector('video') && !self.container.querySelector('video').getAttribute('data-played')) {
                self.dispatchError('Stream timeout');
            }
        }, 15000, this);
    }

    render() {
        this.container.innerHTML = '';

        switch (this.type) {
            case 'HLS':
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

        if (Hls.isSupported()) {
            const hls = new Hls({
                enableWorker: true,
                lowLatencyMode: true,
                liveSyncDurationCount: 3,
                liveMaxLatencyDurationCount: 6,
                maxBufferLength: 10,
                backbufferLength: 5,
                startLevel: 2,
                fragLoadingTimeOut: 10000,
                manifestLoadingTimeOut: 10000,
                levelLoadingTimeOut: 10000,
            });
            hls.loadSource(this.url);
            hls.attachMedia(video);
            var self = this;
            hls.on(Hls.Events.MANIFEST_PARSED, function () {
                clearTimeout(self.errorTimer);
                video.addEventListener('playing', function () {
                    video.setAttribute('data-played', '1');
                });
                if (self.autoplay) video.play().catch(function () {});
                if (self.onReady) self.onReady();
            });
            hls.on(Hls.Events.ERROR, function (event, data) {
                if (data.fatal) {
                    var msg = data.details === Hls.ErrorDetails.MANIFEST_LOAD_ERROR ? 'Stream unreachable' : 'Connection failed';
                    self.dispatchError(msg);
                    if (self.onReady) self.onReady();
                }
            });
            this.hls = hls;
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = this.url;
            var self = this;
            video.addEventListener('error', function () {
                self.dispatchError('Failed to load HLS stream');
                if (self.onReady) self.onReady();
            });
            video.addEventListener('playing', function () {
                video.setAttribute('data-played', '1');
                clearTimeout(self.errorTimer);
            });
            video.addEventListener('loadedmetadata', () => {
                if (this.autoplay) video.play().catch(() => {});
                if (this.onReady) this.onReady();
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
            self.dispatchError('Failed to load video');
            if (self.onReady) self.onReady();
        });
        video.addEventListener('playing', function () {
            video.setAttribute('data-played', '1');
            clearTimeout(self.errorTimer);
        });
        video.addEventListener('loadeddata', function () {
            clearTimeout(self.errorTimer);
            if (self.onReady) self.onReady();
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
        if (this.onReady) this.onReady();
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
        if (this.onReady) this.onReady();
    }

    extractYoutubeId(url) {
        const match = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
        return match ? match[1] : null;
    }

    destroy() {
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
