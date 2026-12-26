(function () {
    'use strict';

    var instances = [];
    var elementorHooked = false;
    var reduceMotion = false;

    try {
        reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch (e) {
        reduceMotion = false;
    }

    function padNumber(n) {
        return n < 10 ? '0' + n : '' + n;
    }

    function setActive(inst, index) {
        if (!inst || !inst.chapters.length) {
            return;
        }
        var total = inst.chapters.length;
        var i = Math.max(0, Math.min(index, total - 1));
        if (inst.active === i) {
            return;
        }
        inst.active = i;

        // Toggle chapter states
        inst.chapters.forEach(function (ch, idx) {
            ch.classList.toggle('is-active', idx === i);
        });

        // Toggle media states
        inst.medias.forEach(function (m, idx) {
            var on = idx === i;
            m.classList.toggle('is-active', on);
            // Play the active chapter's video, pause the rest.
            var vid = m.querySelector('video.rawnaq-story-video');
            if (vid) {
                if (on && !reduceMotion) {
                    var p = vid.play();
                    if (p && p.catch) { p.catch(function () {}); }
                } else {
                    vid.pause();
                }
            }
        });

        // Toggle dot states
        inst.dots.forEach(function (d, idx) {
            d.classList.toggle('is-active', idx === i);
            d.setAttribute('aria-current', idx === i ? 'true' : 'false');
        });

        // Update progress counter
        if (inst.counterCurrentEl) {
            inst.counterCurrentEl.textContent = padNumber(i + 1);
        }

        // Update progress bar track
        if (inst.trackerFillEl) {
            var pct = ((i + 1) / Math.max(1, total)) * 100;
            inst.trackerFillEl.style.width = pct + '%';
        }

        // Reflect the active chapter in the URL hash for deep-linking (no scroll jump).
        // Not before the page has loaded: until then the browser scrolls to the hash,
        // so a page with a story further down would not open at its top.
        var activeCh = inst.chapters[i];
        if (inst.observer && document.readyState === 'complete' && activeCh && activeCh.id && window.history && history.replaceState) {
            try {
                history.replaceState(null, '', '#' + activeCh.id);
            } catch (e) { /* ignore */ }
        }

        var caption = inst.captionEl;
        if (caption) {
            var text = inst.chapters[i].getAttribute('data-caption') || '';
            caption.textContent = text;
            caption.hidden = !text;
        }

        var ch = inst.chapters[i];
        var titleEl = ch ? ch.querySelector('h3, .rawnaq-story-title') : null;
        inst.root.dispatchEvent(new CustomEvent('rawnaq:scroll:active', {
            bubbles: true,
            detail: {
                module: 'story',
                index: i,
                projectId: ch ? (ch.getAttribute('data-project-id') || '') : '',
                projectSlug: ch ? (ch.getAttribute('data-project-slug') || '') : '',
                title: titleEl ? (titleEl.textContent || '').trim() : ''
            }
        }));
    }

    function destroyAll() {
        instances.forEach(function (inst) {
            if (inst.observer) {
                inst.observer.disconnect();
            }
            if (inst.root) {
                inst.root.classList.remove('story-bound');
            }
        });
        instances = [];
    }

    function initOne(root) {
        if (!root || root.classList.contains('story-bound')) {
            return;
        }
        root.classList.add('story-bound');

        var chapters = Array.prototype.slice.call(root.querySelectorAll('.rawnaq-story-chapter'));
        var medias = Array.prototype.slice.call(root.querySelectorAll('.rawnaq-story-media'));
        var dots = Array.prototype.slice.call(root.querySelectorAll('.rawnaq-story-dot'));
        var captionEl = root.querySelector('.rawnaq-story-caption');
        var counterCurrentEl = root.querySelector('.rawnaq-story-counter-current');
        var trackerFillEl = root.querySelector('.rawnaq-story-tracker-fill');

        if (!chapters.length) {
            return;
        }

        var inst = {
            root: root,
            chapters: chapters,
            medias: medias,
            dots: dots,
            captionEl: captionEl,
            counterCurrentEl: counterCurrentEl,
            trackerFillEl: trackerFillEl,
            active: -1,
            observer: null
        };

        function goToChapter(idx) {
            var target = chapters[idx];
            if (!target) {
                return;
            }
            var pinTop = 96;
            var rootPin = root.querySelector('.rawnaq-story-pin');
            if (rootPin) {
                var computedPinTop = window.getComputedStyle(rootPin).top;
                if (computedPinTop && computedPinTop.indexOf('px') > -1) {
                    pinTop = parseFloat(computedPinTop) || 96;
                }
            }
            var top = target.getBoundingClientRect().top + window.pageYOffset - pinTop - 20;
            window.scrollTo({
                top: Math.max(0, top),
                behavior: reduceMotion ? 'auto' : 'smooth'
            });
            setActive(inst, idx);
        }

        dots.forEach(function (dot, idx) {
            dot.addEventListener('click', function () {
                goToChapter(idx);
            });
            // Keyboard: arrow keys move between chapters, Home/End jump to ends.
            dot.addEventListener('keydown', function (e) {
                var next = null;
                if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                    next = Math.min(dots.length - 1, idx + 1);
                } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                    next = Math.max(0, idx - 1);
                } else if (e.key === 'Home') {
                    next = 0;
                } else if (e.key === 'End') {
                    next = dots.length - 1;
                } else {
                    return;
                }
                e.preventDefault();
                if (dots[next]) {
                    dots[next].focus();
                }
                goToChapter(next);
            });
        });

        setActive(inst, 0);

        // Deep-link: if the URL hash targets a chapter in this story, jump to it.
        if (window.location.hash && window.location.hash.length > 1) {
            var hashId = window.location.hash.slice(1);
            for (var hi = 0; hi < chapters.length; hi++) {
                if (chapters[hi].id === hashId) {
                    window.setTimeout((function (targetIdx) {
                        return function () { goToChapter(targetIdx); };
                    })(hi), 60);
                    break;
                }
            }
        }

        if (typeof IntersectionObserver === 'undefined') {
            instances.push(inst);
            return;
        }

        var ratios = {};
        inst.observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                var idx = chapters.indexOf(entry.target);
                if (idx < 0) {
                    return;
                }
                ratios[idx] = entry.isIntersecting ? entry.intersectionRatio : 0;
            });
            var best = 0;
            var bestRatio = -1;
            Object.keys(ratios).forEach(function (key) {
                var k = parseInt(key, 10);
                if (ratios[k] > bestRatio) {
                    bestRatio = ratios[k];
                    best = k;
                }
            });
            if (bestRatio > 0) {
                setActive(inst, best);
            }
        }, {
            root: null,
            rootMargin: '-20% 0px -35% 0px',
            threshold: [0.15, 0.35, 0.55, 0.75]
        });

        chapters.forEach(function (ch) {
            inst.observer.observe(ch);
        });

        instances.push(inst);
    }

    function initAll() {
        destroyAll();
        document.querySelectorAll('.rawnaq-story').forEach(initOne);
    }

    function hookElementor() {
        if (elementorHooked || !window.elementorFrontend || !elementorFrontend.hooks) {
            return;
        }
        elementorHooked = true;
        elementorFrontend.hooks.addAction(
            'frontend/element_ready/rawnaq_scroll_story.default',
            function () { initAll(); }
        );
    }

    function boot() {
        initAll();
        hookElementor();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    if (window.jQuery) {
        jQuery(window).on('elementor/frontend/init', hookElementor);
    }

    window.RawnaqScrollStory = {
        init: initAll,
        initOne: initOne,
        destroy: destroyAll
    };
})();
