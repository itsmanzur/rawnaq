/**
 * Bento Grid and Bento Cell blocks: editor.
 *
 * The grid shows the same markup as the site (stage > grid > cells). Each
 * cell is a Bento Cell block drawn like rawnaq_bento_render_cell() draws
 * it, with its texts typed in place: tag, title, text, stat, quote, author
 * and button text. The cell toolbar changes the type and the size, picks
 * the image and the link and adds a cell after it; the sidebar holds every
 * field, the tablet and phone layout and the post options. Post cells are
 * previewed from the server. Cells made in the older editor hold blocks
 * (free content): they keep working, and can be turned into a cell with
 * fields.
 * Plain ES5 with wp.element.createElement, so no build step is needed.
 */
(function (wp, lib) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var RawHTML = wp.element.RawHTML;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var data = wp.data;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var Text = lib.Text;

	var CELL = 'rawnaq/bento-cell';
	var TYPES = ['text', 'featured', 'image', 'video', 'stat', 'testimonial', 'post'];
	var THEMES = ['elevated', 'glass', 'obsidian', 'dark', 'spotlight'];
	var HOVERS = ['lift', 'zoom', 'tint', 'none'];
	var TITLE_TAGS = ['div', 'h2', 'h3', 'h4', 'h5', 'h6'];
	var FREE_BLOCKS = ['core/paragraph', 'core/heading', 'core/image', 'core/list', 'core/quote', 'core/buttons', 'core/button', 'core/spacer', 'core/video'];

	function choice(value, allowed, fallback) {
		return allowed.indexOf(value) !== -1 ? value : fallback;
	}

	function int(value, fallback) {
		var n = parseInt(value, 10);
		return isNaN(n) ? fallback : n;
	}

	function clamp(value, min, max, fallback) {
		return Math.max(min, Math.min(max, int(value, fallback)));
	}

	function parseJson(raw, fallback) {
		try {
			var v = JSON.parse(raw || '');
			return v === null || v === undefined ? fallback : v;
		} catch (e) {
			return fallback;
		}
	}

	function typeLabels() {
		return {
			text: __('Icon and text', 'rawnaq'),
			featured: __('Featured (coloured)', 'rawnaq'),
			image: __('Image', 'rawnaq'),
			video: __('Video', 'rawnaq'),
			stat: __('Number', 'rawnaq'),
			testimonial: __('Testimonial', 'rawnaq'),
			post: __('Blog post', 'rawnaq')
		};
	}

	/** Dashicon class as the site keeps it. */
	function dashicon(value) {
		var parts = String(value || '').trim().split(/\s+/);
		for (var i = 0; i < parts.length; i++) {
			if (/^dashicons-[a-z0-9-]+$/.test(parts[i])) {
				return parts[i];
			}
		}
		return '';
	}

	function parseVideo(url) {
		var raw = String(url || '').trim();
		if (!raw) {
			return null;
		}
		var yt = raw.match(/(?:youtube\.com\/(?:watch\?(?:[^#]*&)?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/i);
		if (yt) {
			return { kind: 'youtube', embed: 'https://www.youtube-nocookie.com/embed/' + yt[1] + '?rel=0&modestbranding=1' };
		}
		var vim = raw.match(/(?:player\.)?vimeo\.com\/(?:video\/)?(\d+)/i);
		if (vim) {
			return { kind: 'vimeo', embed: 'https://player.vimeo.com/video/' + vim[1] + '?title=0&byline=0&portrait=0' };
		}
		return { kind: 'file', src: raw };
	}

	/** Cell attributes from a cell of the older cellsJson list or a preset. */
	function cellAttrs(cell) {
		cell = cell || {};
		var type = choice(cell.type === 'icon' ? 'text' : (cell.type === 'media' ? 'image' : cell.type), TYPES, 'text');
		return {
			cellType: type,
			colSpan: clamp(cell.col, 1, 6, 1),
			rowSpan: clamp(cell.row, 1, 6, 1),
			colMd: int(cell.colMd, 0),
			rowMd: int(cell.rowMd, 0),
			colSm: int(cell.colSm, 0),
			rowSm: int(cell.rowSm, 0),
			orderDesk: int(cell.order, 0),
			orderMd: int(cell.orderMd, 0),
			orderSm: int(cell.orderSm, 0),
			align: cell.align || '',
			tag: cell.tag || '',
			tagBg: cell.tagBg || '',
			tagColor: cell.tagColor || '',
			title: cell.title || '',
			subtitle: cell.subtitle || cell.desc || '',
			icon: cell.icon || '',
			image: cell.image || '',
			imageAlt: cell.imageAlt || cell.alt || '',
			video: cell.video || '',
			stat: cell.stat !== undefined ? String(cell.stat) : '',
			prefix: cell.prefix || '',
			suffix: cell.suffix || '',
			role: cell.role || '',
			rating: int(cell.rating, 0),
			avatar: cell.avatar || '',
			link: cell.link || '',
			ctaText: cell.ctaText || '',
			ctaLink: cell.ctaLink || '',
			bg: cell.bg || '',
			color: cell.color || '',
			timelineSync: cell.timelineSync || ''
		};
	}

	/** Layout classes and variables, as rawnaq_bento_cell_layout() builds them. */
	function cellLayout(a) {
		var col = clamp(a.colSpan, 1, 6, 1);
		var row = clamp(a.rowSpan, 1, 6, 1);
		var style = { '--bento-span-col': col, '--bento-span-row': row };
		var classes = ['is-col-' + col, 'is-row-' + row];
		var order = clamp(a.orderDesk, -20, 20, 0);
		var colMd = clamp(a.colMd, 0, 6, 0);
		var rowMd = clamp(a.rowMd, 0, 6, 0);
		var orderMd = clamp(a.orderMd, -20, 20, 0);
		var colSm = clamp(a.colSm, 0, 6, 0);
		var rowSm = clamp(a.rowSm, 0, 6, 0);
		var orderSm = clamp(a.orderSm, -20, 20, 0);
		if (order) { style['--bento-order'] = order; }
		if (colMd) { style['--bento-span-col-md'] = colMd; classes.push('is-col-md-' + colMd); }
		if (rowMd) { style['--bento-span-row-md'] = rowMd; classes.push('is-row-md-' + rowMd); }
		if (orderMd) { style['--bento-order-md'] = orderMd; }
		if (colSm) { style['--bento-span-col-sm'] = colSm; classes.push('is-col-sm-' + colSm); }
		if (rowSm) { style['--bento-span-row-sm'] = rowSm; classes.push('is-row-sm-' + rowSm); }
		if (orderSm) { style['--bento-order-sm'] = orderSm; }
		if (colSm || rowSm) { classes.push('has-sm-span'); }
		return { classes: classes, style: style };
	}

	function tagStyle(a) {
		var style = {};
		if (a.tagBg) {
			style.background = a.tagBg;
			style['--bento-tag-cell-bg'] = a.tagBg;
		}
		if (a.tagColor) {
			style.color = a.tagColor;
			style['--bento-tag-cell-color'] = a.tagColor;
		}
		return style;
	}

	// ── Bento Cell ──────────────────────────────────────────────────────

	/** Server preview of a post cell: the inner markup of the rendered cell. */
	function usePostPreview(a, enabled) {
		var st = useState({ html: '', loading: false });
		var key = enabled ? JSON.stringify([a.postSource, a.postId, a.postOffset, a.postCategory, a.postDisplayMode, a.postShowImage, a.postShowBadge, a.postShowDate, a.postShowAuthor, a.postExcerptLength, a.postReadMore, a.title, a.subtitle, a.tag, a.ctaText]) : '';
		useEffect(function () {
			if (!enabled || !wp.apiFetch) {
				return undefined;
			}
			var live = true;
			st[1](function (prev) { return { html: prev.html, loading: true }; });
			var timer = setTimeout(function () {
				var attrs = {};
				Object.keys(a).forEach(function (k) {
					if (k !== 'className') {
						attrs[k] = a[k];
					}
				});
				wp.apiFetch({
					path: '/wp/v2/block-renderer/' + CELL + '?context=edit',
					method: 'POST',
					data: { attributes: attrs }
				}).then(function (res) {
					if (!live) {
						return;
					}
					var doc = new window.DOMParser().parseFromString('<body>' + ((res && res.rendered) || '') + '</body>', 'text/html');
					var cellEl = doc.body.querySelector('.rawnaq-bento-cell');
					st[1]({ html: cellEl ? cellEl.innerHTML : '', loading: false });
				}).catch(function () {
					if (live) {
						st[1]({ html: '', loading: false });
					}
				});
			}, 400);
			return function () {
				live = false;
				clearTimeout(timer);
			};
		}, [key]);
		return st[0];
	}

	function CellEdit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var clientId = props.clientId;
		var sel = props.isSelected;
		var type = choice(a.cellType, TYPES, 'text');
		var titleTag = choice((props.context || {})['rawnaq/bentoTitleTag'], TITLE_TAGS, 'div');

		var info = data.useSelect(function (select) {
			var store = select('core/block-editor');
			return {
				root: store.getBlockRootClientId(clientId),
				index: store.getBlockIndex(clientId),
				inner: store.getBlocks(clientId)
			};
		}, [clientId]);
		var dispatch = data.useDispatch('core/block-editor');
		var free = info.inner.length > 0;
		var preview = usePostPreview(a, type === 'post' && !free);

		function set(key) {
			return function (v) {
				var u = {};
				u[key] = v;
				setAttributes(u);
			};
		}

		function addAfter() {
			dispatch.insertBlocks(wp.blocks.createBlock(CELL, { cellType: 'text', title: __('New cell', 'rawnaq') }), info.index + 1, info.root);
		}

		/** Turn a free-content cell into a cell with fields. */
		function convertToFields() {
			if (!window.confirm(__('Turn this cell into a cell with fields? The title, tag, text and image are kept; other blocks (lists, buttons) are removed.', 'rawnaq'))) {
				return;
			}
			var next = { title: a.title || '', subtitle: a.subtitle || '', tag: a.tag || '', image: a.image || '' };
			var texts = [];
			info.inner.forEach(function (b) {
				var at = b.attributes || {};
				var plain = lib.htmlToText(String(at.content || ''));
				if (b.name === 'core/heading' && !next.title) {
					next.title = plain;
				} else if (b.name === 'core/paragraph' && /rawnaq-bento-tag-p/.test(at.className || '')) {
					next.tag = next.tag || plain;
				} else if (b.name === 'core/paragraph' && plain) {
					texts.push(plain);
				} else if (b.name === 'core/image' && at.url && !next.image) {
					next.image = at.url;
					next.imageAlt = at.alt || '';
				}
			});
			if (!next.subtitle && texts.length) {
				next.subtitle = texts.join('\n');
			}
			if (!next.image && a.mediaUrl && type !== 'video') {
				next.image = a.mediaUrl;
			}
			if (type === 'video' && a.mediaUrl && !a.video) {
				next.video = a.mediaUrl;
			}
			setAttributes(next);
			dispatch.replaceInnerBlocks(clientId, [], false);
		}

		function toFreeContent() {
			var blocks = [];
			if (a.tag) {
				blocks.push(wp.blocks.createBlock('core/paragraph', { content: lib.textToHtml(a.tag), className: 'rawnaq-bento-tag-p' }));
			}
			blocks.push(wp.blocks.createBlock('core/heading', { level: 3, content: lib.textToHtml(a.title || __('Cell title', 'rawnaq')) }));
			if (a.subtitle) {
				blocks.push(wp.blocks.createBlock('core/paragraph', { content: lib.textToHtml(a.subtitle) }));
			}
			dispatch.replaceInnerBlocks(clientId, blocks, false);
		}

		// ── Classes and style, as on the site ──

		var layout = cellLayout(a);
		var classes = ['rawnaq-bento-cell'].concat(layout.classes);
		var alignClass = ['top', 'center', 'bottom'].indexOf(a.align) !== -1 ? 'is-align-' + a.align : '';
		if (alignClass) {
			classes.push(alignClass);
		}
		var video = type === 'video' ? parseVideo(a.video || a.mediaUrl) : null;
		if (free) {
			classes.push('is-free-content');
			if (type !== 'text' && type !== 'post') {
				classes.push('is-' + type);
			}
		} else if (type !== 'text') {
			classes.push('is-' + type);
			if (video && video.embed) {
				classes.push('is-embed');
			}
			if (type === 'post') {
				classes.push(a.postDisplayMode === 'card' ? 'is-card' : 'is-cover');
			}
		}
		if (a.timelineSync) {
			classes.push('tl-sync');
		}
		var style = Object.assign({}, layout.style);
		if (a.bg) {
			style.backgroundColor = a.bg;
		}
		if (a.color) {
			style.color = a.color;
		}
		var blockProps = be.useBlockProps({ className: classes.join(' '), style: style, role: 'listitem' });

		// ── Content, as rawnaq_bento_render_cell() prints it ──

		function tagEl() {
			if (!a.tag && !sel) {
				return null;
			}
			return el(Text, {
				tagName: 'div',
				className: 'rawnaq-bento-tag' + (a.tagBg || a.tagColor ? ' has-custom' : ''),
				style: tagStyle(a),
				value: a.tag || '',
				onChange: set('tag'),
				placeholder: __('Tag', 'rawnaq'),
				label: __('Tag', 'rawnaq')
			});
		}
		function titleEl(placeholder) {
			if (!a.title && !sel) {
				return null;
			}
			return el(Text, { tagName: titleTag, className: 'rawnaq-bento-title', value: a.title || '', onChange: set('title'), placeholder: placeholder || __('Title', 'rawnaq'), label: __('Title', 'rawnaq') });
		}
		function subEl() {
			if (!a.subtitle && !sel) {
				return null;
			}
			return el(Text, { tagName: 'div', className: 'rawnaq-bento-sub', value: a.subtitle || '', onChange: set('subtitle'), placeholder: __('Short text', 'rawnaq'), label: __('Text', 'rawnaq') });
		}
		function ctaEl() {
			if (!a.ctaText && !sel) {
				return null;
			}
			return el(Text, {
				tagName: 'span',
				className: 'rawnaq-bento-cta' + (a.ctaLink || a.link ? '' : ' is-static'),
				value: a.ctaText || '',
				onChange: set('ctaText'),
				placeholder: __('Button text', 'rawnaq'),
				label: __('Button text', 'rawnaq')
			});
		}
		var gradient = el('div', { className: 'rawnaq-bento-media', style: { background: 'linear-gradient(135deg,#0f766e,#134e4a)' }, 'aria-hidden': 'true' });
		var image = a.image || (type !== 'video' ? a.mediaUrl : '') || '';

		var content;
		if (free) {
			content = el('div', { className: 'rawnaq-bento-cell-inner rawnaq-bento-body' },
				el(be.InnerBlocks, { allowedBlocks: FREE_BLOCKS, templateLock: false })
			);
		} else if (type === 'post') {
			content = preview.html
				? el(RawHTML, { className: 'rawnaq-bento-raw' }, preview.html)
				: el('div', { className: 'rawnaq-bento-body' }, el(c.Spinner));
		} else if (type === 'testimonial') {
			var initial = (a.title || '').trim().charAt(0).toUpperCase();
			content = el(Fragment, {},
				tagEl(),
				(a.subtitle || sel) ? el(Text, { tagName: 'blockquote', className: 'rawnaq-bento-quote', value: a.subtitle || '', onChange: set('subtitle'), placeholder: __('What the customer said', 'rawnaq'), label: __('Quote', 'rawnaq'), multiline: true }) : null,
				int(a.rating, 0) > 0 ? el('div', { className: 'rawnaq-bento-stars' }, new Array(clamp(a.rating, 0, 5, 0) + 1).join('★')) : null,
				el('div', { className: 'rawnaq-bento-author' },
					a.avatar
						? el('img', { className: 'rawnaq-bento-avatar', src: a.avatar, alt: '' })
						: (initial ? el('div', { className: 'rawnaq-bento-avatar is-placeholder', 'aria-hidden': 'true' }, initial) : null),
					el('div', { className: 'rawnaq-bento-author-meta' },
						(a.title || sel) ? el(Text, { tagName: 'div', className: 'rawnaq-bento-author-name', value: a.title || '', onChange: set('title'), placeholder: __('Name', 'rawnaq'), label: __('Name', 'rawnaq') }) : null,
						(a.role || sel) ? el(Text, { tagName: 'div', className: 'rawnaq-bento-author-role', value: a.role || '', onChange: set('role'), placeholder: __('Role or company', 'rawnaq'), label: __('Role', 'rawnaq') }) : null
					)
				),
				ctaEl()
			);
		} else if (type === 'stat') {
			content = el(Fragment, {},
				tagEl(),
				el('div', { className: 'rawnaq-bento-num' },
					(a.prefix || sel) ? el(Text, { tagName: 'span', className: 'rawnaq-bento-num-part', value: a.prefix || '', onChange: set('prefix'), placeholder: '+', label: __('Before the number', 'rawnaq') }) : null,
					el(Text, { tagName: 'span', value: a.stat || '', onChange: set('stat'), placeholder: '0', label: __('Number', 'rawnaq') }),
					(a.suffix || sel) ? el(Text, { tagName: 'span', className: 'rawnaq-bento-num-part', value: a.suffix || '', onChange: set('suffix'), placeholder: '%', label: __('After the number', 'rawnaq') }) : null
				),
				subEl(),
				ctaEl()
			);
		} else if (type === 'image' || type === 'video') {
			var media;
			if (type === 'video') {
				media = !video
					? el('div', { className: 'rawnaq-bento-media', style: { background: '#1e1b2e' }, 'aria-hidden': 'true' })
					: (video.embed
						? el('iframe', { className: 'rawnaq-bento-embed', src: video.embed, title: a.title || __('Video', 'rawnaq'), loading: 'lazy', tabIndex: -1 })
						: el('video', { className: 'rawnaq-bento-video', src: video.src, muted: true, playsInline: true, loop: true, preload: 'metadata' }));
			} else {
				media = image ? el('img', { className: 'rawnaq-bento-media', src: image, alt: a.imageAlt || '' }) : gradient;
			}
			content = el(Fragment, {},
				media,
				el('div', { className: 'rawnaq-bento-overlay', 'aria-hidden': 'true' }),
				el('div', { className: 'rawnaq-bento-body' }, tagEl(), titleEl(), subEl(), ctaEl())
			);
		} else {
			var icon = dashicon(a.icon);
			content = el(Fragment, {},
				tagEl(),
				icon ? el('div', { className: 'rawnaq-bento-icon', 'aria-hidden': 'true' }, el('span', { className: 'dashicons ' + icon })) : null,
				titleEl(),
				subEl(),
				ctaEl()
			);
		}

		// ── Toolbar ──

		var labels = typeLabels();
		var col = clamp(a.colSpan, 1, 6, 1);
		var row = clamp(a.rowSpan, 1, 6, 1);
		var toolbar = el(Fragment, {},
			el(be.BlockControls, { group: 'block' },
				el(c.ToolbarGroup, {},
					el(c.ToolbarButton, { icon: 'plus', label: __('Add cell after this one', 'rawnaq'), onClick: addAfter }),
					free ? null : el(c.ToolbarDropdownMenu, {
						icon: 'screenoptions',
						label: __('Cell type', 'rawnaq'),
						controls: TYPES.map(function (t) {
							return { title: labels[t], isActive: t === type, onClick: function () { setAttributes({ cellType: t }); } };
						})
					})
				),
				el(c.ToolbarGroup, {},
					el(c.ToolbarButton, { icon: 'minus', label: __('Narrower', 'rawnaq'), disabled: col <= 1, onClick: function () { setAttributes({ colSpan: col - 1 }); } }),
					el(c.ToolbarButton, { icon: 'leftright', label: sprintf(__('Wider (now %d columns)', 'rawnaq'), col), disabled: col >= 6, onClick: function () { setAttributes({ colSpan: col + 1 }); } }),
					el(c.ToolbarButton, { icon: 'arrow-up-alt2', label: __('Shorter', 'rawnaq'), disabled: row <= 1, onClick: function () { setAttributes({ rowSpan: row - 1 }); } }),
					el(c.ToolbarButton, { icon: 'arrow-down-alt2', label: sprintf(__('Taller (now %d rows)', 'rawnaq'), row), disabled: row >= 6, onClick: function () { setAttributes({ rowSpan: row + 1 }); } })
				)
			),
			el(be.BlockControls, { group: 'other' },
				(!free && type === 'image') ? el(lib.MediaButtons, {
					url: image,
					id: a.imageId || 0,
					label: __('Cell image', 'rawnaq'),
					onSelect: function (m) { setAttributes({ image: m.url || '', imageId: m.id || 0, imageAlt: m.alt || '', mediaUrl: '' }); },
					onRemove: function () { setAttributes({ image: '', imageId: 0, imageAlt: '', mediaUrl: '' }); }
				}) : null,
				el(lib.LinkButton, {
					label: __('Cell link', 'rawnaq'),
					url: a.link || '',
					newTab: !!a.linkNewTab,
					withNewTab: true,
					onChange: function (v) { setAttributes({ link: v.url || '', linkNewTab: !!v.newTab }); }
				})
			)
		);

		// ── Sidebar ──

		function colorItem(label, key) {
			return { label: label, value: a[key], onChange: function (v) { var u = {}; u[key] = v || ''; setAttributes(u); } };
		}

		var fields = free ? el(c.PanelBody, { title: __('Cell content', 'rawnaq'), initialOpen: true },
			el('p', { className: 'rawnaq-bento-panel-note' }, __('This cell holds blocks, as cells made in the older editor do. Edit them in the cell, or turn it into a cell with fields to use the number, video, testimonial and post types.', 'rawnaq')),
			el(c.Button, { variant: 'secondary', onClick: convertToFields }, __('Turn into a cell with fields', 'rawnaq'))
		) : el(c.PanelBody, { title: __('Cell content', 'rawnaq'), initialOpen: true },
			el(c.SelectControl, {
				label: __('Type', 'rawnaq'),
				value: type,
				options: TYPES.map(function (t) { return { label: labels[t], value: t }; }),
				onChange: function (v) { setAttributes({ cellType: v }); }
			}),
			type === 'post' ? el('p', { className: 'rawnaq-bento-panel-note' }, __('Empty title, text and tag come from the post.', 'rawnaq')) : null,
			el(c.TextControl, { label: __('Tag', 'rawnaq'), value: a.tag || '', onChange: set('tag') }),
			el(c.TextControl, { label: type === 'testimonial' ? __('Name', 'rawnaq') : __('Title', 'rawnaq'), value: a.title || '', onChange: set('title') }),
			el(c.TextareaControl, { label: type === 'testimonial' ? __('Quote', 'rawnaq') : __('Text', 'rawnaq'), value: a.subtitle || '', rows: 3, onChange: set('subtitle') }),
			type === 'testimonial' ? el(Fragment, {},
				el(c.TextControl, { label: __('Role or company', 'rawnaq'), value: a.role || '', onChange: set('role') }),
				el(c.RangeControl, { label: __('Stars (0 hides them)', 'rawnaq'), value: clamp(a.rating, 0, 5, 0), min: 0, max: 5, onChange: function (v) { setAttributes({ rating: v || 0 }); } }),
				el(lib.ImageControl, {
					label: __('Photo', 'rawnaq'),
					url: a.avatar || '',
					id: 0,
					onSelect: function (m) { setAttributes({ avatar: m.url || '' }); },
					onRemove: function () { setAttributes({ avatar: '' }); }
				})
			) : null,
			type === 'stat' ? el(Fragment, {},
				el(c.TextControl, { label: __('Number', 'rawnaq'), help: __('A plain number counts up when it comes into view; anything else (24/7) shows as typed.', 'rawnaq'), value: a.stat || '', onChange: set('stat') }),
				el(c.TextControl, { label: __('Before the number', 'rawnaq'), value: a.prefix || '', onChange: set('prefix') }),
				el(c.TextControl, { label: __('After the number', 'rawnaq'), value: a.suffix || '', onChange: set('suffix') })
			) : null,
			(type === 'text' || type === 'featured') ? el(c.BaseControl, { id: 'rawnaq-bento-icon-' + clientId, label: __('Icon', 'rawnaq') },
				el(lib.IconPicker, { value: a.icon || '', onChange: set('icon') })
			) : null,
			(type === 'image' || type === 'post') ? el(Fragment, {},
				el(lib.ImageControl, {
					label: type === 'post' ? __('Image instead of the post image', 'rawnaq') : __('Image', 'rawnaq'),
					url: image,
					id: a.imageId || 0,
					onSelect: function (m) { setAttributes({ image: m.url || '', imageId: m.id || 0, imageAlt: m.alt || '', mediaUrl: '' }); },
					onRemove: function () { setAttributes({ image: '', imageId: 0, imageAlt: '', mediaUrl: '' }); }
				}),
				(type === 'image' && image) ? el(c.TextControl, { label: __('Image alt text', 'rawnaq'), help: __('Used when the cell has no title or text.', 'rawnaq'), value: a.imageAlt || '', onChange: set('imageAlt') }) : null
			) : null,
			type === 'video' ? el(c.TextControl, {
				label: __('Video URL', 'rawnaq'),
				help: __('YouTube, Vimeo, or an mp4 or webm file.', 'rawnaq'),
				value: a.video || a.mediaUrl || '',
				onChange: function (v) { setAttributes({ video: v, mediaUrl: '' }); }
			}) : null,
			el(c.TextControl, { label: __('Button text', 'rawnaq'), value: a.ctaText || '', onChange: set('ctaText') }),
			el(c.TextControl, { label: __('Button link', 'rawnaq'), help: __('Empty uses the cell link.', 'rawnaq'), type: 'url', placeholder: 'https://', value: a.ctaLink || '', onChange: set('ctaLink') }),
			a.ctaLink ? el(c.ToggleControl, { label: __('Open the button link in a new tab', 'rawnaq'), checked: !!a.ctaNewTab, onChange: function (v) { setAttributes({ ctaNewTab: !!v }); } }) : null,
			el(c.TextControl, { label: __('Cell link', 'rawnaq'), help: __('Without a button, the whole cell links here.', 'rawnaq'), type: 'url', placeholder: 'https://', value: a.link || '', onChange: set('link') }),
			el(c.Button, { variant: 'link', onClick: toFreeContent }, __('Use blocks in this cell instead', 'rawnaq'))
		);

		var postPanel = (!free && type === 'post') ? el(c.PanelBody, { title: __('Post', 'rawnaq'), initialOpen: true },
			el(c.SelectControl, {
				label: __('Which post', 'rawnaq'),
				value: a.postSource === 'specific' ? 'specific' : 'latest',
				options: [
					{ label: __('The latest post', 'rawnaq'), value: 'latest' },
					{ label: __('A chosen post', 'rawnaq'), value: 'specific' }
				],
				onChange: function (v) { setAttributes({ postSource: v }); }
			}),
			a.postSource === 'specific'
				? el(c.TextControl, { label: __('Post ID', 'rawnaq'), help: __('Only published, public posts are shown.', 'rawnaq'), type: 'number', value: a.postId ? String(a.postId) : '', onChange: function (v) { setAttributes({ postId: int(v, 0) }); } })
				: el(Fragment, {},
					el(c.RangeControl, { label: __('Skip this many latest posts', 'rawnaq'), value: clamp(a.postOffset, 0, 50, 0), min: 0, max: 50, onChange: function (v) { setAttributes({ postOffset: v || 0 }); } }),
					el(c.TextControl, { label: __('Only this category (slug)', 'rawnaq'), value: a.postCategory || '', onChange: set('postCategory') })
				),
			el(c.SelectControl, {
				label: __('Look', 'rawnaq'),
				value: a.postDisplayMode === 'card' ? 'card' : 'cover',
				options: [
					{ label: __('Image fills the cell', 'rawnaq'), value: 'cover' },
					{ label: __('Card with the image on top', 'rawnaq'), value: 'card' }
				],
				onChange: function (v) { setAttributes({ postDisplayMode: v }); }
			}),
			el(c.ToggleControl, { label: __('Post image', 'rawnaq'), checked: a.postShowImage !== false, onChange: function (v) { setAttributes({ postShowImage: !!v }); } }),
			el(c.ToggleControl, { label: __('Category tag', 'rawnaq'), checked: a.postShowBadge !== false, onChange: function (v) { setAttributes({ postShowBadge: !!v }); } }),
			el(c.ToggleControl, { label: __('Date', 'rawnaq'), checked: a.postShowDate !== false, onChange: function (v) { setAttributes({ postShowDate: !!v }); } }),
			el(c.ToggleControl, { label: __('Author', 'rawnaq'), checked: !!a.postShowAuthor, onChange: function (v) { setAttributes({ postShowAuthor: !!v }); } }),
			el(c.RangeControl, { label: __('Words of the excerpt', 'rawnaq'), value: clamp(a.postExcerptLength, 5, 100, 14), min: 5, max: 100, onChange: function (v) { setAttributes({ postExcerptLength: v || 14 }); } }),
			el(c.TextControl, { label: __('"Read more" text', 'rawnaq'), value: a.postReadMore || '', onChange: set('postReadMore') })
		) : null;

		var sizeHelp = __('0 uses the desktop value.', 'rawnaq');
		var layoutPanel = el(c.PanelBody, { title: __('Size and position', 'rawnaq'), initialOpen: false },
			el(c.RangeControl, { label: __('Columns wide', 'rawnaq'), value: col, min: 1, max: 6, onChange: function (v) { setAttributes({ colSpan: v || 1 }); } }),
			el(c.RangeControl, { label: __('Rows tall', 'rawnaq'), value: row, min: 1, max: 6, onChange: function (v) { setAttributes({ rowSpan: v || 1 }); } }),
			el(c.SelectControl, {
				label: __('Content position', 'rawnaq'),
				value: a.align || '',
				options: [
					{ label: __('As the type sets it', 'rawnaq'), value: '' },
					{ label: __('Top', 'rawnaq'), value: 'top' },
					{ label: __('Middle', 'rawnaq'), value: 'center' },
					{ label: __('Bottom', 'rawnaq'), value: 'bottom' }
				],
				onChange: function (v) { setAttributes({ align: v }); }
			}),
			el(c.RangeControl, { label: __('Order (0 keeps the place)', 'rawnaq'), value: clamp(a.orderDesk, -20, 20, 0), min: -20, max: 20, onChange: function (v) { setAttributes({ orderDesk: v || 0 }); } }),
			el('p', { className: 'rawnaq-bento-panel-note' }, __('Tablets', 'rawnaq')),
			el(c.RangeControl, { label: __('Columns wide', 'rawnaq'), help: sizeHelp, value: clamp(a.colMd, 0, 6, 0), min: 0, max: 6, onChange: function (v) { setAttributes({ colMd: v || 0 }); } }),
			el(c.RangeControl, { label: __('Rows tall', 'rawnaq'), help: sizeHelp, value: clamp(a.rowMd, 0, 6, 0), min: 0, max: 6, onChange: function (v) { setAttributes({ rowMd: v || 0 }); } }),
			el(c.RangeControl, { label: __('Order', 'rawnaq'), value: clamp(a.orderMd, -20, 20, 0), min: -20, max: 20, onChange: function (v) { setAttributes({ orderMd: v || 0 }); } }),
			el('p', { className: 'rawnaq-bento-panel-note' }, __('Phones', 'rawnaq')),
			el(c.RangeControl, { label: __('Columns wide', 'rawnaq'), help: __('0 is the full width.', 'rawnaq'), value: clamp(a.colSm, 0, 6, 0), min: 0, max: 6, onChange: function (v) { setAttributes({ colSm: v || 0 }); } }),
			el(c.RangeControl, { label: __('Rows tall', 'rawnaq'), help: __('0 fits the content.', 'rawnaq'), value: clamp(a.rowSm, 0, 6, 0), min: 0, max: 6, onChange: function (v) { setAttributes({ rowSm: v || 0 }); } }),
			el(c.RangeControl, { label: __('Order', 'rawnaq'), value: clamp(a.orderSm, -20, 20, 0), min: -20, max: 20, onChange: function (v) { setAttributes({ orderSm: v || 0 }); } })
		);

		var linkPanel = el(c.PanelBody, { title: __('Link with other blocks', 'rawnaq'), initialOpen: false },
			el(c.TextControl, {
				label: __('Follow a timeline', 'rawnaq'),
				help: __('The name of a Scroll Sync Timeline: this cell reacts while that timeline scrolls.', 'rawnaq'),
				value: a.timelineSync || '',
				onChange: set('timelineSync')
			})
		);

		var sidebar = el(be.InspectorControls, {}, fields, postPanel, layoutPanel, linkPanel);
		var colors = el(lib.ColorPanel, {
			title: __('Cell colors', 'rawnaq'),
			colors: [
				colorItem(__('Background', 'rawnaq'), 'bg'),
				colorItem(__('Text', 'rawnaq'), 'color'),
				free ? null : colorItem(__('Tag background', 'rawnaq'), 'tagBg'),
				free ? null : colorItem(__('Tag text', 'rawnaq'), 'tagColor')
			]
		});

		return el(Fragment, {}, toolbar, sidebar, colors, el('div', blockProps, content));
	}

	/** Cell markup saved by the older editor (apiVersion 1, static save). */
	function legacyCellSave(props) {
		var a = props.attributes;
		var type = a.cellType || 'text';
		var classes = ['rawnaq-bento-cell'];
		if (type === 'featured') { classes.push('is-featured'); }
		if (type === 'image') { classes.push('is-image'); }
		if (type === 'video') { classes.push('is-video'); }
		if (type === 'stat') { classes.push('is-stat'); }
		if (type === 'testimonial') { classes.push('is-testimonial'); }
		if (type === 'post') {
			classes.push('is-post');
			classes.push(a.postDisplayMode === 'card' ? 'is-card' : 'is-cover');
		}
		if (a.align === 'center') { classes.push('align-center'); }
		if (a.align === 'bottom') { classes.push('align-bottom'); }
		if (a.colMd) { classes.push('has-md-col-' + a.colMd); }
		if (a.rowMd) { classes.push('has-md-row-' + a.rowMd); }
		if (a.colSm) { classes.push('has-sm-col-' + a.colSm); }
		if (a.rowSm) { classes.push('has-sm-row-' + a.rowSm); }
		var style = { gridColumn: 'span ' + (a.colSpan || 1), gridRow: 'span ' + (a.rowSpan || 1) };
		if (a.orderDesk) {
			style.order = String(a.orderDesk);
		}
		var Tag = a.link ? 'a' : 'div';
		var tagProps = { className: classes.join(' '), style: style, role: 'listitem' };
		if (a.link) {
			tagProps.href = a.link;
		}
		return el(Tag, tagProps,
			el('div', { className: 'rawnaq-bento-cell-inner rawnaq-bento-body' }, el(be.InnerBlocks.Content))
		);
	}

	/** Attributes of the older cell block, for its deprecation. */
	function legacyCellAttributes() {
		var out = {};
		var defs = {
			cellType: ['string', 'text'], colSpan: ['number', 1], rowSpan: ['number', 1],
			colMd: ['number', 0], rowMd: ['number', 0], colSm: ['number', 0], rowSm: ['number', 0],
			orderDesk: ['number', 0], orderMd: ['number', 0], orderSm: ['number', 0],
			align: ['string', ''], tag: ['string', ''], link: ['string', ''], mediaUrl: ['string', ''],
			tagBg: ['string', ''], tagColor: ['string', ''],
			postSource: ['string', 'latest'], postId: ['number', 0], postOffset: ['number', 0], postCategory: ['string', ''],
			postDisplayMode: ['string', 'cover'], postShowImage: ['boolean', true], postShowBadge: ['boolean', true],
			postShowDate: ['boolean', true], postShowAuthor: ['boolean', false], postExcerptLength: ['number', 14], postReadMore: ['string', '']
		};
		Object.keys(defs).forEach(function (k) {
			out[k] = { type: defs[k][0], default: defs[k][1] };
		});
		return out;
	}

	wp.blocks.registerBlockType(CELL, {
		edit: CellEdit,
		save: function () {
			return el(be.InnerBlocks.Content);
		},
		// Cells saved by the older editor: static markup around the blocks.
		deprecated: [{
			apiVersion: 1,
			attributes: legacyCellAttributes(),
			supports: { html: false, reusable: false },
			save: legacyCellSave
		}]
	});

	// ── Bento Grid ──────────────────────────────────────────────────────

	function GridEdit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var clientId = props.clientId;
		var theme = choice(a.cardStyle || a.theme, THEMES, 'elevated');
		var hover = choice(a.hoverEffect, HOVERS, 'lift');
		var preset = a.preset || 'featured';
		var cols = preset === 'wide' ? 3 : (preset === 'custom' ? clamp(a.columns, 2, 6, 4) : 4);
		var colGap = typeof a.columnGap === 'number' ? a.columnGap : int(a.gap, 16);
		var rowGap = typeof a.rowGap === 'number' ? a.rowGap : int(a.gap, 16);
		var presets = window.rawnaqBentoPresets || {};

		var info = data.useSelect(function (select) {
			var store = select('core/block-editor');
			return {
				count: store.getBlockCount(clientId),
				hasSelectedChild: store.hasSelectedInnerBlock(clientId, true)
			};
		}, [clientId]);
		var dispatch = data.useDispatch('core/block-editor');

		// First open: turn the older cell list (or the default cells) into cells.
		var seeded = useRef(false);
		useEffect(function () {
			if (seeded.current) {
				return;
			}
			seeded.current = true;
			if (info.count) {
				return;
			}
			var list = parseJson(a.cellsJson, []);
			if (Array.isArray(list) && list.length) {
				dispatch.replaceInnerBlocks(clientId, list.map(function (cell) {
					return wp.blocks.createBlock(CELL, cellAttrs(cell));
				}), false);
			}
		}, []);

		function addCell() {
			dispatch.insertBlocks(wp.blocks.createBlock(CELL, { cellType: 'text', title: __('New cell', 'rawnaq') }), info.count, clientId);
		}

		function applyPreset() {
			var pack = presets[preset];
			if (!pack || !pack.cells || !pack.cells.length) {
				return;
			}
			if (info.count && !window.confirm(__('Replace all cells with this layout?', 'rawnaq'))) {
				return;
			}
			var next = { cellsJson: JSON.stringify(pack.cells) };
			if (pack.columns) {
				next.columns = pack.columns;
			}
			setAttributes(next);
			dispatch.replaceInnerBlocks(clientId, pack.cells.map(function (cell) {
				return wp.blocks.createBlock(CELL, cellAttrs(cell));
			}), false);
		}

		function color(key, fallback) {
			return a[key] || fallback;
		}
		var gridStyle = {
			'--bento-row': clamp(a.rowHeight, 60, 400, 140) + 'px',
			'--bento-gap-col': colGap + 'px',
			'--bento-gap-row': rowGap + 'px',
			'--bento-radius': clamp(a.radius, 0, 60, 18) + 'px',
			'--bento-tag-bg': color('tagBg', '#fef3c7'),
			'--bento-tag-color': color('tagColor', '#92400e'),
			'--bento-title-color': color('titleColor', '#13231c'),
			'--bento-sub-color': color('subColor', '#5c6f66'),
			'--bento-icon-color': color('iconColor', '#0f766e'),
			'--bento-stat-color': color('statColor', '#0f766e'),
			'--bento-panel': color('cellBg', '#ffffff'),
			'--bento-line': color('cellBorder', '#d7e2dc'),
			'--bento-featured-from': color('featuredFrom', '#0f766e'),
			'--bento-featured-to': color('featuredTo', '#134e4a'),
			'--bento-accent': color('iconColor', '#0f766e'),
			'--bento-overlay-opacity': String(clamp(a.overlayOpacity, 0, 100, 100) / 100),
			'--bento-cta-bg': color('ctaBg', '#fbbf24'),
			'--bento-cta-color': color('ctaColor', '#92400e')
		};

		var blockProps = be.useBlockProps({ className: 'rawnaq-bento-stage rawnaq-bento-editor' });
		var innerProps = be.useInnerBlocksProps({
			className: 'rawnaq-bento-grid is-innerblocks is-theme-' + theme + (a.hairline ? ' rawnaq-bento-hairline' : ''),
			style: gridStyle,
			'data-cols': String(cols),
			'data-theme': theme,
			'data-reveal': '0',
			'data-hover': hover,
			role: 'list'
		}, {
			allowedBlocks: [CELL],
			orientation: 'horizontal',
			templateLock: false,
			renderAppender: false
		});

		var toolbar = el(be.BlockControls, { group: 'block' },
			el(c.ToolbarGroup, {},
				el(c.ToolbarButton, { icon: 'plus', label: __('Add cell', 'rawnaq'), onClick: addCell })
			)
		);

		var presetKeys = Object.keys(presets);
		var sidebar = el(be.InspectorControls, {},
			el(c.PanelBody, { title: __('Grid', 'rawnaq'), initialOpen: true },
				el(c.SelectControl, {
					label: __('Columns', 'rawnaq'),
					value: preset,
					options: [
						{ label: __('4 columns (featured)', 'rawnaq'), value: 'featured' },
						{ label: __('4 columns (equal)', 'rawnaq'), value: 'equal' },
						{ label: __('3 columns (wide)', 'rawnaq'), value: 'wide' },
						{ label: __('Choose the number', 'rawnaq'), value: 'custom' }
					],
					onChange: function (v) { setAttributes({ preset: v }); }
				}),
				preset === 'custom'
					? el(c.RangeControl, { label: __('Number of columns', 'rawnaq'), value: clamp(a.columns, 2, 6, 4), min: 2, max: 6, onChange: function (v) { setAttributes({ columns: v || 4 }); } })
					: (presetKeys.indexOf(preset) !== -1 ? el(c.Button, { variant: 'secondary', className: 'rawnaq-bento-apply', onClick: applyPreset }, __('Use this layout\'s cells', 'rawnaq')) : null),
				el(c.RangeControl, { label: __('Row height (px)', 'rawnaq'), value: clamp(a.rowHeight, 60, 400, 140), min: 80, max: 280, onChange: function (v) { setAttributes({ rowHeight: v || 140 }); } }),
				el(c.RangeControl, { label: __('Space between columns (px)', 'rawnaq'), value: colGap, min: 0, max: 48, onChange: function (v) { setAttributes({ columnGap: v === undefined ? 16 : v }); } }),
				el(c.RangeControl, { label: __('Space between rows (px)', 'rawnaq'), value: rowGap, min: 0, max: 48, onChange: function (v) { setAttributes({ rowGap: v === undefined ? 16 : v }); } })
			),
			el(c.PanelBody, { title: __('Design', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('Design', 'rawnaq'),
					value: theme,
					options: [
						{ label: __('Raised cards', 'rawnaq'), value: 'elevated' },
						{ label: __('Frosted glass', 'rawnaq'), value: 'glass' },
						{ label: __('Obsidian', 'rawnaq'), value: 'obsidian' },
						{ label: __('Dark', 'rawnaq'), value: 'dark' },
						{ label: __('Spotlight', 'rawnaq'), value: 'spotlight' }
					],
					onChange: function (v) { setAttributes({ cardStyle: v, theme: v }); }
				}),
				el(c.RangeControl, { label: __('Corner radius (px)', 'rawnaq'), value: clamp(a.radius, 0, 60, 18), min: 0, max: 40, onChange: function (v) { setAttributes({ radius: v === undefined ? 18 : v }); } }),
				el(c.SelectControl, {
					label: __('On hover', 'rawnaq'),
					value: hover,
					options: [
						{ label: __('Lift', 'rawnaq'), value: 'lift' },
						{ label: __('Zoom the image', 'rawnaq'), value: 'zoom' },
						{ label: __('Tint', 'rawnaq'), value: 'tint' },
						{ label: __('Nothing', 'rawnaq'), value: 'none' }
					],
					onChange: function (v) { setAttributes({ hoverEffect: v }); }
				}),
				el(c.RangeControl, { label: __('Image shade (%)', 'rawnaq'), help: __('How dark the shade over image and video cells is.', 'rawnaq'), value: clamp(a.overlayOpacity, 0, 100, 100), min: 0, max: 100, onChange: function (v) { setAttributes({ overlayOpacity: v === undefined ? 100 : v }); } }),
				el(c.ToggleControl, { label: __('Thin borders', 'rawnaq'), checked: !!a.hairline, onChange: function (v) { setAttributes({ hairline: !!v }); } }),
				el(c.ToggleControl, { label: __('Fade in while scrolling', 'rawnaq'), checked: a.reveal !== false, onChange: function (v) { setAttributes({ reveal: !!v }); } }),
				el(c.SelectControl, {
					label: __('Title tag', 'rawnaq'),
					help: __('Pick a heading level that fits the page outline.', 'rawnaq'),
					value: choice(a.titleTag, TITLE_TAGS, 'div'),
					options: TITLE_TAGS.map(function (t) { return { label: t === 'div' ? __('Plain text (div)', 'rawnaq') : t.toUpperCase(), value: t }; }),
					onChange: function (v) { setAttributes({ titleTag: v }); }
				})
			)
		);

		function colorItem(label, key) {
			return { label: label, value: a[key], onChange: function (v) { var u = {}; u[key] = v || ''; setAttributes(u); } };
		}
		var colors = el(lib.ColorPanel, {
			title: __('Grid colors', 'rawnaq'),
			colors: [
				colorItem(__('Cell background', 'rawnaq'), 'cellBg'),
				colorItem(__('Cell border', 'rawnaq'), 'cellBorder'),
				colorItem(__('Title', 'rawnaq'), 'titleColor'),
				colorItem(__('Text', 'rawnaq'), 'subColor'),
				colorItem(__('Tag background', 'rawnaq'), 'tagBg'),
				colorItem(__('Tag text', 'rawnaq'), 'tagColor'),
				colorItem(__('Icon and accent', 'rawnaq'), 'iconColor'),
				colorItem(__('Number', 'rawnaq'), 'statColor'),
				colorItem(__('Featured cell: from', 'rawnaq'), 'featuredFrom'),
				colorItem(__('Featured cell: to', 'rawnaq'), 'featuredTo'),
				colorItem(__('Button background', 'rawnaq'), 'ctaBg'),
				colorItem(__('Button text', 'rawnaq'), 'ctaColor')
			]
		});

		return el(Fragment, {}, toolbar, sidebar, colors,
			el('div', blockProps,
				el('div', innerProps),
				(props.isSelected || info.hasSelectedChild) ? el('div', { className: 'rawnaq-bento-appender' },
					el(c.Button, { variant: 'secondary', icon: 'plus', onClick: addCell }, __('Add cell', 'rawnaq'))
				) : null
			)
		);
	}

	wp.blocks.registerBlockType('rawnaq/bento-grid', {
		edit: GridEdit,
		save: function () {
			return el(be.InnerBlocks.Content);
		}
	});
})(window.wp, window.rawnaqBlockLib);
