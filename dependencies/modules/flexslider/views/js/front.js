/**
 * 2019-2026 MEG Venture
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 *
 *  @author    MEG Venture
 *  @copyright 2019-2026 MEG Venture
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *
 * Dependency-free hero slider and video lightbox. Replaces the jQuery FlexSlider
 * library the 1.x module bundled. Without JavaScript the first slide is shown
 * and every link still works, so the module degrades gracefully.
 */

(function () {
    'use strict';

    if (!('querySelector' in document) || !Element.prototype.closest) {
        return;
    }

    var reducedMotion = window.matchMedia
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* --- Full-width scrollbar compensation ------------------------------ */
    /* Publishes the vertical scrollbar width as --fs-sbw on <html> so the
       fs-fullwidth breakout can subtract it and stop causing a phantom
       horizontal scrollbar. Overlay scrollbars (mobile/Mac) measure 0. */

    function updateScrollbarWidth() {
        var sbw = window.innerWidth - document.documentElement.clientWidth;
        if (sbw < 0 || !isFinite(sbw)) {
            sbw = 0;
        }
        document.documentElement.style.setProperty('--fs-sbw', sbw + 'px');
    }

    /* --- "Attach to header" gap removal --------------------------------- */
    /* Themes leave top padding on the content wrapper, so a top hero has an
       empty band above it. Rather than blindly zeroing a theme selector, we
       measure the whitespace up to the nearest real element above the slider and
       pull the slider up by exactly that much. Only for a slider near the top of
       the page, and bounded, so a slider in a column/footer is never affected. */

    var flushRoots = [];

    function elementAbove(node) {
        var el = node;
        while (el && el !== document.body && el.parentElement) {
            var sib = el.previousElementSibling;
            while (sib) {
                if (sib.getBoundingClientRect().height > 0) {
                    return sib;
                }
                sib = sib.previousElementSibling;
            }
            el = el.parentElement;
        }
        return null;
    }

    function applyFlushTop(root) {
        root.style.marginTop = '0px';

        var above = elementAbove(root);
        if (!above) {
            root.style.marginTop = '';
            return;
        }

        // Only a genuine top hero, but measured against the viewport rather than a
        // fixed pixel count, so a tall header (e.g. a multi-row mega-menu) doesn't
        // push the slider out of range. A slider in a column/footer starts well
        // below the first screen on a normal page and is left untouched.
        if (root.getBoundingClientRect().top + window.pageYOffset > window.innerHeight) {
            root.style.marginTop = '';
            return;
        }

        var gap = root.getBoundingClientRect().top - above.getBoundingClientRect().bottom;
        root.style.marginTop = (gap > 0 && gap <= 400) ? (-gap + 'px') : '';
    }

    function refreshFlush() {
        for (var i = 0; i < flushRoots.length; i++) {
            applyFlushTop(flushRoots[i]);
        }
    }

    /* --- Shared video lightbox ----------------------------------------- */

    var lightbox = null;
    var lastFocus = null;
    var lightboxListeners = [];

    function buildLightbox(closeLabel) {
        if (lightbox) {
            return lightbox;
        }
        lightbox = document.createElement('div');
        lightbox.className = 'fs-lightbox';
        lightbox.setAttribute('role', 'dialog');
        lightbox.setAttribute('aria-modal', 'true');
        lightbox.setAttribute('hidden', '');
        lightbox.innerHTML =
            '<div class="fs-lightbox-backdrop"></div>' +
            '<div class="fs-lightbox-dialog">' +
            '<button type="button" class="fs-lightbox-close">&times;</button>' +
            '<div class="fs-lightbox-frame">' +
            '<iframe title="Video player" src="about:blank"' +
            ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"' +
            ' allowfullscreen></iframe>' +
            '</div></div>';
        lightbox.querySelector('.fs-lightbox-close').setAttribute('aria-label', closeLabel || 'Close');
        document.body.appendChild(lightbox);

        lightbox.querySelector('.fs-lightbox-backdrop').addEventListener('click', closeLightbox);
        lightbox.querySelector('.fs-lightbox-close').addEventListener('click', closeLightbox);
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' || event.key === 'Esc') {
                closeLightbox();
            }
        });

        return lightbox;
    }

    function notifyLightbox(open) {
        for (var i = 0; i < lightboxListeners.length; i++) {
            lightboxListeners[i](open);
        }
    }

    function openLightbox(embedUrl, closeLabel) {
        var box = buildLightbox(closeLabel);
        box.querySelector('iframe').src = embedUrl;
        box.removeAttribute('hidden');
        document.body.classList.add('fs-lightbox-open');
        lastFocus = document.activeElement;
        box.querySelector('.fs-lightbox-close').focus();
        notifyLightbox(true);
    }

    function closeLightbox() {
        if (!lightbox || lightbox.hasAttribute('hidden')) {
            return;
        }
        lightbox.querySelector('iframe').src = 'about:blank';
        lightbox.setAttribute('hidden', '');
        document.body.classList.remove('fs-lightbox-open');
        if (lastFocus && lastFocus.focus) {
            lastFocus.focus();
        }
        notifyLightbox(false);
    }

    /* --- Slider --------------------------------------------------------- */

    function initSlider(root) {
        var list = root.querySelector('.fs-slides');
        if (!list) {
            return;
        }
        var slides = Array.prototype.slice.call(list.children);
        if (!slides.length) {
            return;
        }

        var autoplay = root.getAttribute('data-autoplay') === '1';
        var speed = parseInt(root.getAttribute('data-speed'), 10) || 5000;
        var loop = root.getAttribute('data-loop') === '1';
        var wantArrows = root.getAttribute('data-arrows') === '1';
        var wantDots = root.getAttribute('data-dots') === '1';
        var pauseHover = root.getAttribute('data-pause-hover') === '1';
        var closeLabel = root.getAttribute('data-close-label') || 'Close';

        var dotsWrap = root.querySelector('.fs-dots');
        var prev = root.querySelector('.fs-arrow--prev');
        var next = root.querySelector('.fs-arrow--next');
        var current = 0;
        var timer = null;
        var paused = false;

        function setActive(index) {
            current = index;
            root.style.setProperty('--fs-index', index);
            for (var i = 0; i < slides.length; i++) {
                var on = i === index;
                slides[i].classList.toggle('is-active', on);
                slides[i].setAttribute('aria-hidden', on ? 'false' : 'true');
            }
            syncDots();
        }

        function goTo(index) {
            var n = slides.length;
            if (n < 2) {
                return;
            }
            if (loop) {
                index = ((index % n) + n) % n;
            } else {
                index = Math.max(0, Math.min(n - 1, index));
            }
            if (index !== current) {
                setActive(index);
            }
        }

        function goNext() {
            goTo(current + 1);
        }

        function goPrev() {
            goTo(current - 1);
        }

        /* Dots */

        function buildDots() {
            if (!wantDots || !dotsWrap || slides.length < 2) {
                return;
            }
            dotsWrap.innerHTML = '';
            for (var i = 0; i < slides.length; i++) {
                (function (index) {
                    var dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'fs-dot';
                    dot.setAttribute('role', 'tab');
                    dot.setAttribute('aria-label', String(index + 1));
                    dot.addEventListener('click', function () {
                        goTo(index);
                        restart();
                    });
                    dotsWrap.appendChild(dot);
                })(i);
            }
        }

        function syncDots() {
            if (!dotsWrap || !dotsWrap.children.length) {
                return;
            }
            for (var i = 0; i < dotsWrap.children.length; i++) {
                var on = i === current;
                dotsWrap.children[i].classList.toggle('is-active', on);
                dotsWrap.children[i].setAttribute('aria-selected', on ? 'true' : 'false');
            }
        }

        /* Autoplay */

        function stop() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        }

        function play() {
            stop();
            if (!autoplay || reducedMotion || paused || document.hidden || slides.length < 2) {
                return;
            }
            timer = setInterval(function () {
                if (!loop && current === slides.length - 1) {
                    stop();
                    return;
                }
                goNext();
            }, speed);
        }

        function restart() {
            stop();
            play();
        }

        /* Controls */

        if (wantArrows && prev && next) {
            prev.addEventListener('click', function () {
                goPrev();
                restart();
            });
            next.addEventListener('click', function () {
                goNext();
                restart();
            });
        }

        root.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                goPrev();
                restart();
            } else if (event.key === 'ArrowRight') {
                goNext();
                restart();
            }
        });

        if (pauseHover) {
            root.addEventListener('mouseenter', function () {
                paused = true;
                stop();
            });
            root.addEventListener('mouseleave', function () {
                paused = false;
                play();
            });
        }

        root.addEventListener('focusin', function () {
            paused = true;
            stop();
        });
        root.addEventListener('focusout', function () {
            paused = false;
            play();
        });

        document.addEventListener('visibilitychange', play);

        lightboxListeners.push(function (open) {
            paused = open;
            if (open) {
                stop();
            } else {
                play();
            }
        });

        /* Touch / swipe */

        var touchX = null;
        list.addEventListener('touchstart', function (event) {
            touchX = event.touches[0].clientX;
            stop();
        }, { passive: true });
        list.addEventListener('touchend', function (event) {
            if (touchX === null) {
                return;
            }
            var delta = event.changedTouches[0].clientX - touchX;
            if (Math.abs(delta) > 40) {
                if (delta < 0) {
                    goNext();
                } else {
                    goPrev();
                }
            }
            touchX = null;
            play();
        }, { passive: true });

        /* Video slides open the shared lightbox. */

        root.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-fs-video]');
            if (!trigger || !root.contains(trigger)) {
                return;
            }
            var embed = trigger.getAttribute('data-fs-video');
            if (embed) {
                event.preventDefault();
                openLightbox(embed, closeLabel);
            }
        });

        buildDots();
        setActive(0);
        root.classList.add('fs-ready');

        if (root.getAttribute('data-flush') === '1') {
            flushRoots.push(root);
            applyFlushTop(root);
        }

        play();
    }

    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    ready(function () {
        updateScrollbarWidth();

        var sliders = document.querySelectorAll('[data-fs-slider]');
        for (var i = 0; i < sliders.length; i++) {
            initSlider(sliders[i]);
        }

        var sbwTimer = null;
        window.addEventListener('resize', function () {
            clearTimeout(sbwTimer);
            sbwTimer = setTimeout(function () {
                updateScrollbarWidth();
                refreshFlush();
            }, 150);
        });

        // Web fonts / late images can change the header height after DOM ready,
        // which shifts the gap; re-measure once everything has loaded.
        window.addEventListener('load', function () {
            updateScrollbarWidth();
            refreshFlush();
        });
    });
})();
