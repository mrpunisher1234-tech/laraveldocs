(function() {
    'use strict';

    var root = document.querySelector('[data-media-shimmer-root]');
    if (!root) return;

    var mediaSelector = 'img, video';
    var frames = new WeakMap();

    function sync(media) {
        var frame = frames.get(media);
        if (!frame) return;

        var pending = !media.complete;
        if (media instanceof HTMLVideoElement) {
            var source = media.currentSrc || media.getAttribute('src') || media.querySelector('source[src]');
            pending = Boolean(source) && media.readyState < HTMLMediaElement.HAVE_METADATA && !media.error && media.preload !== 'none';
        }
        frame.classList.toggle('is-loading', pending);
    }

    function register(media) {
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
        if (!target.matches('source')) return target;
        var parent = target.parentElement;
        if (parent?.matches('video')) return parent;
        return parent?.querySelector('img');
    }

    ['load', 'loadedmetadata', 'loadstart', 'emptied', 'error'].forEach(function(name) {
        root.addEventListener(name, function(event) {
            var media = mediaFor(event.target);
            if (name === 'error') {
                if (event.target.matches('source') && (!(media instanceof HTMLVideoElement) || event.target.nextElementSibling?.matches('source'))) return;
                frames.get(media)?.classList.remove('is-loading');
            } else {
                sync(media);
            }
        }, true);
    });

    scan(root);

    new MutationObserver(function(records) {
        records.forEach(function(record) {
            if (record.type === 'childList') record.addedNodes.forEach(scan);
            else sync(mediaFor(record.target));
        });
    }).observe(root, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: ['src', 'srcset', 'sizes', 'preload']
    });
})();
