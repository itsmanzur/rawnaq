/**
 * Flow Chart block: editor.
 *
 * The canvas shows the real chart, drawn by the site script in a part of the
 * canvas React does not manage. Click a node to select it; click its title or
 * role again (or double-click) to type in place. In freeform mode a node is
 * dragged into place. The toolbar adds child and sibling nodes, reorders,
 * copies, removes, links and gives the node an image; the sidebar holds every
 * field of the selected node and the chart settings.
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

	// Sizes the site script lays freeform charts out with.
	var NODE_W = 150;
	var NODE_H = 72;
	var FREEFORM_W = 900;
	var FREEFORM_H = 560;
	var DRAG_START = 4;

	var EDITABLE = '.rawnaq-flow-title, .rawnaq-flow-role';
	var FIELD_BY_CLASS = { 'rawnaq-flow-title': 'title', 'rawnaq-flow-role': 'role' };

	function sanitizeKey(value) {
		return String(value === undefined || value === null ? '' : value).toLowerCase().replace(/[^a-z0-9_\-]/g, '');
	}

	/**
	 * Node ids as render_flow_chart_block() makes them: sanitised, empty ones
	 * named node-N, repeats given -2, -3...
	 */
	function cleanIds(items) {
		var seen = {};
		return items.map(function (item, i) {
			var id = sanitizeKey(item && item.id !== undefined ? item.id : 'node-' + (i + 1));
			if (!id) {
				id = 'node-' + (i + 1);
			}
			var base = id;
			var n = 2;
			while (seen[id]) {
				id = base + '-' + n;
				n++;
			}
			seen[id] = true;
			return id;
		});
	}

	/** Index of each node's parent, or -1 for a root. */
	function parentIndexes(items, ids) {
		var byId = {};
		ids.forEach(function (id, i) { byId[id] = i; });
		return items.map(function (item, i) {
			var p = sanitizeKey(item && item.parent);
			if (!p || p === ids[i] || byId[p] === undefined) {
				return -1;
			}
			return byId[p];
		});
	}

	/** Indexes below a node (children, their children...). */
	function descendantsOf(index, parents) {
		var out = {};
		var changed = true;
		out[index] = true;
		while (changed) {
			changed = false;
			parents.forEach(function (p, i) {
				if (p !== -1 && out[p] && !out[i]) {
					out[i] = true;
					changed = true;
				}
			});
		}
		delete out[index];
		return out;
	}

	function depthOf(index, parents) {
		var depth = 0;
		var guard = {};
		var p = parents[index];
		while (p !== -1 && p !== undefined && !guard[p] && depth < 20) {
			guard[p] = true;
			depth++;
			p = parents[p];
		}
		return depth;
	}

	function num(value, fallback) {
		var n = typeof value === 'number' ? value : parseFloat(value);
		return isNaN(n) ? fallback : n;
	}

	/** Nodes for the site script; ids become e0, e1... so a click maps to an index. */
	function chartNodes(items) {
		var ids = cleanIds(items);
		var parents = parentIndexes(items, ids);
		return items.map(function (n, i) {
			n = n || {};
			return {
				id: 'e' + i,
				parent: parents[i] === -1 ? '' : 'e' + parents[i],
				title: n.title || '',
				role: n.role || '',
				icon: n.icon || '',
				image: n.image || n.imageUrl || '',
				edgeLabel: n.edgeLabel || '',
				lane: n.lane || '',
				detail: n.detail || '',
				link: '',
				decision: !!n.decision,
				x: Math.max(0, Math.min(100, num(n.x, num(n.x_pos, 10)))),
				y: Math.max(0, Math.min(100, num(n.y, num(n.y_pos, 10))))
			};
		});
	}

	function uniqueId(items, base) {
		var ids = cleanIds(items);
		var taken = {};
		ids.forEach(function (id) { taken[id] = true; });
		base = sanitizeKey(base) || 'node';
		var n = items.length + 1;
		var id = base + '-' + n;
		while (taken[id]) {
			n++;
			id = base + '-' + n;
		}
		return id;
	}

	function newNode(items, parentId) {
		return {
			id: uniqueId(items, 'node'),
			parent: parentId || '',
			title: __('New step', 'rawnaq'),
			role: '',
			icon: '',
			image: '',
			imageId: 0,
			detail: '',
			link: '',
			decision: false,
			x: 20,
			y: 20
		};
	}

	function readText(node) {
		return String(node.textContent || '').replace(/\u00a0/g, ' ').replace(/\s*\n\s*/g, ' ').trim();
	}

	/** In the editor a node is a div: typing inside a button is unreliable. */
	function nodesToDivs(root) {
		Array.prototype.forEach.call(root.querySelectorAll('.rawnaq-flow-node'), function (node) {
			if (node.tagName === 'DIV') {
				return;
			}
			var div = node.ownerDocument.createElement('div');
			Array.prototype.forEach.call(node.attributes, function (attr) {
				if (attr.name !== 'href' && attr.name !== 'type') {
					div.setAttribute(attr.name, attr.value);
				}
			});
			div.setAttribute('role', 'button');
			div.setAttribute('tabindex', '0');
			while (node.firstChild) {
				div.appendChild(node.firstChild);
			}
			node.parentNode.replaceChild(div, node);
		});
	}

	function markSelection(root, index) {
		if (!root) {
			return;
		}
		Array.prototype.forEach.call(root.querySelectorAll('.rawnaq-flow-selected'), function (node) {
			node.classList.remove('rawnaq-flow-selected');
		});
		if (index < 0) {
			return;
		}
		var target = root.querySelector('.rawnaq-flow-node[data-id="e' + index + '"]');
		if (target) {
			target.classList.add('rawnaq-flow-selected');
		}
	}

	function rootStyle(a) {
		return {
			'--fc-amber': a.accentColor || '#FBBF24',
			'--fc-indigo': a.rootColorFrom || '#4338CA',
			'--fc-violet': a.rootColorTo || '#7C3AED',
			'--fc-line': a.lineColor || '#E6E2F0',
			'--fc-panel': a.nodeBg || '#ffffff',
			'--fc-radius': num(a.nodeRadius, 14) + 'px',
			'--fc-avatar': num(a.avatarSize, 30) + 'px',
			'--fc-avatar-gap': num(a.avatarGap, 8) + 'px',
			'--fc-avatar-bg': a.avatarBg || '#FEF3C7',
			'--fc-avatar-icon': a.avatarIconColor || '#92400E',
			'--fc-avatar-icon-size': num(a.avatarIconSize, 14) + 'px',
			'--fc-avatar-border': a.avatarBorderColor || 'transparent',
			'--fc-avatar-border-w': num(a.avatarBorderWidth, 0) + 'px',
			'--fc-avatar-fit': a.avatarObjectFit || 'cover'
		};
	}

	function avatarShapeOf(a) {
		var s = a.avatarShape || 'rounded';
		return (s === 'circle' || s === 'square') ? s : 'rounded';
	}

	function Edit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var nodes = lib.list(a, setAttributes, 'nodesJson');
		var items = nodes.items;
		var ids = cleanIds(items);
		var parents = parentIndexes(items, ids);
		var isUsers = a.dataSource === 'wp_users';
		var mode = a.mode === 'process' || a.mode === 'freeform' ? a.mode : 'org';

		var hostRef = useRef(null);
		var rootRef = useRef(null);
		var drawnRef = useRef(false);
		var selRef = useRef(-1);
		var handlersRef = useRef({});
		var dragRef = useRef(null);

		var selState = useState(-1);
		var selected = selState[0];
		var setSelected = selState[1];
		var tickState = useState(0);
		var tick = tickState[0];
		var setTick = tickState[1];
		var usersState = useState(null);
		var usersNodes = usersState[0];
		var setUsersNodes = usersState[1];

		var node = (!isUsers && props.isSelected && items[selected]) ? items[selected] : null;
		var activeIndex = node ? selected : -1;
		selRef.current = activeIndex;

		function select(index) {
			setSelected(index);
		}

		function patchNode(index, obj) {
			nodes.patch(index, obj);
		}

		/** Type in place in a node's title or role. */
		function startEdit(textEl, index) {
			var field = FIELD_BY_CLASS[Object.keys(FIELD_BY_CLASS).filter(function (cls) {
				return textEl.classList.contains(cls);
			})[0]];
			if (!field || textEl.classList.contains('rawnaq-flow-typing')) {
				return;
			}
			var doc = textEl.ownerDocument;
			var cancelled = false;
			var done = false;
			textEl.setAttribute('contenteditable', 'true');
			textEl.setAttribute('role', 'textbox');
			textEl.setAttribute('aria-multiline', 'false');
			textEl.classList.add('rawnaq-flow-typing');
			textEl.focus();
			var range = doc.createRange();
			range.selectNodeContents(textEl);
			var sel = doc.getSelection();
			sel.removeAllRanges();
			sel.addRange(range);

			function onKey(e) {
				e.stopPropagation();
				if (e.key === 'Escape') {
					e.preventDefault();
					cancelled = true;
					textEl.blur();
				} else if (e.key === 'Enter') {
					e.preventDefault();
					textEl.blur();
				}
			}
			function onPaste(e) {
				e.preventDefault();
				var text = (e.clipboardData || window.clipboardData).getData('text/plain') || '';
				doc.execCommand('insertText', false, text.replace(/\s*\n\s*/g, ' '));
			}
			function finish() {
				if (done) {
					return;
				}
				done = true;
				textEl.removeEventListener('keydown', onKey);
				textEl.removeEventListener('paste', onPaste);
				textEl.removeEventListener('blur', finish);
				textEl.removeAttribute('contenteditable');
				textEl.classList.remove('rawnaq-flow-typing');
				if (!cancelled && items[index]) {
					var update = {};
					update[field] = readText(textEl);
					patchNode(index, update);
				}
				setTick(function (n) { return n + 1; });
			}
			textEl.addEventListener('keydown', onKey);
			textEl.addEventListener('paste', onPaste);
			textEl.addEventListener('blur', finish);
		}

		function indexOfNode(nodeEl) {
			var id = nodeEl.getAttribute('data-id') || '';
			return /^e\d+$/.test(id) ? parseInt(id.slice(1), 10) : -1;
		}

		// Read by the listeners below, which are bound once.
		handlersRef.current = {
			click: function (e) {
				var t = e.target;
				if (dragRef.current && dragRef.current.moved) {
					// The click that ends a drag.
					dragRef.current = null;
					e.preventDefault();
					e.stopPropagation();
					return;
				}
				if (!t.closest || t.closest('.rawnaq-flow-typing') || t.closest('.rawnaq-diagram-export')) {
					return;
				}
				var nodeEl = t.closest('.rawnaq-flow-node');
				if (!nodeEl) {
					if (t.closest('.rawnaq-flow-canvas, .rawnaq-flow-stage')) {
						select(-1);
					}
					return;
				}
				e.preventDefault();
				e.stopPropagation();
				if (isUsers) {
					return;
				}
				dragRef.current = null;
				var index = indexOfNode(nodeEl);
				var textEl = t.closest(EDITABLE);
				if (textEl && selRef.current === index) {
					startEdit(textEl, index);
					return;
				}
				select(index);
			},
			dblclick: function (e) {
				var t = e.target;
				if (!t.closest || isUsers || t.closest('.rawnaq-flow-typing')) {
					return;
				}
				var textEl = t.closest(EDITABLE);
				var nodeEl = t.closest('.rawnaq-flow-node');
				if (!textEl || !nodeEl) {
					return;
				}
				e.preventDefault();
				e.stopPropagation();
				var index = indexOfNode(nodeEl);
				select(index);
				startEdit(textEl, index);
			},
			pointerdown: function (e) {
				if (isUsers || mode !== 'freeform' || e.button !== 0) {
					return;
				}
				var t = e.target;
				if (!t.closest || t.closest('.rawnaq-flow-typing')) {
					return;
				}
				var nodeEl = t.closest('.rawnaq-flow-node');
				if (!nodeEl) {
					return;
				}
				dragRef.current = {
					el: nodeEl,
					index: indexOfNode(nodeEl),
					x0: e.clientX,
					y0: e.clientY,
					left: parseFloat(nodeEl.style.left) || 0,
					top: parseFloat(nodeEl.style.top) || 0,
					moved: false
				};
			},
			pointermove: function (e) {
				var d = dragRef.current;
				if (!d || d.done) {
					return;
				}
				var dx = e.clientX - d.x0;
				var dy = e.clientY - d.y0;
				if (!d.moved && Math.abs(dx) < DRAG_START && Math.abs(dy) < DRAG_START) {
					return;
				}
				d.moved = true;
				e.preventDefault();
				d.el.classList.add('rawnaq-flow-dragging');
				d.el.style.left = Math.max(0, Math.min(FREEFORM_W - NODE_W, d.left + dx)) + 'px';
				d.el.style.top = Math.max(0, Math.min(FREEFORM_H - NODE_H, d.top + dy)) + 'px';
			},
			pointerup: function () {
				var d = dragRef.current;
				if (!d || d.done) {
					return;
				}
				d.done = true;
				if (!d.moved) {
					dragRef.current = null;
					return;
				}
				var x = (parseFloat(d.el.style.left) || 0) / (FREEFORM_W - NODE_W) * 100;
				var y = (parseFloat(d.el.style.top) || 0) / (FREEFORM_H - NODE_H) * 100;
				x = Math.round(x * 10) / 10;
				y = Math.round(y * 10) / 10;
				if (items[d.index]) {
					var update = { x: x, y: y };
					if (items[d.index].x_pos !== undefined) {
						update.x_pos = x;
						update.y_pos = y;
					}
					patchNode(d.index, update);
					select(d.index);
				}
			}
		};

		// The chart root lives outside React; the site script owns its inside.
		useEffect(function () {
			var host = hostRef.current;
			if (!host) {
				return undefined;
			}
			var doc = host.ownerDocument;
			var root = doc.createElement('div');
			root.innerHTML = '<div class="rawnaq-flow-viewport"><div class="rawnaq-flow-stage is-responsive"></div></div>';
			host.appendChild(root);
			rootRef.current = root;

			function on(name) {
				return function (e) { handlersRef.current[name](e); };
			}
			var onClick = on('click');
			var onDbl = on('dblclick');
			var onDown = on('pointerdown');
			var onMove = on('pointermove');
			var onUp = on('pointerup');
			host.addEventListener('click', onClick, true);
			host.addEventListener('dblclick', onDbl, true);
			host.addEventListener('pointerdown', onDown, true);
			doc.addEventListener('pointermove', onMove);
			doc.addEventListener('pointerup', onUp);
			return function () {
				host.removeEventListener('click', onClick, true);
				host.removeEventListener('dblclick', onDbl, true);
				host.removeEventListener('pointerdown', onDown, true);
				doc.removeEventListener('pointermove', onMove);
				doc.removeEventListener('pointerup', onUp);
			};
		}, []);

		// Users mode: preview the real list from the server.
		useEffect(function () {
			if (!isUsers) {
				return undefined;
			}
			var live = true;
			var timer = setTimeout(function () {
				wp.apiFetch({
					path: '/wp/v2/block-renderer/rawnaq/flow-chart?context=edit',
					method: 'POST',
					data: { attributes: { dataSource: 'wp_users', usersRole: a.usersRole || '', usersNumber: a.usersNumber || 20, mode: a.mode || 'org' } }
				}).then(function (res) {
					if (!live) {
						return;
					}
					var html = (res && res.rendered) || '';
					var doc = new window.DOMParser().parseFromString(html, 'text/html');
					var found = doc.querySelector('[data-flow]');
					var cfg = null;
					try {
						cfg = found ? JSON.parse(decodeURIComponent(found.getAttribute('data-flow'))) : null;
					} catch (err) {
						cfg = null;
					}
					setUsersNodes((cfg && cfg.nodes) || []);
				}).catch(function () {
					if (live) {
						setUsersNodes([]);
					}
				});
			}, 400);
			return function () {
				live = false;
				clearTimeout(timer);
			};
		}, [isUsers, a.usersRole, a.usersNumber, a.mode]);

		useEffect(function () {
			if (!props.isSelected && selected !== -1) {
				setSelected(-1);
			}
		}, [props.isSelected]);

		useEffect(function () {
			markSelection(rootRef.current, activeIndex);
		}, [activeIndex]);

		// Draw the chart with the site script whenever a setting changes.
		useEffect(function () {
			var root = rootRef.current;
			if (!root || typeof window.rawnaqFlowChartMount !== 'function') {
				return;
			}
			var shape = a.shape === 'hexagon' ? 'hex' : (a.shape || 'rect');
			var chart = isUsers ? (usersNodes || []) : chartNodes(items);
			var cfg = {
				mode: isUsers && mode === 'freeform' ? 'org' : mode,
				connector: a.connector || 'curved',
				direction: a.direction || 'tb',
				shape: shape,
				avatarShape: avatarShapeOf(a),
				zoom: false,
				export: a.showExport !== false,
				nodes: chart
			};
			root.className = 'rawnaq-flow-chart avatar-' + avatarShapeOf(a) + (a.avatarShadow ? ' has-avatar-shadow' : '') +
				' rawnaq-flow-editing' + (drawnRef.current ? ' rawnaq-flow-settled' : '') + (mode === 'freeform' && !isUsers ? ' is-freeform-editing' : '');
			var style = rootStyle(a);
			Object.keys(style).forEach(function (key) {
				root.style.setProperty(key, style[key]);
			});
			root.setAttribute('data-flow', encodeURIComponent(JSON.stringify(cfg)));
			window.rawnaqFlowChartMount(root);
			nodesToDivs(root);
			markSelection(root, selRef.current);
			if (!drawnRef.current && chart.length) {
				drawnRef.current = true;
				// Only the first draw plays the entrance animation.
				setTimeout(function () {
					root.classList.add('rawnaq-flow-settled');
				}, 1200);
			}
		}, [
			a.nodesJson, a.mode, a.connector, a.direction, a.shape, a.avatarShape, a.avatarSize, a.avatarGap, a.avatarBg,
			a.avatarIconColor, a.avatarIconSize, a.avatarBorderColor, a.avatarBorderWidth, a.avatarObjectFit, a.avatarShadow,
			a.showExport, a.accentColor, a.rootColorFrom, a.rootColorTo, a.lineColor, a.nodeBg, a.nodeRadius,
			isUsers, usersNodes, tick
		]);

		// ── Node actions ─────────────────────────────────────────────────

		function addChild(index) {
			var parentId = index >= 0 ? ids[index] : (ids[parents.indexOf(-1)] || '');
			var item = newNode(items, parentId);
			if (index >= 0 && mode === 'freeform') {
				item.x = Math.min(100, num(items[index].x, 10) + 5);
				item.y = Math.min(100, num(items[index].y, 10) + 20);
			}
			nodes.add(item);
			select(items.length);
		}

		function addSibling(index) {
			var p = parents[index];
			var item = newNode(items, p === -1 ? '' : ids[p]);
			if (mode === 'freeform') {
				item.x = Math.min(100, num(items[index].x, 10) + 20);
				item.y = num(items[index].y, 10);
			}
			nodes.add(item, index + 1);
			select(index + 1);
		}

		function duplicateNode(index) {
			var copy = JSON.parse(JSON.stringify(items[index]));
			copy.id = uniqueId(items, ids[index].replace(/-\d+$/, ''));
			if (mode === 'freeform') {
				copy.x = Math.min(100, num(copy.x, 10) + 4);
				copy.y = Math.min(100, num(copy.y, 10) + 4);
			}
			nodes.add(copy, index + 1);
			select(index + 1);
		}

		/** Remove a node; its children move up to its parent. */
		function removeNode(index) {
			var p = parents[index];
			var up = p === -1 ? '' : ids[p];
			var next = [];
			items.forEach(function (item, i) {
				if (i === index) {
					return;
				}
				next.push(parents[i] === index ? Object.assign({}, item, { parent: up }) : item);
			});
			nodes.set(next);
			select(-1);
		}

		function moveNode(index, dir) {
			var to = index + dir;
			if (to < 0 || to >= items.length) {
				return;
			}
			nodes.move(index, dir);
			select(to);
		}

		/** Rename a node and keep its children pointing at it. */
		function renameNode(index, value) {
			var oldId = ids[index];
			var next = items.map(function (item, i) {
				if (i === index) {
					return Object.assign({}, item, { id: value });
				}
				if (parents[i] === index) {
					return Object.assign({}, item, { parent: sanitizeKey(value) || oldId });
				}
				return item;
			});
			nodes.set(next);
		}

		// ── Toolbar ──────────────────────────────────────────────────────

		var toolbar = null;
		if (!isUsers) {
			toolbar = el(Fragment, {},
				el(be.BlockControls, { group: 'block' },
					node ? el(c.ToolbarGroup, { label: __('Node', 'rawnaq') },
						el(c.ToolbarButton, { icon: 'networking', label: __('Add child node', 'rawnaq'), onClick: function () { addChild(activeIndex); } }),
						el(c.ToolbarButton, { icon: 'plus', label: __('Add node next to it', 'rawnaq'), onClick: function () { addSibling(activeIndex); } }),
						el(c.ToolbarButton, { icon: 'arrow-left-alt2', label: __('Move node earlier', 'rawnaq'), disabled: activeIndex === 0, onClick: function () { moveNode(activeIndex, -1); } }),
						el(c.ToolbarButton, { icon: 'arrow-right-alt2', label: __('Move node later', 'rawnaq'), disabled: activeIndex >= items.length - 1, onClick: function () { moveNode(activeIndex, 1); } }),
						el(c.ToolbarButton, { icon: 'admin-page', label: __('Duplicate node', 'rawnaq'), onClick: function () { duplicateNode(activeIndex); } }),
						el(c.ToolbarButton, { icon: 'trash', label: __('Remove node', 'rawnaq'), disabled: items.length <= 1, onClick: function () { removeNode(activeIndex); } })
					) : el(c.ToolbarGroup, {},
						el(c.ToolbarButton, { icon: 'plus', label: __('Add node', 'rawnaq'), onClick: function () { addChild(-1); } })
					)
				),
				node ? el(be.BlockControls, { group: 'other' },
					el(lib.LinkButton, {
						label: __('Node link', 'rawnaq'),
						url: node.link,
						withNewTab: false,
						onChange: function (v) { patchNode(activeIndex, { link: v.url || '' }); }
					}),
					el(lib.MediaButtons, {
						url: node.image || node.imageUrl || '',
						id: node.imageId || 0,
						label: __('Add image', 'rawnaq'),
						onSelect: function (media) {
							patchNode(activeIndex, { image: media.url || '', imageUrl: media.url || '', imageId: media.id || 0 });
						},
						onRemove: function () {
							patchNode(activeIndex, { image: '', imageUrl: '', imageId: 0 });
						}
					}),
					el(c.ToolbarButton, {
						icon: 'editor-help',
						label: __('Decision node', 'rawnaq'),
						isPressed: !!node.decision,
						onClick: function () { patchNode(activeIndex, { decision: !node.decision }); }
					})
				) : null
			);
		}

		// ── Sidebar ──────────────────────────────────────────────────────

		var nodePanel = null;
		if (node) {
			var below = descendantsOf(activeIndex, parents);
			var parentOptions = [{ label: __('None (top of the chart)', 'rawnaq'), value: '' }].concat(
				items.map(function (item, i) {
					if (i === activeIndex || below[i]) {
						return null;
					}
					return { label: ((item && item.title) || ids[i]) + ' (' + ids[i] + ')', value: ids[i] };
				}).filter(Boolean)
			);
			nodePanel = el(c.PanelBody, { title: __('Selected node', 'rawnaq'), initialOpen: true },
				el(c.TextControl, { label: __('Title', 'rawnaq'), value: node.title || '', onChange: function (v) { patchNode(activeIndex, { title: v }); } }),
				el(c.TextControl, { label: __('Role or subtitle', 'rawnaq'), value: node.role || '', onChange: function (v) { patchNode(activeIndex, { role: v }); } }),
				el(c.TextareaControl, {
					label: __('Details', 'rawnaq'),
					help: __('Shown in a small box when a visitor clicks the node.', 'rawnaq'),
					value: node.detail || '',
					rows: 3,
					onChange: function (v) { patchNode(activeIndex, { detail: v }); }
				}),
				el(c.SelectControl, {
					label: __('Comes under', 'rawnaq'),
					value: parents[activeIndex] === -1 ? '' : ids[parents[activeIndex]],
					options: parentOptions,
					onChange: function (v) { patchNode(activeIndex, { parent: v }); }
				}),
				el(c.TextControl, {
					label: __('Text on the line from above', 'rawnaq'),
					help: __('For example Yes or No after a decision.', 'rawnaq'),
					value: node.edgeLabel || '',
					onChange: function (v) { patchNode(activeIndex, { edgeLabel: v }); }
				}),
				el(c.TextControl, {
					label: __('Lane', 'rawnaq'),
					help: __('Nodes with the same lane name share a labelled band.', 'rawnaq'),
					value: node.lane || '',
					onChange: function (v) { patchNode(activeIndex, { lane: v }); }
				}),
				el(c.ToggleControl, {
					label: __('Decision node', 'rawnaq'),
					checked: !!node.decision,
					onChange: function (v) { patchNode(activeIndex, { decision: !!v }); }
				}),
				el(lib.ImageControl, {
					label: __('Image', 'rawnaq'),
					url: node.image || node.imageUrl || '',
					id: node.imageId || 0,
					onSelect: function (media) {
						patchNode(activeIndex, { image: media.url || '', imageUrl: media.url || '', imageId: media.id || 0 });
					},
					onRemove: function () {
						patchNode(activeIndex, { image: '', imageUrl: '', imageId: 0 });
					}
				}),
				(node.image || node.imageUrl) ? null : el(c.BaseControl, {
					label: __('Icon', 'rawnaq'),
					id: 'rawnaq-flow-node-icon',
					help: __('A Dashicon, or type a short symbol or emoji in the box.', 'rawnaq')
				},
					el(lib.IconPicker, { value: node.icon || '', onChange: function (v) { patchNode(activeIndex, { icon: v }); } })
				),
				el(c.TextControl, {
					label: __('Link', 'rawnaq'),
					type: 'url',
					value: node.link || '',
					placeholder: 'https://',
					onChange: function (v) { patchNode(activeIndex, { link: v }); }
				}),
				mode === 'freeform' ? el(c.RangeControl, {
					label: __('Across (%)', 'rawnaq'),
					value: num(node.x, num(node.x_pos, 10)),
					min: 0,
					max: 100,
					step: 0.1,
					onChange: function (v) { patchNode(activeIndex, { x: v || 0, x_pos: v || 0 }); }
				}) : null,
				mode === 'freeform' ? el(c.RangeControl, {
					label: __('Down (%)', 'rawnaq'),
					value: num(node.y, num(node.y_pos, 10)),
					min: 0,
					max: 100,
					step: 0.1,
					onChange: function (v) { patchNode(activeIndex, { y: v || 0, y_pos: v || 0 }); }
				}) : null,
				el(c.TextControl, {
					label: __('Node ID', 'rawnaq'),
					help: __('Letters, numbers and dashes. Nodes under this one follow a new ID.', 'rawnaq'),
					value: node.id || '',
					onChange: function (v) { renameNode(activeIndex, v); }
				})
			);
		}

		var nodeList = el('div', { className: 'rawnaq-flow-node-list' },
			items.map(function (item, i) {
				return el('div', {
					key: i,
					className: 'rawnaq-flow-node-list__row' + (i === activeIndex ? ' is-selected' : ''),
					style: { paddingLeft: Math.min(depthOf(i, parents), 4) * 12 + 'px' }
				},
					el(c.Button, {
						variant: 'tertiary',
						className: 'rawnaq-flow-node-list__label',
						isPressed: i === activeIndex,
						onClick: function () { select(i); }
					}, (item && item.title) || ids[i]),
					el(lib.ItemActions, {
						index: i,
						count: items.length,
						label: (item && item.title) || ids[i],
						onMove: function (dir) { moveNode(i, dir); },
						onDuplicate: function () { duplicateNode(i); },
						onRemove: function () { removeNode(i); }
					})
				);
			}),
			el(c.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addChild(-1); } }, __('Add node', 'rawnaq'))
		);

		var sidebar = el(be.InspectorControls, {},
			nodePanel,
			el(c.PanelBody, { title: __('Chart', 'rawnaq'), initialOpen: !node },
				el(c.SelectControl, {
					label: __('Nodes come from', 'rawnaq'),
					value: a.dataSource || 'manual',
					options: [
						{ label: __('Nodes added here', 'rawnaq'), value: 'manual' },
						{ label: __('WordPress users (org chart)', 'rawnaq'), value: 'wp_users' }
					],
					help: isUsers ? __('Each user reports to the user in their rawnaq_reports_to field, or to the first administrator.', 'rawnaq') : undefined,
					onChange: function (v) { setAttributes({ dataSource: v }); select(-1); }
				}),
				isUsers ? el(c.TextControl, {
					label: __('Only this user role', 'rawnaq'),
					help: __('For example editor. Empty lists every role.', 'rawnaq'),
					value: a.usersRole || '',
					onChange: function (v) { setAttributes({ usersRole: v }); }
				}) : null,
				isUsers ? el(c.RangeControl, {
					label: __('Most users', 'rawnaq'),
					value: a.usersNumber || 20,
					min: 1,
					max: 50,
					onChange: function (v) { setAttributes({ usersNumber: v || 20 }); }
				}) : null,
				el(c.SelectControl, {
					label: __('Chart type', 'rawnaq'),
					value: mode,
					options: [
						{ label: __('Org chart (tree)', 'rawnaq'), value: 'org' },
						{ label: __('Process (steps in a row)', 'rawnaq'), value: 'process' },
						{ label: __('Freeform (drag nodes into place)', 'rawnaq'), value: 'freeform' }
					],
					onChange: function (v) { setAttributes({ mode: v }); }
				}),
				mode !== 'freeform' ? el(c.SelectControl, {
					label: __('Direction', 'rawnaq'),
					value: a.direction || 'tb',
					options: [
						{ label: __('Top to bottom', 'rawnaq'), value: 'tb' },
						{ label: __('Left to right', 'rawnaq'), value: 'lr' },
						{ label: __('Right to left', 'rawnaq'), value: 'rl' }
					],
					onChange: function (v) { setAttributes({ direction: v }); }
				}) : null,
				el(c.SelectControl, {
					label: __('Node shape', 'rawnaq'),
					value: a.shape === 'hexagon' ? 'hex' : (a.shape || 'rect'),
					options: [
						{ label: __('Rounded rectangle', 'rawnaq'), value: 'rect' },
						{ label: __('Circle', 'rawnaq'), value: 'circle' },
						{ label: __('Hexagon', 'rawnaq'), value: 'hex' }
					],
					onChange: function (v) { setAttributes({ shape: v }); }
				}),
				el(c.SelectControl, {
					label: __('Lines', 'rawnaq'),
					value: a.connector || 'curved',
					options: [
						{ label: __('Curved', 'rawnaq'), value: 'curved' },
						{ label: __('Right angles', 'rawnaq'), value: 'elbow' },
						{ label: __('Straight', 'rawnaq'), value: 'straight' },
						{ label: __('Dashed', 'rawnaq'), value: 'dashed' }
					],
					onChange: function (v) { setAttributes({ connector: v }); }
				}),
				el(c.RangeControl, {
					label: __('Node corner radius (px)', 'rawnaq'),
					value: num(a.nodeRadius, 14),
					min: 0,
					max: 40,
					onChange: function (v) { setAttributes({ nodeRadius: v === undefined ? 14 : v }); }
				}),
				el(c.ToggleControl, {
					label: __('Zoom and pan on the site', 'rawnaq'),
					help: __('Visitors can zoom with the buttons or the mouse wheel and drag the chart. Off in the editor.', 'rawnaq'),
					checked: a.enableZoom !== false,
					onChange: function (v) { setAttributes({ enableZoom: !!v }); }
				}),
				el(c.ToggleControl, {
					label: __('PNG / SVG download buttons', 'rawnaq'),
					checked: a.showExport !== false,
					onChange: function (v) { setAttributes({ showExport: !!v }); }
				})
			),
			isUsers ? null : el(c.PanelBody, { title: __('Nodes', 'rawnaq'), initialOpen: false }, nodeList),
			el(c.PanelBody, { title: __('Icon and image circle', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('Shape', 'rawnaq'),
					value: avatarShapeOf(a),
					options: [
						{ label: __('Rounded square', 'rawnaq'), value: 'rounded' },
						{ label: __('Circle', 'rawnaq'), value: 'circle' },
						{ label: __('Square', 'rawnaq'), value: 'square' }
					],
					onChange: function (v) { setAttributes({ avatarShape: v }); }
				}),
				el(c.RangeControl, { label: __('Size (px)', 'rawnaq'), value: num(a.avatarSize, 30), min: 24, max: 96, onChange: function (v) { setAttributes({ avatarSize: v || 30 }); } }),
				el(c.RangeControl, { label: __('Space to the text (px)', 'rawnaq'), value: num(a.avatarGap, 8), min: 0, max: 24, onChange: function (v) { setAttributes({ avatarGap: v === undefined ? 8 : v }); } }),
				el(c.RangeControl, { label: __('Icon size (px)', 'rawnaq'), value: num(a.avatarIconSize, 14), min: 10, max: 48, onChange: function (v) { setAttributes({ avatarIconSize: v || 14 }); } }),
				el(c.RangeControl, { label: __('Border width (px)', 'rawnaq'), value: num(a.avatarBorderWidth, 0), min: 0, max: 8, onChange: function (v) { setAttributes({ avatarBorderWidth: v || 0 }); } }),
				el(c.SelectControl, {
					label: __('Image fit', 'rawnaq'),
					value: a.avatarObjectFit || 'cover',
					options: [
						{ label: __('Fill and crop', 'rawnaq'), value: 'cover' },
						{ label: __('Show the whole image', 'rawnaq'), value: 'contain' },
						{ label: __('Stretch', 'rawnaq'), value: 'fill' }
					],
					onChange: function (v) { setAttributes({ avatarObjectFit: v }); }
				}),
				el(c.ToggleControl, { label: __('Shadow', 'rawnaq'), checked: !!a.avatarShadow, onChange: function (v) { setAttributes({ avatarShadow: !!v }); } })
			)
		);

		function colorItem(label, key) {
			return { label: label, value: a[key], onChange: function (v) { var u = {}; u[key] = v; setAttributes(u); } };
		}
		var colors = el(lib.ColorPanel, {
			title: __('Chart colors', 'rawnaq'),
			colors: [
				colorItem(__('Lines and borders', 'rawnaq'), 'lineColor'),
				colorItem(__('Node background', 'rawnaq'), 'nodeBg'),
				colorItem(__('Top node gradient start', 'rawnaq'), 'rootColorFrom'),
				colorItem(__('Top node gradient end', 'rawnaq'), 'rootColorTo'),
				colorItem(__('Accent (decisions)', 'rawnaq'), 'accentColor'),
				colorItem(__('Icon circle background', 'rawnaq'), 'avatarBg'),
				colorItem(__('Icon', 'rawnaq'), 'avatarIconColor'),
				colorItem(__('Icon circle border', 'rawnaq'), 'avatarBorderColor')
			]
		});

		// ── Canvas ───────────────────────────────────────────────────────

		var blockProps = be.useBlockProps({ className: 'rawnaq-flow-editor' });
		var hint = null;
		if (props.isSelected) {
			var text;
			if (isUsers) {
				text = usersNodes && !usersNodes.length
					? __('No users match. Change the role or add users.', 'rawnaq')
					: __('This chart lists WordPress users. Edit people in Users.', 'rawnaq');
			} else if (mode === 'freeform') {
				text = __('Click a node to select it, then click its text to type. Drag a node to move it.', 'rawnaq');
			} else {
				text = __('Click a node to select it, then click its title or role to type. Enter saves, Esc cancels.', 'rawnaq');
			}
			hint = el('p', { className: 'rawnaq-flow-hint' }, text);
		}

		return el(Fragment, {},
			toolbar,
			sidebar,
			colors,
			el('div', blockProps,
				el('div', { ref: hostRef, className: 'rawnaq-flow-editor__host' }),
				(!isUsers && !items.length) ? el(c.Placeholder, {
					icon: 'networking',
					label: __('Flow Chart', 'rawnaq'),
					instructions: __('The chart has no nodes yet.', 'rawnaq')
				}, el(c.Button, { variant: 'primary', onClick: function () { addChild(-1); } }, __('Add the first node', 'rawnaq'))) : null,
				hint
			)
		);
	}

	wp.blocks.registerBlockType('rawnaq/flow-chart', {
		edit: Edit,
		save: function () {
			return null;
		}
	});

})(window.wp, window.rawnaqBlockLib);
