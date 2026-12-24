/**
 * Hub Diagram block: editor.
 *
 * The canvas shows the real diagram, drawn by the site script. Click a card or
 * the centre circle to select it; click its text again (or double-click it) to
 * type in place. The toolbar moves, copies, removes and links the selected
 * card, and the sidebar holds every field of the selected card and the
 * diagram's layout and colours.
 * Plain ES5 with wp.element.createElement, so no build step is needed.
 */
(function (wp, lib) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useRef = wp.element.useRef;
	var useEffect = wp.element.useEffect;
	var useState = wp.element.useState;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var __ = wp.i18n.__;

	var CARD_DEFAULTS = { color: '#E8793A', cardBg: '#ffffff', cardColor: '#1a1a1a' };
	var NEW_CARD_COLORS = ['#E8793A', '#D4A92A', '#26B8B8'];
	var EDITABLE = '.hd-card-label, .hd-card-desc, .hd-card-badge, .hd-center-title, .hd-center-sub';
	var FIELD_BY_CLASS = {
		'hd-card-label': 'label',
		'hd-card-desc': 'desc',
		'hd-card-badge': 'badge',
		'hd-center-title': 'centerTitle',
		'hd-center-sub': 'centerSubtitle'
	};

	function getHub(node) {
		var view = node.ownerDocument && node.ownerDocument.defaultView;
		return (view && view.HubDiagram) || window.HubDiagram;
	}

	function isJsonList(raw) {
		if (!raw) {
			return false;
		}
		try {
			return Array.isArray(JSON.parse(raw));
		} catch (e) {
			return false;
		}
	}

	/** Cards as render_hub_diagram_block() passes them to the site script. */
	function mapCards(items, prefix) {
		return items.map(function (n, i) {
			n = n || {};
			return {
				id: prefix + i,
				label: n.label || '',
				desc: n.desc || '',
				badge: n.badge || '',
				color: n.color || CARD_DEFAULTS.color,
				cardBg: n.cardBg || CARD_DEFAULTS.cardBg,
				cardColor: n.cardColor || CARD_DEFAULTS.cardColor,
				icon: n.icon || '',
				link: n.link || '',
				target: n.target === '_blank' ? '_blank' : '_self'
			};
		});
	}

	function buildConfig(a, top, bottom) {
		return {
			centerTitle: a.centerTitle || '',
			centerSubtitle: a.centerSubtitle || '',
			centerIcon: a.centerIcon || '',
			lineColor: a.lineColor || '#c2c2c2',
			seg1Color: a.seg1Color || '#E8793A',
			seg2Color: a.seg2Color || '#D4A92A',
			seg3Color: a.seg3Color || '#26B8B8',
			cardShape: a.cardShape || 'rect',
			lineStyle: a.lineStyle || 'solid',
			lineCurve: a.lineCurve || 'orthogonal',
			glowLines: a.glowLines || 'no',
			pulseEffect: a.pulseEffect || 'yes',
			showStepNumbers: !!a.showStepNumbers,
			centerStyle: a.centerStyle || 'conic',
			layoutFlow: a.layoutFlow || 'horizontal',
			export: a.showExport !== false,
			importJson: a.importJson || '',
			top: mapCards(top, 't'),
			bottom: mapCards(bottom, 'b')
		};
	}

	/** Names of the two card groups for the current layout. */
	function groupNames(flow) {
		if (flow === 'vertical') {
			return { t: __('Left column', 'rawnaq'), b: __('Right column', 'rawnaq') };
		}
		if (flow === 'radial') {
			return { t: __('First half of the circle', 'rawnaq'), b: __('Second half of the circle', 'rawnaq') };
		}
		return { t: __('Top row', 'rawnaq'), b: __('Bottom row', 'rawnaq') };
	}

	/** Text of an element being edited: <br> and block breaks become "\n". */
	function readText(node) {
		var out = '';
		Array.prototype.forEach.call(node.childNodes, function (child) {
			if (child.nodeType === 3) {
				out += child.data;
			} else if (child.nodeName === 'BR') {
				out += '\n';
			} else if (child.nodeType === 1) {
				out += (out && out.slice(-1) !== '\n' ? '\n' : '') + readText(child);
			}
		});
		return out;
	}

	function cleanText(text, multiline) {
		text = String(text).replace(/\u00a0/g, ' ').replace(/\n+$/, '');
		if (!multiline) {
			text = text.replace(/\s*\n\s*/g, ' ');
		}
		return text.trim();
	}

	function markSelection(host, key) {
		if (!host) {
			return;
		}
		Array.prototype.forEach.call(host.querySelectorAll('.rawnaq-hub-selected'), function (node) {
			node.classList.remove('rawnaq-hub-selected');
		});
		if (!key) {
			return;
		}
		var target = key === 'center'
			? host.querySelector('.hd-center')
			: host.querySelector('.hd-card[data-id="' + key + '"]');
		if (target) {
			target.classList.add('rawnaq-hub-selected');
		}
	}

	function newCard(count) {
		return {
			label: __('New card', 'rawnaq'),
			desc: '',
			badge: '',
			color: NEW_CARD_COLORS[count % NEW_CARD_COLORS.length],
			cardBg: CARD_DEFAULTS.cardBg,
			cardColor: CARD_DEFAULTS.cardColor,
			icon: '',
			link: '',
			target: '_self'
		};
	}

	function Edit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var rows = {
			t: lib.list(a, setAttributes, 'topNodesJson'),
			b: lib.list(a, setAttributes, 'botNodesJson')
		};
		var names = groupNames(a.layoutFlow);
		var usesJson = isJsonList(a.importJson);

		var hostRef = useRef(null);
		var instRef = useRef(null);
		var drawnRef = useRef(false);
		var selRef = useRef('');
		var heightRef = useRef(540);
		var handlersRef = useRef({});

		var selState = useState('');
		var selected = selState[0];
		var setSelected = selState[1];
		var tickState = useState(0);
		var tick = tickState[0];
		var setTick = tickState[1];

		// The selected card: { row: 't'|'b', index, item } or null.
		var card = null;
		if (!usesJson && /^[tb]\d+$/.test(selected)) {
			var row = selected.charAt(0);
			var index = parseInt(selected.slice(1), 10);
			if (rows[row].items[index]) {
				card = { row: row, index: index, item: rows[row].items[index] };
			}
		}
		var activeKey = props.isSelected ? (card ? selected : (selected === 'center' ? 'center' : '')) : '';
		selRef.current = activeKey;
		heightRef.current = a.height || 540;

		function select(key) {
			setSelected(key);
		}

		function commit(key, field, value) {
			var update = {};
			if (key === 'center') {
				update[field] = value;
				setAttributes(update);
				return;
			}
			var r = key.charAt(0);
			var i = parseInt(key.slice(1), 10);
			if (rows[r] && rows[r].items[i]) {
				update[field] = value;
				rows[r].patch(i, update);
			}
		}

		/** Type in place in one text part of the live diagram. */
		function startEdit(node, key) {
			var field = FIELD_BY_CLASS[Object.keys(FIELD_BY_CLASS).filter(function (cls) {
				return node.classList.contains(cls);
			})[0]];
			if (!field || node.classList.contains('rawnaq-hub-typing')) {
				return;
			}
			var multiline = field === 'centerSubtitle';
			var inst = instRef.current;
			// The site script redraws on resize; hold it while typing.
			if (inst && inst.ro) {
				inst.ro.disconnect();
			}
			var doc = node.ownerDocument;
			var cancelled = false;
			var done = false;

			if (field === 'centerSubtitle') {
				node.textContent = '';
				String(a.centerSubtitle || '').split('\n').forEach(function (part, i) {
					if (i > 0) {
						node.appendChild(doc.createElement('br'));
					}
					node.appendChild(doc.createTextNode(part));
				});
			}

			node.setAttribute('contenteditable', 'true');
			node.setAttribute('spellcheck', 'true');
			node.setAttribute('role', 'textbox');
			node.setAttribute('aria-multiline', multiline ? 'true' : 'false');
			node.classList.add('rawnaq-hub-typing');
			node.focus();
			var range = doc.createRange();
			range.selectNodeContents(node);
			var sel = doc.getSelection();
			sel.removeAllRanges();
			sel.addRange(range);

			function onKey(e) {
				// Keep the keys away from the diagram's own keyboard handling.
				e.stopPropagation();
				if (e.key === 'Escape') {
					e.preventDefault();
					cancelled = true;
					node.blur();
				} else if (e.key === 'Enter' && !(multiline && e.shiftKey)) {
					e.preventDefault();
					node.blur();
				}
			}
			function onPaste(e) {
				e.preventDefault();
				var text = (e.clipboardData || window.clipboardData).getData('text/plain') || '';
				if (!multiline) {
					text = text.replace(/\s*\n\s*/g, ' ');
				}
				doc.execCommand('insertText', false, text);
			}
			function finish() {
				if (done) {
					return;
				}
				done = true;
				node.removeEventListener('keydown', onKey);
				node.removeEventListener('paste', onPaste);
				node.removeEventListener('blur', finish);
				node.removeAttribute('contenteditable');
				node.classList.remove('rawnaq-hub-typing');
				if (!cancelled) {
					commit(key, field, cleanText(readText(node), multiline));
				}
				// Draw again, so the resize watch comes back and cancelled text is undone.
				setTick(function (n) { return n + 1; });
			}
			node.addEventListener('keydown', onKey);
			node.addEventListener('paste', onPaste);
			node.addEventListener('blur', finish);
		}

		// Read by the listeners below, which are bound once.
		handlersRef.current = {
			click: function (e) {
				var t = e.target;
				if (!t.closest || t.closest('.rawnaq-hub-typing') || t.closest('.rawnaq-diagram-export')) {
					return;
				}
				var cardEl = t.closest('.hd-card');
				var centerEl = t.closest('.hd-center');
				var textEl = t.closest(EDITABLE);
				if (cardEl) {
					// No link following and no highlight toggle in the editor.
					e.preventDefault();
					e.stopPropagation();
					if (usesJson) {
						return;
					}
					var id = cardEl.getAttribute('data-id');
					if (textEl && selRef.current === id) {
						startEdit(textEl, id);
						return;
					}
					select(id);
					return;
				}
				if (centerEl) {
					e.stopPropagation();
					if (textEl && selRef.current === 'center') {
						startEdit(textEl, 'center');
						return;
					}
					select('center');
					return;
				}
				select('');
			},
			dblclick: function (e) {
				var t = e.target;
				if (!t.closest || t.closest('.rawnaq-hub-typing')) {
					return;
				}
				var textEl = t.closest(EDITABLE);
				if (!textEl) {
					return;
				}
				e.preventDefault();
				e.stopPropagation();
				var cardEl = t.closest('.hd-card');
				if (cardEl) {
					if (usesJson) {
						return;
					}
					var id = cardEl.getAttribute('data-id');
					select(id);
					startEdit(textEl, id);
				} else if (t.closest('.hd-center')) {
					select('center');
					startEdit(textEl, 'center');
				}
			}
		};

		useEffect(function () {
			var host = hostRef.current;
			if (!host) {
				return undefined;
			}
			function onClick(e) {
				handlersRef.current.click(e);
			}
			function onDblClick(e) {
				handlersRef.current.dblclick(e);
			}
			host.addEventListener('click', onClick, true);
			host.addEventListener('dblclick', onDblClick, true);
			return function () {
				host.removeEventListener('click', onClick, true);
				host.removeEventListener('dblclick', onDblClick, true);
				if (instRef.current) {
					instRef.current.destroy();
					instRef.current = null;
				}
			};
		}, []);

		useEffect(function () {
			if (!props.isSelected && selected) {
				setSelected('');
			}
		}, [props.isSelected]);

		useEffect(function () {
			markSelection(hostRef.current, activeKey);
		}, [activeKey]);

		// Draw the diagram with the site script whenever a setting changes.
		useEffect(function () {
			var host = hostRef.current;
			if (!host) {
				return;
			}
			var Hub = getHub(host);
			if (!Hub) {
				return;
			}
			host.setAttribute('data-hub', JSON.stringify(buildConfig(a, rows.t.items, rows.b.items)));
			var inst = Hub.init(host);
			if (!inst) {
				return;
			}
			var render = inst.render;
			inst.render = function () {
				// The phone layout sets the height to auto and the wide layout then
				// clears it; give the wide layout its height back first.
				host.style.height = heightRef.current + 'px';
				var out = render.apply(inst, arguments);
				markSelection(host, selRef.current);
				return out;
			};
			if (drawnRef.current) {
				// Play the entrance animation only once, not on every change.
				inst.render(false);
				if (inst.centerEl) {
					inst.centerEl.style.animation = 'none';
				}
			} else {
				drawnRef.current = true;
				markSelection(host, selRef.current);
			}
			instRef.current = inst;
		}, [
			a.centerTitle, a.centerSubtitle, a.centerIcon, a.lineColor, a.seg1Color, a.seg2Color, a.seg3Color,
			a.cardShape, a.lineStyle, a.lineCurve, a.glowLines, a.pulseEffect, a.showStepNumbers, a.centerStyle,
			a.layoutFlow, a.showExport, a.importJson, a.topNodesJson, a.botNodesJson, a.height, tick
		]);

		// ── Card actions ─────────────────────────────────────────────────

		function moveCard(dir) {
			var to = card.index + dir;
			if (to < 0 || to >= rows[card.row].items.length) {
				return;
			}
			rows[card.row].move(card.index, dir);
			select(card.row + to);
		}

		function duplicateCard() {
			rows[card.row].duplicate(card.index);
			select(card.row + (card.index + 1));
		}

		function removeCard() {
			rows[card.row].remove(card.index);
			select('');
		}

		function switchRow() {
			var other = card.row === 't' ? 'b' : 't';
			var nextFrom = rows[card.row].items.slice();
			var moved = nextFrom.splice(card.index, 1)[0];
			var nextTo = rows[other].items.concat([moved]);
			var update = {};
			update[card.row === 't' ? 'topNodesJson' : 'botNodesJson'] = JSON.stringify(nextFrom);
			update[other === 't' ? 'topNodesJson' : 'botNodesJson'] = JSON.stringify(nextTo);
			setAttributes(update);
			select(other + (nextTo.length - 1));
		}

		function addCard(row) {
			var count = rows.t.items.length + rows.b.items.length;
			rows[row].add(newCard(count));
			select(row + rows[row].items.length);
		}

		function patchCard(obj) {
			rows[card.row].patch(card.index, obj);
		}

		// ── Toolbar ──────────────────────────────────────────────────────

		var cardTools = card ? el(c.ToolbarGroup, { label: __('Card', 'rawnaq') },
			el(c.ToolbarButton, {
				icon: 'arrow-left-alt2',
				label: __('Move card earlier', 'rawnaq'),
				disabled: card.index === 0,
				onClick: function () { moveCard(-1); }
			}),
			el(c.ToolbarButton, {
				icon: 'arrow-right-alt2',
				label: __('Move card later', 'rawnaq'),
				disabled: card.index >= rows[card.row].items.length - 1,
				onClick: function () { moveCard(1); }
			}),
			el(c.ToolbarButton, {
				icon: 'randomize',
				label: card.row === 't'
					? wp.i18n.sprintf(__('Move to %s', 'rawnaq'), names.b)
					: wp.i18n.sprintf(__('Move to %s', 'rawnaq'), names.t),
				onClick: switchRow
			}),
			el(c.ToolbarButton, {
				icon: 'admin-page',
				label: __('Duplicate card', 'rawnaq'),
				onClick: duplicateCard
			}),
			el(c.ToolbarButton, {
				icon: 'trash',
				label: __('Remove card', 'rawnaq'),
				onClick: removeCard
			})
		) : null;

		var AddMenu = c.ToolbarDropdownMenu || c.DropdownMenu;
		var toolbar = el(Fragment, {},
			el(be.BlockControls, { group: 'block' }, cardTools),
			el(be.BlockControls, { group: 'other' },
				card ? el(lib.LinkButton, {
					label: __('Card link', 'rawnaq'),
					url: card.item.link,
					newTab: card.item.target === '_blank',
					onChange: function (v) {
						patchCard({ link: v.url || '', target: v.newTab ? '_blank' : '_self' });
					}
				}) : null,
				usesJson ? null : el(AddMenu, {
					icon: 'plus',
					label: __('Add card', 'rawnaq'),
					controls: [
						{ title: wp.i18n.sprintf(__('Add card to %s', 'rawnaq'), names.t), icon: 'plus', onClick: function () { addCard('t'); } },
						{ title: wp.i18n.sprintf(__('Add card to %s', 'rawnaq'), names.b), icon: 'plus', onClick: function () { addCard('b'); } }
					]
				})
			)
		);

		// ── Sidebar ──────────────────────────────────────────────────────

		var cardPanel = card ? el(Fragment, {},
			el(c.PanelBody, { title: __('Selected card', 'rawnaq'), initialOpen: true },
				el(c.TextControl, {
					label: __('Label', 'rawnaq'),
					value: card.item.label || '',
					onChange: function (v) { patchCard({ label: v }); }
				}),
				el(c.TextareaControl, {
					label: __('Description', 'rawnaq'),
					help: __('A short line under the label.', 'rawnaq'),
					value: card.item.desc || '',
					rows: 2,
					onChange: function (v) { patchCard({ desc: v }); }
				}),
				el(c.TextControl, {
					label: __('Badge', 'rawnaq'),
					help: __('A short tag such as 01 or New. Empty shows the step number when step numbers are on.', 'rawnaq'),
					value: card.item.badge || '',
					onChange: function (v) { patchCard({ badge: v }); }
				}),
				el(c.BaseControl, { label: __('Icon', 'rawnaq'), id: 'rawnaq-hub-card-icon' },
					el(lib.IconPicker, {
						value: card.item.icon || '',
						onChange: function (v) { patchCard({ icon: v }); }
					})
				),
				el(c.TextControl, {
					label: __('Link', 'rawnaq'),
					type: 'url',
					value: card.item.link || '',
					placeholder: 'https://',
					onChange: function (v) { patchCard({ link: v }); }
				}),
				el(c.ToggleControl, {
					label: __('Open link in a new tab', 'rawnaq'),
					checked: card.item.target === '_blank',
					onChange: function (v) { patchCard({ target: v ? '_blank' : '_self' }); }
				})
			),
			el(be.PanelColorSettings, {
				title: __('Selected card colors', 'rawnaq'),
				enableAlpha: true,
				colorSettings: [
					{ label: __('Accent bar', 'rawnaq'), value: card.item.color, onChange: function (v) { patchCard({ color: v || '' }); } },
					{ label: __('Card background', 'rawnaq'), value: card.item.cardBg, onChange: function (v) { patchCard({ cardBg: v || '' }); } },
					{ label: __('Text and icon', 'rawnaq'), value: card.item.cardColor, onChange: function (v) { patchCard({ cardColor: v || '' }); } }
				]
			})
		) : null;

		function cardList(row) {
			var items = rows[row].items;
			return el('div', { className: 'rawnaq-hub-card-list' },
				el('p', { className: 'rawnaq-hub-card-list__title' }, names[row]),
				items.map(function (item, i) {
					var key = row + i;
					return el('div', { key: key, className: 'rawnaq-hub-card-list__row' + (key === activeKey ? ' is-selected' : '') },
						el('span', {
							className: 'rawnaq-hub-card-list__swatch',
							style: { background: (item && item.color) || CARD_DEFAULTS.color },
							'aria-hidden': 'true'
						}),
						el(c.Button, {
							variant: 'tertiary',
							className: 'rawnaq-hub-card-list__label',
							isPressed: key === activeKey,
							onClick: function () { select(key); }
						}, (item && item.label) || __('(no label)', 'rawnaq')),
						el(lib.ItemActions, {
							index: i,
							count: items.length,
							label: (item && item.label) || __('Card', 'rawnaq'),
							onMove: function (dir) { rows[row].move(i, dir); select(row + (i + dir)); },
							onDuplicate: function () { rows[row].duplicate(i); select(row + (i + 1)); },
							onRemove: function () { rows[row].remove(i); select(''); }
						})
					);
				}),
				el(c.Button, {
					variant: 'secondary',
					icon: 'plus',
					onClick: function () { addCard(row); }
				}, wp.i18n.sprintf(__('Add card to %s', 'rawnaq'), names[row]))
			);
		}

		var sidebar = el(be.InspectorControls, {},
			cardPanel,
			el(c.PanelBody, { title: __('Center circle', 'rawnaq'), initialOpen: !card },
				el(c.TextControl, {
					label: __('Title', 'rawnaq'),
					value: a.centerTitle || '',
					onChange: function (v) { setAttributes({ centerTitle: v }); }
				}),
				el(c.TextareaControl, {
					label: __('Subtitle', 'rawnaq'),
					help: __('Each line shows on its own line.', 'rawnaq'),
					value: a.centerSubtitle || '',
					rows: 2,
					onChange: function (v) { setAttributes({ centerSubtitle: v }); }
				}),
				el(c.BaseControl, { label: __('Icon', 'rawnaq'), id: 'rawnaq-hub-center-icon' },
					el(lib.IconPicker, {
						value: a.centerIcon || '',
						onChange: function (v) { setAttributes({ centerIcon: v }); }
					})
				),
				el(c.SelectControl, {
					label: __('Ring style', 'rawnaq'),
					value: a.centerStyle || 'conic',
					options: [
						{ label: __('Three colour segments', 'rawnaq'), value: 'conic' },
						{ label: __('One solid colour', 'rawnaq'), value: 'solid' }
					],
					onChange: function (v) { setAttributes({ centerStyle: v }); }
				}),
				el(c.ToggleControl, {
					label: __('Pulse ring', 'rawnaq'),
					checked: a.pulseEffect !== 'no',
					onChange: function (v) { setAttributes({ pulseEffect: v ? 'yes' : 'no' }); }
				})
			),
			el(c.PanelBody, { title: __('Cards', 'rawnaq'), initialOpen: false },
				usesJson
					? el(c.Notice, { status: 'warning', isDismissible: false },
						__('The cards come from the JSON import below. Clear it to edit the cards here.', 'rawnaq'))
					: el(Fragment, {}, cardList('t'), cardList('b'))
			),
			el(c.PanelBody, { title: __('Layout and lines', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('Layout', 'rawnaq'),
					value: a.layoutFlow || 'horizontal',
					options: [
						{ label: __('Rows above and below', 'rawnaq'), value: 'horizontal' },
						{ label: __('Columns left and right', 'rawnaq'), value: 'vertical' },
						{ label: __('Circle around the center', 'rawnaq'), value: 'radial' }
					],
					onChange: function (v) { setAttributes({ layoutFlow: v }); }
				}),
				el(c.RangeControl, {
					label: __('Height (px)', 'rawnaq'),
					help: __('On phones the diagram becomes a list and takes the height it needs.', 'rawnaq'),
					value: a.height || 540,
					min: 300,
					max: 900,
					onChange: function (v) { setAttributes({ height: v || 540 }); }
				}),
				el(c.SelectControl, {
					label: __('Card shape', 'rawnaq'),
					value: a.cardShape || 'rect',
					options: [
						{ label: __('Rectangle', 'rawnaq'), value: 'rect' },
						{ label: __('Pill', 'rawnaq'), value: 'pill' },
						{ label: __('Outline', 'rawnaq'), value: 'outline' }
					],
					onChange: function (v) { setAttributes({ cardShape: v }); }
				}),
				el(c.ToggleControl, {
					label: __('Step numbers on cards', 'rawnaq'),
					checked: !!a.showStepNumbers,
					onChange: function (v) { setAttributes({ showStepNumbers: !!v }); }
				}),
				el(c.SelectControl, {
					label: __('Line path', 'rawnaq'),
					value: a.lineCurve || 'orthogonal',
					options: [
						{ label: __('Right angles', 'rawnaq'), value: 'orthogonal' },
						{ label: __('Curves', 'rawnaq'), value: 'bezier' },
						{ label: __('Straight', 'rawnaq'), value: 'straight' }
					],
					onChange: function (v) { setAttributes({ lineCurve: v }); }
				}),
				el(c.SelectControl, {
					label: __('Line style', 'rawnaq'),
					value: a.lineStyle || 'solid',
					options: [
						{ label: __('Solid', 'rawnaq'), value: 'solid' },
						{ label: __('Dashed', 'rawnaq'), value: 'dashed' },
						{ label: __('Dotted', 'rawnaq'), value: 'dotted' }
					],
					onChange: function (v) { setAttributes({ lineStyle: v }); }
				}),
				el(c.ToggleControl, {
					label: __('Glow moving along the lines', 'rawnaq'),
					checked: a.glowLines === 'yes',
					onChange: function (v) { setAttributes({ glowLines: v ? 'yes' : 'no' }); }
				}),
				el(c.ToggleControl, {
					label: __('PNG / SVG download buttons', 'rawnaq'),
					checked: a.showExport !== false,
					onChange: function (v) { setAttributes({ showExport: !!v }); }
				})
			),
			el(c.PanelBody, { title: __('JSON import', 'rawnaq'), initialOpen: false },
				el(c.TextareaControl, {
					label: __('Cards as JSON', 'rawnaq'),
					help: __('Optional. A JSON list of cards replaces the cards above; the first half goes to the first group. Leave empty to use the cards above.', 'rawnaq'),
					value: a.importJson || '',
					placeholder: '[{"label":"Step 1","color":"#E8793A"}]',
					onChange: function (v) { setAttributes({ importJson: v }); }
				})
			)
		);

		var colors = el(lib.ColorPanel, {
			title: __('Diagram colors', 'rawnaq'),
			colors: [
				{ label: __('Lines', 'rawnaq'), value: a.lineColor, onChange: function (v) { setAttributes({ lineColor: v }); } },
				{ label: a.centerStyle === 'solid' ? __('Ring', 'rawnaq') : __('Ring segment 1', 'rawnaq'), value: a.seg1Color, onChange: function (v) { setAttributes({ seg1Color: v }); } },
				a.centerStyle === 'solid' ? null : { label: __('Ring segment 2', 'rawnaq'), value: a.seg2Color, onChange: function (v) { setAttributes({ seg2Color: v }); } },
				a.centerStyle === 'solid' ? null : { label: __('Ring segment 3', 'rawnaq'), value: a.seg3Color, onChange: function (v) { setAttributes({ seg3Color: v }); } }
			]
		});

		// ── Canvas ───────────────────────────────────────────────────────

		var blockProps = be.useBlockProps({ className: 'rawnaq-hub-editor' });
		var hint = null;
		if (props.isSelected) {
			hint = el('p', { className: 'rawnaq-hub-hint' }, usesJson
				? __('The cards come from the JSON import. Edit them there, or clear it to edit the cards here.', 'rawnaq')
				: __('Click a card or the circle to select it, then click its text to type. Enter saves, Esc cancels.', 'rawnaq'));
		}

		return el(Fragment, {},
			toolbar,
			sidebar,
			colors,
			el('div', blockProps,
				el('div', {
					ref: hostRef,
					className: 'hub-diagram-host',
					style: { height: (a.height || 540) + 'px' }
				}),
				hint
			)
		);
	}

	wp.blocks.registerBlockType('rawnaq/hub-diagram', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp, window.rawnaqBlockLib);
