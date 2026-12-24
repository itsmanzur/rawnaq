/**
 * Scroll Progress + TOC block editor.
 *
 * The canvas draws the contents list as rawnaq_spt_markup() prints it, with
 * the entries taken live from the headings in the post: rename a heading and
 * its entry changes. Click an entry to go to its heading. The title is typed
 * in place. In manual mode the entries are the block's own: click one to type
 * its text, set its level and link it to a heading from the toolbar.
 * A sample of the progress bar and ring shows their colours and size; on the
 * site they sit at the edge of the screen.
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
	var useMemo = wp.element.useMemo;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var data = wp.data;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;

	var LEVELS = ['h2', 'h3', 'h4', 'h5', 'h6'];
	var WPM = 200;
	var SAMPLE = 0.4;
	var RING_LEN = 126;

	var STRIP;
	try {
		STRIP = new RegExp('[^\\p{L}\\p{N}\\p{M}\\s-]', 'gu');
	} catch (e) {
		STRIP = /[^\w\s-]/g;
	}

	// The same id rawnaq_spt_slugify() gives a heading on the site.
	function slugify(text, used) {
		var base = String(text || '').trim().toLowerCase().replace(STRIP, '').trim().replace(/\s+/g, '-');
		if (!base) {
			base = 'section';
		}
		var id = base;
		var n = 2;
		while (used[id]) {
			id = base + '-' + n;
			n++;
		}
		used[id] = true;
		return id;
	}

	function words(html) {
		var text = lib.htmlToText(String(html || '')).replace(/\s+/g, ' ').trim();
		return text ? text.split(' ').length : 0;
	}

	/**
	 * Headings and word counts of the post, in order.
	 * Each section is the text from one heading to the next.
	 */
	function readPost(blocks) {
		var headings = [];
		var used = {};
		var total = 0;
		var current = null;

		function walk(list) {
			list.forEach(function (b) {
				if (b.name === 'rawnaq/scroll-progress-toc') {
					return;
				}
				if (b.name === 'core/heading') {
					var text = lib.htmlToText(String(b.attributes.content || '')).trim();
					var level = parseInt(b.attributes.level, 10) || 2;
					if (text && level >= 2) {
						var anchor = b.attributes.anchor || '';
						if (anchor) {
							used[anchor] = true;
						}
						current = { clientId: b.clientId, text: text, level: level, id: anchor || slugify(text, used), words: 0 };
						headings.push(current);
					}
					total += words(b.attributes.content);
					return;
				}
				if (b.innerBlocks && b.innerBlocks.length) {
					walk(b.innerBlocks);
					return;
				}
				var count = 0;
				try {
					count = words(wp.blocks.getBlockContent(b));
				} catch (e) {
					count = 0;
				}
				total += count;
				if (current) {
					current.words += count;
				}
			});
		}

		walk(blocks);
		return { headings: headings, words: total };
	}

	function levelList(raw) {
		var out = [];
		String(raw || '').split(',').forEach(function (l) {
			l = l.trim().toLowerCase();
			if (LEVELS.indexOf(l) > -1 && out.indexOf(l) < 0) {
				out.push(l);
			}
		});
		return out.length ? out : ['h2', 'h3'];
	}

	function Edit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var manual = lib.list(a, setAttributes, 'manualJson');
		var isManual = a.source === 'manual';
		var pos = ['sticky', 'floating', 'inline', 'none'].indexOf(a.tocPosition) > -1 ? a.tocPosition : 'sticky';
		var progress = ['bar', 'ring', 'both', 'none'].indexOf(a.progress) > -1 ? a.progress : 'both';
		var levels = levelList(a.levels);

		var blocks = data.useSelect(function (select) {
			return select('core/block-editor').getBlocks();
		}, []);
		var post = useMemo(function () {
			return readPost(blocks);
		}, [blocks]);
		var selectBlock = data.useDispatch('core/block-editor').selectBlock;

		var selState = useState(-1);
		var sel = selState[0];
		var setSel = selState[1];
		useEffect(function () {
			if (!props.isSelected) {
				setSel(-1);
			}
		}, [props.isSelected]);
		var itemIndex = isManual && sel > -1 && sel < manual.items.length ? sel : -1;
		var item = itemIndex > -1 ? manual.items[itemIndex] : null;

		function setA(key) {
			return function (v) {
				var u = {};
				u[key] = v;
				setAttributes(u);
			};
		}
		function toggle(key, fallback) {
			return {
				checked: a[key] === undefined ? fallback : !!a[key],
				onChange: function (v) { var u = {}; u[key] = !!v; setAttributes(u); }
			};
		}

		function patchItem(obj) {
			manual.patch(itemIndex, obj);
		}

		function addItem(at) {
			var p = at === undefined ? manual.items.length : at;
			manual.add({ title: __('Section', 'rawnaq'), id: '', level: '2' }, p);
			setSel(p);
		}

		function linkTo(h) {
			patchItem({ id: h.id, title: item.title && item.title !== __('Section', 'rawnaq') ? item.title : h.text });
		}

		var styleVars = {
			'--spt-offset': (parseInt(a.scrollOffset, 10) || 0) + 'px',
			'--spt-ring-size': Math.max(40, Math.min(96, parseInt(a.ringSize, 10) || 56)) + 'px',
			'--spt-bar-h': Math.max(2, Math.min(10, parseInt(a.barHeight, 10) || 4)) + 'px'
		};
		if (a.accent) {
			styleVars['--spt-accent'] = a.accent;
		}
		if (a.accentDeep) {
			styleVars['--spt-accent-deep'] = a.accentDeep;
		}

		// ── Entries ──────────────────────────────────────────────────────

		var shown = [];
		if (isManual) {
			shown = manual.items.map(function (m, i) {
				var lvl = parseInt(m.level, 10) || 2;
				var target = null;
				post.headings.forEach(function (h) {
					if (m.id && h.id === m.id) {
						target = h;
					}
				});
				return { i: i, text: m.title || '', level: lvl, id: m.id || '', target: target };
			});
		} else {
			post.headings.forEach(function (h) {
				if (levels.indexOf('h' + h.level) > -1) {
					shown.push({ text: h.text, level: h.level, id: h.id, target: h, mins: Math.max(1, Math.round(h.words / WPM)) });
				}
			});
		}

		function entry(it, k) {
			var lvl = Math.min(6, it.level);
			if (isManual) {
				var active = it.i === itemIndex;
				return el('li', { key: k, className: 'lvl-' + lvl + (active ? ' is-ed-selected' : '') },
					el('div', {
						className: 'rawnaq-spt-ed-link lvl-' + lvl + (active ? ' is-active' : ''),
						onClick: function (e) {
							e.stopPropagation();
							if (!active) {
								setSel(it.i);
							}
						}
					},
						el(Text, {
							tagName: 'span',
							className: 'rawnaq-spt-link-text',
							value: it.text,
							placeholder: __('Entry text', 'rawnaq'),
							label: __('Entry text', 'rawnaq'),
							onChange: function (v) { manual.patch(it.i, { title: v }); }
						}),
						it.id && !it.target ? el('span', { className: 'rawnaq-spt-ed-missing', title: __('No heading in this post has this anchor.', 'rawnaq') }, '#' + it.id) : null
					)
				);
			}
			return el('li', { key: k, className: 'lvl-' + lvl },
				el('div', {
					className: 'rawnaq-spt-ed-link lvl-' + lvl,
					role: 'button',
					tabIndex: 0,
					title: __('Go to this heading', 'rawnaq'),
					onClick: function (e) {
						e.stopPropagation();
						selectBlock(it.target.clientId);
					},
					onKeyDown: function (e) {
						if (e.key === 'Enter') {
							selectBlock(it.target.clientId);
						}
					}
				},
					el('span', { className: 'rawnaq-spt-link-text' }, it.text),
					a.readingTime && a.sectionReadingTime && it.level === 2
						? el('span', { className: 'rawnaq-spt-sec-badge' }, sprintf(__('~%sm', 'rawnaq'), it.mins))
						: null
				)
			);
		}

		var list;
		if (shown.length) {
			list = el('ul', { className: 'rawnaq-spt-list' }, shown.map(entry));
		} else if (isManual) {
			list = el('div', { className: 'rawnaq-spt-ed-empty' },
				el(c.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addItem(); } }, __('Add entry', 'rawnaq')));
		} else {
			list = el('p', { className: 'rawnaq-spt-ed-empty' },
				sprintf(
					/* translators: %s: heading levels, such as H2, H3 */
					__('Add %s headings to the post: they appear here as you type them.', 'rawnaq'),
					levels.map(function (l) { return l.toUpperCase(); }).join(', ')
				));
		}

		var mins = Math.max(1, Math.round(post.words / WPM));
		var toc = pos === 'none' ? null : el('nav', { className: 'rawnaq-spt-toc is-' + pos, 'aria-label': a.tocTitle || __('Contents', 'rawnaq') },
			el('div', { className: 'rawnaq-spt-header-wrap' },
				a.readingTime !== false ? el('p', { className: 'rawnaq-spt-reading' }, sprintf(__('%s min read', 'rawnaq'), mins)) : null,
				el('div', { className: 'rawnaq-spt-title-row' },
					el(Text, {
						tagName: 'h3',
						className: 'rawnaq-spt-title',
						value: a.tocTitle,
						placeholder: __('Contents', 'rawnaq'),
						label: __('Contents title', 'rawnaq'),
						onChange: setA('tocTitle')
					}),
					a.tocCollapsible !== false
						? el('span', { className: 'rawnaq-spt-toggle-btn', 'aria-hidden': 'true' },
							el('svg', { viewBox: '0 0 24 24', width: 16, height: 16, stroke: 'currentColor', strokeWidth: 2.5, fill: 'none' },
								el('polyline', { points: '6 9 12 15 18 9' })))
						: null
				)
			),
			a.showSearch ? el('div', { className: 'rawnaq-spt-search-wrap' },
				el('div', { className: 'rawnaq-spt-search-input rawnaq-spt-ed-search' }, __('Search headings...', 'rawnaq'))) : null,
			el('div', { className: 'rawnaq-spt-list-wrap' }, list)
		);

		// ── Progress sample ──────────────────────────────────────────────

		var sample = null;
		if (progress !== 'none') {
			sample = el('div', { className: 'rawnaq-spt-ed-progress' },
				progress !== 'ring' ? el('div', { className: 'rawnaq-spt-ed-sample' },
					el('div', { className: 'rawnaq-spt-bar', style: styleVars },
						el('span', { className: 'rawnaq-spt-bar-fill', style: { width: (SAMPLE * 100) + '%' } })),
					el('span', { className: 'rawnaq-spt-ed-sample-label' },
						a.barPosition === 'bottom' ? __('Progress bar at the bottom of the screen', 'rawnaq') : __('Progress bar at the top of the screen', 'rawnaq'))
				) : null,
				progress !== 'bar' ? el('div', { className: 'rawnaq-spt-ed-sample is-ring' },
					el('div', { className: 'rawnaq-spt-ring is-visible', style: styleVars },
						el('svg', { viewBox: '0 0 48 48', 'aria-hidden': 'true' },
							el('circle', { className: 'rawnaq-spt-ring-bg', cx: 24, cy: 24, r: 20 }),
							el('circle', { className: 'rawnaq-spt-ring-fg', cx: 24, cy: 24, r: 20, style: { strokeDashoffset: RING_LEN * (1 - SAMPLE) } })
						),
						a.showPercent !== false ? el('span', { className: 'rawnaq-spt-ring-label' }, Math.round(SAMPLE * 100) + '%') : null
					),
					el('span', { className: 'rawnaq-spt-ed-sample-label' },
						a.clickToTop !== false
							? __('Round progress at the bottom right of the screen; a click goes back to the top', 'rawnaq')
							: __('Round progress at the bottom right of the screen', 'rawnaq'))
				) : null
			);
		}

		var where = {
			sticky: __('On the site the contents list stays in view while the page scrolls. Put the block in a sidebar or column.', 'rawnaq'),
			floating: __('On the site the contents list floats at the right edge of the screen.', 'rawnaq'),
			inline: __('On the site the contents list shows here, in the page.', 'rawnaq'),
			none: __('No contents list: only the reading progress.', 'rawnaq')
		}[pos];
		var notes = [where];
		if (pos !== 'none' && a.mobileCollapse !== false) {
			notes.push(__('On phones it opens from a round button.', 'rawnaq'));
		}
		if (pos !== 'none' && !isManual && shown.length) {
			notes.push(__('Click an entry to go to its heading.', 'rawnaq'));
		}

		var actions = item ? el('div', { className: 'rawnaq-spt-ed-bar', onClick: function (e) { e.stopPropagation(); } },
			el('span', {}, sprintf(__('Entry %1$d of %2$d', 'rawnaq'), itemIndex + 1, manual.items.length)),
			el(lib.ItemActions, {
				index: itemIndex,
				count: manual.items.length,
				label: __('Entry', 'rawnaq'),
				onMove: function (dir) { manual.move(itemIndex, dir); setSel(itemIndex + dir); },
				onDuplicate: function () { manual.duplicate(itemIndex); setSel(itemIndex + 1); },
				onRemove: function () { manual.remove(itemIndex); setSel(-1); }
			})
		) : null;

		var blockProps = be.useBlockProps({
			className: 'rawnaq-spt rawnaq-spt-editor',
			style: styleVars,
			onClick: function () { setSel(-1); }
		});

		var canvas = el('div', blockProps,
			el('p', { className: 'rawnaq-spt-ed-caption' }, notes.join(' ')),
			sample,
			actions,
			toc
		);

		// ── Toolbar ──────────────────────────────────────────────────────

		var Menu = c.ToolbarDropdownMenu || c.DropdownMenu;
		var toolbar = null;
		if (item) {
			toolbar = el(be.BlockControls, { group: 'block' },
				el(c.ToolbarGroup, {},
					el(Menu, {
						icon: 'heading',
						label: __('Entry level', 'rawnaq'),
						controls: [2, 3, 4, 5, 6].map(function (n) {
							return {
								title: sprintf(__('Level %d', 'rawnaq'), n),
								isActive: String(item.level || '2') === String(n),
								onClick: function () { patchItem({ level: String(n) }); }
							};
						})
					}),
					el(Menu, {
						icon: 'admin-links',
						label: __('Link to a heading', 'rawnaq'),
						controls: post.headings.length
							? post.headings.map(function (h) {
								return { title: h.text, isActive: item.id === h.id, onClick: function () { linkTo(h); } };
							})
							: [{ title: __('No headings in this post yet', 'rawnaq'), isDisabled: true, onClick: function () {} }]
					}),
					el(c.ToolbarButton, { icon: 'plus', label: __('Add entry after this one', 'rawnaq'), onClick: function () { addItem(itemIndex + 1); } })
				)
			);
		} else if (isManual && pos !== 'none') {
			toolbar = el(be.BlockControls, { group: 'block' },
				el(c.ToolbarGroup, {},
					el(c.ToolbarButton, { icon: 'plus', label: __('Add entry', 'rawnaq'), onClick: function () { addItem(); } })
				)
			);
		}

		// ── Sidebar ──────────────────────────────────────────────────────

		var itemPanel = item ? el(c.PanelBody, { title: sprintf(__('Entry %d', 'rawnaq'), itemIndex + 1), initialOpen: true },
			el(c.TextControl, { label: __('Text', 'rawnaq'), value: item.title || '', onChange: function (v) { patchItem({ title: v }); } }),
			el(c.SelectControl, {
				label: __('Goes to', 'rawnaq'),
				value: post.headings.some(function (h) { return h.id === item.id; }) ? item.id : '',
				options: [{ label: post.headings.length ? __('Choose a heading', 'rawnaq') : __('No headings in this post yet', 'rawnaq'), value: '' }].concat(
					post.headings.map(function (h) { return { label: h.text, value: h.id }; })),
				onChange: function (v) {
					post.headings.forEach(function (h) {
						if (h.id === v) {
							linkTo(h);
						}
					});
				}
			}),
			el(c.TextControl, {
				label: __('Anchor', 'rawnaq'),
				help: __('The id of the part of the page it goes to, without #. Set by "Goes to", or type one.', 'rawnaq'),
				value: item.id || '',
				onChange: function (v) { patchItem({ id: String(v || '').replace(/^#/, '') }); }
			}),
			el(c.SelectControl, {
				label: __('Level', 'rawnaq'),
				value: String(item.level || '2'),
				options: [2, 3, 4, 5, 6].map(function (n) { return { label: 'H' + n, value: String(n) }; }),
				onChange: function (v) { patchItem({ level: v }); }
			})
		) : null;

		var contentsPanel = el(c.PanelBody, { title: __('Contents list', 'rawnaq'), initialOpen: !item },
			el(c.SelectControl, {
				label: __('Position', 'rawnaq'),
				value: pos,
				options: [
					{ label: __('Stays in view (sticky)', 'rawnaq'), value: 'sticky' },
					{ label: __('Floats at the right edge', 'rawnaq'), value: 'floating' },
					{ label: __('In the page', 'rawnaq'), value: 'inline' },
					{ label: __('No contents list', 'rawnaq'), value: 'none' }
				],
				onChange: setA('tocPosition')
			}),
			pos !== 'none' ? el(Fragment, {},
				el(c.SelectControl, {
					label: __('Entries', 'rawnaq'),
					value: isManual ? 'manual' : 'auto',
					options: [
						{ label: __('From the headings in the page', 'rawnaq'), value: 'auto' },
						{ label: __('My own list', 'rawnaq'), value: 'manual' }
					],
					onChange: function (v) { setSel(-1); setAttributes({ source: v }); }
				}),
				!isManual ? el(c.BaseControl, { label: __('Heading levels', 'rawnaq'), id: 'rawnaq-spt-levels' },
					el('div', { className: 'rawnaq-spt-ed-levels' },
						LEVELS.map(function (l) {
							return el(c.CheckboxControl, {
								key: l,
								label: l.toUpperCase(),
								checked: levels.indexOf(l) > -1,
								onChange: function (on) {
									var next = LEVELS.filter(function (x) { return x === l ? on : levels.indexOf(x) > -1; });
									setAttributes({ levels: (next.length ? next : ['h2']).join(',') });
								}
							});
						})
					)
				) : null,
				!isManual ? el(c.TextControl, {
					label: __('Where the headings are (CSS selector)', 'rawnaq'),
					help: __('Empty: found by itself. Set it if the list picks up the wrong headings, for example .entry-content.', 'rawnaq'),
					value: a.contentSelector || '',
					onChange: setA('contentSelector')
				}) : null,
				isManual ? el(c.Button, {
					variant: 'secondary',
					className: 'rawnaq-spt-ed-fill',
					disabled: !post.headings.length,
					onClick: function () {
						if (manual.items.length && !window.confirm(__('Replace your entries with the headings of this post?', 'rawnaq'))) {
							return;
						}
						setSel(-1);
						manual.set(post.headings.filter(function (h) { return levels.indexOf('h' + h.level) > -1; }).map(function (h) {
							return { title: h.text, id: h.id, level: String(Math.min(6, h.level)) };
						}));
					}
				}, __('Fill from the headings of this post', 'rawnaq')) : null,
				el(c.ToggleControl, Object.assign({ label: __('Can be folded', 'rawnaq') }, toggle('tocCollapsible', true))),
				!isManual ? el(c.ToggleControl, Object.assign({ label: __('Fold sub-headings under their heading', 'rawnaq') }, toggle('collapseSubs', false))) : null,
				el(c.ToggleControl, Object.assign({ label: __('Search box', 'rawnaq') }, toggle('showSearch', false))),
				el(c.ToggleControl, Object.assign({ label: __('Reading time', 'rawnaq') }, toggle('readingTime', true))),
				a.readingTime !== false && !isManual ? el(c.ToggleControl, Object.assign({
					label: __('Reading time of each section', 'rawnaq'),
					help: __('A small badge next to each main heading.', 'rawnaq')
				}, toggle('sectionReadingTime', false))) : null,
				el(c.ToggleControl, Object.assign({ label: __('On phones, open from a round button', 'rawnaq') }, toggle('mobileCollapse', true))),
				pos === 'floating' ? el(c.ToggleControl, Object.assign({
					label: __('Put a Contents button in the Floating Dock', 'rawnaq'),
					help: __('When the page has a Floating Dock, the list opens from it instead of its own button.', 'rawnaq')
				}, toggle('dockAttach', false))) : null,
				el(c.TextControl, {
					label: __('Timeline name', 'rawnaq'),
					help: __('Optional: the same name as a Scroll Sync Timeline on the page shows its current step above the list.', 'rawnaq'),
					value: a.syncTimeline || '',
					onChange: setA('syncTimeline')
				})
			) : null
		);

		var progressPanel = el(c.PanelBody, { title: __('Reading progress', 'rawnaq'), initialOpen: false },
			el(c.SelectControl, {
				label: __('Show', 'rawnaq'),
				value: progress,
				options: [
					{ label: __('Bar and ring', 'rawnaq'), value: 'both' },
					{ label: __('Bar', 'rawnaq'), value: 'bar' },
					{ label: __('Ring', 'rawnaq'), value: 'ring' },
					{ label: __('Nothing', 'rawnaq'), value: 'none' }
				],
				onChange: setA('progress')
			}),
			progress !== 'none' ? el(c.SelectControl, {
				label: __('Progress of', 'rawnaq'),
				value: a.progressTarget || 'page',
				options: [
					{ label: __('The whole page', 'rawnaq'), value: 'page' },
					{ label: __('The article', 'rawnaq'), value: 'article' },
					{ label: __('A part I choose (CSS selector)', 'rawnaq'), value: 'custom' }
				],
				onChange: setA('progressTarget')
			}) : null,
			progress !== 'none' && a.progressTarget === 'custom' ? el(c.TextControl, {
				label: __('CSS selector', 'rawnaq'),
				help: __('For example .entry-content or main.', 'rawnaq'),
				value: a.progressSelector || '',
				onChange: setA('progressSelector')
			}) : null,
			progress === 'bar' || progress === 'both' ? el(Fragment, {},
				el(c.SelectControl, {
					label: __('Bar position', 'rawnaq'),
					value: a.barPosition === 'bottom' ? 'bottom' : 'top',
					options: [
						{ label: __('Top of the screen', 'rawnaq'), value: 'top' },
						{ label: __('Bottom of the screen', 'rawnaq'), value: 'bottom' }
					],
					onChange: setA('barPosition')
				}),
				el(c.RangeControl, {
					label: __('Bar thickness (px)', 'rawnaq'),
					value: parseInt(a.barHeight, 10) || 4,
					min: 2,
					max: 10,
					onChange: function (v) { setAttributes({ barHeight: v || 4 }); }
				})
			) : null,
			progress === 'ring' || progress === 'both' ? el(Fragment, {},
				el(c.RangeControl, {
					label: __('Ring size (px)', 'rawnaq'),
					value: parseInt(a.ringSize, 10) || 56,
					min: 40,
					max: 96,
					onChange: function (v) { setAttributes({ ringSize: v || 56 }); }
				}),
				el(c.ToggleControl, Object.assign({ label: __('Percentage in the ring', 'rawnaq') }, toggle('showPercent', true))),
				el(c.ToggleControl, Object.assign({ label: __('Click the ring to go back to the top', 'rawnaq') }, toggle('clickToTop', true)))
			) : null
		);

		var behaviourPanel = el(c.PanelBody, { title: __('Scrolling', 'rawnaq'), initialOpen: false },
			el(c.RangeControl, {
				label: __('Space above a heading after a click (px)', 'rawnaq'),
				help: __('Room for a fixed header.', 'rawnaq'),
				value: parseInt(a.scrollOffset, 10) || 0,
				min: 0,
				max: 200,
				onChange: function (v) { setAttributes({ scrollOffset: v || 0 }); }
			}),
			el(c.ToggleControl, Object.assign({ label: __('Smooth scrolling', 'rawnaq') }, toggle('smooth', true))),
			el(c.ToggleControl, Object.assign({
				label: __('Show the current section in the address bar', 'rawnaq'),
				help: __('The link then opens the page at that section.', 'rawnaq')
			}, toggle('urlHashSync', false))),
			el(c.ToggleControl, Object.assign({
				label: __('Hide on short pages', 'rawnaq'),
				help: __('Pages with almost nothing to scroll.', 'rawnaq')
			}, toggle('hideIfShort', true)))
		);

		var colors = el(lib.ColorPanel, {
			title: __('Contents and progress colors', 'rawnaq'),
			colors: [
				{ label: __('Active entry, ring and bar start', 'rawnaq'), value: a.accentDeep, onChange: function (v) { setAttributes({ accentDeep: v || '' }); } },
				{ label: __('Bar end and marker', 'rawnaq'), value: a.accent, onChange: function (v) { setAttributes({ accent: v || '' }); } }
			]
		});

		var sidebar = el(be.InspectorControls, {}, itemPanel, contentsPanel, progressPanel, behaviourPanel);

		return el(Fragment, {}, toolbar, sidebar, colors, canvas);
	}

	wp.blocks.registerBlockType('rawnaq/scroll-progress-toc', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp, window.rawnaqBlockLib);
