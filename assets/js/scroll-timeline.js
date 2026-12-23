/**
 * Scroll Sync Timeline.
 *
 * Three modes per timeline:
 *   css    – scroll-driven animations draw the line and the reveal; the script only tracks the current step.
 *   js     – the script also draws the line (older browsers, and horizontal timelines).
 *   static – reduced motion: everything shown, nothing follows the scroll.
 *
 * Layout is read once per change (ResizeObserver / load); a scroll frame reads one rect per
 * timeline that is near the viewport, then writes.
 */
(function () {
    'use strict';

    var SELECTOR = '.rawnaq-timeline-wrapper';
    var ANCHORS = { slow: 0.35, normal: 0.5, fast: 0.65 };

    var states = new WeakMap(); // wrapper -> state
    var live = new Set();       // bound states (a WeakMap cannot be listed)
    var nearObserver = null;
    var sizeObserver = null;
    var queued = false;
    var scrollBound = false;
    var elementorHooked = false;

    function media(query) {
        return window.matchMedia ? window.matchMedia(query) : { matches: false };
    }
    var reducedQuery = media('(prefers-reduced-motion: reduce)');
    var mobileQuery = media('(max-width: 767px)');

    var cssSupported = !!(window.CSS && CSS.supports && CSS.supports('animation-timeline: view()'));

    function text(key) {
        var cfg = window.rawnaqTimeline || {};
        return (cfg.i18n && cfg.i18n[key]) || '';
    }

    function clamp(value) {
        return value < 0 ? 0 : (value > 1 ? 1 : value);
    }

    /* ── Frame loop ── */

    function schedule() {
        if (!queued) {
            queued = true;
            window.requestAnimationFrame(frame);
        }
    }

    function frame() {
        queued = false;
        var list = [];
        live.forEach(function (state) {
            if (!state.wrap.isConnected) {
                unbind(state);
            } else if (state.near || state.pending || state.synced.length) {
                // Synced cells can be on screen while their timeline is not.
                list.push(state);
            }
        });
        run(list);
    }

    // All layout reads for every timeline happen before the first class or style write.
    function run(list) {
        list.forEach(function (state) {
            if (state.dirty && state.horizontal) {
                // The old track width must not count towards the new scrollWidth.
                state.wrap.style.removeProperty('--tl-track');
                if (state.line) {
                    state.line.style.width = '0';
                }
            }
        });
        list.forEach(function (state) {
            if (state.dirty) {
                measure(state);
            }
        });
        var plans = list.map(plan);
        var events = [];
        list.forEach(function (state, i) {
            paint(state, plans[i], events);
        });
        events.forEach(function (e) {
            e.wrap.dispatchEvent(new CustomEvent('rawnaq:scroll:active', { bubbles: true, detail: e.detail }));
        });
    }

    function measure(state) {
        var wrap = state.wrap;
        var style = window.getComputedStyle(wrap);
        state.dirty = false;
        state.items = Array.prototype.slice.call(wrap.querySelectorAll('.rawnaq-timeline-item:not(.tl-hidden)'));
        // offsetTop / offsetLeft ignore transforms, so a half-revealed step does not skew them.
        state.boxes = state.items.map(function (item) {
            return { top: item.offsetTop, height: item.offsetHeight, mid: item.offsetLeft + item.offsetWidth / 2 };
        });
        state.end = (parseFloat(style.getPropertyValue('--tl-range-end')) || 45) / 100;
        state.rtl = style.direction === 'rtl';
        state.width = wrap.clientWidth;
        state.track = state.horizontal ? wrap.scrollWidth : 0;
    }

    function plan(state) {
        state.pending = false;
        var rect = state.wrap.getBoundingClientRect();
        var vh = window.innerHeight;
        var anchor = vh * state.anchor;
        var progress = rect.height > 0 ? clamp((anchor - rect.top) / rect.height) : 0;
        var isStatic = state.mode === 'static';
        var current = -1;
        var inView = false;

        var active = state.boxes.map(function (box, i) {
            var top = rect.top + box.top;
            var bottom = top + box.height;
            var passed;
            if (state.horizontal) {
                // Steps share one row: the current one is the last the fill has reached.
                passed = (state.rtl ? state.width - box.mid : box.mid) <= progress * state.track;
            } else {
                passed = top + box.height / 2 <= anchor;
            }
            if (passed && !isStatic) {
                current = i;
                inView = bottom > -40 && top < vh + 40;
            }
            return isStatic || (bottom > 0 && vh - top >= Math.min(box.height, vh) * state.end);
        });

        // Synced Bento cells finish at 70% of the timeline's trip through the viewport.
        var link = clamp((vh - rect.top) / (vh + rect.height) / 0.7);

        return { progress: progress, link: link, active: active, current: current, inView: inView };
    }

    function isStaticMode(state) {
        return state.mode === 'static';
    }

    function paint(state, next, events) {
        var wrap = state.wrap;
        state.items.forEach(function (item, i) {
            item.classList.toggle('item-active', next.active[i]);
        });

        var link = isStaticMode(state) ? '' : next.link.toFixed(3);
        if (state.synced.length && link !== state.link) {
            state.link = link;
            state.synced.forEach(function (cell) {
                if (link) {
                    cell.style.setProperty('--tl-progress', link);
                    cell.classList.add('tl-linked');
                }
            });
        }

        var currentItem = next.current >= 0 ? state.items[next.current] : null;
        if (currentItem !== state.current) {
            if (state.current) {
                state.current.removeAttribute('aria-current');
            }
            if (currentItem) {
                currentItem.setAttribute('aria-current', 'step');
            }
            state.current = currentItem;
        }

        if (state.line) {
            var drawn = state.mode === 'js';
            state.line.style.height = drawn && !state.horizontal ? (next.progress * 100) + '%' : '';
            state.line.style.width = drawn && state.horizontal ? (next.progress * state.track) + 'px' : '';
        }
        var track = state.horizontal ? state.track + 'px' : '';
        if (track && wrap.style.getPropertyValue('--tl-track') !== track) {
            wrap.style.setProperty('--tl-track', track);
        }

        // Added last: steps already in view never pass through the dimmed state. Written once:
        // classList.add() rewrites the attribute (and wakes MutationObservers) even when unchanged.
        if (!wrap.classList.contains('tl-bound')) {
            wrap.classList.add('tl-bound', state.mode === 'static' ? 'tl-reduced-motion' : 'tl-' + state.mode + '-driven');
        }

        if (!currentItem || !next.inView) {
            return;
        }
        var projectId = currentItem.getAttribute('data-project-id') || '';
        var projectSlug = currentItem.getAttribute('data-project-slug') || '';
        var key = next.current + ':' + projectId + ':' + projectSlug;
        if (key === state.lastKey) {
            return;
        }
        state.lastKey = key;
        var title = currentItem.querySelector('h4');
        events.push({
            wrap: wrap,
            detail: {
                module: 'timeline',
                index: next.current,
                projectId: projectId,
                projectSlug: projectSlug,
                title: title ? (title.textContent || '').trim() : ''
            }
        });
    }

    /* ── Mode ── */

    function clearVisuals(state) {
        state.wrap.classList.remove('tl-bound', 'tl-reduced-motion', 'tl-css-driven', 'tl-js-driven');
        state.wrap.style.removeProperty('--tl-track');
        if (state.line) {
            state.line.style.width = '';
            state.line.style.height = '';
        }
        Array.prototype.forEach.call(state.wrap.querySelectorAll('.rawnaq-timeline-item'), function (item) {
            item.classList.remove('item-active');
            item.removeAttribute('aria-current');
        });
        state.current = null;
        state.synced.forEach(function (cell) {
            cell.classList.remove('tl-linked');
            cell.style.removeProperty('--tl-progress');
        });
        state.link = '';
    }

    function applyMode(state) {
        var wrap = state.wrap;
        clearVisuals(state);
        state.horizontal = wrap.classList.contains('layout-horizontal') &&
            !(mobileQuery.matches && wrap.getAttribute('data-mobile') !== 'scroll');
        if (reducedQuery.matches) {
            state.mode = 'static';
        } else {
            state.mode = cssSupported && !state.horizontal ? 'css' : 'js';
            bindScroll();
        }
        state.dirty = true;
    }

    /* ── Load more ── */

    function setupLoadMore(state) {
        var wrap = state.wrap;
        var box = wrap.querySelector('.rawnaq-timeline-load-more');
        var button = box ? box.querySelector('button') : null;
        if (!button) {
            return;
        }
        var ajax = wrap.getAttribute('data-tl-ajax') === '1';
        var initial = parseInt(wrap.getAttribute('data-initial-visible'), 10) || 0;
        var items = wrap.querySelectorAll('.rawnaq-timeline-item');

        if (!ajax) {
            if (initial <= 0 || items.length <= initial) {
                box.hidden = true;
                return;
            }
            Array.prototype.forEach.call(items, function (item, i) {
                item.classList.toggle('tl-hidden', i >= initial);
            });
            box.hidden = false;
        }

        var status = wrap.querySelector('.rawnaq-timeline-live');
        if (!status) {
            status = document.createElement('div');
            status.className = 'rawnaq-timeline-live';
            status.setAttribute('role', 'status');
            status.setAttribute('aria-live', 'polite');
            wrap.appendChild(status);
        }
        state.load = { box: box, button: button, status: status, label: button.textContent, ajax: ajax, busy: false };

        button.addEventListener('click', function (e) {
            e.preventDefault();
            if (ajax) {
                fetchMore(state);
            } else {
                revealMore(state);
            }
        }, { signal: state.abort.signal });
    }

    function announce(state, message) {
        var status = state.load.status;
        status.textContent = '';
        window.setTimeout(function () {
            status.textContent = message;
        }, 50);
    }

    // New steps are in the DOM: track them, tell screen readers, move focus to the first.
    function added(state, nodes) {
        state.dirty = true;
        run([state]);
        if (!nodes.length) {
            return;
        }
        announce(state, text('newItems').replace('%d', String(nodes.length)));
        nodes[0].setAttribute('tabindex', '-1');
        nodes[0].focus({ preventScroll: true });
    }

    function revealMore(state) {
        var wrap = state.wrap;
        var items = wrap.querySelectorAll('.rawnaq-timeline-item');
        var shown = parseInt(wrap.getAttribute('data-initial-visible'), 10) || 0;
        var chunk = parseInt(wrap.getAttribute('data-load-chunk'), 10) || shown;
        var nodes = Array.prototype.slice.call(items, shown, shown + chunk);
        nodes.forEach(function (item) {
            item.classList.remove('tl-hidden');
        });
        // Remembered on the element so a re-init keeps them visible.
        wrap.setAttribute('data-initial-visible', String(shown + nodes.length));
        added(state, nodes);
        if (shown + nodes.length >= items.length) {
            state.load.box.hidden = true;
        }
    }

    function fetchMore(state) {
        var wrap = state.wrap;
        var load = state.load;
        var cfg = window.rawnaqTimeline || {};
        if (load.busy || !cfg.ajaxUrl) {
            return;
        }
        var offset = parseInt(wrap.getAttribute('data-tl-offset'), 10) || 0;
        var node = wrap.className.match(/\bnode-([a-z_]+)\b/);
        var hadFocus = document.activeElement === load.button;
        var old = load.box.querySelector('.rawnaq-timeline-error');
        if (old) {
            old.remove();
        }

        load.busy = true;
        load.button.disabled = true;
        load.button.setAttribute('aria-busy', 'true');
        load.button.textContent = text('loading') || load.label;

        function settle(label) {
            load.busy = false;
            load.button.disabled = false;
            load.button.removeAttribute('aria-busy');
            load.button.textContent = label;
        }

        var body = new window.FormData();
        body.append('action', 'rawnaq_timeline_load_more');
        body.append('offset', String(offset));
        body.append('chunk', wrap.getAttribute('data-load-chunk') || '3');
        body.append('query', wrap.getAttribute('data-tl-query') || '');
        body.append('layout', wrap.getAttribute('data-tl-layout') || 'alternating');
        body.append('show_numbers', wrap.getAttribute('data-show-numbers') === '1' ? '1' : '0');
        body.append('node_style', node ? node[1] : 'number');

        window.fetch(cfg.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: body,
            signal: state.abort.signal
        }).then(function (res) {
            return res.text().then(function (raw) {
                var json = null;
                try {
                    json = JSON.parse(raw);
                } catch (e) { /* not JSON: a firewall or error page */ }
                if (!res.ok || !json || !json.success || !json.data) {
                    throw { reason: json && json.data && json.data.message };
                }
                return json.data;
            });
        }).then(function (data) {
            var tmp = document.createElement('div');
            tmp.innerHTML = data.html || '';
            var nodes = Array.prototype.slice.call(tmp.querySelectorAll('.rawnaq-timeline-item'));
            var list = wrap.querySelector('.rawnaq-timeline-items');
            nodes.forEach(function (item) {
                if (list) {
                    list.appendChild(item);
                } else {
                    load.box.parentNode.insertBefore(item, load.box);
                }
            });
            wrap.setAttribute('data-tl-offset', String(parseInt(data.next_offset, 10) || offset));
            settle(load.label);
            added(state, nodes);
            if (!data.has_more) {
                load.box.hidden = true;
            }
        }).catch(function (err) {
            if (state.abort.signal.aborted) {
                return;
            }
            var message = (err && err.reason) || text('error');
            var note = document.createElement('p');
            note.className = 'rawnaq-timeline-error';
            note.textContent = message;
            load.box.insertBefore(note, load.button);
            settle(text('retry') || load.label);
            announce(state, message);
            if (hadFocus) {
                load.button.focus();
            }
        });
    }

    /* ── Lifecycle ── */

    function bindScroll() {
        if (scrollBound) {
            return;
        }
        scrollBound = true;
        window.addEventListener('scroll', schedule, { passive: true, capture: true });
        window.addEventListener('resize', schedule, { passive: true });
        window.addEventListener('load', function () {
            live.forEach(remeasure);
        });
    }

    function remeasure(state) {
        state.dirty = true;
        state.pending = true;
        schedule();
    }

    function observers() {
        if (!nearObserver && window.IntersectionObserver) {
            nearObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    var state = states.get(entry.target);
                    if (state) {
                        state.near = entry.isIntersecting;
                        state.pending = true; // one last pass when it leaves
                    }
                });
                schedule();
            }, { rootMargin: '25% 0px' });
        }
        if (!sizeObserver && window.ResizeObserver) {
            sizeObserver = new ResizeObserver(function (entries) {
                entries.forEach(function (entry) {
                    var state = states.get(entry.target);
                    if (state) {
                        remeasure(state);
                    }
                });
            });
        }
    }

    // Bento cells that follow this timeline. The first timeline with a name owns it.
    function syncedCells(wrap) {
        var name = (wrap.getAttribute('data-tl-name') || '').replace(/[^a-zA-Z0-9_-]/g, '');
        if (!name || document.querySelector(SELECTOR + '[data-tl-name="' + name + '"]') !== wrap) {
            return [];
        }
        return Array.prototype.slice.call(document.querySelectorAll('[data-tl-sync="' + name + '"]'));
    }

    function bind(wrap) {
        var state = {
            wrap: wrap,
            line: wrap.querySelector('.rawnaq-timeline-line-active'),
            anchor: ANCHORS[wrap.getAttribute('data-sync')] || ANCHORS.normal,
            abort: new AbortController(),
            items: [],
            boxes: [],
            near: true,
            pending: false,
            current: null,
            synced: syncedCells(wrap),
            link: '',
            lastKey: '',
            load: null
        };
        states.set(wrap, state);
        live.add(state);
        applyMode(state);
        setupLoadMore(state);
        // Images inside the steps change their height; `load` does not bubble.
        wrap.addEventListener('load', function () {
            remeasure(state);
        }, { capture: true, signal: state.abort.signal });
        observers();
        if (nearObserver) {
            nearObserver.observe(wrap);
        }
        if (sizeObserver) {
            sizeObserver.observe(wrap);
        }
        return state;
    }

    function unbind(state) {
        state.abort.abort();
        if (state.load) {
            var button = state.load.button;
            var note = state.load.box.querySelector('.rawnaq-timeline-error');
            if (note) {
                note.remove();
            }
            button.textContent = state.load.label;
            button.disabled = false;
            button.removeAttribute('aria-busy');
            if (!state.load.ajax) {
                state.load.box.hidden = true; // every step is shown again below
            }
        }
        if (nearObserver) {
            nearObserver.unobserve(state.wrap);
        }
        if (sizeObserver) {
            sizeObserver.unobserve(state.wrap);
        }
        clearVisuals(state);
        Array.prototype.forEach.call(state.wrap.querySelectorAll('.tl-hidden'), function (item) {
            item.classList.remove('tl-hidden');
        });
        states.delete(state.wrap);
        live.delete(state);
    }

    // A wrapper, any element or jQuery object containing wrappers, or the whole document.
    function wrappersIn(root) {
        var scope = root || document;
        if (!scope.querySelectorAll) {
            scope = scope[0] || document;
        }
        if (scope.matches && scope.matches(SELECTOR)) {
            return [scope];
        }
        return Array.prototype.slice.call(scope.querySelectorAll(SELECTOR));
    }

    function destroy(root) {
        wrappersIn(root).forEach(function (wrap) {
            var state = states.get(wrap);
            if (state) {
                unbind(state);
            }
        });
    }

    function initTimeline(root) {
        var wraps = wrappersIn(root);
        destroy(root);
        run(wraps.map(bind));
    }

    function onPreferenceChange() {
        var list = [];
        live.forEach(function (state) {
            applyMode(state);
            list.push(state);
        });
        run(list);
    }

    [reducedQuery, mobileQuery].forEach(function (query) {
        if (query.addEventListener) {
            query.addEventListener('change', onPreferenceChange);
        } else if (query.addListener) {
            query.addListener(onPreferenceChange);
        }
    });

    function hookElementor() {
        if (elementorHooked || !window.elementorFrontend || !window.elementorFrontend.hooks) {
            return;
        }
        elementorHooked = true;
        window.elementorFrontend.hooks.addAction('frontend/element_ready/rawnaq_scroll_timeline.default', function (scope) {
            initTimeline(scope);
        });
    }

    function boot() {
        initTimeline(document);
        hookElementor();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    // Elementor announces itself through jQuery only; needed when its hooks do not exist yet.
    hookElementor();
    if (!elementorHooked && window.jQuery) {
        window.jQuery(window).on('elementor/frontend/init', hookElementor);
    }

    window.rawnaqTimelineInit = initTimeline;
    window.rawnaqTimelineDestroy = destroy;
})();
