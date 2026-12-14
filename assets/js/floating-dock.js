/**
 * Floating Dock — classic magnify + WhatsApp Contact Mode
 */
(function () {
    'use strict';

    var states = new WeakMap(); // dock -> state
    var docks = new Set(); // bound docks, so they can be iterated
    var sequence = 0;
    var warnedNumbers = {};
    var elementorHooked = false;
    var booted = false;

    var DAY_KEYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
    var ICON_SELECTOR = '.rawnaq-dock-icon i, .rawnaq-dock-icon svg, .rawnaq-dock-icon .dashicons';
    var SPRING = '0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
    var GREET_KEY = 'rawnaq_wa_greet_shown';
    var SCROLL_HIDE_DISTANCE = 80;

    var ICONS = {
        whatsapp: '<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>',
        call: '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="currentColor"><path d="M6.62 10.79a15.15 15.15 0 006.59 6.59l2.2-2.2a1 1 0 011.01-.24c1.12.37 2.33.57 3.57.57a1 1 0 011 1V21a1 1 0 01-1 1C10.4 22 2 13.6 2 3a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.45.57 3.57a1 1 0 01-.25 1.02l-2.2 2.2z"/></svg>',
        messenger: '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="currentColor"><path d="M12 2C6.36 2 2 6.13 2 11.7c0 2.91 1.19 5.44 3.14 7.17V22l3.45-1.89c.95.26 1.97.4 3.01.4 5.64 0 10.2-4.13 10.2-9.81C21.8 6.13 17.64 2 12 2zm1.01 13.19l-2.61-2.78-5.09 2.78L10.5 9l2.68 2.78L18.2 9l-5.19 6.19z"/></svg>',
        email: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="currentColor"><path d="M20 4H4a2 2 0 00-2 2v12a2 2 0 002 2h16a2 2 0 002-2V6a2 2 0 00-2-2zm0 4l-8 5L4 8V6l8 5 8-5v2z"/></svg>',
        telegram: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="currentColor"><path d="M9.78 15.45l-.4 4.04c.57 0 .82-.24 1.12-.53l2.7-2.58 5.6 4.1c1.03.57 1.76.27 2.03-.95L22.9 4.87c.3-1.28-.46-1.78-1.45-1.47L2.5 9.67c-1.24.48-1.22 1.17-.21 1.48l5.3 1.66 12.3-7.75c.58-.38 1.11-.17.67.21L9.78 15.45z"/></svg>'
    };

    function media(query) {
        return window.matchMedia ? window.matchMedia(query) : null;
    }

    var reducedMotionQuery = media('(prefers-reduced-motion: reduce)');
    var finePointerQuery = media('(hover: hover) and (pointer: fine)');

    function prefersReducedMotion() {
        return !!(reducedMotionQuery && reducedMotionQuery.matches);
    }

    function isMobileDevice() {
        return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    }

    // Storage can throw (blocked cookies, private mode, quota). Fall back to memory.
    function makeStorage(name) {
        var memory = {};
        return {
            get: function (key) {
                if (Object.prototype.hasOwnProperty.call(memory, key)) {
                    return memory[key];
                }
                try {
                    return window[name].getItem(key);
                } catch (e) {
                    return null;
                }
            },
            set: function (key, value) {
                try {
                    window[name].setItem(key, value);
                    delete memory[key];
                } catch (e) {
                    memory[key] = String(value);
                }
            }
        };
    }

    var safeSession = makeStorage('sessionStorage');
    var safeLocal = makeStorage('localStorage');

    function t(key, fallback) {
        var strings = window.rawnaqDock && window.rawnaqDock.i18n;
        return strings && typeof strings[key] === 'string' && strings[key] ? strings[key] : fallback;
    }

    // Supports %s and %1$s.
    function sprintf(template) {
        var args = Array.prototype.slice.call(arguments, 1);
        var next = 0;
        return String(template).replace(/%(?:(\d+)\$)?s/g, function (match, position) {
            var index = position ? position - 1 : next++;
            return index < args.length ? String(args[index]) : match;
        });
    }

    function escapeHtml(text) {
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text || '').replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    /** Digits for a wa.me link (8-15, international), or '' when it cannot work. */
    function normalizePhone(num, country) {
        var digits = String(num || '').replace(/\D/g, '');
        var code = String(country || '').replace(/\D/g, '');
        if (digits.indexOf('00') === 0) {
            digits = digits.slice(2);
        } else if (code && digits.charAt(0) === '0') {
            digits = code + digits.slice(1);
        }
        // Still a local number: WhatsApp cannot reach it without a country code.
        if (digits.charAt(0) === '0') {
            return '';
        }
        return digits.length >= 8 && digits.length <= 15 ? digits : '';
    }

    /** tel: link for 3-15 digits, so short hotlines such as 16247 keep working. */
    function telHref(num, country) {
        var raw = String(num || '').trim();
        var digits = raw.replace(/\D/g, '');
        var code = String(country || '').replace(/\D/g, '');
        var international = raw.charAt(0) === '+';
        if (digits.indexOf('00') === 0) {
            digits = digits.slice(2);
            international = true;
        }
        // Short codes and local numbers are dialled as typed, without "+".
        if (!international && digits.length >= 8) {
            if (digits.charAt(0) !== '0') {
                international = true;
            } else if (code) {
                digits = code + digits.slice(1);
                international = true;
            }
        }
        if (digits.length < 3 || digits.length > 15) {
            return '';
        }
        return (international ? 'tel:+' : 'tel:') + digits;
    }

    function warnInvalidNumber(num) {
        if (!num || !window.rawnaqDock || !window.rawnaqDock.debug || warnedNumbers[num]) {
            return;
        }
        warnedNumbers[num] = true;
        if (window.console) {
            window.console.warn('[Rawnaq Floating Dock] Skipped invalid phone number: ' + num);
        }
    }

    function validEmail(value) {
        var email = String(value || '').trim();
        return /^[^\s@?&#%<>"',;]+@[^\s@?&#%<>"',;]+\.[^\s@?&#%<>"',;]+$/.test(email) ? email : '';
    }

    function validAgents(cfg) {
        var isWhatsApp = (cfg.primaryChannel || 'whatsapp') === 'whatsapp';
        return (Array.isArray(cfg.agents) ? cfg.agents : []).filter(function (agent) {
            if (!agent) {
                return false;
            }
            if (!isWhatsApp) {
                return true;
            }
            if (!normalizePhone(agent.number, cfg.defaultCountry)) {
                warnInvalidNumber(agent.number);
                return false;
            }
            return true;
        });
    }

    var FOCUSABLE_SELECTOR =
        'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';

    function getFocusableEls(container) {
        return Array.prototype.slice.call(container.querySelectorAll(FOCUSABLE_SELECTOR)).filter(function (el) {
            return el.offsetParent !== null;
        });
    }

    // Cycles Tab/Shift+Tab within `container` instead of letting focus escape
    // to the page behind an open drawer/modal.
    function bindFocusTrap(container, signal) {
        container.addEventListener('keydown', function (e) {
            if (e.key !== 'Tab') {
                return;
            }
            var focusable = getFocusableEls(container);
            if (!focusable.length) {
                return;
            }
            var first = focusable[0];
            var last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }, signal ? { signal: signal } : false);
    }

    function parseWaCfg(dock) {
        var raw = dock.getAttribute('data-wa-dock');
        if (!raw) {
            return null;
        }
        try {
            return JSON.parse(raw);
        } catch (e1) {
            try {
                return JSON.parse(decodeURIComponent(raw));
            } catch (e2) {
                return null;
            }
        }
    }

    function isEditorActive() {
        if (typeof elementor !== 'undefined' && elementor.isEditMode && elementor.isEditMode()) {
            return true;
        }
        var classes = document.body && document.body.classList;
        if (classes && (classes.contains('elementor-editor-active') || classes.contains('elementor-editor-preview') || classes.contains('wp-admin'))) {
            return true;
        }
        try {
            var parentDoc = window.parent && window.parent.document;
            return !!(parentDoc && parentDoc.body && parentDoc.body.classList.contains('elementor-editor-active'));
        } catch (e) {
            return false; // cross-origin parent frame
        }
    }

    /* ── Business hours ─────────────────────────────────────── */

    function getOffsetTime(timezoneStr) {
        var now = new Date();
        var tz = String(timezoneStr || '');

        // Preferred: real IANA zone (DST-aware) via Intl, e.g. "Asia/Dhaka".
        if (tz.indexOf('/') !== -1 && typeof Intl !== 'undefined' && Intl.DateTimeFormat) {
            try {
                var fmt = new Intl.DateTimeFormat('en-US', {
                    timeZone: tz,
                    hourCycle: 'h23',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit'
                });
                var parts = {};
                fmt.formatToParts(now).forEach(function (p) {
                    if (p.type !== 'literal') {
                        parts[p.type] = p.value;
                    }
                });
                var hh = parseInt(parts.hour, 10);
                if (hh === 24) {
                    hh = 0;
                }
                return new Date(
                    parseInt(parts.year, 10),
                    parseInt(parts.month, 10) - 1,
                    parseInt(parts.day, 10),
                    hh,
                    parseInt(parts.minute, 10),
                    0
                );
            } catch (e) {
                /* fall through to offset parsing */
            }
        }

        // Legacy fallback: fixed UTC offset string, e.g. "UTC+6" / "UTC+5.5".
        var offset = tz === 'UTC' ? 0 : 6;
        var match = tz.match(/UTC([+-]\d+(\.\d+)?)/);
        if (match && match[1]) {
            offset = parseFloat(match[1]);
        }
        var utc = now.getTime() + (now.getTimezoneOffset() * 60000);
        return new Date(utc + (3600000 * offset));
    }

    function toMinutes(value, fallback) {
        var match = /^(\d{1,2}):(\d{2})/.exec(String(value || ''));
        return match ? parseInt(match[1], 10) * 60 + parseInt(match[2], 10) : fallback;
    }

    // open < close is a same-day window; open > close runs into the next day.
    function dayWindow(day) {
        if (!day || !day.enabled) {
            return null;
        }
        var open = toMinutes(day.open, 540);
        var close = toMinutes(day.close, 1080);
        return open === close ? null : { open: open, close: close };
    }

    function checkIsOnline(sched, timezone, statusOverride) {
        if (isEditorActive() || statusOverride === 'online') {
            return true;
        }
        if (statusOverride === 'offline') {
            return false;
        }
        var localTime = getOffsetTime(timezone);
        var now = localTime.getHours() * 60 + localTime.getMinutes();
        var today = dayWindow(sched && sched[DAY_KEYS[localTime.getDay()]]);
        if (today && now >= today.open && (today.open > today.close || now < today.close)) {
            return true;
        }
        // The tail of a window that started yesterday.
        var yesterday = dayWindow(sched && sched[DAY_KEYS[(localTime.getDay() + 6) % 7]]);
        return !!(yesterday && yesterday.open > yesterday.close && now < yesterday.close);
    }

    function dayName(date) {
        try {
            return new Intl.DateTimeFormat(document.documentElement.lang || undefined, { weekday: 'short' }).format(date);
        } catch (e) {
            var fallback = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][date.getDay()];
            return t('day' + fallback, fallback);
        }
    }

    function nextOpenHint(sched, timezone) {
        var localTime = getOffsetTime(timezone);
        var now = localTime.getHours() * 60 + localTime.getMinutes();
        // Up to 7 days ahead, so "same weekday next week" is found too.
        for (var i = 0; i <= 7; i++) {
            var date = new Date(localTime.getTime());
            date.setDate(date.getDate() + i);
            var day = sched && sched[DAY_KEYS[date.getDay()]];
            var range = dayWindow(day);
            if (!range || (i === 0 && now >= range.open)) {
                continue;
            }
            var open = day.open || '09:00';
            return i === 0
                ? sprintf(t('opensToday', 'Opens today at %s'), open)
                : sprintf(t('opensOn', 'Opens %1$s at %2$s'), dayName(date), open);
        }
        return t('currentlyOffline', 'Currently offline');
    }

    /* ── Messages and links ─────────────────────────────────── */

    function buildWhatsAppUrl(num, text, country) {
        var digits = normalizePhone(num, country);
        if (!digits) {
            return '';
        }
        return 'https://wa.me/' + digits + (text ? '?text=' + encodeURIComponent(text) : '');
    }

    function getMessageVars(cfg) {
        var ctx = (cfg && cfg.pageContext) ? cfg.pageContext : {};
        var now = new Date();
        var pageTitle = document.title || ctx.pageTitle || '';
        // Prefer product name on Woo product pages when available
        if (ctx.productName) {
            pageTitle = ctx.productName;
        }
        var url = ctx.productUrl || window.location.href || ctx.url || '';
        var siteTitle = ctx.siteTitle || '';
        return {
            pageTitle: pageTitle,
            title: pageTitle,
            url: url,
            currentURL: url,
            currentUrl: url,
            siteTitle: siteTitle,
            siteName: siteTitle,
            date: now.toLocaleDateString(),
            time: now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
            productName: ctx.productName || '',
            price: ctx.price || '',
            sku: ctx.sku || '',
            productUrl: ctx.productUrl || '',
            productId: ctx.productId || ''
        };
    }

    function resolveMessageTemplate(template, cfg) {
        if (!template) {
            return '';
        }
        var vars = getMessageVars(cfg);
        return String(template).replace(/\{([a-zA-Z0-9_]+)\}/g, function (match, key) {
            return Object.prototype.hasOwnProperty.call(vars, key) ? String(vars[key]) : match;
        });
    }

    /* ── Click tracking ─────────────────────────────────────── */

    var CLICK_QUEUE_KEY = 'rawnaq_dock_pending_clicks';
    var CLICK_QUEUE_MAX = 50;

    function readClickQueue() {
        try {
            var parsed = JSON.parse(safeLocal.get(CLICK_QUEUE_KEY) || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function writeClickQueue(queue) {
        safeLocal.set(CLICK_QUEUE_KEY, JSON.stringify(queue.slice(-CLICK_QUEUE_MAX)));
    }

    function queueClick(type) {
        var queue = readClickQueue();
        queue.push(type);
        writeClickQueue(queue);
    }

    // Sends one click type immediately; returns true only if the browser
    // accepted the request for delivery (not a guarantee it reached the server).
    function sendClickBeacon(type) {
        if (!window.rawnaqDock || !window.rawnaqDock.ajaxUrl) {
            return false;
        }
        try {
            var body = new FormData();
            body.append('action', 'rawnaq_dock_click');
            body.append('type', type);
            if (navigator.sendBeacon) {
                return navigator.sendBeacon(window.rawnaqDock.ajaxUrl, body);
            }
            fetch(window.rawnaqDock.ajaxUrl, {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                keepalive: true
            }).catch(function () {
                queueClick(type);
            });
            return true;
        } catch (err) {
            return false;
        }
    }

    function flushClickQueue() {
        if (navigator.onLine === false) {
            return;
        }
        var queue = readClickQueue();
        if (!queue.length) {
            return;
        }
        writeClickQueue([]);
        queue.forEach(function (type) {
            if (!sendClickBeacon(type)) {
                queueClick(type);
            }
        });
    }

    function trackClick(type, cfgOrEnabled) {
        var enabled = true;
        if (typeof cfgOrEnabled === 'boolean') {
            enabled = cfgOrEnabled;
        } else if (cfgOrEnabled && cfgOrEnabled.trackClicks === false) {
            enabled = false;
        }
        if (!enabled || !type) {
            return;
        }
        if (navigator.onLine === false || !sendClickBeacon(type)) {
            queueClick(type);
        }
    }

    /* ── Desktop chat chooser (one per page) ────────────────── */

    function createChooser() {
        var modal = document.createElement('div');
        modal.className = 'rawnaq-wa-qr-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', 'rawnaq-wa-chooser-title');
        modal.innerHTML =
            '<div class="rawnaq-wa-qr-content">' +
            '<button type="button" class="rawnaq-wa-qr-close" aria-label="' + escapeHtml(t('close', 'Close')) + '">×</button>' +
            '<h5 id="rawnaq-wa-chooser-title"></h5>' +
            '<p class="rawnaq-wa-chooser-lead"></p>' +
            '<a class="rawnaq-wa-qr-open" href="#" target="_blank" rel="noopener"></a>' +
            '<div class="rawnaq-wa-chooser-divider"><span>' + escapeHtml(t('chooserOr', 'or')) + '</span></div>' +
            '<div class="rawnaq-wa-qr-section">' +
            '<p class="rawnaq-wa-qr-hint">' + escapeHtml(t('chooserScanHint', 'Scan with your phone camera')) + '</p>' +
            '<div class="rawnaq-wa-qr-code"></div>' +
            '</div>' +
            '</div>';
        document.body.appendChild(modal);
        bindFocusTrap(modal);

        modal._close = function () {
            modal.classList.remove('is-show');
            if (modal._returnFocus && document.contains(modal._returnFocus)) {
                modal._returnFocus.focus();
            }
            modal._returnFocus = null;
        };
        modal.querySelector('.rawnaq-wa-qr-close').addEventListener('click', modal._close);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                modal._close();
            }
        });
        return modal;
    }

    function showChatChooser(link, mode, cfg, returnFocus) {
        var modal = document.querySelector('.rawnaq-wa-qr-modal') || createChooser();
        var codeContainer = modal.querySelector('.rawnaq-wa-qr-code');
        var openLink = modal.querySelector('.rawnaq-wa-qr-open');
        var title = modal.querySelector('#rawnaq-wa-chooser-title');
        var lead = modal.querySelector('.rawnaq-wa-chooser-lead');
        var qrFirst = mode === 'qr';

        openLink.href = link;
        openLink.onclick = function () {
            trackClick('web', cfg);
            modal._close();
        };

        // Track that the chooser was shown (desktop QR/Web options)
        trackClick('chooser', cfg);

        title.textContent = qrFirst ? t('chooserTitleQr', 'Scan to chat on WhatsApp') : t('chooserTitle', 'Start WhatsApp chat');
        lead.textContent = qrFirst
            ? t('chooserLeadQr', 'Use your phone camera, or open WhatsApp on this device below.')
            : t('chooserLeadWeb', 'Continue here, or scan the code with your phone.');
        openLink.classList.toggle('is-primary', !qrFirst);
        openLink.classList.toggle('is-secondary', qrFirst);
        openLink.innerHTML = qrFirst
            ? escapeHtml(t('chooserOpenDevice', 'Open WhatsApp on this device'))
            : '<span class="rawnaq-wa-qr-open-icon" aria-hidden="true"></span>' + escapeHtml(t('chooserContinue', 'Continue on this device'));
        modal.classList.toggle('is-qr-first', qrFirst);
        modal.classList.toggle('is-web-first', !qrFirst);

        codeContainer.innerHTML = '';
        if (typeof window.QRCode !== 'undefined') {
            new window.QRCode(codeContainer, { text: link, width: 160, height: 160 });
        } else {
            codeContainer.innerHTML = '<p class="qr-error">' + escapeHtml(t('qrUnavailable', 'QR unavailable — use the button above.')) + '</p>';
        }

        modal._returnFocus = returnFocus || document.activeElement;
        modal.classList.add('is-show');
        openLink.focus();
    }

    function openChannel(cfg, agent, opts) {
        opts = opts || {};
        var channel = cfg.primaryChannel || 'whatsapp';
        var country = cfg.defaultCountry;

        if (channel === 'call') {
            var tel = telHref(agent && agent.number, country) || telHref(cfg.secCall, country);
            if (tel) {
                window.location.href = tel;
            }
            return;
        }

        if (channel === 'messenger') {
            var user = String(cfg.secMessenger || '').replace(/^@/, '');
            if (user) {
                window.open('https://m.me/' + encodeURIComponent(user), '_blank', 'noopener');
            }
            return;
        }

        var target = agent && normalizePhone(agent.number, country) ? agent : validAgents(cfg)[0];
        if (!target) {
            return;
        }
        var rawMsg = opts.message || target.msg || cfg.defaultMsg || '';
        var waLink = buildWhatsAppUrl(target.number, resolveMessageTemplate(rawMsg, cfg), country);
        if (!waLink) {
            return;
        }

        // Mobile: always open app/link directly. Desktop: choice (default) | web | qr
        var desktop = cfg.desktopAction || (cfg.qrFallback === false ? 'web' : 'choice');
        if (isMobileDevice() || desktop === 'web') {
            trackClick('web', cfg);
            window.open(waLink, '_blank', 'noopener');
            return;
        }
        showChatChooser(waLink, desktop === 'qr' ? 'qr' : 'choice', cfg, opts.returnFocus);
    }

    /* ── WhatsApp contact mode ──────────────────────────────── */

    function bindGreeting(state, cfg) {
        var root = state.dock;
        var signal = state.controller.signal;
        if (!cfg.greetingText || safeSession.get(GREET_KEY)) {
            return;
        }

        function showGreet() {
            if (safeSession.get(GREET_KEY) || root.classList.contains('is-expanded')) {
                return;
            }
            var greet = document.createElement('div');
            greet.className = 'rawnaq-wa-greet';
            greet.innerHTML =
                '<button type="button" class="rawnaq-wa-greet-close" aria-label="' + escapeHtml(t('dismiss', 'Dismiss')) + '">×</button>' +
                '<p>' + escapeHtml(cfg.greetingText) + '</p>';
            root.appendChild(greet);
            safeSession.set(GREET_KEY, '1');
            greet.querySelector('.rawnaq-wa-greet-close').addEventListener('click', function (e) {
                e.stopPropagation();
                var trigger = root.querySelector('.rawnaq-wa-main-trigger');
                if (trigger) {
                    trigger.focus();
                }
                greet.classList.add('is-fadeout');
                state.timers.push(setTimeout(function () { greet.remove(); }, 300));
            }, { signal: signal });
        }

        var triggerScroll = cfg.triggerScroll || 0;
        if (triggerScroll <= 0) {
            state.timers.push(setTimeout(showGreet, (cfg.triggerDelay || 0) * 1000));
            return;
        }
        var onScroll = function () {
            var max = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
            if ((window.pageYOffset / max) * 100 >= triggerScroll) {
                window.removeEventListener('scroll', onScroll);
                showGreet();
            }
        };
        window.addEventListener('scroll', onScroll, { passive: true, signal: signal });
    }

    function buildSecondaryTray(cfg) {
        var links = '';
        var tel = telHref(cfg.secCall, cfg.defaultCountry);
        var email = validEmail(cfg.secEmail);
        if (tel) {
            links += '<a href="' + tel + '" class="rawnaq-sec-btn call" aria-label="' + escapeHtml(t('callUs', 'Call us')) + '">' + ICONS.call + '</a>';
        } else {
            warnInvalidNumber(cfg.secCall);
        }
        if (cfg.secMessenger) {
            links += '<a href="https://m.me/' + encodeURIComponent(String(cfg.secMessenger).replace(/^@/, '')) +
                '" target="_blank" rel="noopener" class="rawnaq-sec-btn msg" aria-label="' + escapeHtml(t('messengerLabel', 'Facebook Messenger')) + '">' + ICONS.messenger + '</a>';
        }
        if (email) {
            links += '<a href="mailto:' + escapeHtml(email) + '" class="rawnaq-sec-btn email" aria-label="' + escapeHtml(t('emailUs', 'Email us')) + '">' + ICONS.email + '</a>';
        }
        if (cfg.secTelegram) {
            links += '<a href="https://t.me/' + encodeURIComponent(String(cfg.secTelegram).replace(/^@/, '')) +
                '" target="_blank" rel="noopener" class="rawnaq-sec-btn tg" aria-label="' + escapeHtml(t('telegramLabel', 'Telegram')) + '">' + ICONS.telegram + '</a>';
        }
        if (!links) {
            return null;
        }
        var tray = document.createElement('div');
        tray.className = 'rawnaq-wa-secondary-tray';
        tray.setAttribute('role', 'group');
        tray.setAttribute('aria-label', t('otherChannels', 'Other contact channels'));
        tray.innerHTML = links;
        return tray;
    }

    // Opens the visitor's own email app. Nothing is sent or stored by the site.
    function buildLeadForm(wrap, cfg, email, signal) {
        var note = cfg.offHoursFormNote || t('leadNote', 'We are offline right now. Leave a message and we will reply by email.');
        wrap.hidden = false;
        wrap.innerHTML =
            '<p class="rawnaq-wa-lead-note">' + escapeHtml(note) + '</p>' +
            '<label><span>' + escapeHtml(t('leadName', 'Name')) + '</span><input type="text" class="rawnaq-wa-lead-name" autocomplete="name" required /></label>' +
            '<label><span>' + escapeHtml(t('leadEmail', 'Email')) + '</span><input type="email" class="rawnaq-wa-lead-email" autocomplete="email" required /></label>' +
            '<label><span>' + escapeHtml(t('leadMessage', 'Message')) + '</span><textarea class="rawnaq-wa-lead-msg" rows="3" required></textarea></label>' +
            '<button type="button" class="rawnaq-wa-lead-submit">' + escapeHtml(t('leadSubmit', 'Send message')) + '</button>' +
            '<p class="rawnaq-wa-lead-status" role="status" hidden></p>';

        wrap.querySelector('.rawnaq-wa-lead-submit').addEventListener('click', function () {
            var name = wrap.querySelector('.rawnaq-wa-lead-name').value.trim();
            var from = wrap.querySelector('.rawnaq-wa-lead-email').value.trim();
            var msg = wrap.querySelector('.rawnaq-wa-lead-msg').value.trim();
            var status = wrap.querySelector('.rawnaq-wa-lead-status');
            status.hidden = false;
            if (!name || !from || !msg) {
                status.textContent = t('leadMissingFields', 'Please fill in all fields.');
                return;
            }
            trackClick('offline', cfg);
            var subject = sprintf(t('leadSubject', 'Website offline lead — %s'), name);
            var body = sprintf(t('leadBodyName', 'Name: %s'), name) + '\n' +
                sprintf(t('leadBodyEmail', 'Email: %s'), from) + '\n\n' + msg;
            status.textContent = t('leadOpeningEmail', 'Opening your email app…');
            // Fields stay filled in case no email app opens.
            window.location.href = 'mailto:' + email + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
        }, { signal: signal });
    }

    function setupWhatsAppDock(state, cfg) {
        var root = state.dock;
        var signal = state.controller.signal;
        var channel = cfg.primaryChannel || 'whatsapp';
        var isOnline = checkIsOnline(cfg.schedule || {}, cfg.timezone, cfg.statusOverride);
        var leadEmail = validEmail(cfg.offHoursEmail) || validEmail(cfg.secEmail);
        var behavior = cfg.offHoursBehavior;
        // Without an email address a lead form would lead nowhere.
        if (behavior === 'lead_form' && !leadEmail) {
            behavior = 'offline_badge';
        }

        if (!isOnline && behavior === 'hide') {
            root.style.display = 'none';
            return;
        }

        root.innerHTML = '';
        root.classList.add('rawnaq-whatsapp-dock');
        root.style.display = '';

        var agents = validAgents(cfg);
        var useLeadForm = !isOnline && behavior === 'lead_form';
        var pickAgent = channel === 'whatsapp' && agents.length > 1;
        var uid = ++sequence;

        var tray = buildSecondaryTray(cfg);

        // Nothing the button could do: show no button rather than a dead one.
        var deadButton = channel === 'whatsapp' && !agents.length && !tray && !useLeadForm &&
            !(!isOnline && behavior === 'redirect' && cfg.offHoursRedirect);
        if (deadButton && !isEditorActive()) {
            root.style.display = 'none';
            return;
        }

        if (tray) {
            root.appendChild(tray);
            tray.addEventListener('click', function (e) {
                if (e.target.closest('.rawnaq-sec-btn')) {
                    trackClick('secondary', cfg);
                }
            }, { signal: signal });
        }

        // Main trigger
        var mainBtn = document.createElement('button');
        var brandColor = '#25d366';
        var mainIcon = ICONS.whatsapp;
        var ariaLabel = t('chatWhatsApp', 'Chat on WhatsApp');
        if (channel === 'call') {
            brandColor = '#3b82f6';
            mainIcon = ICONS.call;
            ariaLabel = t('callUs', 'Call us');
        } else if (channel === 'messenger') {
            brandColor = '#0084ff';
            mainIcon = ICONS.messenger;
            ariaLabel = t('messageMessenger', 'Message on Messenger');
        }

        mainBtn.type = 'button';
        mainBtn.className = 'rawnaq-wa-main-trigger' + (isOnline ? ' is-online' : ' is-offline');
        mainBtn.style.backgroundColor = brandColor;
        mainBtn.setAttribute('aria-label', ariaLabel);
        mainBtn.setAttribute('aria-expanded', 'false');

        var badge = '';
        if (!isOnline && behavior === 'offline_badge') {
            var offline = t('currentlyOffline', 'Currently offline');
            var hint = nextOpenHint(cfg.schedule, cfg.timezone);
            var statusId = 'rawnaq-wa-status-' + uid;
            badge = '<span class="offline-badge" aria-hidden="true">' + escapeHtml(t('offBadge', 'Off')) + '</span>' +
                '<span class="rawnaq-dock-sr-only" id="' + statusId + '">' + escapeHtml(hint === offline ? offline : offline + '. ' + hint) + '</span>';
            mainBtn.setAttribute('aria-describedby', statusId);
        }
        mainBtn.innerHTML =
            '<span class="main-icon">' + mainIcon + '</span>' +
            (prefersReducedMotion() || !isOnline ? '' : '<span class="pulse-ring" aria-hidden="true"></span>') +
            '<span class="online-dot" aria-hidden="true"></span>' +
            badge;
        root.appendChild(mainBtn);

        // Agent drawer / lead form, only when there is something to put in it.
        var drawer = null;
        if (pickAgent || useLeadForm) {
            drawer = document.createElement('div');
            drawer.className = 'rawnaq-wa-drawer';
            drawer.id = 'rawnaq-wa-drawer-' + uid;
            drawer.setAttribute('role', 'dialog');
            drawer.setAttribute('aria-label', t('drawerLabel', 'Choose an agent'));
            drawer.innerHTML =
                '<div class="rawnaq-wa-drawer-header">' +
                '<h4>' + escapeHtml(t('drawerTitle', 'Connect with us')) + '</h4>' +
                '<button type="button" class="rawnaq-wa-drawer-close" aria-label="' + escapeHtml(t('close', 'Close')) + '">×</button>' +
                '</div>' +
                (!isOnline ? '<p class="rawnaq-wa-offline-note">' + escapeHtml(nextOpenHint(cfg.schedule, cfg.timezone)) + '</p>' : '') +
                '<div class="rawnaq-wa-agents-list"></div>' +
                '<div class="rawnaq-wa-lead-form" hidden></div>';
            root.appendChild(drawer);
            mainBtn.setAttribute('aria-haspopup', 'dialog');
            mainBtn.setAttribute('aria-controls', drawer.id);
            bindFocusTrap(drawer, signal);
            drawer.querySelector('.rawnaq-wa-drawer-close').addEventListener('click', function (e) {
                e.stopPropagation();
                closePanels(true);
            }, { signal: signal });
        }

        function isOpen() {
            return !!((drawer && drawer.classList.contains('is-open')) || (tray && tray.classList.contains('is-open')));
        }

        function closePanels(restoreFocus) {
            var focused = document.activeElement;
            var focusInside = (drawer && drawer.contains(focused)) || (tray && tray.contains(focused));
            if (drawer) {
                drawer.classList.remove('is-open');
            }
            if (tray) {
                tray.classList.remove('is-open');
            }
            root.classList.remove('is-expanded');
            mainBtn.setAttribute('aria-expanded', 'false');
            if (restoreFocus && focusInside) {
                mainBtn.focus();
            }
        }

        function openPanels() {
            var greet = root.querySelector('.rawnaq-wa-greet');
            if (greet) {
                greet.remove();
            }
            if (tray) {
                tray.classList.add('is-open');
            }
            root.classList.add('is-expanded');
            mainBtn.setAttribute('aria-expanded', 'true');
            if (drawer) {
                drawer.classList.add('is-open');
                var focusable = getFocusableEls(drawer);
                if (focusable.length) {
                    focusable[0].focus();
                }
            }
        }

        state.closePanels = closePanels;

        if (drawer) {
            var list = drawer.querySelector('.rawnaq-wa-agents-list');
            if (useLeadForm) {
                list.hidden = true;
                buildLeadForm(drawer.querySelector('.rawnaq-wa-lead-form'), cfg, leadEmail, signal);
            } else {
                agents.forEach(function (agent) {
                    var row = document.createElement('button');
                    var avatar = agent.avatar || (window.rawnaqDock && window.rawnaqDock.defaultAvatarUrl) || '';
                    row.type = 'button';
                    row.className = 'rawnaq-wa-agent-row';
                    row.innerHTML =
                        '<img class="agent-avatar" src="' + escapeHtml(avatar) + '" alt="" width="40" height="40" loading="lazy" />' +
                        '<div class="agent-info">' +
                        '<span class="agent-name">' + escapeHtml(agent.name || t('agentFallbackName', 'Agent')) + '</span>' +
                        '<span class="agent-role">' + escapeHtml(agent.role || '') + '</span>' +
                        '</div>' +
                        '<span class="agent-connect-icon" aria-hidden="true">→</span>';
                    row.addEventListener('click', function () {
                        trackClick('agent', cfg);
                        // Close first: focus must not return to a row that is now hidden.
                        closePanels(true);
                        openChannel(cfg, agent, { returnFocus: mainBtn });
                    }, { signal: signal });
                    list.appendChild(row);
                });
            }
        }

        root.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && isOpen()) {
                closePanels(true);
            }
        }, { signal: signal });

        mainBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            trackClick('fab', cfg);
            if (!isOnline && behavior === 'redirect' && cfg.offHoursRedirect) {
                trackClick('offline', cfg);
                window.location.href = cfg.offHoursRedirect;
                return;
            }
            if (useLeadForm) {
                if (isOpen()) {
                    closePanels(true);
                } else {
                    openPanels();
                }
                return;
            }
            if (isOpen()) {
                // Second click on the button while open runs the primary action.
                closePanels(true);
                if (!pickAgent) {
                    openChannel(cfg, agents[0] || null, { returnFocus: mainBtn });
                }
                return;
            }
            if (pickAgent || tray) {
                openPanels();
                return;
            }
            openChannel(cfg, agents[0] || null, { returnFocus: mainBtn });
        }, { signal: signal });

        bindGreeting(state, cfg);
    }

    /* ── Classic dock: magnification ────────────────────────── */

    function clearItemStyles(dock) {
        dock.querySelectorAll('.rawnaq-dock-item').forEach(function (item) {
            item.style.width = '';
            item.style.height = '';
            item.style.transition = '';
            var icon = item.querySelector(ICON_SELECTOR);
            if (icon) {
                icon.style.fontSize = '';
                icon.style.transition = '';
            }
        });
    }

    function sizeItem(item, icon, size, transition) {
        item.style.transition = transition === 'none' ? 'none' : 'width ' + SPRING + ', height ' + SPRING;
        item.style.width = size + 'px';
        item.style.height = size + 'px';
        if (icon) {
            icon.style.transition = transition === 'none' ? 'none' : 'font-size ' + SPRING;
            icon.style.fontSize = (size * 0.5) + 'px';
        }
    }

    // Rest positions, read once per hover instead of on every pointer move.
    function measure(state) {
        var items = Array.prototype.slice.call(state.dock.querySelectorAll('.rawnaq-dock-item:not(span)'));
        var icons = items.map(function (item) { return item.querySelector(ICON_SELECTOR); });
        items.forEach(function (item, i) { sizeItem(item, icons[i], state.baseSize, 'none'); });
        state.box = state.dock.getBoundingClientRect();
        state.points = items.map(function (item, i) {
            var rect = item.getBoundingClientRect();
            return { item: item, icon: icons[i], x: rect.left + rect.width / 2, y: rect.top + rect.height / 2 };
        });
    }

    function stopTracking(state) {
        if (!state.tracking) {
            return;
        }
        state.tracking = false;
        window.removeEventListener('pointermove', state.onMove);
        window.cancelAnimationFrame(state.frame);
        state.frame = 0;
        if (state.points) {
            state.points.forEach(function (p) { sizeItem(p.item, p.icon, state.baseSize); });
            state.points = null;
        } else {
            clearItemStyles(state.dock);
        }
    }

    function renderMagnify(state) {
        state.frame = 0;
        if (!state.tracking) {
            return;
        }
        if (!state.points) {
            measure(state);
        }
        var reach = Math.max(70, state.baseSize * 1.8);
        var box = state.box;
        if (state.x < box.left - reach || state.x > box.right + reach || state.y < box.top - reach || state.y > box.bottom + reach) {
            stopTracking(state);
            return;
        }
        state.points.forEach(function (p) {
            var distance = Math.hypot(state.x - p.x, state.y - p.y);
            if (distance < reach) {
                var factor = 0.5 * (1 + Math.cos(Math.PI * (distance / reach)));
                sizeItem(p.item, p.icon, state.baseSize * (1 + (state.maxScale - 1) * factor), 'none');
            } else {
                sizeItem(p.item, p.icon, state.baseSize);
            }
        });
    }

    function canMagnify(dock) {
        return dock.getAttribute('data-magnify') !== '0' &&
            window.innerWidth >= 768 &&
            !prefersReducedMotion() &&
            !!(finePointerQuery && finePointerQuery.matches);
    }

    function updateMagnifyFlag(state) {
        if (!state.classic) {
            return;
        }
        state.points = null;
        state.magnify = canMagnify(state.dock);
        if (!state.magnify) {
            stopTracking(state);
            clearItemStyles(state.dock);
        }
    }

    function initClassicDock(state) {
        var dock = state.dock;
        var signal = state.controller.signal;
        var trackEnabled = dock.getAttribute('data-track-clicks') !== '0';
        var maxScale = parseFloat(dock.getAttribute('data-max-scale') || '1.6');
        var baseSize = parseInt(dock.getAttribute('data-base-size') || '48', 10);

        state.classic = true;
        state.maxScale = isNaN(maxScale) || maxScale < 1.1 ? 1.6 : maxScale;
        state.baseSize = isNaN(baseSize) || baseSize < 24 ? 48 : baseSize;
        state.magnify = canMagnify(dock);
        state.onMove = function (e) {
            if (e.pointerType !== 'mouse') {
                return;
            }
            state.x = e.clientX;
            state.y = e.clientY;
            if (!state.frame) {
                state.frame = window.requestAnimationFrame(function () { renderMagnify(state); });
            }
        };

        dock.addEventListener('click', function (e) {
            if (e.target.closest('.rawnaq-dock-item:not(span)')) {
                trackClick('classic', trackEnabled);
            }
        }, { signal: signal });

        // pointermove is only listened to while the pointer is at or near the dock.
        dock.addEventListener('pointerenter', function (e) {
            if (!state.magnify || e.pointerType !== 'mouse') {
                return;
            }
            if (!state.tracking) {
                state.tracking = true;
                state.points = null;
                window.addEventListener('pointermove', state.onMove, { passive: true, signal: signal });
            }
            state.onMove(e);
        }, { signal: signal });

        // Leaving the window sends no more moves.
        document.documentElement.addEventListener('pointerleave', function () { stopTracking(state); }, { signal: signal });
        window.addEventListener('scroll', function () { state.points = null; }, { passive: true, capture: true, signal: signal });
    }

    /* ── Hide on scroll ─────────────────────────────────────── */

    function bindAutoHide(state) {
        var dock = state.dock;
        if (dock.getAttribute('data-autohide') !== '1' || isEditorActive()) {
            return;
        }
        dock.classList.add('has-autohide');
        var last = window.pageYOffset;
        var travelled = 0;
        var frame = 0;

        function update() {
            frame = 0;
            var y = window.pageYOffset;
            var delta = y - last;
            last = y;
            var nearEdge = y <= SCROLL_HIDE_DISTANCE ||
                y + window.innerHeight >= document.documentElement.scrollHeight - SCROLL_HIDE_DISTANCE;
            if (nearEdge || delta < 0) {
                travelled = 0;
                dock.classList.remove('is-scroll-hidden');
                return;
            }
            travelled += delta;
            var busy = dock.contains(document.activeElement) ||
                dock.classList.contains('is-expanded') ||
                !!document.querySelector('.rawnaq-wa-qr-modal.is-show');
            if (travelled > SCROLL_HIDE_DISTANCE && !busy) {
                dock.classList.add('is-scroll-hidden');
            }
        }

        window.addEventListener('scroll', function () {
            if (!frame) {
                frame = window.requestAnimationFrame(update);
            }
        }, { passive: true, signal: state.controller.signal });
    }

    /* ── Lifecycle ──────────────────────────────────────────── */

    function initDock(dock) {
        if (!dock || states.has(dock)) {
            return;
        }
        var scope = dock.closest('.elementor-element[data-id]');

        // On frontend (outside page editors), move the floating dock directly to document.body
        // so parent transforms/overflow:hidden can never clip or trap the fixed dock.
        if (!isEditorActive() && dock.parentElement && dock.parentElement !== document.body) {
            try {
                var computed = window.getComputedStyle(dock);
                var names = ['--dock-offset', '--dock-safe-offset'];
                var before = names.map(function (name) {
                    return computed.getPropertyValue(name).trim();
                });
                document.body.appendChild(dock);
                // Pin only what the move lost; pinning the rest would freeze responsive values.
                names.forEach(function (name, i) {
                    if (before[i] && computed.getPropertyValue(name).trim() !== before[i]) {
                        dock.style.setProperty(name, before[i]);
                    }
                });
            } catch (e) {
                // fallback gracefully
            }
        }

        var state = {
            dock: dock,
            controller: new AbortController(),
            timers: [],
            scopeId: scope ? scope.getAttribute('data-id') : ''
        };
        states.set(dock, state);
        docks.add(dock);

        var cfg = parseWaCfg(dock);
        if (cfg && cfg.whatsappMode) {
            state.whatsapp = true;
            setupWhatsAppDock(state, cfg);
        } else {
            initClassicDock(state);
        }
        bindAutoHide(state);
        dock.classList.add('dock-bound');
    }

    function destroyDock(dock) {
        var state = states.get(dock);
        if (!state) {
            return;
        }
        if (state.classic) {
            stopTracking(state);
            clearItemStyles(dock);
        }
        state.controller.abort();
        state.timers.forEach(clearTimeout);
        if (state.whatsapp) {
            dock.innerHTML = '';
            dock.style.display = '';
        }
        dock.classList.remove('dock-bound', 'is-expanded', 'has-autohide', 'is-scroll-hidden', 'rawnaq-whatsapp-dock');
        states.delete(dock);
        docks.delete(dock);
    }

    function destroyDetached() {
        docks.forEach(function (dock) {
            if (!dock.isConnected) {
                destroyDock(dock);
            }
        });
    }

    function initAll() {
        destroyDetached();
        document.querySelectorAll('.rawnaq-dock-container').forEach(initDock);
    }

    function rebootAll() {
        docks.forEach(destroyDock);
        var modal = document.querySelector('.rawnaq-wa-qr-modal.is-show');
        if (modal) {
            modal.classList.remove('is-show');
        }
        initAll();
    }

    function onElementReady($scope) {
        var scope = $scope && $scope[0];
        destroyDetached();
        var dock = scope && scope.querySelector('.rawnaq-dock-container');
        if (!dock) {
            return; // already moved to <body> by boot
        }
        var id = scope.getAttribute('data-id');
        docks.forEach(function (old) {
            if (old !== dock && id && states.get(old).scopeId === id) {
                destroyDock(old);
                if (old.parentElement === document.body) {
                    old.remove();
                }
            }
        });
        initDock(dock);
    }

    function hookElementor() {
        if (elementorHooked || !window.elementorFrontend || !window.elementorFrontend.hooks) {
            return;
        }
        elementorHooked = true;
        window.elementorFrontend.hooks.addAction('frontend/element_ready/rawnaq_floating_dock.default', onElementReady);
    }

    function observeEditor() {
        if (typeof MutationObserver === 'undefined') {
            return;
        }
        var timeout = null;
        new MutationObserver(function () {
            clearTimeout(timeout);
            timeout = setTimeout(initAll, 60);
        }).observe(document.body, { childList: true, subtree: true });
    }

    function boot() {
        if (booted) {
            return;
        }
        booted = true;
        initAll();
        hookElementor();
        observeEditor();
        flushClickQueue();
        window.addEventListener('online', flushClickQueue);

        // Outside click closes open WhatsApp panels.
        document.addEventListener('click', function (e) {
            docks.forEach(function (dock) {
                var state = states.get(dock);
                if (state.closePanels && !dock.contains(e.target)) {
                    state.closePanels(false);
                }
            });
        });
        document.addEventListener('keydown', function (e) {
            var modal = e.key === 'Escape' && document.querySelector('.rawnaq-wa-qr-modal.is-show');
            if (modal && modal._close) {
                modal._close();
            }
        });

        // Only the magnify flag depends on the viewport; docks are never rebuilt.
        var recompute = function () {
            docks.forEach(function (dock) { updateMagnifyFlag(states.get(dock)); });
        };
        window.addEventListener('resize', recompute, { passive: true });
        [reducedMotionQuery, finePointerQuery].forEach(function (query) {
            if (query && query.addEventListener) {
                query.addEventListener('change', recompute);
            } else if (query && query.addListener) {
                query.addListener(recompute);
            }
        });
    }

    window.addEventListener('elementor/frontend/init', hookElementor);
    if (window.jQuery) {
        window.jQuery(window).on('elementor/frontend/init', hookElementor);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    window.rawnaqFloatingDockBoot = rebootAll;

    /**
     * Open WhatsApp dock with an optional one-shot message override.
     * @param {{ message?: string }} opts
     * @returns {boolean}
     */
    window.rawnaqDockOpen = function (opts) {
        opts = opts || {};
        var root = document.querySelector('.rawnaq-dock-container.rawnaq-whatsapp-dock-mode[data-wa-dock]') ||
            document.querySelector('[data-wa-dock]');
        if (!root) {
            return false;
        }
        var cfg = parseWaCfg(root);
        if (!cfg || cfg.whatsappMode === false) {
            return false;
        }
        var agent = validAgents(cfg)[0] || null;
        if (!agent && (cfg.primaryChannel || 'whatsapp') === 'whatsapp') {
            return false;
        }
        openChannel(cfg, agent, { message: opts.message || '' });
        return true;
    };
})();
