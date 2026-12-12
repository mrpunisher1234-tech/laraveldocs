(function() {
    'use strict';

    var root = document.querySelector('[data-media-shimmer-root]');
    if (!root) return;

    var mediaSelector = 'img, video';
    var frames = new WeakMap();
    var posterCache = new Map();

    function isPosterPending(posterUrl) {
        if (!posterUrl) return false;
        var state = posterCache.get(posterUrl);
        if (state === 'done' || state === 'error') return false;
        if (state === 'loading') return true;

        var probe = new Image();
        probe.onload = probe.onerror = function() {
            posterCache.set(posterUrl, probe.naturalWidth ? 'done' : 'error');
            root.querySelectorAll('video[poster]').forEach(sync);
        };
        probe.src = posterUrl;
        if (probe.complete) {
            posterCache.set(posterUrl, probe.naturalWidth ? 'done' : 'error');
            return false;
        }
        posterCache.set(posterUrl, 'loading');
        return true;
    }

    function sync(media) {
        var frame = frames.get(media);
        if (!frame) return;

        var pending = false;
        if (media instanceof HTMLImageElement) {
            var hasDeferredSrc = media.hasAttribute('data-image-src') && !media.getAttribute('src');
            var hasSrc = !hasDeferredSrc && Boolean(media.currentSrc || media.getAttribute('src'));
            var failed = media.dataset.shimmerError === '1';
            pending = !failed && hasSrc && !media.complete;
        } else if (media instanceof HTMLVideoElement) {
            var source = media.currentSrc || media.getAttribute('src') || media.querySelector('source[src]');
            var landing = frame.classList.contains('landing-frame');
            var stagePoster = media.hasAttribute('data-stage-poster') && media.closest('.landing-media-stage');
            var stagePosterImg = stagePoster ? frame.closest('.landing-slide')?.querySelector('.landing-stage-poster') : null;
            var posterUrl = !stagePoster && landing && media.getAttribute('poster');
            var posterLoading = stagePosterImg ? !stagePosterImg.complete : isPosterPending(posterUrl);
            var hasPoster = posterUrl && posterCache.get(posterUrl) !== 'error';
            var needsFrame = landing && !hasPoster && media.preload !== 'metadata';
            var ready = needsFrame ? HTMLMediaElement.HAVE_CURRENT_DATA : HTMLMediaElement.HAVE_METADATA;
            var videoLoading = !stagePoster && !hasPoster && Boolean(source) && media.readyState < ready && !media.error && media.preload !== 'none';

            pending = posterLoading || videoLoading;

            if (!landing) {
                if (media.hasAttribute('controls')) {
                    media.dataset.shimmerControls = '1';
                }
                if (media.dataset.shimmerControls === '1') {
                    media.controls = !pending || !media.paused;
                }
            }
        }
        frame.classList.toggle('is-loading', pending);
    }

    function stageVideoForPoster(poster) {
        return poster.closest('.landing-slide')?.querySelector('video[data-stage-poster]');
    }

    function register(media) {
        if (media.classList.contains('landing-stage-poster')) {
            sync(stageVideoForPoster(media));
            return;
        }
        if (frames.get(media)?.contains(media) || media.closest('[data-no-shimmer], [aria-hidden="true"]')) return;

        var frame = media.closest('[data-media-frame]');
        if (!frame) {
            var visual = media.closest('picture') || media;
            frame = document.createElement('span');
            frame.className = 'site-media-auto';
            frame.setAttribute('data-media-frame', '');
            visual.before(frame);
            frame.appendChild(visual);
        }

        frames.set(media, frame);
        frame.classList.add('site-media-frame');
        media.classList.add('site-media-item');
        sync(media);
    }

    function scan(node) {
        if (!(node instanceof Element) || !root.contains(node)) return;
        if (node.matches(mediaSelector)) register(node);
        node.querySelectorAll(mediaSelector).forEach(register);
    }

    function mediaFor(target) {
        if (!target || !target.matches) return null;
        if (!target.matches('source')) return target;
        var parent = target.parentElement;
        if (parent?.matches('video')) return parent;
        return parent?.querySelector('img');
    }

    ['load', 'loadedmetadata', 'loadeddata', 'canplay', 'loadstart', 'emptied', 'play', 'error'].forEach(function(name) {
        root.addEventListener(name, function(event) {
            if (event.target instanceof HTMLImageElement && event.target.classList.contains('landing-stage-poster')) {
                sync(stageVideoForPoster(event.target));
                return;
            }
            var media = mediaFor(event.target);
            if (!media) return;
            if (name === 'error') {
                if (event.target.matches('source') && (!(media instanceof HTMLVideoElement) || event.target.nextElementSibling?.matches('source'))) return;
                media.dataset.shimmerError = '1';
                if (media instanceof HTMLVideoElement && media.hasAttribute('poster')) sync(media);
                else frames.get(media)?.classList.remove('is-loading');
            } else {
                if (name === 'load' || name === 'loadeddata' || name === 'canplay') {
                    delete media.dataset.shimmerError;
                }
                sync(media);
            }
        }, true);
    });

    scan(root);

    new MutationObserver(function(records) {
        records.forEach(function(record) {
            if (record.type === 'childList') {
                record.addedNodes.forEach(scan);
                return;
            }
            var media = mediaFor(record.target);
            if (!media) return;
            if (record.attributeName === 'src' || record.attributeName === 'srcset') {
                delete media.dataset.shimmerError;
            }
            sync(media);
        });
    }).observe(root, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: ['src', 'srcset', 'sizes', 'preload', 'poster', 'data-stage-poster']
    });
})();
