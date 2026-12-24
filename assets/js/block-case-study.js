/**
 * Case-Study Grid and Case-Study Card blocks: editor.
 *
 * The grid shows the same markup as rawnaq_case_study_markup(): the filter
 * bars (built from the cards), the grid and the "load more" button. Each
 * project is a Case-Study Card block inside it, drawn like the site card:
 * its title, short text, sector badge and the year, size, budget and client
 * are typed in place; the block toolbar picks the cover image and the link
 * and adds a project after it, and the sidebar holds the popup text,
 * services, gallery and bento size. In query mode the server draws the grid.
 * Plain ES5 with wp.element.createElement, so no build step is needed.
 */
(function (wp, lib) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var data = wp.data;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var Text = lib.Text;
	var ServerSideRender = wp.serverSideRender;

	var LAYOUTS = ['bento', 'uniform', 'masonry'];
	var THEMES = ['elevated', 'glass', 'spotlight'];
	var CARD = 'rawnaq/case-study-card';

	function choice(value, allowed, fallback) {
		return allowed.indexOf(value) !== -1 ? value : fallback;
	}

	function clamp(value, min, max, fallback) {
		var n = typeof value === 'number' ? value : parseInt(value, 10);
		if (isNaN(n)) {
			n = fallback;
		}
		return Math.max(min, Math.min(max, n));
	}

	function parseJson(raw, fallback) {
		try {
			var v = JSON.parse(raw || '');
			return v === null || v === undefined ? fallback : v;
		} catch (e) {
			return fallback;
		}
	}

	function splitServices(value) {
		var list = Array.isArray(value) ? value : String(value || '').split(',');
		return list.map(function (s) { return String(s).trim(); }).filter(Boolean);
	}

	/** Card attributes from a project of the older projectsJson list. */
	function cardAttrs(p) {
		p = p || {};
		var gallery = Array.isArray(p.gallery) ? p.gallery : [];
		return {
			title: p.title || __('Project', 'rawnaq'),
			image: p.image || '',
			galleryJson: JSON.stringify(gallery),
			projectId: String(p.id || p.projectId || ''),
			projectSlug: p.slug || p.projectSlug || '',
			sector: p.sector || '',
			size: p.size || '',
			budget: p.budget || '',
			year: String(p.year || ''),
			client: p.client || '',
			services: Array.isArray(p.services) ? p.services.join(', ') : (p.services || ''),
			excerpt: p.excerpt || '',
			detail: p.detail || '',
			link: p.link || '',
			featured: !!p.featured,
			col: p.col || (p.featured ? 2 : 1),
			row: p.row || (p.featured ? 2 : 1)
		};
	}

	// ── Icons (the same SVGs as the site card) ──────────────────────────

	function svg(size, width, children) {
		return el('svg', { width: size, height: size, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: width, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' }, children);
	}

	var ICONS = {
		year: function () {
			return svg(14, 2, [
				el('rect', { key: 1, x: 3, y: 4, width: 18, height: 18, rx: 2, ry: 2 }),
				el('line', { key: 2, x1: 16, y1: 2, x2: 16, y2: 6 }),
				el('line', { key: 3, x1: 8, y1: 2, x2: 8, y2: 6 }),
				el('line', { key: 4, x1: 3, y1: 10, x2: 21, y2: 10 })
			]);
		},
		size: function () {
			return svg(14, 2, [
				el('circle', { key: 1, cx: 12, cy: 12, r: 10 }),
				el('circle', { key: 2, cx: 12, cy: 12, r: 6 }),
				el('circle', { key: 3, cx: 12, cy: 12, r: 2 })
			]);
		},
		budget: function () {
			return svg(14, 2, [
				el('line', { key: 1, x1: 18, y1: 20, x2: 18, y2: 10 }),
				el('line', { key: 2, x1: 12, y1: 20, x2: 12, y2: 4 }),
				el('line', { key: 3, x1: 6, y1: 20, x2: 6, y2: 14 })
			]);
		},
		client: function () {
			return svg(14, 2, [
				el('rect', { key: 1, x: 2, y: 7, width: 20, height: 14, rx: 2, ry: 2 }),
				el('path', { key: 2, d: 'M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16' })
			]);
		}
	};

	// ── Case-Study Card ─────────────────────────────────────────────────

	function CardEdit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var ctx = props.context || {};
		var layout = choice(ctx['rawnaq/csLayout'], LAYOUTS, 'bento');
		var hideBudget = !!ctx['rawnaq/csHideBudget'];
		var hideClient = !!ctx['rawnaq/csHideClient'];
		var clickAction = ctx['rawnaq/csClickAction'] || 'modal';
		var showDiscuss = (ctx['rawnaq/csDiscussTarget'] || 'auto') !== 'off';
		var sel = props.isSelected;
		var gallery = parseJson(a.galleryJson, []);
		if (!Array.isArray(gallery)) {
			gallery = [];
		}

		var col = clamp(a.col, 1, 4, 1);
		var row = clamp(a.row, 1, 3, 1);
		var cls = 'rawnaq-cs-card';
		if (layout === 'bento') {
			cls += ' is-col-' + col + ' is-row-' + row;
		}
		if (a.featured) {
			cls += ' is-featured';
		}
		var blockProps = be.useBlockProps({ className: cls });

		var place = data.useSelect(function (select) {
			var store = select('core/block-editor');
			var root = store.getBlockRootClientId(props.clientId);
			return { root: root, index: store.getBlockIndex(props.clientId) };
		}, [props.clientId]);
		var insertBlocks = data.useDispatch('core/block-editor').insertBlocks;

		function set(key) {
			return function (v) {
				var u = {};
				u[key] = v;
				setAttributes(u);
			};
		}

		function addAfter() {
			insertBlocks(wp.blocks.createBlock(CARD, { title: __('New project', 'rawnaq') }), place.index + 1, place.root);
		}

		function meta(key, placeholder, label, hidden) {
			var value = a[key] || '';
			if (hidden || (!value && !sel)) {
				return null;
			}
			return el('li', { key: key, className: 'rawnaq-cs-chip-meta' + (value ? '' : ' is-empty') },
				el('span', { className: 'rawnaq-cs-meta-icon', 'aria-hidden': 'true' }, ICONS[key]()),
				el(Text, { tagName: 'span', value: value, onChange: set(key), placeholder: placeholder, label: label })
			);
		}

		var media = el('div', { className: 'rawnaq-cs-media' },
			a.image
				? el('img', { className: 'rawnaq-cs-img', src: a.image, alt: a.title || '' })
				: el('div', { className: 'rawnaq-cs-media-fallback', 'aria-hidden': 'true' },
					el('div', { className: 'rawnaq-cs-fallback-mesh' },
						el('div', { className: 'rawnaq-cs-fallback-glow' }),
						el('div', { className: 'rawnaq-cs-fallback-icon' },
							svg(24, 2, el('path', { d: 'M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5' }))),
						el('div', { className: 'rawnaq-cs-fallback-lines' },
							el('span'), el('span', { className: 'short' }))
					)
				),
			(a.sector || sel) ? el(Text, { tagName: 'span', className: 'rawnaq-cs-badge', value: a.sector || '', onChange: set('sector'), placeholder: __('Sector', 'rawnaq'), label: __('Sector', 'rawnaq') }) : null
		);

		var body = el('div', { className: 'rawnaq-cs-body' },
			el(Text, { tagName: 'h3', className: 'rawnaq-cs-title', value: a.title || '', onChange: set('title'), placeholder: __('Project title', 'rawnaq'), label: __('Project title', 'rawnaq') }),
			(a.excerpt || sel) ? el(Text, { tagName: 'p', className: 'rawnaq-cs-excerpt', value: a.excerpt || '', onChange: set('excerpt'), placeholder: __('A sentence about the project', 'rawnaq'), label: __('Short text', 'rawnaq') }) : null,
			el('ul', { className: 'rawnaq-cs-meta' },
				meta('year', __('Year', 'rawnaq'), __('Year', 'rawnaq')),
				meta('size', __('Size or scope', 'rawnaq'), __('Size or scope', 'rawnaq')),
				meta('budget', __('Budget', 'rawnaq'), __('Budget', 'rawnaq'), hideBudget),
				meta('client', __('Client', 'rawnaq'), __('Client', 'rawnaq'), hideClient)
			),
			el('div', { className: 'rawnaq-cs-footer' },
				el('span', { className: 'rawnaq-cs-view' },
					el('span', {}, __('View case study', 'rawnaq')),
					el('svg', { className: 'rawnaq-cs-arrow', width: 15, height: 15, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2.5, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' },
						el('line', { x1: 5, y1: 12, x2: 19, y2: 12 }),
						el('polyline', { points: '12 5 19 12 12 19' }))
				),
				(clickAction === 'link' && a.link && showDiscuss) ? el('span', { className: 'rawnaq-cs-discuss rawnaq-cs-discuss-card' }, __('Discuss project', 'rawnaq')) : null
			),
			(sel && clickAction === 'link' && !a.link) ? el('span', { className: 'rawnaq-cs-hint' }, __('Cards open their link, and this one has none: it opens the popup instead.', 'rawnaq')) : null
		);

		var toolbar = el(Fragment, {},
			el(be.BlockControls, { group: 'block' },
				el(c.ToolbarGroup, {},
					el(c.ToolbarButton, { icon: 'plus', label: __('Add project after this one', 'rawnaq'), onClick: addAfter }),
					el(c.ToolbarButton, {
						icon: 'star-filled',
						label: __('Featured (bigger in the bento grid)', 'rawnaq'),
						isPressed: !!a.featured,
						onClick: function () {
							var on = !a.featured;
							setAttributes({ featured: on, col: on ? 2 : 1, row: on ? 2 : 1 });
						}
					})
				)
			),
			el(be.BlockControls, { group: 'other' },
				el(lib.MediaButtons, {
					url: a.image || '',
					id: a.imageId || 0,
					label: __('Cover image', 'rawnaq'),
					onSelect: function (m) { setAttributes({ image: m.url || '', imageId: m.id || 0 }); },
					onRemove: function () { setAttributes({ image: '', imageId: 0 }); }
				}),
				el(lib.LinkButton, {
					label: __('Case-study page link', 'rawnaq'),
					url: a.link || '',
					withNewTab: false,
					onChange: function (v) { setAttributes({ link: v.url || '' }); }
				})
			)
		);

		var MediaUpload = be.MediaUpload;
		var sidebar = el(be.InspectorControls, {},
			el(c.PanelBody, { title: __('Project', 'rawnaq'), initialOpen: true },
				el(c.TextControl, { label: __('Title', 'rawnaq'), value: a.title || '', onChange: set('title') }),
				el(c.TextareaControl, { label: __('Short text on the card', 'rawnaq'), value: a.excerpt || '', rows: 3, onChange: set('excerpt') }),
				el(c.TextareaControl, {
					label: __('Text in the popup', 'rawnaq'),
					help: __('Empty uses the short text.', 'rawnaq'),
					value: a.detail || '',
					rows: 5,
					onChange: set('detail')
				}),
				el(c.TextControl, { label: __('Sector', 'rawnaq'), help: __('Also a filter button above the grid.', 'rawnaq'), value: a.sector || '', onChange: set('sector') }),
				el(c.TextControl, { label: __('Services', 'rawnaq'), help: __('Separated by commas. Shown in the popup and as filter buttons.', 'rawnaq'), value: a.services || '', onChange: set('services') }),
				el(c.TextControl, { label: __('Year', 'rawnaq'), value: a.year || '', onChange: set('year') }),
				el(c.TextControl, { label: __('Size or scope', 'rawnaq'), value: a.size || '', onChange: set('size') }),
				el(c.TextControl, { label: __('Budget', 'rawnaq'), help: hideBudget ? __('Hidden on this grid (NDA).', 'rawnaq') : undefined, value: a.budget || '', onChange: set('budget') }),
				el(c.TextControl, { label: __('Client', 'rawnaq'), help: hideClient ? __('Hidden on this grid (NDA).', 'rawnaq') : undefined, value: a.client || '', onChange: set('client') }),
				el(c.TextControl, { label: __('Case-study page link', 'rawnaq'), type: 'url', placeholder: 'https://', value: a.link || '', onChange: set('link') })
			),
			el(c.PanelBody, { title: __('Images', 'rawnaq'), initialOpen: false },
				el(lib.ImageControl, {
					label: __('Cover image', 'rawnaq'),
					url: a.image || '',
					id: a.imageId || 0,
					onSelect: function (m) { setAttributes({ image: m.url || '', imageId: m.id || 0 }); },
					onRemove: function () { setAttributes({ image: '', imageId: 0 }); }
				}),
				el(c.BaseControl, { id: 'rawnaq-cs-gallery-' + props.clientId, label: __('Popup gallery', 'rawnaq'), help: __('The popup shows the cover image first, then these.', 'rawnaq') },
					gallery.length ? el('div', { className: 'rawnaq-cs-gallery-thumbs' },
						gallery.map(function (url, i) {
							return el('img', { key: i, src: url, alt: '' });
						})
					) : null,
					MediaUpload ? el(be.MediaUploadCheck || Fragment, {},
						el(MediaUpload, {
							onSelect: function (medias) {
								var list = (Array.isArray(medias) ? medias : [medias]).map(function (m) { return m && m.url ? m.url : ''; }).filter(Boolean);
								setAttributes({ galleryJson: JSON.stringify(list) });
							},
							allowedTypes: ['image'],
							multiple: true,
							gallery: true,
							render: function (o) {
								return el(c.Button, { variant: 'secondary', onClick: o.open }, gallery.length ? sprintf(__('Change gallery (%d)', 'rawnaq'), gallery.length) : __('Choose gallery images', 'rawnaq'));
							}
						})
					) : null,
					gallery.length ? el(c.Button, { variant: 'link', isDestructive: true, onClick: function () { setAttributes({ galleryJson: '[]' }); } }, __('Remove the gallery', 'rawnaq')) : null
				)
			),
			el(c.PanelBody, { title: __('Size in the bento grid', 'rawnaq'), initialOpen: false },
				layout !== 'bento' ? el('p', { className: 'rawnaq-cs-panel-note' }, __('Used only by the bento layout.', 'rawnaq')) : null,
				el(c.ToggleControl, {
					label: __('Featured', 'rawnaq'),
					checked: !!a.featured,
					onChange: function (v) { setAttributes({ featured: !!v, col: v ? 2 : 1, row: v ? 2 : 1 }); }
				}),
				el(c.RangeControl, { label: __('Columns wide', 'rawnaq'), value: col, min: 1, max: 4, onChange: function (v) { setAttributes({ col: v || 1 }); } }),
				el(c.RangeControl, { label: __('Rows tall', 'rawnaq'), value: row, min: 1, max: 3, onChange: function (v) { setAttributes({ row: v || 1 }); } })
			),
			el(c.PanelBody, { title: __('Link with other blocks', 'rawnaq'), initialOpen: false },
				el(c.TextControl, {
					label: __('Project ID', 'rawnaq'),
					help: __('Give a timeline step or story chapter the same ID to light up this card while it is on screen.', 'rawnaq'),
					value: a.projectId || '',
					onChange: set('projectId')
				}),
				el(c.TextControl, { label: __('Project slug', 'rawnaq'), value: a.projectSlug || '', onChange: set('projectSlug') })
			)
		);

		return el(Fragment, {}, toolbar, sidebar, el('article', blockProps, media, body));
	}

	wp.blocks.registerBlockType(CARD, {
		edit: CardEdit,
		save: function () {
			return null;
		}
	});

	// ── Case-Study Grid ─────────────────────────────────────────────────

	function chips(kind, allLabel, values) {
		return el('div', { className: 'rawnaq-cs-filters' + (kind === 'sector' ? '' : ' rawnaq-cs-filters-' + kind), 'aria-hidden': 'true' },
			el('span', { className: 'rawnaq-cs-chip is-active' }, allLabel),
			values.map(function (v) {
				return el('span', { key: v, className: 'rawnaq-cs-chip' }, v);
			})
		);
	}

	function unique(list) {
		var seen = {};
		var out = [];
		list.forEach(function (v) {
			v = String(v || '').trim();
			if (v && !seen[v]) {
				seen[v] = true;
				out.push(v);
			}
		});
		return out;
	}

	function GridEdit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var clientId = props.clientId;
		var isQuery = a.source === 'query';
		var layout = choice(a.layout, LAYOUTS, 'bento');
		var theme = choice(a.cardStyle, THEMES, 'elevated');
		var columns = clamp(a.columns, 2, 4, 3);
		var initialVisible = Math.max(0, parseInt(a.initialVisible, 10) || 0);
		var showFilter = a.showFilter !== false;
		var filterYear = a.filterYear !== false;
		var filterService = a.filterService !== false;

		var info = data.useSelect(function (select) {
			var store = select('core/block-editor');
			var block = store.getBlock(clientId);
			var inner = (block && block.innerBlocks) || [];
			return {
				cards: inner.map(function (b) { return b.attributes || {}; }),
				hasSelectedChild: store.hasSelectedInnerBlock(clientId, true)
			};
		}, [clientId]);
		var dispatch = data.useDispatch('core/block-editor');

		// First open: turn the older project list (or the sample projects)
		// into cards, as the site shows those when there are no cards.
		var seeded = useRef(false);
		useEffect(function () {
			if (seeded.current || isQuery) {
				return;
			}
			seeded.current = true;
			if (info.cards.length) {
				return;
			}
			var list = parseJson(a.projectsJson, []);
			if (Array.isArray(list) && list.length) {
				dispatch.replaceInnerBlocks(clientId, list.map(function (p) {
					return wp.blocks.createBlock(CARD, cardAttrs(p));
				}), false);
			}
		}, [isQuery]);

		function addProject() {
			dispatch.insertBlocks(wp.blocks.createBlock(CARD, { title: __('New project', 'rawnaq') }), info.cards.length, clientId);
		}

		var style = { '--cs-cols': columns };
		if (a.accent) {
			style['--cs-accent'] = a.accent;
		}
		if (a.cardBg) {
			style['--cs-card-bg'] = a.cardBg;
		}
		if (a.cardBorder) {
			style['--cs-card-border'] = a.cardBorder;
		}
		if (a.textColor) {
			style['--cs-ink'] = a.textColor;
		}
		style['--cs-radius'] = clamp(a.radius, 0, 60, 18) + 'px';

		var blockProps = be.useBlockProps({
			className: 'rawnaq-case-study rawnaq-cs-editor is-theme-' + theme + (isQuery ? ' is-query' : ''),
			style: style,
			'data-theme': theme
		});

		var innerProps = be.useInnerBlocksProps({ className: 'rawnaq-cs-grid is-' + layout }, {
			allowedBlocks: [CARD],
			orientation: 'horizontal',
			templateLock: false,
			renderAppender: false
		});

		var cards = info.cards;
		var sectors = showFilter ? unique(cards.map(function (p) { return p.sector; })) : [];
		var years = filterYear ? unique(cards.map(function (p) { return p.year; })).sort().reverse() : [];
		var services = filterService ? unique([].concat.apply([], cards.map(function (p) { return splitServices(p.services); }))) : [];
		var folded = initialVisible > 0 && initialVisible < cards.length;
		var active = props.isSelected || info.hasSelectedChild;

		var stage;
		if (isQuery) {
			var ssrAttrs = Object.assign({}, a);
			delete ssrAttrs.className;
			delete ssrAttrs.anchor;
			delete ssrAttrs.align;
			delete ssrAttrs.style;
			stage = el('div', { className: 'rawnaq-cs-ssr' },
				ServerSideRender ? el(ServerSideRender, { block: 'rawnaq/case-study-grid', attributes: ssrAttrs, skipBlockSupportAttributes: true }) : null,
				props.isSelected ? el('p', { className: 'rawnaq-cs-hint' }, __('These projects come from Rawnaq > Case Studies. Edit them there; with none published, sample projects show.', 'rawnaq')) : null
			);
		} else {
			stage = el('div', { className: 'rawnaq-cs-stage' },
				sectors.length ? chips('sector', __('All sectors', 'rawnaq'), sectors) : null,
				years.length ? chips('year', __('All years', 'rawnaq'), years) : null,
				services.length ? chips('service', __('All services', 'rawnaq'), services) : null,
				folded ? el('style', {}, '#block-' + clientId + ' .rawnaq-cs-grid > .rawnaq-cs-card:nth-child(n+' + (initialVisible + 1) + ') { opacity: 0.45; }') : null,
				el('div', innerProps),
				!cards.length ? el('p', { className: 'rawnaq-cs-hint' }, __('No projects yet: the site shows sample projects until you add one.', 'rawnaq')) : null,
				folded ? el('div', { className: 'rawnaq-cs-load-more-wrap' },
					el('span', { className: 'rawnaq-cs-load-more' }, __('Load more projects', 'rawnaq')),
					el('span', { className: 'rawnaq-cs-hint' }, sprintf(__('Visitors see %d projects first; the faded ones come with this button.', 'rawnaq'), initialVisible))
				) : null,
				active ? el('div', { className: 'rawnaq-cs-appender' },
					el(c.Button, { variant: 'secondary', icon: 'plus', onClick: addProject }, __('Add project', 'rawnaq'))
				) : null
			);
		}

		var toolbar = isQuery ? null : el(be.BlockControls, { group: 'block' },
			el(c.ToolbarGroup, {},
				el(c.ToolbarButton, { icon: 'plus', label: __('Add project', 'rawnaq'), onClick: addProject })
			)
		);

		var sidebar = el(be.InspectorControls, {},
			el(c.PanelBody, { title: __('Projects', 'rawnaq'), initialOpen: true },
				el(c.SelectControl, {
					label: __('Projects come from', 'rawnaq'),
					value: isQuery ? 'query' : 'manual',
					options: [
						{ label: __('Cards added here', 'rawnaq'), value: 'manual' },
						{ label: __('Rawnaq > Case Studies (posts)', 'rawnaq'), value: 'query' }
					],
					onChange: function (v) { setAttributes({ source: v }); }
				}),
				isQuery ? el(Fragment, {},
					el(c.RangeControl, { label: __('Projects per page', 'rawnaq'), value: a.queryNumber || 12, min: 1, max: 50, onChange: function (v) { setAttributes({ queryNumber: v || 12 }); } }),
					el(c.SelectControl, {
						label: __('Order by', 'rawnaq'),
						value: a.queryOrderby || 'date',
						options: [
							{ label: __('Date', 'rawnaq'), value: 'date' },
							{ label: __('Title', 'rawnaq'), value: 'title' },
							{ label: __('Menu order', 'rawnaq'), value: 'menu_order' }
						],
						onChange: function (v) { setAttributes({ queryOrderby: v }); }
					}),
					el(c.SelectControl, {
						label: __('Order', 'rawnaq'),
						value: a.queryOrder || 'DESC',
						options: [
							{ label: __('Newest or highest first', 'rawnaq'), value: 'DESC' },
							{ label: __('Oldest or lowest first', 'rawnaq'), value: 'ASC' }
						],
						onChange: function (v) { setAttributes({ queryOrder: v }); }
					}),
					el(c.TextControl, { label: __('Only this sector (slug)', 'rawnaq'), value: a.querySector || '', onChange: function (v) { setAttributes({ querySector: v }); } })
				) : el(c.SelectControl, {
					label: __('Order on the site', 'rawnaq'),
					help: a.sort && a.sort !== 'custom' ? __('The editor keeps your order; the site sorts the cards.', 'rawnaq') : undefined,
					value: a.sort || 'custom',
					options: [
						{ label: __('As arranged here', 'rawnaq'), value: 'custom' },
						{ label: __('Year, newest first', 'rawnaq'), value: 'year_desc' },
						{ label: __('Sector, A to Z', 'rawnaq'), value: 'sector' }
					],
					onChange: function (v) { setAttributes({ sort: v }); }
				})
			),
			el(c.PanelBody, { title: __('Layout', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('Design', 'rawnaq'),
					value: theme,
					options: [
						{ label: __('Raised cards', 'rawnaq'), value: 'elevated' },
						{ label: __('Frosted glass', 'rawnaq'), value: 'glass' },
						{ label: __('Spotlight', 'rawnaq'), value: 'spotlight' }
					],
					onChange: function (v) { setAttributes({ cardStyle: v }); }
				}),
				el(c.SelectControl, {
					label: __('Grid', 'rawnaq'),
					value: layout,
					options: [
						{ label: __('Bento (cards of different sizes)', 'rawnaq'), value: 'bento' },
						{ label: __('Even grid', 'rawnaq'), value: 'uniform' },
						{ label: __('Masonry', 'rawnaq'), value: 'masonry' }
					],
					onChange: function (v) { setAttributes({ layout: v }); }
				}),
				layout !== 'bento' ? el(c.RangeControl, { label: __('Columns', 'rawnaq'), value: columns, min: 2, max: 4, onChange: function (v) { setAttributes({ columns: v || 3 }); } }) : null,
				el(c.RangeControl, { label: __('Card corner radius (px)', 'rawnaq'), value: clamp(a.radius, 0, 36, 18), min: 0, max: 36, onChange: function (v) { setAttributes({ radius: v === undefined ? 18 : v }); } })
			),
			el(c.PanelBody, { title: __('Filters', 'rawnaq'), initialOpen: false },
				el(c.ToggleControl, { label: __('Sector buttons', 'rawnaq'), checked: showFilter, onChange: function (v) { setAttributes({ showFilter: !!v }); } }),
				el(c.ToggleControl, { label: __('Year buttons', 'rawnaq'), checked: filterYear, onChange: function (v) { setAttributes({ filterYear: !!v }); } }),
				el(c.ToggleControl, { label: __('Service buttons', 'rawnaq'), checked: filterService, onChange: function (v) { setAttributes({ filterService: !!v }); } })
			),
			el(c.PanelBody, { title: __('Card click and popup', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('A click on a card', 'rawnaq'),
					value: a.clickAction || 'modal',
					options: [
						{ label: __('Opens the details popup', 'rawnaq'), value: 'modal' },
						{ label: __('Opens the case-study page', 'rawnaq'), value: 'link' },
						{ label: __('Popup with a link to the page', 'rawnaq'), value: 'both' }
					],
					onChange: function (v) { setAttributes({ clickAction: v }); }
				}),
				el(c.SelectControl, {
					label: __('"Discuss this project" button', 'rawnaq'),
					value: a.discussTarget || 'auto',
					options: [
						{ label: __('Smart Form, else WhatsApp from the Floating Dock', 'rawnaq'), value: 'auto' },
						{ label: __('Smart Form only', 'rawnaq'), value: 'form' },
						{ label: __('WhatsApp from the Floating Dock', 'rawnaq'), value: 'dock' },
						{ label: __('Hide the button', 'rawnaq'), value: 'off' }
					],
					onChange: function (v) { setAttributes({ discussTarget: v }); }
				}),
				el(c.ToggleControl, { label: __('Hide budgets (NDA)', 'rawnaq'), checked: !!a.hideBudget, onChange: function (v) { setAttributes({ hideBudget: !!v }); } }),
				el(c.ToggleControl, { label: __('Hide client names (NDA)', 'rawnaq'), checked: !!a.hideClient, onChange: function (v) { setAttributes({ hideClient: !!v }); } })
			),
			isQuery ? null : el(c.PanelBody, { title: __('Load more', 'rawnaq'), initialOpen: false },
				el(c.RangeControl, {
					label: __('Projects shown first', 'rawnaq'),
					help: __('0 shows every project. Otherwise a button shows the rest.', 'rawnaq'),
					value: initialVisible,
					min: 0,
					max: 50,
					onChange: function (v) { setAttributes({ initialVisible: v || 0 }); }
				}),
				initialVisible > 0 ? el(c.RangeControl, { label: __('Projects added per click', 'rawnaq'), value: clamp(a.loadChunk, 1, 24, 6), min: 1, max: 24, onChange: function (v) { setAttributes({ loadChunk: v || 6 }); } }) : null
			)
		);

		function colorItem(label, key) {
			return { label: label, value: a[key], onChange: function (v) { var u = {}; u[key] = v || ''; setAttributes(u); } };
		}
		var colors = el(lib.ColorPanel, {
			title: __('Grid colors', 'rawnaq'),
			colors: [
				colorItem(__('Accent', 'rawnaq'), 'accent'),
				theme !== 'glass' ? colorItem(__('Card background', 'rawnaq'), 'cardBg') : null,
				theme !== 'glass' ? colorItem(__('Card border', 'rawnaq'), 'cardBorder') : null,
				colorItem(__('Text', 'rawnaq'), 'textColor')
			]
		});

		return el(Fragment, {}, toolbar, sidebar, colors, el('div', blockProps, stage));
	}

	wp.blocks.registerBlockType('rawnaq/case-study-grid', {
		edit: GridEdit,
		save: function () {
			return el(be.InnerBlocks.Content);
		}
	});
})(window.wp, window.rawnaqBlockLib);
