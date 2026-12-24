/**
 * Floating Dock block editor.
 *
 * On the site the dock floats at the edge of the screen. The canvas shows it
 * inside a frame that stands for the page, at the same position and with the
 * same markup and style variables, so the block can be edited where it is.
 *
 * Classic mode: click an item to select it. Its label is typed in the
 * tooltip; the toolbar sets its icon and link, the sidebar the rest.
 * WhatsApp mode: the agent list, the button and the greeting are drawn as
 * floating-dock.js builds them, opened. Agent names, roles and the greeting
 * are typed in place; click an agent for its number, picture and message.
 */
(function (wp, lib) {
	'use strict';

	if (!wp || !lib) {
		return;
	}

	var el = lib.el;
	var Text = lib.Text;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;

	var CFG = window.rawnaqDockBlock || {};
	var DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
	var HOVER_DEFAULT = '#6366f1';
	var BRAND = { whatsapp: '#25d366', call: '#3b82f6', messenger: '#0084ff' };

	// The same glyphs floating-dock.js draws.
	var PATHS = {
		whatsapp: 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z',
		call: 'M6.62 10.79a15.15 15.15 0 006.59 6.59l2.2-2.2a1 1 0 011.01-.24c1.12.37 2.33.57 3.57.57a1 1 0 011 1V21a1 1 0 01-1 1C10.4 22 2 13.6 2 3a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.45.57 3.57a1 1 0 01-.25 1.02l-2.2 2.2z',
		messenger: 'M12 2C6.36 2 2 6.13 2 11.7c0 2.91 1.19 5.44 3.14 7.17V22l3.45-1.89c.95.26 1.97.4 3.01.4 5.64 0 10.2-4.13 10.2-9.81C21.8 6.13 17.64 2 12 2zm1.01 13.19l-2.61-2.78-5.09 2.78L10.5 9l2.68 2.78L18.2 9l-5.19 6.19z',
		email: 'M20 4H4a2 2 0 00-2 2v12a2 2 0 002 2h16a2 2 0 002-2V6a2 2 0 00-2-2zm0 4l-8 5L4 8V6l8 5 8-5v2z',
		telegram: 'M9.78 15.45l-.4 4.04c.57 0 .82-.24 1.12-.53l2.7-2.58 5.6 4.1c1.03.57 1.76.27 2.03-.95L22.9 4.87c.3-1.28-.46-1.78-1.45-1.47L2.5 9.67c-1.24.48-1.22 1.17-.21 1.48l5.3 1.66 12.3-7.75c.58-.38 1.11-.17.67.21L9.78 15.45z'
	};

	function svg(name, size) {
		return el('svg', { viewBox: '0 0 24 24', width: size, height: size, fill: 'currentColor', 'aria-hidden': 'true' },
			el('path', { d: PATHS[name] }));
	}

	function stop(e) {
		e.stopPropagation();
	}

	function num(value, fallback) {
		var n = parseFloat(value);
		return isNaN(n) ? fallback : n;
	}

	function parseSchedule(raw) {
		var out = {};
		var parsed = {};
		try {
			parsed = JSON.parse(raw || '{}') || {};
		} catch (e) {
			parsed = {};
		}
		DAYS.forEach(function (day) {
			var d = parsed[day] || {};
			out[day] = {
				enabled: d.enabled === undefined ? (day !== 'sat' && day !== 'sun') : !!d.enabled,
				open: d.open || '09:00',
				close: d.close || '18:00'
			};
		});
		return out;
	}

	function dayLabel(day) {
		return {
			mon: __('Monday', 'rawnaq'),
			tue: __('Tuesday', 'rawnaq'),
			wed: __('Wednesday', 'rawnaq'),
			thu: __('Thursday', 'rawnaq'),
			fri: __('Friday', 'rawnaq'),
			sat: __('Saturday', 'rawnaq'),
			sun: __('Sunday', 'rawnaq')
		}[day];
	}

	// A local number (0…) needs a country code, or the site hides the agent.
	function needsCountry(a, agents) {
		return (a.primaryChannel || 'whatsapp') === 'whatsapp' && !String(a.defaultCountry || '').replace(/\D+/g, '') &&
			agents.some(function (agent) {
				var digits = String((agent && agent.number) || '').replace(/\D+/g, '');
				return digits.charAt(0) === '0' && digits.charAt(1) !== '0';
			});
	}

	function ColorField(props) {
		return el(c.BaseControl, { label: props.label, id: props.id },
			el(c.ColorPalette, {
				value: props.value || '',
				enableAlpha: true,
				clearable: true,
				onChange: function (v) { props.onChange(v || ''); }
			})
		);
	}

	function IconDropdown(props) {
		return el(c.Dropdown, {
			popoverProps: { placement: 'bottom-start' },
			renderToggle: function (t) {
				return el(c.ToolbarButton, {
					icon: el('span', { className: 'dashicons ' + (props.value || 'dashicons-admin-generic'), 'aria-hidden': 'true' }),
					label: __('Icon', 'rawnaq'),
					onClick: t.onToggle,
					'aria-expanded': t.isOpen
				});
			},
			renderContent: function () {
				return el('div', { className: 'rawnaq-dock-ed-icon-popover' },
					el(lib.IconPicker, { value: props.value, onChange: props.onChange }));
			}
		});
	}

	function Edit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var isWa = !!a.whatsappMode;
		var items = lib.list(a, setAttributes, 'itemsJson');
		var agents = lib.list(a, setAttributes, 'agentsJson');
		var channel = a.primaryChannel || 'whatsapp';
		if (!BRAND[channel]) {
			channel = 'whatsapp';
		}

		var selState = useState(null);
		var sel = selState[0];
		var setSel = selState[1];

		useEffect(function () {
			if (!props.isSelected) {
				setSel(null);
			}
		}, [props.isSelected]);

		var itemIndex = !isWa && sel && sel.kind === 'item' && sel.i < items.items.length ? sel.i : -1;
		var agentIndex = isWa && sel && sel.kind === 'agent' && sel.i < agents.items.length ? sel.i : -1;
		var item = itemIndex > -1 ? items.items[itemIndex] : null;
		var agent = agentIndex > -1 ? agents.items[agentIndex] : null;

		function setA(key) {
			return function (v) {
				var u = {};
				u[key] = v;
				setAttributes(u);
			};
		}

		function patchItem(obj) {
			items.patch(itemIndex, obj);
		}

		function patchAgent(obj) {
			agents.patch(agentIndex, obj);
		}

		function addItem(at) {
			var pos = at === undefined ? items.items.length : at;
			items.add({ label: __('New item', 'rawnaq'), icon: 'dashicons-star-filled', link: '', target: '_self', badge: '', color: HOVER_DEFAULT }, pos);
			setSel({ kind: 'item', i: pos });
		}

		function addAgent(at) {
			var pos = at === undefined ? agents.items.length : at;
			agents.add({ name: __('Agent', 'rawnaq'), role: __('Support', 'rawnaq'), number: '', avatar: '', msg: '' }, pos);
			setSel({ kind: 'agent', i: pos });
		}

		function selectOnClick(next) {
			return function (e) {
				e.stopPropagation();
				if (!sel || sel.kind !== next.kind || sel.i !== next.i) {
					setSel(next);
				}
			};
		}

		// ── Canvas ───────────────────────────────────────────────────────

		var position = isWa ? (a.positionWa === 'left' ? 'left' : 'right') : (['left', 'right'].indexOf(a.position) > -1 ? a.position : 'bottom');
		var dockClass = 'rawnaq-dock-container pos-' + position +
			(isWa ? ' rawnaq-whatsapp-dock-mode rawnaq-whatsapp-dock' : '') +
			(a.hideMobile ? ' hide-mobile' : '') +
			(a.hideDesktop ? ' hide-desktop' : '') +
			(a.mobileLabels && !isWa ? ' mobile-labels' : '');

		var dockStyle = {
			'--dock-offset': num(a.offset, 20) + 'px',
			'--dock-safe-offset': num(a.safeOffset, 0) + 'px',
			'--dock-blur': num(a.dockBlur, 16) + 'px',
			'--dock-radius': num(a.dockRadius, 24) + 'px',
			'--dock-gap': num(a.dockGap, 12) + 'px',
			'--dock-pad': num(a.dockPad, 10) + 'px',
			'--dock-item-size': num(a.itemSize, 48) + 'px',
			'--dock-item-radius': num(a.itemRadius, 12) + 'px',
			'--dock-bg': a.dockBg || 'rgba(255,255,255,0.55)',
			'--dock-border': a.dockBorder || 'rgba(255,255,255,0.5)',
			'--dock-item-bg': a.itemBg || '#ffffff',
			'--dock-icon': a.iconColor || '#444444',
			'--dock-badge-bg': a.badgeBg || '#ef4444',
			'--dock-badge-color': a.badgeColor || '#ffffff'
		};

		function itemView(it, i) {
			var active = i === itemIndex;
			var label = it.label || '';
			return el('span', {
				key: i,
				className: 'rawnaq-dock-item' + (active ? ' is-ed-selected' : ''),
				style: { '--hover-color': it.color || HOVER_DEFAULT },
				role: 'button',
				tabIndex: 0,
				'aria-label': label || sprintf(__('Item %d', 'rawnaq'), i + 1),
				onClick: selectOnClick({ kind: 'item', i: i }),
				onKeyDown: function (e) {
					if ((e.key === 'Enter' || e.key === ' ') && e.target === e.currentTarget) {
						e.preventDefault();
						setSel({ kind: 'item', i: i });
					}
				}
			},
				el('span', { className: 'rawnaq-dock-icon' },
					el('span', { className: 'dashicons ' + (it.icon || 'dashicons-admin-generic'), 'aria-hidden': 'true' })),
				it.badge ? el('span', { className: 'rawnaq-dock-badge' }, it.badge) : null,
				active
					? el(Text, {
						tagName: 'span',
						className: 'rawnaq-dock-tooltip',
						value: label,
						placeholder: __('Label', 'rawnaq'),
						label: __('Item label', 'rawnaq'),
						onChange: function (v) { items.patch(i, { label: v }); }
					})
					: (label ? el('span', { className: 'rawnaq-dock-tooltip' }, label) : null),
				label ? el('span', { className: 'rawnaq-dock-mobile-label' }, label) : null
			);
		}

		function classicDock() {
			return el('nav', { className: dockClass, style: dockStyle, 'aria-label': __('Floating dock', 'rawnaq') },
				items.items.length
					? items.items.map(itemView)
					: el(c.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addItem(); } }, __('Add item', 'rawnaq'))
			);
		}

		function trayView() {
			var btns = [];
			if (a.secCall) {
				btns.push(el('span', { key: 'call', className: 'rawnaq-sec-btn call', title: __('Call', 'rawnaq') }, svg('call', 24)));
			}
			if (a.secMessenger) {
				btns.push(el('span', { key: 'msg', className: 'rawnaq-sec-btn msg', title: __('Messenger', 'rawnaq') }, svg('messenger', 24)));
			}
			if (a.secEmail) {
				btns.push(el('span', { key: 'email', className: 'rawnaq-sec-btn email', title: __('Email', 'rawnaq') }, svg('email', 20)));
			}
			if (a.secTelegram) {
				btns.push(el('span', { key: 'tg', className: 'rawnaq-sec-btn tg', title: __('Telegram', 'rawnaq') }, svg('telegram', 20)));
			}
			return btns.length ? el('div', { className: 'rawnaq-wa-secondary-tray is-open' }, btns) : null;
		}

		function agentRow(ag, i) {
			var active = i === agentIndex;
			return el('div', {
				key: i,
				className: 'rawnaq-wa-agent-row' + (active ? ' is-ed-selected' : ''),
				onClick: selectOnClick({ kind: 'agent', i: i })
			},
				el('img', { className: 'agent-avatar', src: ag.avatar || CFG.defaultAvatar || '', alt: '', width: 40, height: 40 }),
				el('div', { className: 'agent-info' },
					el(Text, {
						tagName: 'span',
						className: 'agent-name',
						value: ag.name || '',
						placeholder: __('Agent', 'rawnaq'),
						label: __('Agent name', 'rawnaq'),
						onChange: function (v) { agents.patch(i, { name: v }); }
					}),
					el(Text, {
						tagName: 'span',
						className: 'agent-role',
						value: ag.role || '',
						placeholder: __('Role', 'rawnaq'),
						label: __('Agent role', 'rawnaq'),
						onChange: function (v) { agents.patch(i, { role: v }); }
					})
				),
				el('span', { className: 'agent-connect-icon', 'aria-hidden': 'true' }, '→')
			);
		}

		function drawerView() {
			if (channel !== 'whatsapp') {
				return null;
			}
			return el('div', { className: 'rawnaq-wa-drawer is-open' },
				el('div', { className: 'rawnaq-wa-drawer-header' },
					el('h4', {}, __('Connect with us', 'rawnaq')),
					el('span', { className: 'rawnaq-wa-drawer-close', 'aria-hidden': 'true' }, '×')
				),
				el('div', { className: 'rawnaq-wa-agents-list' },
					agents.items.map(agentRow),
					el(c.Button, { variant: 'secondary', size: 'small', icon: 'plus', className: 'rawnaq-dock-ed-add', onClick: function () { addAgent(); } }, __('Add agent', 'rawnaq'))
				),
				agents.items.length < 2
					? el('p', { className: 'rawnaq-dock-ed-drawer-note' },
						__('Visitors see this list only with two or more agents. With one agent the button opens the chat at once.', 'rawnaq'))
					: null
			);
		}

		function waDock() {
			// The site opens the agent list over the page; here it sits above the button.
			return el('div', { className: dockClass, style: dockStyle, role: 'region', 'aria-label': __('Contact', 'rawnaq') },
				drawerView(),
				trayView(),
				el('span', {
					className: 'rawnaq-wa-main-trigger is-online',
					style: { backgroundColor: BRAND[channel] },
					onClick: function (e) { e.stopPropagation(); setSel(null); }
				},
					el('span', { className: 'main-icon' }, svg(channel, channel === 'whatsapp' ? 26 : 24)),
					el('span', { className: 'online-dot', 'aria-hidden': 'true' })
				),
				el('div', { className: 'rawnaq-wa-greet' + (a.greetingText ? '' : ' is-ed-empty') },
					el('span', { className: 'rawnaq-wa-greet-close', 'aria-hidden': 'true' }, '×'),
					el(Text, {
						tagName: 'p',
						value: a.greetingText || '',
						placeholder: __('Greeting (leave empty for none)', 'rawnaq'),
						label: __('Greeting bubble', 'rawnaq'),
						onChange: setA('greetingText')
					})
				)
			);
		}

		var where;
		if (isWa) {
			where = position === 'left' ? __('On the site the button floats at the bottom left of the screen.', 'rawnaq') : __('On the site the button floats at the bottom right of the screen.', 'rawnaq');
		} else if (position === 'bottom') {
			where = __('On the site the dock floats at the bottom centre of the screen.', 'rawnaq');
		} else {
			where = position === 'left' ? __('On the site the dock floats at the left edge of the screen.', 'rawnaq') : __('On the site the dock floats at the right edge of the screen.', 'rawnaq');
		}
		var notes = [where];
		if (a.hideMobile) {
			notes.push(__('Hidden on phones.', 'rawnaq'));
		}
		if (a.hideDesktop) {
			notes.push(__('Hidden on computers.', 'rawnaq'));
		}
		if ((a.visMode || 'all') !== 'all') {
			notes.push(a.visMode === 'include' ? __('Only on the pages you chose.', 'rawnaq') : __('Not on the pages you chose.', 'rawnaq'));
		}

		var actions = null;
		if (item) {
			actions = el('div', { className: 'rawnaq-dock-ed-bar', onClick: stop },
				el('span', {}, sprintf(__('Item %1$d of %2$d', 'rawnaq'), itemIndex + 1, items.items.length)),
				el(lib.ItemActions, {
					index: itemIndex,
					count: items.items.length,
					label: __('Item', 'rawnaq'),
					onMove: function (dir) { items.move(itemIndex, dir); setSel({ kind: 'item', i: itemIndex + dir }); },
					onDuplicate: function () { items.duplicate(itemIndex); setSel({ kind: 'item', i: itemIndex + 1 }); },
					onRemove: function () { items.remove(itemIndex); setSel(null); }
				})
			);
		} else if (agent) {
			actions = el('div', { className: 'rawnaq-dock-ed-bar', onClick: stop },
				el('span', {}, sprintf(__('Agent %1$d of %2$d', 'rawnaq'), agentIndex + 1, agents.items.length)),
				el(lib.ItemActions, {
					index: agentIndex,
					count: agents.items.length,
					label: __('Agent', 'rawnaq'),
					onMove: function (dir) { agents.move(agentIndex, dir); setSel({ kind: 'agent', i: agentIndex + dir }); },
					onDuplicate: function () { agents.duplicate(agentIndex); setSel({ kind: 'agent', i: agentIndex + 1 }); },
					onRemove: function () { agents.remove(agentIndex); setSel(null); }
				})
			);
		}

		var blockProps = be.useBlockProps({
			className: 'rawnaq-dock-stage is-pos-' + position + (isWa ? ' is-wa' : ''),
			// A side dock is centred on the page height: leave room for all items.
			style: !isWa && position !== 'bottom' ? { minHeight: (items.items.length * (num(a.itemSize, 48) + num(a.dockGap, 12)) + 2 * num(a.dockPad, 10) + 140) + 'px' } : undefined,
			onClick: function () { setSel(null); }
		});

		var canvas = el('div', blockProps,
			el('p', { className: 'rawnaq-dock-ed-caption' }, notes.join(' ')),
			isWa && needsCountry(a, agents.items)
				? el('div', { className: 'rawnaq-dock-editor-warning', role: 'note' },
					__('A WhatsApp number starts with 0, so that agent is hidden. Add a default country code (for example 880).', 'rawnaq'))
				: null,
			actions,
			isWa ? waDock() : classicDock()
		);

		// ── Toolbar ──────────────────────────────────────────────────────

		var toolbar;
		if (item) {
			toolbar = el(Fragment, {},
				el(be.BlockControls, { group: 'block' },
					el(c.ToolbarGroup, {},
						el(IconDropdown, { value: item.icon || '', onChange: function (v) { patchItem({ icon: v }); } }),
						el(c.ToolbarButton, { icon: 'plus', label: __('Add item after this one', 'rawnaq'), onClick: function () { addItem(itemIndex + 1); } })
					)
				),
				el(be.BlockControls, { group: 'other' },
					el(lib.LinkButton, {
						label: __('Item link', 'rawnaq'),
						url: item.link || '',
						newTab: item.target === '_blank',
						onChange: function (v) { patchItem({ link: v.url || '', target: v.newTab ? '_blank' : '_self' }); }
					})
				)
			);
		} else if (agent) {
			toolbar = el(Fragment, {},
				el(be.BlockControls, { group: 'block' },
					el(c.ToolbarGroup, {},
						el(c.ToolbarButton, { icon: 'plus', label: __('Add agent after this one', 'rawnaq'), onClick: function () { addAgent(agentIndex + 1); } })
					)
				),
				el(be.BlockControls, { group: 'other' },
					el(lib.MediaButtons, {
						url: agent.avatar || '',
						label: __('Agent picture', 'rawnaq'),
						onSelect: function (media) { patchAgent({ avatar: (media && media.url) || '' }); },
						onRemove: function () { patchAgent({ avatar: '' }); }
					})
				)
			);
		} else {
			toolbar = el(be.BlockControls, { group: 'block' },
				el(c.ToolbarGroup, {},
					isWa
						? (channel === 'whatsapp' ? el(c.ToolbarButton, { icon: 'plus', label: __('Add agent', 'rawnaq'), onClick: function () { addAgent(); } }) : null)
						: el(c.ToolbarButton, { icon: 'plus', label: __('Add item', 'rawnaq'), onClick: function () { addItem(); } })
				)
			);
		}

		// ── Sidebar ──────────────────────────────────────────────────────

		var itemPanel = item ? el(c.PanelBody, { title: sprintf(__('Item %d', 'rawnaq'), itemIndex + 1), initialOpen: true },
			el(c.TextControl, {
				label: __('Label', 'rawnaq'),
				help: __('Shown as the tooltip, and under the icon on phones when labels are on.', 'rawnaq'),
				value: item.label || '',
				onChange: function (v) { patchItem({ label: v }); }
			}),
			el(c.BaseControl, { label: __('Icon', 'rawnaq'), id: 'rawnaq-dock-item-icon' },
				el(lib.IconPicker, { value: item.icon || '', onChange: function (v) { patchItem({ icon: v }); } })
			),
			el(c.TextControl, {
				label: __('Link', 'rawnaq'),
				type: 'url',
				placeholder: 'https://',
				help: __('Empty: the item is shown but does nothing.', 'rawnaq'),
				value: item.link || '',
				onChange: function (v) { patchItem({ link: v }); }
			}),
			el(c.ToggleControl, {
				label: __('Open link in a new tab', 'rawnaq'),
				checked: item.target === '_blank',
				onChange: function (v) { patchItem({ target: v ? '_blank' : '_self' }); }
			}),
			el(c.ToggleControl, {
				label: __('Ask search engines not to follow the link (nofollow)', 'rawnaq'),
				checked: !!item.nofollow,
				onChange: function (v) { patchItem({ nofollow: !!v }); }
			}),
			el(c.TextControl, {
				label: __('Badge', 'rawnaq'),
				help: __('A short count or word on the corner, such as 3 or New. Empty: no badge.', 'rawnaq'),
				value: item.badge || '',
				onChange: function (v) { patchItem({ badge: v }); }
			}),
			el(ColorField, {
				label: __('Icon colour on hover', 'rawnaq'),
				id: 'rawnaq-dock-item-hover',
				value: item.color || '',
				onChange: function (v) { patchItem({ color: v }); }
			})
		) : null;

		var agentPanel = agent ? el(c.PanelBody, { title: sprintf(__('Agent %d', 'rawnaq'), agentIndex + 1), initialOpen: true },
			el(c.TextControl, { label: __('Name', 'rawnaq'), value: agent.name || '', onChange: function (v) { patchAgent({ name: v }); } }),
			el(c.TextControl, { label: __('Role', 'rawnaq'), value: agent.role || '', onChange: function (v) { patchAgent({ role: v }); } }),
			el(c.TextControl, {
				label: __('WhatsApp number', 'rawnaq'),
				help: __('With the country code, for example 8801712345678. A local number (01712…) needs the default country code below.', 'rawnaq'),
				value: agent.number || '',
				onChange: function (v) { patchAgent({ number: v }); }
			}),
			!agent.number && !CFG.hasDefaultWa
				? el(c.Notice, { status: 'warning', isDismissible: false }, __('No number: visitors cannot reach this agent.', 'rawnaq'))
				: null,
			el(c.TextControl, {
				label: __('Picture URL', 'rawnaq'),
				help: __('Or choose one with the picture button in the toolbar. Empty: a default picture.', 'rawnaq'),
				type: 'url',
				value: agent.avatar || '',
				onChange: function (v) { patchAgent({ avatar: v }); }
			}),
			el(c.TextareaControl, {
				label: __('Prefilled message', 'rawnaq'),
				help: __('Tokens: {pageTitle} {url} {siteTitle} {date} {time}. WooCommerce: {productName} {price} {sku} {productUrl}. Empty: the default message.', 'rawnaq'),
				value: agent.msg || '',
				rows: 3,
				onChange: function (v) { patchAgent({ msg: v }); }
			})
		) : null;

		var modePanel = el(c.PanelBody, { title: __('Dock type', 'rawnaq'), initialOpen: !item && !agent },
			el(c.ToggleControl, {
				label: __('WhatsApp contact button', 'rawnaq'),
				help: isWa
					? __('One contact button with agents and other channels, in a bottom corner.', 'rawnaq')
					: __('Off: a dock of links. On: a contact button for WhatsApp, calls or Messenger.', 'rawnaq'),
				checked: isWa,
				onChange: function (v) { setSel(null); setAttributes({ whatsappMode: !!v }); }
			}),
			isWa ? el(c.SelectControl, {
				label: __('Button opens', 'rawnaq'),
				value: channel,
				options: [
					{ label: __('WhatsApp chat', 'rawnaq'), value: 'whatsapp' },
					{ label: __('Phone call (first agent\'s number)', 'rawnaq'), value: 'call' },
					{ label: __('Facebook Messenger (username below)', 'rawnaq'), value: 'messenger' }
				],
				onChange: function (v) { setSel(null); setAttributes({ primaryChannel: v }); }
			}) : null,
			isWa && channel === 'call' ? el(c.TextControl, {
				label: __('Phone number', 'rawnaq'),
				help: __('The number the button calls.', 'rawnaq'),
				value: (agents.items[0] && agents.items[0].number) || '',
				onChange: function (v) {
					if (agents.items.length) {
						agents.patch(0, { number: v });
					} else {
						agents.add({ name: '', role: '', number: v, avatar: '', msg: '' });
					}
				}
			}) : null,
			isWa && channel === 'whatsapp' ? el(c.SelectControl, {
				label: __('On a computer', 'rawnaq'),
				value: a.desktopAction || 'choice',
				options: [
					{ label: __('Offer WhatsApp Web and a QR code', 'rawnaq'), value: 'choice' },
					{ label: __('Open WhatsApp Web at once', 'rawnaq'), value: 'web' },
					{ label: __('Show the QR code first', 'rawnaq'), value: 'qr' }
				],
				help: __('Phones always open the app.', 'rawnaq'),
				onChange: function (v) { setAttributes({ desktopAction: v, qrFallback: v !== 'web' }); }
			}) : null
		);

		var waPanels = isWa ? el(Fragment, {},
			el(c.PanelBody, { title: __('Messages and numbers', 'rawnaq'), initialOpen: false },
				el(c.TextControl, {
					label: __('Default country code', 'rawnaq'),
					help: __('Digits only, for example 880. Added to numbers typed in local format.', 'rawnaq'),
					value: a.defaultCountry || '',
					onChange: function (v) { setAttributes({ defaultCountry: String(v || '').replace(/\D+/g, '') }); }
				}),
				el(c.TextareaControl, {
					label: __('Default prefilled message', 'rawnaq'),
					help: __('Used when an agent has no message of their own. Same tokens as the agent message.', 'rawnaq'),
					value: a.defaultMsg || '',
					rows: 3,
					onChange: setA('defaultMsg')
				})
			),
			el(c.PanelBody, { title: __('Greeting bubble', 'rawnaq'), initialOpen: false },
				el(c.TextControl, {
					label: __('Greeting', 'rawnaq'),
					help: __('Also typed on the canvas. Empty: no bubble.', 'rawnaq'),
					value: a.greetingText || '',
					onChange: setA('greetingText')
				}),
				el(c.RangeControl, {
					label: __('Show after (seconds)', 'rawnaq'),
					value: num(a.triggerDelay, 0),
					min: 0,
					max: 60,
					onChange: function (v) { setAttributes({ triggerDelay: v || 0 }); }
				}),
				el(c.RangeControl, {
					label: __('Or after scrolling (% of the page)', 'rawnaq'),
					help: __('0: use the delay above.', 'rawnaq'),
					value: num(a.triggerScroll, 0),
					min: 0,
					max: 100,
					onChange: function (v) { setAttributes({ triggerScroll: v || 0 }); }
				})
			),
			el(c.PanelBody, { title: __('Other channels', 'rawnaq'), initialOpen: false },
				el('p', { className: 'rawnaq-dock-ed-panel-note' }, __('Each one filled in adds a small round button above the main one.', 'rawnaq')),
				el(c.TextControl, { label: __('Phone number to call', 'rawnaq'), value: a.secCall || '', onChange: setA('secCall') }),
				el(c.TextControl, { label: __('Messenger username', 'rawnaq'), value: a.secMessenger || '', onChange: setA('secMessenger') }),
				el(c.TextControl, { label: __('Email', 'rawnaq'), type: 'email', value: a.secEmail || '', onChange: setA('secEmail') }),
				el(c.TextControl, { label: __('Telegram username', 'rawnaq'), value: a.secTelegram || '', onChange: setA('secTelegram') })
			),
			el(c.PanelBody, { title: __('Business hours', 'rawnaq'), initialOpen: false }, hoursPanel())
		) : null;

		function hoursPanel() {
			var schedule = parseSchedule(a.scheduleJson);
			function patchDay(day, obj) {
				var next = Object.assign({}, schedule);
				next[day] = Object.assign({}, next[day], obj);
				setAttributes({ scheduleJson: JSON.stringify(next) });
			}
			var zones = CFG.timezones && CFG.timezones.length ? CFG.timezones : [{ value: '', label: __('Site timezone', 'rawnaq') }];
			var hasZone = zones.some(function (z) { return z.value === (a.timezone || ''); });
			if (!hasZone) {
				zones = zones.concat({ value: a.timezone, label: a.timezone });
			}
			var behavior = a.offHoursBehavior || 'offline_badge';
			return el(Fragment, {},
				el(c.SelectControl, {
					label: __('Timezone', 'rawnaq'),
					value: a.timezone || '',
					options: zones,
					onChange: setA('timezone')
				}),
				DAYS.map(function (day) {
					var d = schedule[day];
					return el('div', { key: day, className: 'rawnaq-dock-ed-day' },
						el(c.ToggleControl, {
							label: dayLabel(day),
							checked: d.enabled,
							onChange: function (v) { patchDay(day, { enabled: !!v }); }
						}),
						d.enabled ? el('div', { className: 'rawnaq-dock-ed-day__hours' },
							el(c.TextControl, {
								label: __('Opens', 'rawnaq'),
								type: 'time',
								value: d.open,
								onChange: function (v) { patchDay(day, { open: v || '09:00' }); }
							}),
							el(c.TextControl, {
								label: __('Closes', 'rawnaq'),
								type: 'time',
								value: d.close,
								onChange: function (v) { patchDay(day, { close: v || '18:00' }); }
							})
						) : null
					);
				}),
				el(c.SelectControl, {
					label: __('Outside these hours', 'rawnaq'),
					value: behavior,
					options: [
						{ label: __('Show an "Off" badge', 'rawnaq'), value: 'offline_badge' },
						{ label: __('Hide the button', 'rawnaq'), value: 'hide' },
						{ label: __('Show a form that opens an email', 'rawnaq'), value: 'lead_form' },
						{ label: __('Send visitors to a page', 'rawnaq'), value: 'redirect' }
					],
					onChange: setA('offHoursBehavior')
				}),
				behavior === 'redirect' ? el(c.TextControl, {
					label: __('Page address', 'rawnaq'),
					type: 'url',
					placeholder: 'https://',
					value: a.offHoursRedirect || '',
					onChange: setA('offHoursRedirect')
				}) : null,
				behavior === 'lead_form' ? el(c.TextControl, {
					label: __('Email for the form', 'rawnaq'),
					help: __('Empty: the email under Other channels. With neither, the "Off" badge shows instead.', 'rawnaq'),
					type: 'email',
					value: a.offHoursEmail || '',
					onChange: setA('offHoursEmail')
				}) : null,
				behavior === 'lead_form' ? el(c.TextareaControl, {
					label: __('Note above the form', 'rawnaq'),
					value: a.offHoursFormNote || '',
					rows: 2,
					onChange: setA('offHoursFormNote')
				}) : null
			);
		}

		var layoutPanel = el(c.PanelBody, { title: __('Position and display', 'rawnaq'), initialOpen: false },
			isWa
				? el(c.SelectControl, {
					label: __('Position', 'rawnaq'),
					value: position,
					options: [
						{ label: __('Bottom right', 'rawnaq'), value: 'right' },
						{ label: __('Bottom left', 'rawnaq'), value: 'left' }
					],
					onChange: setA('positionWa')
				})
				: el(c.SelectControl, {
					label: __('Position', 'rawnaq'),
					value: position,
					options: [
						{ label: __('Bottom centre', 'rawnaq'), value: 'bottom' },
						{ label: __('Left edge', 'rawnaq'), value: 'left' },
						{ label: __('Right edge', 'rawnaq'), value: 'right' }
					],
					onChange: setA('position')
				}),
			el(c.RangeControl, {
				label: __('Distance from the edge (px)', 'rawnaq'),
				value: num(a.offset, 20),
				min: 0,
				max: 80,
				onChange: function (v) { setAttributes({ offset: v === undefined ? 20 : v }); }
			}),
			el(c.RangeControl, {
				label: __('Extra space at the bottom (px)', 'rawnaq'),
				help: __('Room for a cookie notice or a chat bar.', 'rawnaq'),
				value: num(a.safeOffset, 0),
				min: 0,
				max: 160,
				onChange: function (v) { setAttributes({ safeOffset: v || 0 }); }
			}),
			el(c.ToggleControl, { label: __('Hide on phones', 'rawnaq'), checked: !!a.hideMobile, onChange: function (v) { setAttributes({ hideMobile: !!v }); } }),
			el(c.ToggleControl, { label: __('Hide on computers', 'rawnaq'), checked: !!a.hideDesktop, onChange: function (v) { setAttributes({ hideDesktop: !!v }); } }),
			el(c.ToggleControl, { label: __('Hide while scrolling down', 'rawnaq'), checked: !!a.autohide, onChange: function (v) { setAttributes({ autohide: !!v }); } }),
			!isWa && !a.hideMobile ? el(c.ToggleControl, {
				label: __('Show labels under the icons on phones', 'rawnaq'),
				checked: !!a.mobileLabels,
				onChange: function (v) { setAttributes({ mobileLabels: !!v }); }
			}) : null
		);

		var visMode = a.visMode || 'all';
		var visPanel = el(c.PanelBody, { title: __('Where it shows', 'rawnaq'), initialOpen: false },
			el('p', { className: 'rawnaq-dock-ed-panel-note' }, __('The dock shows on the pages that contain this block. Put it in a template part, such as the footer, to show it on the whole site.', 'rawnaq')),
			el(c.SelectControl, {
				label: __('Pages', 'rawnaq'),
				value: visMode,
				options: [
					{ label: __('Everywhere the block is', 'rawnaq'), value: 'all' },
					{ label: __('Only on these pages', 'rawnaq'), value: 'include' },
					{ label: __('Everywhere except these pages', 'rawnaq'), value: 'exclude' }
				],
				onChange: setA('visMode')
			}),
			visMode !== 'all' ? el(c.TextControl, {
				label: __('Page or post IDs', 'rawnaq'),
				help: __('Separated by commas, for example 12, 45, 88.', 'rawnaq'),
				value: a.visIds || '',
				onChange: setA('visIds')
			}) : null,
			visMode !== 'all' ? el(c.ToggleControl, { label: __('Also the front page', 'rawnaq'), checked: !!a.visIncludeFront, onChange: function (v) { setAttributes({ visIncludeFront: !!v }); } }) : null,
			visMode !== 'all' ? el(c.ToggleControl, { label: __('Also WooCommerce product pages', 'rawnaq'), checked: !!a.visIncludeProducts, onChange: function (v) { setAttributes({ visIncludeProducts: !!v }); } }) : null,
			el(c.ToggleControl, {
				label: __('Count clicks', 'rawnaq'),
				help: __('Totals show under Rawnaq → Dock Stats.', 'rawnaq'),
				checked: a.trackClicks !== false,
				onChange: function (v) { setAttributes({ trackClicks: !!v }); }
			})
		);

		var stylePanel = isWa ? null : el(c.PanelBody, { title: __('Dock design', 'rawnaq'), initialOpen: false },
			el(c.RangeControl, { label: __('Glass blur (px)', 'rawnaq'), value: num(a.dockBlur, 16), min: 0, max: 40, onChange: function (v) { setAttributes({ dockBlur: v === undefined ? 16 : v }); } }),
			el(c.RangeControl, { label: __('Dock corner radius (px)', 'rawnaq'), value: num(a.dockRadius, 24), min: 0, max: 40, onChange: function (v) { setAttributes({ dockRadius: v === undefined ? 24 : v }); } }),
			el(c.RangeControl, { label: __('Space between items (px)', 'rawnaq'), value: num(a.dockGap, 12), min: 0, max: 32, onChange: function (v) { setAttributes({ dockGap: v === undefined ? 12 : v }); } }),
			el(c.RangeControl, { label: __('Dock padding (px)', 'rawnaq'), value: num(a.dockPad, 10), min: 4, max: 28, onChange: function (v) { setAttributes({ dockPad: v === undefined ? 10 : v }); } }),
			el(c.RangeControl, { label: __('Item size (px)', 'rawnaq'), value: num(a.itemSize, 48), min: 32, max: 72, onChange: function (v) { setAttributes({ itemSize: v === undefined ? 48 : v }); } }),
			el(c.RangeControl, { label: __('Item corner radius (px)', 'rawnaq'), value: num(a.itemRadius, 12), min: 0, max: 24, onChange: function (v) { setAttributes({ itemRadius: v === undefined ? 12 : v }); } }),
			el(c.ToggleControl, {
				label: __('Grow items under the mouse', 'rawnaq'),
				help: __('Seen on the site, not in the editor.', 'rawnaq'),
				checked: a.magnify !== false,
				onChange: function (v) { setAttributes({ magnify: !!v }); }
			}),
			a.magnify !== false ? el(c.RangeControl, {
				label: __('Largest size (%)', 'rawnaq'),
				value: Math.round(num(a.maxScale, 1.6) * 100),
				min: 110,
				max: 200,
				onChange: function (v) { setAttributes({ maxScale: (v || 160) / 100 }); }
			}) : null
		);

		var sidebar = el(be.InspectorControls, {}, itemPanel, agentPanel, modePanel, waPanels, layoutPanel, visPanel, stylePanel);

		function colorItem(label, key) {
			return { label: label, value: a[key], onChange: function (v) { var u = {}; u[key] = v || ''; setAttributes(u); } };
		}
		var colors = isWa ? null : el(lib.ColorPanel, {
			title: __('Dock colors', 'rawnaq'),
			colors: [
				colorItem(__('Dock background', 'rawnaq'), 'dockBg'),
				colorItem(__('Dock border', 'rawnaq'), 'dockBorder'),
				colorItem(__('Item background', 'rawnaq'), 'itemBg'),
				colorItem(__('Icons', 'rawnaq'), 'iconColor'),
				colorItem(__('Badge background', 'rawnaq'), 'badgeBg'),
				colorItem(__('Badge text', 'rawnaq'), 'badgeColor')
			]
		});

		return el(Fragment, {}, toolbar, sidebar, colors, canvas);
	}

	wp.blocks.registerBlockType('rawnaq/floating-dock', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp, window.rawnaqBlockLib);
