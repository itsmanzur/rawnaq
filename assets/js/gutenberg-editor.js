(function(blocks, editor, element, components, data) {
    var el = element.createElement;
    var registerBlockType = blocks.registerBlockType;
    var createBlock = blocks.createBlock;
    var InspectorControls = editor.InspectorControls;
    var InnerBlocks = editor.InnerBlocks;
    var MediaUpload = editor.MediaUpload;
    var MediaUploadCheck = editor.MediaUploadCheck;
    var PanelBody = components.PanelBody;
    var TextControl = components.TextControl;
    var TextareaControl = components.TextareaControl;
    var RangeControl = components.RangeControl;
    var Button = components.Button;
    var SelectControl = components.SelectControl;
    var ToggleControl = components.ToggleControl;
    var ColorPalette = components.ColorPalette;
    var withBlockProps = window.rawnaqBlockLib.withBlockProps;
    var useEffect = element.useEffect;
    var useRef = element.useRef;
    var Fragment = element.Fragment;
    var useSelect = data && data.useSelect;
    var useDispatch = data && data.useDispatch;
    if (!useSelect) {
        useSelect = function(fn) { return fn({ getBlock: function() { return null; } }); };
    }
    if (!useDispatch) {
        useDispatch = function() { return { replaceInnerBlocks: function() {} }; };
    }

    function safeParseJson(raw, fallback) {
        try {
            var parsed = JSON.parse(raw || '[]');
            return Array.isArray(parsed) ? parsed : fallback;
        } catch (e) {
            return fallback;
        }
    }

    function ColorControl(props) {
        var label = props.label;
        var value = props.value;
        var defaultValue = props.defaultValue || '';
        var onChange = props.onChange;
        var help = props.help;

        return el('div', { className: 'components-base-control rawnaq-gutenberg-color-control', style: { marginBottom: '16px' } },
            el('div', { className: 'components-base-control__field', style: { marginBottom: '6px' } },
                el('label', {
                    className: 'components-base-control__label',
                    style: { display: 'block', fontSize: '11px', fontWeight: 600, textTransform: 'uppercase', color: '#1e293b', letterSpacing: '0.02em', marginBottom: '6px' }
                }, label)
            ),
            el(ColorPalette, {
                value: (value !== undefined && value !== null && value !== '') ? value : defaultValue,
                enableAlpha: true,
                clearable: true,
                onChange: function(newVal) {
                    onChange(newVal !== undefined && newVal !== null ? newVal : '');
                }
            }),
            help ? el('p', { className: 'components-base-control__help', style: { fontSize: '12px', color: '#64748b', margin: '4px 0 0' } }, help) : null
        );
    }

    // ─────────────────────────────────────────────────────────
    // 4. FLOATING DOCK BLOCK
    // ─────────────────────────────────────────────────────────
    var defaultWaSchedule = '{"mon":{"enabled":true,"open":"09:00","close":"18:00"},"tue":{"enabled":true,"open":"09:00","close":"18:00"},"wed":{"enabled":true,"open":"09:00","close":"18:00"},"thu":{"enabled":true,"open":"09:00","close":"18:00"},"fri":{"enabled":true,"open":"09:00","close":"18:00"},"sat":{"enabled":false,"open":"09:00","close":"18:00"},"sun":{"enabled":false,"open":"09:00","close":"18:00"}}';

    registerBlockType('rawnaq/floating-dock', {
        edit: withBlockProps(function(props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var items = safeParseJson(attributes.itemsJson, []);
            var agents = safeParseJson(attributes.agentsJson, []);
            var magnify = attributes.magnify !== false;
            var isWaMode = !!attributes.whatsappMode;
            var schedule;
            try {
                schedule = JSON.parse(attributes.scheduleJson || defaultWaSchedule);
            } catch (e) {
                schedule = JSON.parse(defaultWaSchedule);
            }

            function updateItems(newItems) {
                setAttributes({ itemsJson: JSON.stringify(newItems) });
            }

            function patchItem(idx, patch) {
                var updated = items.slice();
                updated[idx] = Object.assign({}, updated[idx], patch);
                updateItems(updated);
            }

            function updateAgents(next) {
                setAttributes({ agentsJson: JSON.stringify(next) });
            }

            function patchAgent(idx, patch) {
                var updated = agents.slice();
                updated[idx] = Object.assign({}, updated[idx], patch);
                updateAgents(updated);
            }

            function patchSchedule(day, patch) {
                var next = Object.assign({}, schedule);
                next[day] = Object.assign({}, next[day] || { enabled: true, open: '09:00', close: '18:00' }, patch);
                setAttributes({ scheduleJson: JSON.stringify(next) });
            }

            var wrapStyle = {
                '--dock-offset': (attributes.offset || 20) + 'px',
                '--dock-safe-offset': (attributes.safeOffset || 0) + 'px',
                '--dock-bg': attributes.dockBg || 'rgba(255,255,255,0.55)',
                '--dock-border': attributes.dockBorder || 'rgba(255,255,255,0.5)',
                '--dock-blur': (attributes.dockBlur || 16) + 'px',
                '--dock-radius': (attributes.dockRadius || 24) + 'px',
                '--dock-gap': (attributes.dockGap || 12) + 'px',
                '--dock-pad': (attributes.dockPad || 10) + 'px',
                '--dock-item-bg': attributes.itemBg || '#ffffff',
                '--dock-icon': attributes.iconColor || '#444444',
                '--dock-item-size': (attributes.itemSize || 48) + 'px',
                '--dock-item-radius': (attributes.itemRadius || 12) + 'px',
                '--dock-badge-bg': attributes.badgeBg || '#ef4444',
                '--dock-badge-color': attributes.badgeColor || '#ffffff',
                position: 'relative',
                left: 'auto',
                right: 'auto',
                bottom: 'auto',
                transform: 'none',
                margin: '0 auto'
            };

            var needsCountry = isWaMode && (attributes.primaryChannel || 'whatsapp') === 'whatsapp' &&
                !attributes.defaultCountry && agents.some(function(a) {
                    var digits = String((a && a.number) || '').replace(/\D+/g, '');
                    return digits.charAt(0) === '0' && digits.charAt(1) !== '0';
                });

            var activePos = isWaMode ? (attributes.positionWa || 'right') : (attributes.position || 'bottom');
            var className = 'rawnaq-dock-container pos-' + activePos +
                (isWaMode ? ' rawnaq-whatsapp-dock-mode' : '') +
                (attributes.hideMobile ? ' hide-mobile' : '') +
                (attributes.hideDesktop ? ' hide-desktop' : '') +
                (attributes.mobileLabels ? ' mobile-labels' : '');

            var itemFields = items.map(function(item, idx) {
                return el('div', { style: { background: '#f1f1f1', padding: '10px', marginBottom: '10px', borderRadius: '6px' }, key: idx },
                    el('p', { style: { margin: '0 0 8px', fontWeight: 700 } }, 'Item ' + (idx + 1)),
                    el(TextControl, {
                        label: 'Label / Tooltip', value: item.label || '',
                        onChange: function(val) { patchItem(idx, { label: val }); }
                    }),
                    el(TextControl, {
                        label: 'Dashicon Class', value: item.icon || '',
                        help: 'e.g. dashicons-admin-home',
                        onChange: function(val) { patchItem(idx, { icon: val }); }
                    }),
                    el(TextControl, {
                        label: 'Link URL', value: item.link || '',
                        onChange: function(val) { patchItem(idx, { link: val }); }
                    }),
                    el(SelectControl, {
                        label: 'Link Target', value: item.target || '_self',
                        options: [
                            { label: 'Same Tab', value: '_self' },
                            { label: 'New Tab', value: '_blank' }
                        ],
                        onChange: function(val) { patchItem(idx, { target: val }); }
                    }),
                    el(TextControl, {
                        label: 'Badge', value: item.badge || '',
                        placeholder: '3',
                        onChange: function(val) { patchItem(idx, { badge: val }); }
                    }),
                    el(ColorControl, {
                        label: 'Hover Color',
                        value: item.color,
                        defaultValue: '#6366f1',
                        onChange: function(val) { patchItem(idx, { color: val }); }
                    }),
                    el(Button, {
                        isDestructive: true, isSmall: true,
                        onClick: function() { updateItems(items.filter(function(_, i) { return i !== idx; })); }
                    }, 'Remove')
                );
            });

            var agentFields = agents.map(function(agent, idx) {
                return el('div', { style: { background: '#ecfdf5', padding: '10px', marginBottom: '10px', borderRadius: '6px' }, key: 'ag-' + idx },
                    el('p', { style: { margin: '0 0 8px', fontWeight: 700 } }, 'Agent ' + (idx + 1)),
                    el(TextControl, { label: 'Name', value: agent.name || '', onChange: function(val) { patchAgent(idx, { name: val }); } }),
                    el(TextControl, { label: 'Role', value: agent.role || '', onChange: function(val) { patchAgent(idx, { role: val }); } }),
                    el(TextControl, {
                        label: 'WhatsApp Number', value: agent.number || '',
                        help: 'Country code, no + or spaces; or enter local format and set the default country code.',
                        onChange: function(val) { patchAgent(idx, { number: val }); }
                    }),
                    el(TextControl, { label: 'Avatar URL', value: agent.avatar || '', onChange: function(val) { patchAgent(idx, { avatar: val }); } }),
                    el(TextareaControl, {
                        label: 'Prefilled Message',
                        value: agent.msg || '',
                        help: 'Tokens: {pageTitle} {url} {siteTitle} {date} {time} · Woo: {productName} {price} {sku} {productUrl}',
                        onChange: function(val) { patchAgent(idx, { msg: val }); }
                    }),
                    el(Button, {
                        isDestructive: true, isSmall: true,
                        onClick: function() { updateAgents(agents.filter(function(_, i) { return i !== idx; })); }
                    }, 'Remove')
                );
            });

            var dayKeys = [
                { key: 'mon', label: 'Mon' }, { key: 'tue', label: 'Tue' }, { key: 'wed', label: 'Wed' },
                { key: 'thu', label: 'Thu' }, { key: 'fri', label: 'Fri' }, { key: 'sat', label: 'Sat' },
                { key: 'sun', label: 'Sun' }
            ];
            var scheduleFields = dayKeys.map(function(d) {
                var day = schedule[d.key] || { enabled: true, open: '09:00', close: '18:00' };
                return el('div', { key: d.key, style: { marginBottom: '8px', paddingBottom: '8px', borderBottom: '1px solid #e5e7eb' } },
                    el(ToggleControl, {
                        label: d.label + ' open',
                        checked: !!day.enabled,
                        onChange: function(val) { patchSchedule(d.key, { enabled: !!val }); }
                    }),
                    day.enabled ? el(TextControl, {
                        label: 'Hours (open–close)',
                        value: (day.open || '09:00') + '–' + (day.close || '18:00'),
                        help: 'Format: 09:00–18:00',
                        onChange: function(val) {
                            var parts = String(val || '').split(/[–\-]/);
                            patchSchedule(d.key, {
                                open: (parts[0] || '09:00').trim(),
                                close: (parts[1] || '18:00').trim()
                            });
                        }
                    }) : null
                );
            });

            var previewItems;
            if (isWaMode) {
                var waIconClass = 'dashicons-whatsapp';
                if (attributes.primaryChannel === 'call') {
                    waIconClass = 'dashicons-phone';
                } else if (attributes.primaryChannel === 'messenger') {
                    waIconClass = 'dashicons-admin-comments';
                }
                var waBrandColor = '#25d366';
                if (attributes.primaryChannel === 'call') {
                    waBrandColor = '#3b82f6';
                } else if (attributes.primaryChannel === 'messenger') {
                    waBrandColor = '#0084ff';
                }

                previewItems = [
                    el('button', {
                        type: 'button',
                        className: 'rawnaq-wa-main-trigger is-online',
                        key: 'wa-primary',
                        style: { backgroundColor: waBrandColor },
                        'aria-label': attributes.greetingText || 'Contact Us'
                    },
                        // Dashicons has no WhatsApp glyph, so that one is drawn as SVG.
                        waIconClass === 'dashicons-whatsapp'
                            ? el('svg', { viewBox: '0 0 24 24', width: 26, height: 26, fill: 'currentColor', 'aria-hidden': true },
                                el('path', { d: 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z' }))
                            : el('span', { className: 'dashicons ' + waIconClass, 'aria-hidden': true }),
                        el('span', { className: 'online-dot', 'aria-hidden': true })
                    )
                ];
            } else {
                previewItems = items.map(function(item, idx) {
                    return el('a', {
                        className: 'rawnaq-dock-item',
                        key: idx,
                        href: '#',
                        onClick: function(e) { e.preventDefault(); },
                        style: { '--hover-color': item.color || '#6366f1' },
                        'aria-label': item.label || ''
                    },
                        el('span', { className: 'rawnaq-dock-icon' },
                            el('span', { className: 'dashicons ' + (item.icon || 'dashicons-admin-generic'), 'aria-hidden': true })
                        ),
                        item.badge ? el('span', { className: 'rawnaq-dock-badge' }, item.badge) : null,
                        item.label ? el('span', { className: 'rawnaq-dock-tooltip' }, item.label) : null,
                        item.label ? el('span', { className: 'rawnaq-dock-mobile-label' }, item.label) : null
                    );
                });
            }

            return el(Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, { title: 'WhatsApp Contact Mode', initialOpen: true },
                        el(ToggleControl, {
                            label: 'Enable WhatsApp Mode',
                            checked: isWaMode,
                            onChange: function(val) { setAttributes({ whatsappMode: !!val }); }
                        }),
                        isWaMode ? el(SelectControl, {
                            label: 'Position',
                            value: attributes.positionWa || 'right',
                            options: [
                                { label: 'Bottom Right', value: 'right' },
                                { label: 'Bottom Left', value: 'left' }
                            ],
                            onChange: function(val) { setAttributes({ positionWa: val }); }
                        }) : null,
                        isWaMode ? el(SelectControl, {
                            label: 'Primary Channel',
                            value: attributes.primaryChannel || 'whatsapp',
                            options: [
                                { label: 'WhatsApp Chat', value: 'whatsapp' },
                                { label: 'Phone Call', value: 'call' },
                                { label: 'FB Messenger', value: 'messenger' }
                            ],
                            onChange: function(val) { setAttributes({ primaryChannel: val }); }
                        }) : null,
                        isWaMode ? el(TextControl, {
                            label: 'Greeting Bubble',
                            value: attributes.greetingText || '',
                            onChange: function(val) { setAttributes({ greetingText: val }); }
                        }) : null,
                        isWaMode ? el(SelectControl, {
                            label: 'Desktop Chat Action',
                            value: attributes.desktopAction || 'choice',
                            options: [
                                { label: 'Show options (Web + QR)', value: 'choice' },
                                { label: 'Open WhatsApp Web directly', value: 'web' },
                                { label: 'QR first (Web still available)', value: 'qr' }
                            ],
                            help: 'Phones always open the app. Desktop can offer both.',
                            onChange: function(val) { setAttributes({ desktopAction: val, qrFallback: val !== 'web' }); }
                        }) : null,
                        isWaMode ? el(RangeControl, {
                            label: 'Trigger Delay (sec)',
                            value: attributes.triggerDelay || 0,
                            onChange: function(val) { setAttributes({ triggerDelay: val || 0 }); },
                            min: 0, max: 60
                        }) : null,
                        isWaMode ? el(RangeControl, {
                            label: 'Trigger Scroll (%)',
                            value: attributes.triggerScroll || 0,
                            onChange: function(val) { setAttributes({ triggerScroll: val || 0 }); },
                            min: 0, max: 100
                        }) : null
                    ),
                    isWaMode ? el(PanelBody, { title: 'WhatsApp Agents', initialOpen: true },
                        agentFields,
                        el(Button, {
                            isSecondary: true,
                            onClick: function() {
                                updateAgents(agents.concat({
                                    name: 'Agent',
                                    role: 'Support',
                                    number: '8801700000000',
                                    avatar: '',
                                    msg: 'আসসালামু আলাইকুম, আমি {pageTitle} পেজ থেকে লিখছি ({url})।'
                                }));
                            }
                        }, '+ Add Agent'),
                        el(TextControl, {
                            label: 'Default Country Code',
                            value: attributes.defaultCountry || '',
                            help: 'Digits only, e.g. 880. Added to numbers typed in local format.',
                            onChange: function(val) { setAttributes({ defaultCountry: String(val || '').replace(/\D+/g, '') }); }
                        }),
                        el(TextareaControl, {
                            label: 'Default Prefilled Message',
                            value: attributes.defaultMsg || '',
                            help: 'Used when an agent has no message. Same tokens as above.',
                            onChange: function(val) { setAttributes({ defaultMsg: val }); }
                        })
                    ) : null,
                    isWaMode ? el(PanelBody, { title: 'Secondary Channels', initialOpen: false },
                        el(TextControl, { label: 'Call Number', value: attributes.secCall || '', onChange: function(val) { setAttributes({ secCall: val }); } }),
                        el(TextControl, { label: 'Messenger Username', value: attributes.secMessenger || '', onChange: function(val) { setAttributes({ secMessenger: val }); } }),
                        el(TextControl, { label: 'Email', value: attributes.secEmail || '', onChange: function(val) { setAttributes({ secEmail: val }); } }),
                        el(TextControl, { label: 'Telegram Username', value: attributes.secTelegram || '', onChange: function(val) { setAttributes({ secTelegram: val }); } })
                    ) : null,
                    isWaMode ? el(PanelBody, { title: 'Business Hours', initialOpen: false },
                        el(SelectControl, {
                            label: 'Business Timezone',
                            value: attributes.timezone || '',
                            help: 'DST-aware IANA zones. Legacy UTC offsets still work.',
                            options: [
                                { label: 'Site timezone', value: '' },
                                { label: 'UTC (GMT)', value: 'UTC' },
                                { label: 'New York (Eastern)', value: 'America/New_York' },
                                { label: 'Chicago (Central)', value: 'America/Chicago' },
                                { label: 'Los Angeles (Pacific)', value: 'America/Los_Angeles' },
                                { label: 'São Paulo', value: 'America/Sao_Paulo' },
                                { label: 'London', value: 'Europe/London' },
                                { label: 'Paris / Berlin', value: 'Europe/Paris' },
                                { label: 'Istanbul', value: 'Europe/Istanbul' },
                                { label: 'Cairo', value: 'Africa/Cairo' },
                                { label: 'Dubai', value: 'Asia/Dubai' },
                                { label: 'Riyadh', value: 'Asia/Riyadh' },
                                { label: 'Karachi', value: 'Asia/Karachi' },
                                { label: 'India (Kolkata)', value: 'Asia/Kolkata' },
                                { label: 'Bangladesh (Dhaka)', value: 'Asia/Dhaka' },
                                { label: 'Jakarta', value: 'Asia/Jakarta' },
                                { label: 'Singapore', value: 'Asia/Singapore' },
                                { label: 'China (Shanghai)', value: 'Asia/Shanghai' },
                                { label: 'Tokyo', value: 'Asia/Tokyo' },
                                { label: 'Sydney', value: 'Australia/Sydney' }
                            ],
                            onChange: function(val) { setAttributes({ timezone: val }); }
                        }),
                        scheduleFields,
                        el(SelectControl, {
                            label: 'Off-hours Behavior',
                            value: attributes.offHoursBehavior || 'offline_badge',
                            options: [
                                { label: 'Offline badge', value: 'offline_badge' },
                                { label: 'Hide dock', value: 'hide' },
                                { label: 'Offline lead / email form', value: 'lead_form' },
                                { label: 'Redirect URL', value: 'redirect' }
                            ],
                            onChange: function(val) { setAttributes({ offHoursBehavior: val }); }
                        }),
                        attributes.offHoursBehavior === 'redirect' ? el(TextControl, {
                            label: 'Redirect URL',
                            value: attributes.offHoursRedirect || '',
                            onChange: function(val) { setAttributes({ offHoursRedirect: val }); }
                        }) : null,
                        attributes.offHoursBehavior === 'lead_form' ? el(TextControl, {
                            label: 'Offline Lead Email',
                            value: attributes.offHoursEmail || '',
                            help: 'Falls back to Secondary Email if empty.',
                            onChange: function(val) { setAttributes({ offHoursEmail: val }); }
                        }) : null,
                        attributes.offHoursBehavior === 'lead_form' ? el(TextareaControl, {
                            label: 'Offline Form Note',
                            value: attributes.offHoursFormNote || 'We are offline right now. Leave a message and we will reply by email.',
                            onChange: function(val) { setAttributes({ offHoursFormNote: val }); }
                        }) : null
                    ) : null,
                    el(PanelBody, { title: 'Layout', initialOpen: !isWaMode },
                        !isWaMode ? el(SelectControl, {
                            label: 'Position', value: attributes.position || 'bottom',
                            options: [
                                { label: 'Bottom Center', value: 'bottom' },
                                { label: 'Sidebar Left', value: 'left' },
                                { label: 'Sidebar Right', value: 'right' }
                            ],
                            onChange: function(val) { setAttributes({ position: val }); }
                        }) : null,
                        el(RangeControl, {
                            label: 'Edge Offset (px)',
                            value: attributes.offset || 20,
                            onChange: function(val) { setAttributes({ offset: val }); },
                            min: 0, max: 80
                        }),
                        el(RangeControl, {
                            label: 'Extra Bottom Offset (cookie/banners)',
                            value: attributes.safeOffset || 0,
                            onChange: function(val) { setAttributes({ safeOffset: val || 0 }); },
                            min: 0, max: 160
                        }),
                        el(ToggleControl, {
                            label: 'Hide on Mobile',
                            checked: !!attributes.hideMobile,
                            onChange: function(val) { setAttributes({ hideMobile: !!val }); }
                        }),
                        el(ToggleControl, {
                            label: 'Hide on Desktop',
                            checked: !!attributes.hideDesktop,
                            onChange: function(val) { setAttributes({ hideDesktop: !!val }); }
                        }),
                        el(ToggleControl, {
                            label: 'Hide on scroll down',
                            checked: !!attributes.autohide,
                            onChange: function(val) { setAttributes({ autohide: !!val }); }
                        }),
                        !attributes.hideMobile && !isWaMode ? el(ToggleControl, {
                            label: 'Show Labels on Mobile',
                            checked: !!attributes.mobileLabels,
                            onChange: function(val) { setAttributes({ mobileLabels: !!val }); }
                        }) : null
                    ),
                    el(PanelBody, { title: 'Page Visibility', initialOpen: false },
                        el(SelectControl, {
                            label: 'Show Dock On',
                            value: attributes.visMode || 'all',
                            options: [
                                { label: 'Entire site', value: 'all' },
                                { label: 'Only selected pages', value: 'include' },
                                { label: 'Everywhere except selected', value: 'exclude' }
                            ],
                            onChange: function(val) { setAttributes({ visMode: val }); }
                        }),
                        (attributes.visMode || 'all') !== 'all' ? el(TextControl, {
                            label: 'Page / Post IDs',
                            value: attributes.visIds || '',
                            help: 'Comma-separated IDs, e.g. 12, 45, 88',
                            onChange: function(val) { setAttributes({ visIds: val }); }
                        }) : null,
                        (attributes.visMode || 'all') !== 'all' ? el(ToggleControl, {
                            label: 'Also match Front Page',
                            checked: !!attributes.visIncludeFront,
                            onChange: function(val) { setAttributes({ visIncludeFront: !!val }); }
                        }) : null,
                        (attributes.visMode || 'all') !== 'all' ? el(ToggleControl, {
                            label: 'Also match WooCommerce Products',
                            checked: !!attributes.visIncludeProducts,
                            onChange: function(val) { setAttributes({ visIncludeProducts: !!val }); }
                        }) : null,
                        el(ToggleControl, {
                            label: 'Track Clicks (site-wide)',
                            checked: attributes.trackClicks !== false,
                            help: 'Totals show under Rawnaq → Dock Stats',
                            onChange: function(val) { setAttributes({ trackClicks: !!val }); }
                        })
                    ),
                    !isWaMode ? el(PanelBody, { title: 'Style & Colors', initialOpen: true },
                        el(ColorControl, {
                            label: 'Dock Background',
                            value: attributes.dockBg,
                            defaultValue: 'rgba(255,255,255,0.55)',
                            onChange: function(val) { setAttributes({ dockBg: val }); }
                        }),
                        el(ColorControl, {
                            label: 'Dock Border',
                            value: attributes.dockBorder,
                            defaultValue: 'rgba(255,255,255,0.5)',
                            onChange: function(val) { setAttributes({ dockBorder: val }); }
                        }),
                        el(RangeControl, { label: 'Glass Blur (px)', value: attributes.dockBlur || 16, onChange: function(val) { setAttributes({ dockBlur: val }); }, min: 0, max: 40 }),
                        el(RangeControl, { label: 'Dock Radius', value: attributes.dockRadius || 24, onChange: function(val) { setAttributes({ dockRadius: val }); }, min: 0, max: 40 }),
                        el(RangeControl, { label: 'Item Gap', value: attributes.dockGap || 12, onChange: function(val) { setAttributes({ dockGap: val }); }, min: 0, max: 32 }),
                        el(RangeControl, { label: 'Dock Padding', value: attributes.dockPad || 10, onChange: function(val) { setAttributes({ dockPad: val }); }, min: 4, max: 28 }),
                        el(ColorControl, {
                            label: 'Item Background',
                            value: attributes.itemBg,
                            defaultValue: '#ffffff',
                            onChange: function(val) { setAttributes({ itemBg: val }); }
                        }),
                        el(ColorControl, {
                            label: 'Icon Color',
                            value: attributes.iconColor,
                            defaultValue: '#444444',
                            onChange: function(val) { setAttributes({ iconColor: val }); }
                        }),
                        el(RangeControl, { label: 'Item Size', value: attributes.itemSize || 48, onChange: function(val) { setAttributes({ itemSize: val }); }, min: 32, max: 72 }),
                        el(RangeControl, { label: 'Item Radius', value: attributes.itemRadius || 12, onChange: function(val) { setAttributes({ itemRadius: val }); }, min: 0, max: 24 }),
                        el(ColorControl, {
                            label: 'Badge Background',
                            value: attributes.badgeBg,
                            defaultValue: '#ef4444',
                            onChange: function(val) { setAttributes({ badgeBg: val }); }
                        }),
                        el(ColorControl, {
                            label: 'Badge Text',
                            value: attributes.badgeColor,
                            defaultValue: '#ffffff',
                            onChange: function(val) { setAttributes({ badgeColor: val }); }
                        })
                    ) : null,
                    !isWaMode ? el(PanelBody, { title: 'Magnify Effect', initialOpen: false },
                        el(ToggleControl, {
                            label: 'Enable Magnify',
                            checked: magnify,
                            onChange: function(val) { setAttributes({ magnify: !!val }); }
                        }),
                        magnify ? el(RangeControl, {
                            label: 'Max Scale',
                            value: Math.round((attributes.maxScale || 1.6) * 100),
                            onChange: function(val) { setAttributes({ maxScale: (val || 160) / 100 }); },
                            min: 110, max: 200
                        }) : null
                    ) : null,
                    !isWaMode ? el(PanelBody, { title: 'Dock Items', initialOpen: false },
                        itemFields,
                        el(Button, {
                            isSecondary: true,
                            onClick: function() {
                                updateItems(items.concat({
                                    label: 'Action',
                                    icon: 'dashicons-admin-generic',
                                    link: '#',
                                    target: '_self',
                                    badge: '',
                                    color: '#6366f1'
                                }));
                            }
                        }, '+ Add Item')
                    ) : null
                ),
                el('div', { style: { padding: '24px', background: '#e8ecf1', borderRadius: '12px' } },
                    needsCountry ? el('div', { className: 'rawnaq-dock-editor-warning', role: 'note' },
                        'A WhatsApp number starts with 0, so that agent is hidden. Add a default country code (for example 880).'
                    ) : null,
                    el('nav', {
                        className: className,
                        style: wrapStyle,
                        'aria-label': 'Floating dock',
                        'data-magnify': magnify ? '1' : '0',
                        'data-max-scale': String(attributes.maxScale || 1.6),
                        'data-base-size': String(attributes.itemSize || 48)
                    }, previewItems)
                )
            );
        }),
        save: function() { return null; }
    });

    // ─────────────────────────────────────────────────────────
    // 6. SCROLL PROGRESS + TOC BLOCK
    // ─────────────────────────────────────────────────────────
    registerBlockType('rawnaq/scroll-progress-toc', {
        edit: withBlockProps(function(props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var manual = safeParseJson(attributes.manualJson, []);

            function updateManual(next) {
                setAttributes({ manualJson: JSON.stringify(next) });
            }

            var manualFields = manual.map(function(item, idx) {
                return el('div', { key: idx, style: { background: '#f3f4f6', padding: '8px', marginBottom: '8px', borderRadius: '6px' } },
                    el(TextControl, {
                        label: 'Label', value: item.title || '',
                        onChange: function(v) {
                            var u = manual.slice();
                            u[idx] = Object.assign({}, u[idx], { title: v });
                            updateManual(u);
                        }
                    }),
                    el(TextControl, {
                        label: 'Anchor ID', value: item.id || '',
                        onChange: function(v) {
                            var u = manual.slice();
                            u[idx] = Object.assign({}, u[idx], { id: v });
                            updateManual(u);
                        }
                    }),
                    el(Button, {
                        isDestructive: true, isSmall: true,
                        onClick: function() { updateManual(manual.filter(function(_, i) { return i !== idx; })); }
                    }, 'Remove')
                );
            });

            return el(Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, { title: 'Progress', initialOpen: true },
                        el(SelectControl, {
                            label: 'Progress Style',
                            value: attributes.progress || 'both',
                            options: [
                                { label: 'Bar', value: 'bar' },
                                { label: 'Ring', value: 'ring' },
                                { label: 'Both', value: 'both' },
                                { label: 'None', value: 'none' }
                            ],
                            onChange: function(v) { setAttributes({ progress: v }); }
                        }),
                        el(SelectControl, {
                            label: 'Progress based on',
                            value: attributes.progressTarget || 'page',
                            options: [
                                { label: 'Whole page', value: 'page' },
                                { label: 'Article/content area', value: 'article' },
                                { label: 'Custom CSS selector', value: 'custom' }
                            ],
                            onChange: function(v) { setAttributes({ progressTarget: v }); }
                        }),
                        attributes.progressTarget === 'custom' ? el(TextControl, {
                            label: 'Progress selector',
                            value: attributes.progressSelector || '',
                            help: 'CSS selector of the element to track, e.g. .entry-content or main',
                            onChange: function(v) { setAttributes({ progressSelector: v }); }
                        }) : null,
                        el(SelectControl, {
                            label: 'Bar Position',
                            value: attributes.barPosition || 'top',
                            options: [
                                { label: 'Top', value: 'top' },
                                { label: 'Bottom', value: 'bottom' }
                            ],
                            onChange: function(v) { setAttributes({ barPosition: v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Click to scroll to top',
                            checked: attributes.clickToTop !== false,
                            onChange: function(v) { setAttributes({ clickToTop: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Show % in ring',
                            checked: attributes.showPercent !== false,
                            onChange: function(v) { setAttributes({ showPercent: !!v }); }
                        }),
                        (attributes.progress === 'ring' || attributes.progress === 'both') && el(RangeControl, {
                            label: 'Ring size (px)',
                            value: attributes.ringSize || 56,
                            min: 40, max: 96,
                            onChange: function(v) { setAttributes({ ringSize: v || 56 }); }
                        })
                    ),
                    el(PanelBody, { title: 'Table of Contents', initialOpen: true },
                        el(SelectControl, {
                            label: 'TOC Position',
                            value: attributes.tocPosition || 'sticky',
                            options: [
                                { label: 'Sticky sidebar', value: 'sticky' },
                                { label: 'Floating', value: 'floating' },
                                { label: 'Inline', value: 'inline' },
                                { label: 'None', value: 'none' }
                            ],
                            onChange: function(v) { setAttributes({ tocPosition: v }); }
                        }),
                        el(TextControl, {
                            label: 'TOC Title',
                            value: attributes.tocTitle || 'Contents',
                            onChange: function(v) { setAttributes({ tocTitle: v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Collapsible TOC',
                            checked: attributes.tocCollapsible !== false,
                            onChange: function(v) { setAttributes({ tocCollapsible: !!v }); }
                        }),
                        attributes.tocPosition !== 'none' && el(TextControl, {
                            label: 'Sync Timeline ID',
                            value: attributes.syncTimeline || '',
                            help: 'Optional. Same Named Timeline ID as Scroll Sync Timeline — shows active step as Chapter near TOC.',
                            onChange: function(v) { setAttributes({ syncTimeline: v || '' }); }
                        }),
                        el(SelectControl, {
                            label: 'Source',
                            value: attributes.source || 'auto',
                            options: [
                                { label: 'Auto headings', value: 'auto' },
                                { label: 'Manual', value: 'manual' }
                            ],
                            onChange: function(v) { setAttributes({ source: v }); }
                        }),
                        el(TextControl, {
                            label: 'Heading levels (comma)',
                            value: attributes.levels || 'h2,h3',
                            help: 'e.g. h2,h3,h4',
                            onChange: function(v) { setAttributes({ levels: v }); }
                        }),
                        (attributes.source || 'auto') === 'auto' ? el(TextControl, {
                            label: 'Content container (CSS selector)',
                            value: attributes.contentSelector || '',
                            help: 'Blank = smart auto-detect. Set for FSE/block themes, e.g. .wp-block-post-content',
                            onChange: function(v) { setAttributes({ contentSelector: v }); }
                        }) : null,
                        el(RangeControl, {
                            label: 'Scroll offset',
                            value: attributes.scrollOffset || 80,
                            onChange: function(v) { setAttributes({ scrollOffset: v }); },
                            min: 0, max: 200
                        }),
                        el(ToggleControl, {
                            label: 'Hide on short pages',
                            checked: attributes.hideIfShort !== false,
                            onChange: function(v) { setAttributes({ hideIfShort: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Smooth scroll',
                            checked: attributes.smooth !== false,
                            onChange: function(v) { setAttributes({ smooth: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Reading time',
                            checked: attributes.readingTime !== false,
                            onChange: function(v) { setAttributes({ readingTime: !!v }); }
                        }),
                        attributes.readingTime !== false && el(ToggleControl, {
                            label: 'Section reading time badges',
                            checked: !!attributes.sectionReadingTime,
                            help: 'Show estimated reading time badge next to each heading',
                            onChange: function(v) { setAttributes({ sectionReadingTime: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Mobile FAB',
                            checked: attributes.mobileCollapse !== false,
                            onChange: function(v) { setAttributes({ mobileCollapse: !!v }); }
                        }),
                        (attributes.tocPosition === 'floating') && el(ToggleControl, {
                            label: 'Attach TOC to Floating Dock',
                            checked: !!attributes.dockAttach,
                            help: 'If a Floating Dock exists on the page, inject a Contents button and hide the TOC FAB.',
                            onChange: function(v) { setAttributes({ dockAttach: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Collapse Sub-headings',
                            checked: !!attributes.collapseSubs,
                            onChange: function(v) { setAttributes({ collapseSubs: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Show Search Bar',
                            checked: !!attributes.showSearch,
                            onChange: function(v) { setAttributes({ showSearch: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Sync URL hash',
                            checked: !!attributes.urlHashSync,
                            help: 'Update URL anchor hash as visitor scrolls or clicks headings',
                            onChange: function(v) { setAttributes({ urlHashSync: !!v }); }
                        })
                    ),
                    attributes.source === 'manual' ? el(PanelBody, { title: 'Manual Items', initialOpen: false },
                        manualFields,
                        el(Button, {
                            isSecondary: true,
                            onClick: function() {
                                updateManual(manual.concat({ title: 'Section', id: 'section', level: '2' }));
                            }
                        }, '+ Add Item')
                    ) : null
                ),
                el('div', {
                    style: {
                        border: '1px dashed #c5c5d0',
                        borderRadius: '12px',
                        padding: '16px',
                        background: '#faf9fc'
                    }
                },
                    el('strong', {}, 'Scroll Progress + TOC'),
                    el('p', { style: { margin: '8px 0 0', fontSize: '13px', color: '#6b6478' } },
                        'Progress: ' + (attributes.progress || 'both') + ' · TOC: ' + (attributes.tocPosition || 'sticky') + ' · Source: ' + (attributes.source || 'auto')
                    ),
                    el('p', { style: { margin: '6px 0 0', fontSize: '12px', color: '#6b6478' } },
                        'Preview on the frontend — headings are detected from the page content.'
                    )
                )
            );
        }),
        save: function() { return null; }
    });

})(
    window.wp.blocks,
    window.wp.blockEditor || window.wp.editor,
    window.wp.element,
    window.wp.components,
    window.wp.data
);
