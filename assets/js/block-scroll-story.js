/**
 * Scroll Story Chapters block: editor.
 *
 * The canvas has the same markup as rawnaq_scroll_story_markup(), with the
 * chapter texts edited in place: tag, title, body (bold, italic and links),
 * caption and button text. Click a chapter (or its dot) to select it: the
 * pinned media then shows that chapter, its small toolbar moves, copies and
 * removes it, the block toolbar adds chapters, the image and the button
 * link, and the sidebar holds every field of the chapter and the settings.
 * Plain ES5 with wp.element.createElement, so no build step is needed.
 */
(function (wp, lib) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var RawHTML = wp.element.RawHTML;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var Text = lib.Text;

	var THEMES = ['cards', 'minimal', 'spotlight'];
	var RATIOS = ['4-5', '16-10', '1-1'];
	var BODY_FORMATS = ['core/bold', 'core/italic', 'core/link'];
	// Bodies with these tags cannot be typed in place; the sidebar edits them.
	var BLOCK_TAGS = /<\/?(p|div|ul|ol|li|h[1-6]|blockquote|table|figure|pre|hr|img|iframe)\b/i;

	function choice(value, allowed, fallback) {
		return allowed.indexOf(value) !== -1 ? value : fallback;
	}

	function clamp(value, min, max, fallback) {
		var n = typeof value === 'number' ? value : parseFloat(value);
		if (isNaN(n)) {
			n = fallback;
		}
		return Math.max(min, Math.min(max, Math.round(n)));
	}

	function pad(n) {
		return (n < 10 ? '0' : '') + n;
	}

	/**
	 * Stored body as RichText HTML. Like the site, text with "<" or "&" is
	 * read as HTML and anything else as plain text.
	 */
	function bodyToHtml(body) {
		body = String(body || '');
		if (!body) {
			return '';
		}
		return /[<&]/.test(body) ? body : lib.textToHtml(body);
	}

	/**
	 * RichText HTML back to the stored body: plain text while there is no
	 * formatting, so the site keeps its paragraphs, HTML once there is.
	 */
	function htmlToBody(html) {
		html = String(html || '');
		if (/<[a-z]/i.test(html.replace(/<br\s*\/?>/gi, ''))) {
			return html;
		}
		var text = lib.htmlToText(html);
		// Typed "<" or "&" stay escaped, as HTML, so the site shows them as typed.
		return /[<&]/.test(text) ? html : text;
	}

	function newChapter() {
		return {
			kicker: '',
			title: __('New chapter', 'rawnaq'),
			body: '',
			image: '',
			caption: '',
			ctaText: '',
			ctaUrl: ''
		};
	}

	function Edit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var chapters = lib.list(a, setAttributes, 'chaptersJson');
		var items = chapters.items;

		var theme = choice(a.cardStyle, THEMES, 'cards');
		var ratio = choice(a.mediaRatio, RATIOS, '4-5');
		var side = a.mediaSide === 'right' ? 'right' : 'left';
		var pinTop = clamp(a.pinTop, 40, 180, 96);
		var showCounter = a.showCounter !== false;
		var showProgress = a.showProgress !== false;

		var selState = useState(-1);
		var selected = selState[0];
		var setSelected = selState[1];

		useEffect(function () {
			if (!props.isSelected && selected !== -1) {
				setSelected(-1);
			}
		}, [props.isSelected]);

		var active = (props.isSelected && items[selected]) ? selected : -1;
		var shown = active >= 0 ? active : 0;
		var chapter = active >= 0 ? items[active] : null;

		function patch(index, obj) {
			chapters.patch(index, obj);
		}

		function addChapter(at) {
			chapters.add(newChapter(), at);
			setSelected(at === undefined ? items.length : at);
		}

		function moveChapter(index, dir) {
			var to = index + dir;
			if (to < 0 || to >= items.length) {
				return;
			}
			chapters.move(index, dir);
			setSelected(to);
		}

		function removeChapter(index) {
			chapters.remove(index);
			setSelected(-1);
		}

		function duplicateChapter(index) {
			chapters.duplicate(index);
			setSelected(index + 1);
		}

		function select(index) {
			if (selected !== index) {
				setSelected(index);
			}
		}

		function defaultKicker(i) {
			return sprintf(__('Chapter %s', 'rawnaq'), pad(i + 1));
		}

		function setImage(index, media) {
			patch(index, { image: media.url || '', imageId: media.id || 0, imageAlt: media.alt || '' });
		}

		function clearImage(index) {
			patch(index, { image: '', imageId: 0, imageAlt: '' });
		}

		// ── Canvas: the pinned media column ─────────────────────────────

		function renderMedia(ch, i) {
			ch = ch || {};
			var inner;
			if (ch.video) {
				inner = el('video', {
					className: 'rawnaq-story-video',
					src: ch.video,
					poster: ch.image || undefined,
					muted: true,
					loop: true,
					playsInline: true,
					preload: 'metadata'
				});
			} else if (ch.image) {
				inner = el('img', { className: 'rawnaq-story-img', src: ch.image, alt: ch.imageAlt || '' });
			} else {
				inner = el('div', { className: 'rawnaq-story-media-fallback' },
					el('div', { className: 'rawnaq-story-fallback-canvas' },
						el('div', { className: 'rawnaq-story-fallback-glow' }),
						el('div', { className: 'rawnaq-story-fallback-badge' },
							el('svg', { width: 16, height: 16, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2.2, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' },
								el('polygon', { points: '13 2 3 14 12 14 11 22 21 10 12 10 13 2' })),
							el('span', {}, ch.kicker || defaultKicker(i))
						),
						el('h4', { className: 'rawnaq-story-fallback-title' }, ch.title || defaultKicker(i)),
						el('div', { className: 'rawnaq-story-fallback-wireframe' },
							el('div', { className: 'rawnaq-story-wire-chip' }),
							el('div', { className: 'rawnaq-story-wire-lines' },
								el('span'), el('span'), el('span', { className: 'short' }))
						)
					)
				);
			}
			return el('div', { key: i, className: 'rawnaq-story-media' + (i === shown ? ' is-active' : ''), 'data-index': i }, inner);
		}

		var count = items.length;
		var shownChapter = items[shown] || {};
		var caption = shownChapter.caption || '';

		var pin = el('aside', { className: 'rawnaq-story-pin' },
			(showCounter || showProgress) ? el('div', { className: 'rawnaq-story-pin-header' },
				showCounter ? el('div', { className: 'rawnaq-story-counter' },
					el('span', { className: 'rawnaq-story-counter-current' }, pad(shown + 1)),
					el('span', { className: 'rawnaq-story-counter-divider' }, '/'),
					el('span', { className: 'rawnaq-story-counter-total' }, pad(count))
				) : null,
				showProgress ? el('div', { className: 'rawnaq-story-tracker', 'aria-hidden': 'true' },
					el('div', { className: 'rawnaq-story-tracker-fill', style: { width: (((shown + 1) / Math.max(1, count)) * 100).toFixed(1) + '%' } })
				) : null
			) : null,
			el('div', { className: 'rawnaq-story-media-stack' },
				items.map(renderMedia),
				(chapter && !chapter.image && !chapter.video && be.MediaUpload) ? el('div', { className: 'rawnaq-story-media-pick' },
					el(be.MediaUploadCheck || Fragment, {},
						el(be.MediaUpload, {
							onSelect: function (media) { setImage(active, media); },
							allowedTypes: ['image'],
							render: function (o) {
								return el(c.Button, { variant: 'primary', icon: 'format-image', onClick: o.open }, __('Choose an image', 'rawnaq'));
							}
						})
					)
				) : null
			),
			chapter ? el(Text, {
				tagName: 'p',
				className: 'rawnaq-story-caption',
				value: chapter.caption || '',
				onChange: function (v) { patch(active, { caption: v }); },
				placeholder: __('Caption under the picture', 'rawnaq'),
				label: __('Caption', 'rawnaq')
			}) : (caption ? el('p', { className: 'rawnaq-story-caption' }, caption) : null),
			el('ol', { className: 'rawnaq-story-dots', 'aria-label': __('Story navigation', 'rawnaq') },
				items.map(function (ch, i) {
					return el('li', { key: i },
						el('button', {
							type: 'button',
							className: 'rawnaq-story-dot' + (i === shown ? ' is-active' : ''),
							'aria-label': sprintf(__('Go to chapter %d', 'rawnaq'), i + 1),
							'aria-current': i === shown ? 'true' : 'false',
							onClick: function () { select(i); }
						}, el('span', { className: 'rawnaq-story-dot-num' }, pad(i + 1)))
					);
				})
			)
		);

		// ── Canvas: one chapter ──────────────────────────────────────────

		function renderChapter(ch, i) {
			ch = ch || {};
			var isActive = i === active;
			var title = ch.title || '';
			var body = String(ch.body || '');
			var ctaText = ch.ctaText || '';
			var ctaUrl = ch.ctaUrl || '';

			function set(key) {
				return function (v) {
					var u = {};
					u[key] = v;
					patch(i, u);
				};
			}

			var bodyEl = null;
			if (BLOCK_TAGS.test(body)) {
				bodyEl = el(Fragment, {},
					el(RawHTML, { className: 'rawnaq-story-body' }, body),
					isActive ? el('span', { className: 'rawnaq-story-hint' }, __('This text has its own HTML layout. Edit it in the sidebar.', 'rawnaq')) : null
				);
			} else if (body || isActive) {
				bodyEl = el('div', { className: 'rawnaq-story-body' },
					el(be.RichText, {
						tagName: 'p',
						value: bodyToHtml(body),
						onChange: function (html) { patch(i, { body: htmlToBody(html) }); },
						allowedFormats: BODY_FORMATS,
						placeholder: __('Tell this part of the story', 'rawnaq'),
						'aria-label': __('Chapter text', 'rawnaq')
					})
				);
			}

			// The site shows the button only with both text and link.
			var cta = (ctaText || isActive) ? el('div', { className: 'rawnaq-story-cta-wrap' },
				el('span', { className: 'rawnaq-story-cta' + (ctaUrl ? '' : ' is-unlinked') },
					el(Text, { tagName: 'span', value: ctaText, onChange: set('ctaText'), placeholder: __('Button text', 'rawnaq'), label: __('Button text', 'rawnaq') }),
					el('svg', { className: 'rawnaq-story-cta-icon', width: 16, height: 16, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2.5, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' },
						el('line', { x1: 5, y1: 12, x2: 19, y2: 12 }),
						el('polyline', { points: '12 5 19 12 12 19' }))
				),
				(isActive && ctaText && !ctaUrl) ? el('span', { className: 'rawnaq-story-hint' }, __('Add a link in the toolbar, or the button stays hidden on the site.', 'rawnaq')) : null
			) : null;

			return el('section', {
				key: i,
				className: 'rawnaq-story-chapter' + (i === shown ? ' is-active' : '') + (isActive ? ' rawnaq-story-selected' : ''),
				'data-index': i,
				onClick: function () { select(i); }
			},
				el('div', { className: 'rawnaq-story-card-inner' },
					isActive ? el(lib.ItemActions, {
						index: i,
						count: items.length,
						label: title || __('Chapter', 'rawnaq'),
						onMove: function (dir) { moveChapter(i, dir); },
						onDuplicate: function () { duplicateChapter(i); },
						onRemove: function () { removeChapter(i); }
					}) : null,
					el('div', { className: 'rawnaq-story-kicker-wrap' },
						el(Text, { tagName: 'span', className: 'rawnaq-story-kicker', value: ch.kicker || '', onChange: set('kicker'), placeholder: defaultKicker(i), label: __('Chapter tag', 'rawnaq') })
					),
					(title || isActive) ? el(Text, { tagName: 'h3', className: 'rawnaq-story-title', value: title, onChange: set('title'), placeholder: __('Chapter title', 'rawnaq'), label: __('Chapter title', 'rawnaq') }) : null,
					bodyEl,
					cta
				)
			);
		}

		// ── Toolbar ──────────────────────────────────────────────────────

		var toolbar = el(Fragment, {},
			el(be.BlockControls, { group: 'block' },
				el(c.ToolbarGroup, {},
					el(c.ToolbarButton, {
						icon: 'plus',
						label: chapter ? __('Add chapter after this one', 'rawnaq') : __('Add chapter', 'rawnaq'),
						onClick: function () { addChapter(chapter ? active + 1 : undefined); }
					})
				)
			),
			chapter ? el(be.BlockControls, { group: 'other' },
				el(lib.MediaButtons, {
					url: chapter.image || '',
					id: chapter.imageId || 0,
					label: __('Chapter image', 'rawnaq'),
					onSelect: function (media) { setImage(active, media); },
					onRemove: function () { clearImage(active); }
				}),
				el(lib.LinkButton, {
					label: __('Button link', 'rawnaq'),
					url: chapter.ctaUrl || '',
					newTab: !!chapter.ctaNewTab,
					withNewTab: true,
					onChange: function (v) { patch(active, { ctaUrl: v.url || '', ctaNewTab: !!v.newTab }); }
				})
			) : null
		);

		// ── Sidebar ──────────────────────────────────────────────────────

		var chapterPanel = chapter ? el(Fragment, {},
			el(c.PanelBody, { title: sprintf(__('Chapter %d', 'rawnaq'), active + 1), initialOpen: true },
				el(c.TextControl, { label: __('Tag above the title', 'rawnaq'), help: sprintf(__('Empty shows "%s".', 'rawnaq'), defaultKicker(active)), value: chapter.kicker || '', onChange: function (v) { patch(active, { kicker: v }); } }),
				el(c.TextControl, { label: __('Title', 'rawnaq'), value: chapter.title || '', onChange: function (v) { patch(active, { title: v }); } }),
				el(c.TextareaControl, {
					label: __('Text', 'rawnaq'),
					help: __('Plain text, or HTML such as links, bold text and lists.', 'rawnaq'),
					value: chapter.body || '',
					rows: 5,
					onChange: function (v) { patch(active, { body: v }); }
				}),
				el(lib.ImageControl, {
					label: __('Image', 'rawnaq'),
					url: chapter.image || '',
					id: chapter.imageId || 0,
					onSelect: function (media) { setImage(active, media); },
					onRemove: function () { clearImage(active); }
				}),
				chapter.image ? el(c.TextControl, { label: __('Image alt text', 'rawnaq'), value: chapter.imageAlt || '', onChange: function (v) { patch(active, { imageAlt: v }); } }) : null,
				el(c.TextControl, {
					label: __('Video URL', 'rawnaq'),
					help: __('An mp4 or webm file. Shown instead of the image, which becomes its poster.', 'rawnaq'),
					type: 'url',
					value: chapter.video || '',
					onChange: function (v) { patch(active, { video: v }); }
				}),
				el(c.TextControl, { label: __('Caption', 'rawnaq'), value: chapter.caption || '', onChange: function (v) { patch(active, { caption: v }); } }),
				el(c.TextControl, { label: __('Button text', 'rawnaq'), value: chapter.ctaText || '', onChange: function (v) { patch(active, { ctaText: v }); } }),
				el(c.TextControl, { label: __('Button link', 'rawnaq'), type: 'url', placeholder: 'https://', value: chapter.ctaUrl || '', onChange: function (v) { patch(active, { ctaUrl: v }); } }),
				el(c.ToggleControl, { label: __('Open the link in a new tab', 'rawnaq'), checked: !!chapter.ctaNewTab, onChange: function (v) { patch(active, { ctaNewTab: !!v }); } }),
				el(c.TextControl, {
					label: __('Anchor', 'rawnaq'),
					help: __('Link to this chapter with #anchor. Empty uses the title.', 'rawnaq'),
					value: chapter.anchor || '',
					onChange: function (v) { patch(active, { anchor: v }); }
				})
			),
			el(c.PanelBody, { title: __('Link to a Case Study card', 'rawnaq'), initialOpen: false },
				el(c.TextControl, {
					label: __('Project ID', 'rawnaq'),
					help: __('For example post-123. The matching Case Study card lights up while this chapter is on screen.', 'rawnaq'),
					value: chapter.projectId || '',
					onChange: function (v) { patch(active, { projectId: v }); }
				}),
				el(c.TextControl, { label: __('Project slug', 'rawnaq'), value: chapter.projectSlug || '', onChange: function (v) { patch(active, { projectSlug: v }); } })
			)
		) : null;

		var chapterList = el('div', { className: 'rawnaq-story-chapter-list' },
			items.map(function (ch, i) {
				return el('div', { key: i, className: 'rawnaq-story-chapter-list__row' + (i === active ? ' is-selected' : '') },
					el(c.Button, {
						variant: 'tertiary',
						className: 'rawnaq-story-chapter-list__label',
						isPressed: i === active,
						onClick: function () { setSelected(i); }
					}, pad(i + 1) + ' · ' + ((ch && ch.title) || defaultKicker(i))),
					el(lib.ItemActions, {
						index: i,
						count: items.length,
						label: (ch && ch.title) || __('Chapter', 'rawnaq'),
						onMove: function (dir) { moveChapter(i, dir); },
						onDuplicate: function () { duplicateChapter(i); },
						onRemove: function () { removeChapter(i); }
					})
				);
			}),
			el(c.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addChapter(); } }, __('Add chapter', 'rawnaq'))
		);

		var sidebar = el(be.InspectorControls, {},
			chapterPanel,
			el(c.PanelBody, { title: __('Chapters', 'rawnaq'), initialOpen: !chapter }, chapterList),
			el(c.PanelBody, { title: __('Layout', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('Design', 'rawnaq'),
					value: theme,
					options: [
						{ label: __('Cards', 'rawnaq'), value: 'cards' },
						{ label: __('Minimal, a line at the side', 'rawnaq'), value: 'minimal' },
						{ label: __('Spotlight glow', 'rawnaq'), value: 'spotlight' }
					],
					onChange: function (v) { setAttributes({ cardStyle: v }); }
				}),
				el(c.SelectControl, {
					label: __('Pinned picture on the', 'rawnaq'),
					value: side,
					options: [
						{ label: __('Left', 'rawnaq'), value: 'left' },
						{ label: __('Right', 'rawnaq'), value: 'right' }
					],
					onChange: function (v) { setAttributes({ mediaSide: v }); }
				}),
				el(c.SelectControl, {
					label: __('Picture shape', 'rawnaq'),
					value: ratio,
					options: [
						{ label: __('Portrait (4:5)', 'rawnaq'), value: '4-5' },
						{ label: __('Landscape (16:10)', 'rawnaq'), value: '16-10' },
						{ label: __('Square (1:1)', 'rawnaq'), value: '1-1' }
					],
					onChange: function (v) { setAttributes({ mediaRatio: v }); }
				}),
				el(c.ToggleControl, { label: __('Show the chapter counter (01 / 03)', 'rawnaq'), checked: showCounter, onChange: function (v) { setAttributes({ showCounter: !!v }); } }),
				el(c.ToggleControl, { label: __('Show the progress bar', 'rawnaq'), checked: showProgress, onChange: function (v) { setAttributes({ showProgress: !!v }); } }),
				el(c.RangeControl, {
					label: __('Space above the pinned picture (px)', 'rawnaq'),
					help: __('Keeps the picture below a sticky site header while it stays in place.', 'rawnaq'),
					value: pinTop,
					min: 40,
					max: 180,
					onChange: function (v) { setAttributes({ pinTop: v || 96 }); }
				})
			)
		);

		function colorItem(label, key) {
			return { label: label, value: a[key], onChange: function (v) { var u = {}; u[key] = v || ''; setAttributes(u); } };
		}
		var colors = el(lib.ColorPanel, {
			title: __('Story colors', 'rawnaq'),
			colors: [
				colorItem(__('Accent', 'rawnaq'), 'accent'),
				theme !== 'minimal' ? colorItem(__('Card background', 'rawnaq'), 'cardBg') : null,
				colorItem(__('Text', 'rawnaq'), 'textColor')
			]
		});

		// ── Canvas ───────────────────────────────────────────────────────

		var style = { '--story-accent': a.accent || '#0f766e', '--story-pin-top': pinTop + 'px' };
		if (a.cardBg) {
			style['--story-card-bg'] = a.cardBg;
		}
		if (a.textColor) {
			style['--story-ink'] = a.textColor;
		}
		var blockProps = be.useBlockProps({
			className: 'rawnaq-story rawnaq-story-editor is-theme-' + theme + ' is-ratio-' + ratio,
			style: style,
			'data-theme': theme
		});

		var body;
		if (!items.length) {
			body = el(c.Placeholder, {
				icon: 'book-alt',
				label: __('Scroll Story Chapters', 'rawnaq'),
				instructions: __('The story has no chapters yet.', 'rawnaq')
			}, el(c.Button, { variant: 'primary', onClick: function () { addChapter(); } }, __('Add the first chapter', 'rawnaq')));
		} else {
			body = el(Fragment, {},
				el('div', { className: 'rawnaq-story-layout' + (side === 'right' ? ' is-media-right' : '') },
					pin,
					el('div', { className: 'rawnaq-story-chapters' }, items.map(renderChapter))
				),
				props.isSelected ? el('div', { className: 'rawnaq-story-appender' },
					el(c.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addChapter(); } }, __('Add chapter', 'rawnaq'))
				) : null
			);
		}

		return el(Fragment, {}, toolbar, sidebar, colors, el('div', blockProps, body));
	}

	wp.blocks.registerBlockType('rawnaq/scroll-story', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp, window.rawnaqBlockLib);
