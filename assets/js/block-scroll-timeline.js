/**
 * Scroll Sync Timeline block: editor.
 *
 * The canvas has the same markup as rawnaq_timeline_markup(), with the step
 * texts edited in place: status, date or label, title, description and the
 * button text. Click a step to select it; its small toolbar moves, copies and
 * removes it, the block toolbar adds steps, an image and the button link, and
 * the sidebar holds every field of the selected step and the timeline
 * settings. Query mode shows the posts from the server.
 * Plain ES5 with wp.element.createElement, so no build step is needed.
 */
(function (wp, lib) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var Text = lib.Text;
	var ServerSideRender = wp.serverSideRender;

	var LAYOUTS = ['alternating', 'left', 'right', 'horizontal'];
	var SKINS = ['classic', 'glass', 'minimal', 'glow', 'process'];
	var NODES = ['number', 'icon', 'dot', 'date_pill'];
	var LINES = ['solid', 'dashed', 'dotted', 'gradient'];

	function choice(value, allowed, fallback) {
		return allowed.indexOf(value) !== -1 ? value : fallback;
	}

	function num(value, fallback) {
		var n = typeof value === 'number' ? value : parseFloat(value);
		return isNaN(n) ? fallback : n;
	}

	function clamp(value, min, max, fallback) {
		return Math.max(min, Math.min(max, Math.round(num(value, fallback))));
	}

	/** Dashicon class as rawnaq_timeline_dashicon() keeps it. */
	function dashicon(value) {
		var parts = String(value || '').trim().split(/\s+/);
		for (var i = 0; i < parts.length; i++) {
			if (/^dashicons-[a-z0-9-]+$/.test(parts[i])) {
				return parts[i];
			}
		}
		return '';
	}

	function sideClass(index, layout) {
		if (layout === 'horizontal') {
			return 'h-item';
		}
		if (layout === 'left') {
			return 'left-item';
		}
		if (layout === 'right') {
			return 'right-item';
		}
		return index % 2 === 0 ? 'left-item' : 'right-item';
	}

	function parseVideo(url) {
		var raw = String(url || '').trim();
		if (!raw) {
			return null;
		}
		var yt = raw.match(/(?:youtube\.com\/(?:watch\?(?:[^#]*&)?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/i);
		if (yt) {
			return { embed: 'https://www.youtube-nocookie.com/embed/' + yt[1] + '?rel=0&modestbranding=1' };
		}
		var vim = raw.match(/(?:player\.)?vimeo\.com\/(?:video\/)?(\d+)/i);
		if (vim) {
			return { embed: 'https://player.vimeo.com/video/' + vim[1] + '?title=0&byline=0&portrait=0' };
		}
		return { src: raw };
	}

	function styleVars(a) {
		return {
			'--tl-line-bg': a.lineBg || '#e2e8f0',
			'--tl-line-active': a.lineActive || '#6366f1',
			'--tl-line-gradient-to': a.lineGradientTo || '#f59e0b',
			'--tl-glow-color': a.glowColor || 'rgba(99, 102, 241, 0.45)',
			'--tl-glass-blur': clamp(a.glassBlur, 0, 32, 16) + 'px',
			'--tl-glass-border': a.glassBorder || 'rgba(255, 255, 255, 0.45)',
			'--tl-line-width': clamp(a.lineWidth, 1, 12, 4) + 'px',
			'--tl-bullet-border': a.bulletBorder || '#cbd5e1',
			'--tl-bullet-active': a.bulletActive || '#6366f1',
			'--tl-card-bg': a.cardBg || '#ffffff',
			'--tl-meta': a.metaColor || '#6366f1',
			'--tl-title': a.titleColor || '#1a1a1a',
			'--tl-desc': a.descColor || '#666666',
			'--tl-cta': a.ctaColor || '#6366f1',
			'--tl-card-radius': clamp(a.cardRadius, 0, 40, 16) + 'px',
			'--tl-bullet-size': clamp(a.bulletSize, 16, 48, 28) + 'px',
			'--tl-item-pad-y': clamp(a.itemGap, 8, 80, 20) + 'px'
		};
	}

	function newStep() {
		return {
			meta: '',
			title: __('New milestone', 'rawnaq'),
			desc: '',
			icon: '',
			imageUrl: '',
			imageId: 0,
			video: '',
			ctaText: '',
			ctaLink: ''
		};
	}

	function Edit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var steps = lib.list(a, setAttributes, 'stepsJson');
		var items = steps.items;
		var isQuery = a.source === 'query';

		var layout = choice(a.layout, LAYOUTS, 'alternating');
		var skin = choice(a.skin, SKINS, 'classic');
		var nodeStyle = choice(a.nodeStyle, NODES, 'number');
		var lineStyle = choice(a.lineStyle, LINES, 'solid');
		var showNumbers = !!a.showNumbers;
		var initialVisible = Math.max(0, parseInt(a.initialVisible, 10) || 0);

		var selState = useState(-1);
		var selected = selState[0];
		var setSelected = selState[1];
		var presetState = useState('');
		var preset = presetState[0];
		var setPreset = presetState[1];

		useEffect(function () {
			if (!props.isSelected && selected !== -1) {
				setSelected(-1);
			}
		}, [props.isSelected]);

		var active = (!isQuery && props.isSelected && items[selected]) ? selected : -1;
		var step = active >= 0 ? items[active] : null;

		function patch(index, obj) {
			steps.patch(index, obj);
		}

		function addStep(at) {
			steps.add(newStep(), at);
			setSelected(at === undefined ? items.length : at);
		}

		function moveStep(index, dir) {
			var to = index + dir;
			if (to < 0 || to >= items.length) {
				return;
			}
			steps.move(index, dir);
			setSelected(to);
		}

		function removeStep(index) {
			steps.remove(index);
			setSelected(-1);
		}

		function duplicateStep(index) {
			steps.duplicate(index);
			setSelected(index + 1);
		}

		// ── Canvas: one step ─────────────────────────────────────────────

		function renderStep(s, i) {
			s = s || {};
			var isActive = i === active;
			var color = s.color || '';
			var icon = dashicon(s.icon);
			var status = s.status_badge || s.status || '';
			var meta = s.meta || '';
			var title = s.title || '';
			var desc = s.desc || '';
			var ctaText = s.ctaText || s.cta_text || '';
			var ctaLink = s.ctaLink || s.link || '';
			var image = s.imageUrl || '';
			var video = parseVideo(s.video || s.video_url);

			function set(key) {
				return function (v) {
					var u = {};
					u[key] = v;
					if (key === 'status_badge' && s.status !== undefined) {
						u.status = v;
					}
					patch(i, u);
				};
			}

			var bullet = null;
			if (nodeStyle === 'icon' && icon) {
				bullet = el('span', { className: 'bullet-icon' }, el('span', { className: 'dashicons ' + icon, 'aria-hidden': 'true' }));
			} else if (nodeStyle === 'date_pill' && (meta || isActive)) {
				bullet = el(Text, { tagName: 'span', className: 'bullet-date', value: meta, onChange: set('meta'), placeholder: __('Date', 'rawnaq'), label: __('Date or label', 'rawnaq') });
			} else if (nodeStyle === 'dot') {
				bullet = el('span', { className: 'bullet-dot' });
			} else if (showNumbers) {
				bullet = el('span', { className: 'num' }, (i + 1 < 10 ? '0' : '') + (i + 1));
			}

			var media = null;
			if (video) {
				media = el('div', { className: 'rawnaq-timeline-media' }, video.embed
					? el('iframe', { className: 'rawnaq-bento-embed', src: video.embed, title: __('Video', 'rawnaq'), loading: 'lazy', tabIndex: -1 })
					: el('video', { className: 'rawnaq-bento-video', src: video.src, muted: true, playsInline: true, preload: 'metadata' }));
			} else if (image) {
				media = el('img', { className: 'rawnaq-timeline-thumb', src: image, alt: s.imageAlt || title });
			}

			// The site shows the button only with both text and link.
			var cta = (ctaText || isActive) ? el('span', {
				className: 'rawnaq-timeline-cta' + (ctaLink ? '' : ' is-unlinked')
			}, el(Text, { tagName: 'span', value: ctaText, onChange: set('ctaText'), placeholder: __('Button text', 'rawnaq'), label: __('Button text', 'rawnaq') })) : null;

			return el('div', {
				key: i,
				className: 'rawnaq-timeline-item ' + sideClass(i, layout) + (color ? ' has-step-color' : '') + (isActive ? ' item-active rawnaq-tl-selected' : ''),
				role: 'listitem',
				style: color ? { '--tl-step-color': color } : undefined,
				onClick: function () {
					if (selected !== i) {
						setSelected(i);
					}
				}
			},
				el('span', { className: 'rawnaq-timeline-bullet' }, bullet),
				el('div', { className: 'rawnaq-timeline-card' },
					isActive ? el(lib.ItemActions, {
						index: i,
						count: items.length,
						label: title || __('Step', 'rawnaq'),
						onMove: function (dir) { moveStep(i, dir); },
						onDuplicate: function () { duplicateStep(i); },
						onRemove: function () { removeStep(i); }
					}) : null,
					media,
					(status || isActive) ? el(Text, { tagName: 'span', className: 'rawnaq-timeline-status', value: status, onChange: set('status_badge'), placeholder: __('Status', 'rawnaq'), label: __('Status tag', 'rawnaq') }) : null,
					(nodeStyle !== 'date_pill' && (meta || isActive)) ? el(Text, { tagName: 'span', className: 'rawnaq-timeline-meta', value: meta, onChange: set('meta'), placeholder: __('Date or label', 'rawnaq'), label: __('Date or label', 'rawnaq') }) : null,
					(nodeStyle !== 'icon' && icon) ? el('span', { className: 'rawnaq-timeline-icon' }, el('span', { className: 'dashicons ' + icon, 'aria-hidden': 'true' })) : null,
					(title || isActive) ? el(Text, { tagName: 'h4', value: title, onChange: set('title'), placeholder: __('Step title', 'rawnaq'), label: __('Step title', 'rawnaq') }) : null,
					(desc || isActive) ? el(Text, { tagName: 'p', value: desc, onChange: set('desc'), placeholder: __('What happens in this step', 'rawnaq'), label: __('Step description', 'rawnaq'), multiline: true }) : null,
					cta,
					(isActive && ctaText && !ctaLink) ? el('span', { className: 'rawnaq-tl-cta-hint' }, __('Add a link in the toolbar, or the button stays hidden on the site.', 'rawnaq')) : null
				)
			);
		}

		// ── Toolbar ──────────────────────────────────────────────────────

		var toolbar = isQuery ? null : el(Fragment, {},
			el(be.BlockControls, { group: 'block' },
				el(c.ToolbarGroup, {},
					el(c.ToolbarButton, {
						icon: 'plus',
						label: step ? __('Add step after this one', 'rawnaq') : __('Add step', 'rawnaq'),
						onClick: function () { addStep(step ? active + 1 : undefined); }
					})
				)
			),
			step ? el(be.BlockControls, { group: 'other' },
				el(lib.MediaButtons, {
					url: step.imageUrl || '',
					id: step.imageId || 0,
					label: __('Add image', 'rawnaq'),
					onSelect: function (media) {
						patch(active, { imageUrl: media.url || '', imageId: media.id || 0, imageAlt: media.alt || '' });
					},
					onRemove: function () {
						patch(active, { imageUrl: '', imageId: 0, imageAlt: '' });
					}
				}),
				el(lib.LinkButton, {
					label: __('Button link', 'rawnaq'),
					url: step.ctaLink || '',
					withNewTab: false,
					onChange: function (v) { patch(active, { ctaLink: v.url || '' }); }
				})
			) : null
		);

		// ── Sidebar ──────────────────────────────────────────────────────

		var presets = window.rawnaqTimelinePresets || {};
		var stepPanel = step ? el(Fragment, {},
			el(c.PanelBody, { title: sprintf(__('Step %d', 'rawnaq'), active + 1), initialOpen: true },
				el(c.TextControl, { label: __('Title', 'rawnaq'), value: step.title || '', onChange: function (v) { patch(active, { title: v }); } }),
				el(c.TextareaControl, { label: __('Description', 'rawnaq'), value: step.desc || '', rows: 3, onChange: function (v) { patch(active, { desc: v }); } }),
				el(c.TextControl, { label: __('Date or label', 'rawnaq'), value: step.meta || '', onChange: function (v) { patch(active, { meta: v }); } }),
				el(c.TextControl, {
					label: __('Status tag', 'rawnaq'),
					placeholder: __('Done / In progress', 'rawnaq'),
					value: step.status_badge || step.status || '',
					onChange: function (v) { patch(active, step.status !== undefined ? { status_badge: v, status: v } : { status_badge: v }); }
				}),
				el(c.BaseControl, { label: __('Icon', 'rawnaq'), id: 'rawnaq-tl-step-icon' },
					el(lib.IconPicker, { value: step.icon || '', onChange: function (v) { patch(active, { icon: v }); } })
				),
				el(lib.ImageControl, {
					label: __('Image', 'rawnaq'),
					url: step.imageUrl || '',
					id: step.imageId || 0,
					onSelect: function (media) { patch(active, { imageUrl: media.url || '', imageId: media.id || 0, imageAlt: media.alt || '' }); },
					onRemove: function () { patch(active, { imageUrl: '', imageId: 0, imageAlt: '' }); }
				}),
				step.imageUrl ? el(c.TextControl, {
					label: __('Image alt text', 'rawnaq'),
					help: __('Empty uses the step title.', 'rawnaq'),
					value: step.imageAlt || '',
					onChange: function (v) { patch(active, { imageAlt: v }); }
				}) : null,
				el(c.TextControl, {
					label: __('Video URL', 'rawnaq'),
					help: __('YouTube, Vimeo, or an mp4 or webm file. Shown instead of the image.', 'rawnaq'),
					value: step.video || '',
					onChange: function (v) { patch(active, { video: v }); }
				}),
				el(c.TextControl, { label: __('Button text', 'rawnaq'), value: step.ctaText || '', onChange: function (v) { patch(active, { ctaText: v }); } }),
				el(c.TextControl, { label: __('Button link', 'rawnaq'), type: 'url', value: step.ctaLink || '', placeholder: 'https://', onChange: function (v) { patch(active, { ctaLink: v }); } })
			),
			el(be.PanelColorSettings, {
				title: __('Step color', 'rawnaq'),
				enableAlpha: true,
				initialOpen: false,
				colorSettings: [{
					label: __('Milestone color', 'rawnaq'),
					value: step.color || undefined,
					onChange: function (v) { patch(active, { color: v || '' }); }
				}]
			}),
			el(c.PanelBody, { title: __('Link to a Case Study card', 'rawnaq'), initialOpen: false },
				el(c.TextControl, {
					label: __('Project ID', 'rawnaq'),
					help: __('For example post-123. The matching Case Study card lights up while this step is on screen.', 'rawnaq'),
					value: step.projectId || '',
					onChange: function (v) { patch(active, { projectId: v }); }
				}),
				el(c.TextControl, { label: __('Project slug', 'rawnaq'), value: step.projectSlug || '', onChange: function (v) { patch(active, { projectSlug: v }); } })
			)
		) : null;

		var stepList = el('div', { className: 'rawnaq-tl-step-list' },
			items.map(function (s, i) {
				return el('div', { key: i, className: 'rawnaq-tl-step-list__row' + (i === active ? ' is-selected' : '') },
					el(c.Button, {
						variant: 'tertiary',
						className: 'rawnaq-tl-step-list__label',
						isPressed: i === active,
						onClick: function () { setSelected(i); }
					}, ((s && s.meta) ? s.meta + ' · ' : '') + ((s && s.title) || sprintf(__('Step %d', 'rawnaq'), i + 1))),
					el(lib.ItemActions, {
						index: i,
						count: items.length,
						label: (s && s.title) || __('Step', 'rawnaq'),
						onMove: function (dir) { moveStep(i, dir); },
						onDuplicate: function () { duplicateStep(i); },
						onRemove: function () { removeStep(i); }
					})
				);
			}),
			el(c.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addStep(); } }, __('Add step', 'rawnaq'))
		);

		var presetKeys = Object.keys(presets);
		var sidebar = el(be.InspectorControls, {},
			stepPanel,
			el(c.PanelBody, { title: __('Steps', 'rawnaq'), initialOpen: !step },
				el(c.SelectControl, {
					label: __('Steps come from', 'rawnaq'),
					value: isQuery ? 'query' : 'manual',
					options: [
						{ label: __('Steps added here', 'rawnaq'), value: 'manual' },
						{ label: __('Posts (a query)', 'rawnaq'), value: 'query' }
					],
					onChange: function (v) { setAttributes({ source: v }); setSelected(-1); }
				}),
				isQuery ? null : stepList,
				(!isQuery && presetKeys.length) ? el('div', { className: 'rawnaq-tl-presets' },
					el(c.SelectControl, {
						label: __('Start from a ready-made set', 'rawnaq'),
						value: preset,
						options: [{ label: __('Choose a set', 'rawnaq'), value: '' }].concat(presetKeys.map(function (key) {
							return { label: presets[key].label || key, value: key };
						})),
						onChange: setPreset
					}),
					el(c.Button, {
						variant: 'secondary',
						disabled: !preset,
						onClick: function () {
							var pack = presets[preset];
							if (pack && pack.steps && pack.steps.length && window.confirm(__('Replace all steps with this set?', 'rawnaq'))) {
								setAttributes({ stepsJson: JSON.stringify(pack.steps), agencyPreset: preset });
								setSelected(-1);
							}
						}
					}, __('Replace the steps', 'rawnaq'))
				) : null
			),
			isQuery ? el(c.PanelBody, { title: __('Query', 'rawnaq'), initialOpen: true },
				el(c.TextControl, { label: __('Post type', 'rawnaq'), value: a.postType || 'post', onChange: function (v) { setAttributes({ postType: v }); } }),
				el(c.RangeControl, { label: __('Number of posts', 'rawnaq'), value: a.postsPerPage || 6, min: 1, max: 50, onChange: function (v) { setAttributes({ postsPerPage: v || 6 }); } }),
				el(c.SelectControl, {
					label: __('Order by', 'rawnaq'),
					value: a.orderby || 'date',
					options: [
						{ label: __('Date', 'rawnaq'), value: 'date' },
						{ label: __('Title', 'rawnaq'), value: 'title' },
						{ label: __('Menu order', 'rawnaq'), value: 'menu_order' },
						{ label: __('Last modified', 'rawnaq'), value: 'modified' },
						{ label: __('Random', 'rawnaq'), value: 'rand' },
						{ label: __('ID', 'rawnaq'), value: 'ID' }
					],
					onChange: function (v) { setAttributes({ orderby: v }); }
				}),
				el(c.SelectControl, {
					label: __('Order', 'rawnaq'),
					value: a.order || 'DESC',
					options: [
						{ label: __('Newest or highest first', 'rawnaq'), value: 'DESC' },
						{ label: __('Oldest or lowest first', 'rawnaq'), value: 'ASC' }
					],
					onChange: function (v) { setAttributes({ order: v }); }
				}),
				el(c.TextControl, { label: __('Taxonomy', 'rawnaq'), help: __('For example category or post_tag.', 'rawnaq'), value: a.taxonomy || '', onChange: function (v) { setAttributes({ taxonomy: v }); } }),
				el(c.TextControl, { label: __('Term slugs', 'rawnaq'), help: __('Separated by commas.', 'rawnaq'), value: a.terms || '', onChange: function (v) { setAttributes({ terms: v }); } }),
				el(c.TextControl, { label: __('Only these post IDs', 'rawnaq'), value: a.includeIds || '', onChange: function (v) { setAttributes({ includeIds: v }); } }),
				el(c.TextControl, { label: __('Leave out these post IDs', 'rawnaq'), value: a.excludeIds || '', onChange: function (v) { setAttributes({ excludeIds: v }); } })
			) : null,
			el(c.PanelBody, { title: __('Layout', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('Layout', 'rawnaq'),
					value: layout,
					options: [
						{ label: __('Left and right in turn', 'rawnaq'), value: 'alternating' },
						{ label: __('All on the left', 'rawnaq'), value: 'left' },
						{ label: __('All on the right', 'rawnaq'), value: 'right' },
						{ label: __('Across (roadmap)', 'rawnaq'), value: 'horizontal' }
					],
					onChange: function (v) { setAttributes({ layout: v }); }
				}),
				layout === 'horizontal' ? el(c.SelectControl, {
					label: __('On phones', 'rawnaq'),
					value: a.mobileLayout || 'vertical',
					options: [
						{ label: __('Stack the steps', 'rawnaq'), value: 'vertical' },
						{ label: __('Scroll sideways', 'rawnaq'), value: 'scroll' }
					],
					onChange: function (v) { setAttributes({ mobileLayout: v }); }
				}) : null,
				el(c.SelectControl, {
					label: __('Design', 'rawnaq'),
					value: skin,
					options: [
						{ label: __('Classic cards', 'rawnaq'), value: 'classic' },
						{ label: __('Frosted glass', 'rawnaq'), value: 'glass' },
						{ label: __('Minimal, no cards', 'rawnaq'), value: 'minimal' },
						{ label: __('Glow', 'rawnaq'), value: 'glow' },
						{ label: __('Process milestones', 'rawnaq'), value: 'process' }
					],
					onChange: function (v) { setAttributes({ skin: v }); }
				}),
				el(c.SelectControl, {
					label: __('Marker on the line', 'rawnaq'),
					value: nodeStyle,
					options: [
						{ label: __('Step number (01, 02...)', 'rawnaq'), value: 'number' },
						{ label: __('Step icon', 'rawnaq'), value: 'icon' },
						{ label: __('Dot', 'rawnaq'), value: 'dot' },
						{ label: __('Date or label', 'rawnaq'), value: 'date_pill' }
					],
					onChange: function (v) { setAttributes({ nodeStyle: v }); }
				}),
				nodeStyle === 'number' ? el(c.ToggleControl, { label: __('Show the step numbers', 'rawnaq'), checked: showNumbers, onChange: function (v) { setAttributes({ showNumbers: !!v }); } }) : null,
				el(c.SelectControl, {
					label: __('Line', 'rawnaq'),
					value: lineStyle,
					options: [
						{ label: __('Solid', 'rawnaq'), value: 'solid' },
						{ label: __('Two-colour gradient', 'rawnaq'), value: 'gradient' },
						{ label: __('Dashed', 'rawnaq'), value: 'dashed' },
						{ label: __('Dotted', 'rawnaq'), value: 'dotted' }
					],
					onChange: function (v) { setAttributes({ lineStyle: v }); }
				}),
				el(c.SelectControl, {
					label: __('How fast the line fills while scrolling', 'rawnaq'),
					value: a.syncSpeed || 'normal',
					options: [
						{ label: __('Slow', 'rawnaq'), value: 'slow' },
						{ label: __('Normal', 'rawnaq'), value: 'normal' },
						{ label: __('Fast', 'rawnaq'), value: 'fast' }
					],
					onChange: function (v) { setAttributes({ syncSpeed: v }); }
				}),
				el(c.ToggleControl, { label: __('Pulse on the current step', 'rawnaq'), checked: !!a.activeNodeGlow, onChange: function (v) { setAttributes({ activeNodeGlow: !!v }); } }),
				el(c.ToggleControl, { label: __('Lift cards on hover', 'rawnaq'), checked: !!a.cardHoverTilt, onChange: function (v) { setAttributes({ cardHoverTilt: !!v }); } }),
				el(c.RangeControl, { label: __('Line thickness (px)', 'rawnaq'), value: clamp(a.lineWidth, 1, 12, 4), min: 1, max: 12, onChange: function (v) { setAttributes({ lineWidth: v || 4 }); } }),
				el(c.RangeControl, { label: __('Marker size (px)', 'rawnaq'), value: clamp(a.bulletSize, 16, 48, 28), min: 16, max: 48, onChange: function (v) { setAttributes({ bulletSize: v || 28 }); } }),
				el(c.RangeControl, { label: __('Space between steps (px)', 'rawnaq'), value: clamp(a.itemGap, 8, 80, 20), min: 8, max: 80, onChange: function (v) { setAttributes({ itemGap: v || 20 }); } }),
				el(c.RangeControl, { label: __('Card corner radius (px)', 'rawnaq'), value: clamp(a.cardRadius, 0, 40, 16), min: 0, max: 40, onChange: function (v) { setAttributes({ cardRadius: v === undefined ? 16 : v }); } }),
				skin === 'glass' ? el(c.RangeControl, { label: __('Glass blur (px)', 'rawnaq'), value: clamp(a.glassBlur, 0, 32, 16), min: 0, max: 32, onChange: function (v) { setAttributes({ glassBlur: v === undefined ? 16 : v }); } }) : null
			),
			el(c.PanelBody, { title: __('Load more', 'rawnaq'), initialOpen: false },
				el(c.RangeControl, {
					label: __('Steps shown first', 'rawnaq'),
					help: __('0 shows every step. Otherwise a button shows the rest.', 'rawnaq'),
					value: initialVisible,
					min: 0,
					max: 50,
					onChange: function (v) { setAttributes({ initialVisible: v || 0 }); }
				}),
				initialVisible > 0 ? el(c.RangeControl, { label: __('Steps added per click', 'rawnaq'), value: clamp(a.loadChunk, 1, 20, 3), min: 1, max: 20, onChange: function (v) { setAttributes({ loadChunk: v || 3 }); } }) : null,
				initialVisible > 0 ? el(c.TextControl, { label: __('Button text', 'rawnaq'), value: a.loadMoreText || '', onChange: function (v) { setAttributes({ loadMoreText: v }); } }) : null
			),
			el(c.PanelBody, { title: __('Link with other blocks', 'rawnaq'), initialOpen: false },
				el(c.TextControl, {
					label: __('Timeline name', 'rawnaq'),
					help: __('Optional. Give a Bento cell or the Table of Contents the same name to follow this timeline.', 'rawnaq'),
					value: a.timelineName || '',
					onChange: function (v) { setAttributes({ timelineName: v }); }
				})
			)
		);

		function colorItem(label, key) {
			return { label: label, value: a[key], onChange: function (v) { var u = {}; u[key] = v; setAttributes(u); } };
		}
		var colors = el(lib.ColorPanel, {
			title: __('Timeline colors', 'rawnaq'),
			colors: [
				colorItem(__('Line', 'rawnaq'), 'lineBg'),
				colorItem(__('Line as it fills', 'rawnaq'), 'lineActive'),
				lineStyle === 'gradient' ? colorItem(__('Gradient end', 'rawnaq'), 'lineGradientTo') : null,
				colorItem(__('Marker border', 'rawnaq'), 'bulletBorder'),
				colorItem(__('Current marker', 'rawnaq'), 'bulletActive'),
				colorItem(__('Glow', 'rawnaq'), 'glowColor'),
				colorItem(__('Card background', 'rawnaq'), 'cardBg'),
				skin === 'glass' ? colorItem(__('Glass border', 'rawnaq'), 'glassBorder') : null,
				colorItem(__('Date or label', 'rawnaq'), 'metaColor'),
				colorItem(__('Title', 'rawnaq'), 'titleColor'),
				colorItem(__('Description', 'rawnaq'), 'descColor'),
				colorItem(__('Button', 'rawnaq'), 'ctaColor')
			]
		});

		// ── Canvas ───────────────────────────────────────────────────────

		var blockProps;
		var body;
		if (isQuery) {
			blockProps = be.useBlockProps({ className: 'rawnaq-tl-editor is-query' });
			var ssrAttrs = Object.assign({}, a);
			delete ssrAttrs.className;
			delete ssrAttrs.anchor;
			delete ssrAttrs.align;
			delete ssrAttrs.style;
			body = el(Fragment, {},
				ServerSideRender ? el(ServerSideRender, { block: 'rawnaq/scroll-timeline', attributes: ssrAttrs, skipBlockSupportAttributes: true }) : null,
				props.isSelected ? el('p', { className: 'rawnaq-tl-hint' }, __('These steps come from your posts. Edit the posts to change them.', 'rawnaq')) : null
			);
		} else {
			var numbered = showNumbers && nodeStyle === 'number';
			blockProps = be.useBlockProps({
				className: 'rawnaq-tl-editor rawnaq-timeline-wrapper layout-' + layout + ' skin-' + skin + ' node-' + nodeStyle + ' line-' + lineStyle +
					(numbered ? ' show-numbers' : '') + (a.activeNodeGlow ? ' has-node-glow' : '') + (a.cardHoverTilt ? ' has-card-hover' : ''),
				style: styleVars(a),
				'data-show-numbers': showNumbers ? '1' : '0',
				'data-mobile': a.mobileLayout === 'scroll' ? 'scroll' : 'vertical'
			});
			var shown = items;
			var visibleCount = initialVisible > 0 && items.length > initialVisible ? initialVisible : items.length;
			body = el(Fragment, {},
				el('div', { className: 'rawnaq-timeline-line-bg', 'aria-hidden': 'true' }),
				el('div', { className: 'rawnaq-timeline-line-active', 'aria-hidden': 'true' }),
				el('div', { className: 'rawnaq-timeline-items', role: 'list' },
					shown.map(function (s, i) {
						var parts = [renderStep(s, i)];
						if (i === visibleCount - 1 && visibleCount < items.length) {
							parts.push(el('div', { key: 'fold', className: 'rawnaq-tl-fold', role: 'presentation' },
								el('span', {}, sprintf(__('Visitors see %d steps first; the rest come with the button below.', 'rawnaq'), visibleCount))));
						}
						return parts;
					})
				),
				!items.length ? el(c.Placeholder, {
					icon: 'backup',
					label: __('Scroll Sync Timeline', 'rawnaq'),
					instructions: __('The timeline has no steps yet.', 'rawnaq')
				}, el(c.Button, { variant: 'primary', onClick: function () { addStep(); } }, __('Add the first step', 'rawnaq'))) : null,
				(initialVisible > 0 && items.length > initialVisible) ? el('div', { className: 'rawnaq-timeline-load-more' },
					el('span', { className: 'rawnaq-tl-load-more-button' },
						el(Text, { tagName: 'span', value: a.loadMoreText || '', onChange: function (v) { setAttributes({ loadMoreText: v }); }, placeholder: __('Load more', 'rawnaq'), label: __('Load more button text', 'rawnaq') }))
				) : null,
				(props.isSelected && items.length) ? el('div', { className: 'rawnaq-tl-appender' },
					el(c.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addStep(); } }, __('Add step', 'rawnaq'))
				) : null
			);
		}

		return el(Fragment, {}, toolbar, sidebar, colors, el('div', blockProps, body));
	}

	wp.blocks.registerBlockType('rawnaq/scroll-timeline', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp, window.rawnaqBlockLib);
