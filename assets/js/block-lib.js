/**
 * Rawnaq block editor library.
 *
 * Shared pieces for the Rawnaq blocks, exposed as window.rawnaqBlockLib:
 * inline text editing on the canvas, toolbar link and media buttons, a colour
 * panel, a Dashicon picker and helpers for list attributes stored as JSON.
 * Plain ES5 with wp.element.createElement, so no build step is needed.
 */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var __ = wp.i18n.__;

	// ── Plain text <-> RichText HTML ────────────────────────────────────
	// Block attributes hold plain text (the PHP renderers escape it), while
	// RichText works with HTML. Convert at the edge so "&" stays "&".

	function escapeText(text) {
		return String(text)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;');
	}

	function textToHtml(text) {
		if (text === undefined || text === null || text === '') {
			return '';
		}
		return escapeText(text).replace(/\n/g, '<br>');
	}

	function htmlToText(html) {
		if (!html) {
			return '';
		}
		var marked = String(html).replace(/<br\s*\/?>/gi, '\n');
		var doc = new window.DOMParser().parseFromString('<body>' + marked + '</body>', 'text/html');
		return (doc.body.textContent || '').replace(/\u00a0/g, ' ');
	}

	/**
	 * Inline editable plain text.
	 *
	 * Props: tagName, value, onChange, placeholder, className, style, label,
	 * multiline (Enter makes a line break; off by default).
	 */
	function Text(props) {
		var value = props.value;
		if (value && typeof value !== 'string') {
			value = String(value);
		}
		return el(be.RichText, {
			tagName: props.tagName || 'span',
			className: props.className,
			style: props.style,
			value: textToHtml(value),
			onChange: function (html) {
				props.onChange(htmlToText(html));
			},
			placeholder: props.placeholder,
			allowedFormats: [],
			withoutInteractiveFormatting: true,
			disableLineBreaks: !props.multiline,
			'aria-label': props.label || props.placeholder
		});
	}

	// ── Block wrapper ───────────────────────────────────────────────────

	/**
	 * Wrap a legacy edit function in a div that carries the block props, so
	 * the block works with apiVersion 3 until it gets its own canvas markup.
	 */
	function withBlockProps(edit) {
		return function (props) {
			var blockProps = be.useBlockProps();
			return el('div', blockProps, edit(props));
		};
	}

	// ── Toolbar: link ───────────────────────────────────────────────────

	var LinkControl = be.LinkControl || be.__experimentalLinkControl;

	/**
	 * A toolbar button that opens a link popover.
	 *
	 * Props: url, newTab, onChange({ url, newTab }), label, icon,
	 * withNewTab (show the "Open in new tab" setting; default true).
	 */
	function LinkButton(props) {
		var openState = useState(false);
		var isOpen = openState[0];
		var setOpen = openState[1];
		var anchorState = useState(null);
		var anchor = anchorState[0];
		var setAnchor = anchorState[1];

		if (!LinkControl) {
			return null;
		}

		return el(
			'span',
			{ ref: setAnchor, className: 'rawnaq-link-button' },
			el(c.ToolbarButton, {
				icon: props.icon || 'admin-links',
				label: props.label,
				isPressed: !!props.url,
				onClick: function () {
					setOpen(!isOpen);
				}
			}),
			isOpen
				? el(
						c.Popover,
						{
							anchor: anchor,
							anchorRef: anchor,
							placement: 'bottom',
							focusOnMount: 'firstElement',
							onClose: function () {
								setOpen(false);
							}
						},
						el(LinkControl, {
							value: { url: props.url || '', opensInNewTab: !!props.newTab },
							settings: props.withNewTab === false ? [] : undefined,
							onChange: function (next) {
								props.onChange({
									url: (next && next.url) || '',
									newTab: !!(next && next.opensInNewTab)
								});
							},
							onRemove: function () {
								props.onChange({ url: '', newTab: false });
								setOpen(false);
							}
						})
				  )
				: null
		);
	}

	// ── Toolbar: media ──────────────────────────────────────────────────

	/**
	 * Toolbar buttons to add, replace or remove an image.
	 *
	 * Props: id, url, onSelect(media), onRemove, label.
	 */
	function MediaButtons(props) {
		var hasImage = !!props.url;
		var pick = be.MediaReplaceFlow && hasImage
			? el(be.MediaReplaceFlow, {
					mediaId: props.id || undefined,
					mediaURL: props.url,
					allowedTypes: ['image'],
					accept: 'image/*',
					name: __('Replace image', 'rawnaq'),
					onSelect: props.onSelect,
					onSelectURL: function (url) {
						props.onSelect({ url: url, id: 0, alt: '' });
					}
			  })
			: el(be.MediaUploadCheck || Fragment, {},
				el(be.MediaUpload, {
					allowedTypes: ['image'],
					value: props.id || undefined,
					onSelect: props.onSelect,
					render: function (obj) {
						return el(c.ToolbarButton, {
							icon: 'format-image',
							label: hasImage ? __('Replace image', 'rawnaq') : (props.label || __('Add image', 'rawnaq')),
							onClick: obj.open
						});
					}
				})
			  );

		return el(
			c.ToolbarGroup,
			{},
			pick,
			hasImage
				? el(c.ToolbarButton, {
						icon: 'trash',
						label: __('Remove image', 'rawnaq'),
						onClick: props.onRemove
				  })
				: null
		);
	}

	/**
	 * Sidebar image picker with preview, replace and remove.
	 *
	 * Props: id, url, alt, onSelect(media), onRemove, label.
	 */
	function ImageControl(props) {
		var hasImage = !!props.url;
		return el(
			be.MediaUploadCheck || Fragment,
			{},
			el(be.MediaUpload, {
				allowedTypes: ['image'],
				value: props.id || undefined,
				onSelect: props.onSelect,
				render: function (obj) {
					return el(
						'div',
						{ className: 'rawnaq-image-control' },
						props.label ? el('p', { className: 'rawnaq-image-control__label' }, props.label) : null,
						hasImage
							? el(
									'button',
									{
										type: 'button',
										className: 'rawnaq-image-control__preview',
										onClick: obj.open,
										'aria-label': __('Replace image', 'rawnaq')
									},
									el('img', { src: props.url, alt: '' })
							  )
							: null,
						el(
							'div',
							{ className: 'rawnaq-image-control__actions' },
							el(c.Button, { variant: hasImage ? 'secondary' : 'primary', onClick: obj.open },
								hasImage ? __('Replace image', 'rawnaq') : __('Choose image', 'rawnaq')),
							hasImage
								? el(c.Button, { variant: 'link', isDestructive: true, onClick: props.onRemove }, __('Remove', 'rawnaq'))
								: null
						)
					);
				}
			})
		);
	}

	// ── Sidebar: colours ────────────────────────────────────────────────

	/**
	 * A colour panel in the Styles tab (or the sidebar on older WordPress).
	 *
	 * Props: title, initialOpen, colors: [{ label, value, onChange }].
	 * A cleared colour is stored as '' so the renderer falls back to its default.
	 */
	function ColorPanel(props) {
		var settings = props.colors.filter(Boolean).map(function (item) {
			return {
				label: item.label,
				value: item.value || undefined,
				onChange: function (next) {
					item.onChange(next || '');
				}
			};
		});
		return el(
			be.InspectorControls,
			{ group: 'styles' },
			el(be.PanelColorSettings, {
				title: props.title || __('Colors', 'rawnaq'),
				initialOpen: props.initialOpen !== false,
				enableAlpha: true,
				colorSettings: settings
			})
		);
	}

	// ── Sidebar: Dashicon picker ────────────────────────────────────────

	var DASHICONS = [
		'star-filled', 'heart', 'awards', 'shield', 'lightbulb', 'admin-home', 'building', 'store',
		'hammer', 'admin-tools', 'art', 'format-image', 'camera', 'portfolio', 'clipboard', 'list-view',
		'chart-bar', 'chart-area', 'chart-pie', 'performance', 'networking', 'admin-site', 'location', 'location-alt',
		'phone', 'email-alt', 'format-chat', 'whatsapp', 'groups', 'businessperson', 'admin-users', 'calendar-alt',
		'clock', 'yes-alt', 'thumbs-up', 'cart', 'money-alt', 'tag', 'welcome-learn-more', 'editor-ul'
	];

	/**
	 * Pick a Dashicon from a grid, or type any dashicons-* class.
	 *
	 * Props: value ('dashicons-star-filled' or ''), onChange, label.
	 */
	function IconPicker(props) {
		var value = props.value || '';
		return el(
			'div',
			{ className: 'rawnaq-icon-picker' },
			el(
				'div',
				{ className: 'rawnaq-icon-picker__grid', role: 'group', 'aria-label': props.label || __('Icon', 'rawnaq') },
				el(c.Button, {
					className: 'rawnaq-icon-picker__item' + (value === '' ? ' is-selected' : ''),
					label: __('No icon', 'rawnaq'),
					showTooltip: true,
					isPressed: value === '',
					onClick: function () {
						props.onChange('');
					}
				}, el('span', { className: 'rawnaq-icon-picker__none', 'aria-hidden': 'true' }, '∅')),
				DASHICONS.map(function (name) {
					var cls = 'dashicons-' + name;
					return el(c.Button, {
						key: name,
						className: 'rawnaq-icon-picker__item' + (value === cls ? ' is-selected' : ''),
						label: name.replace(/-/g, ' '),
						showTooltip: true,
						isPressed: value === cls,
						onClick: function () {
							props.onChange(cls);
						}
					}, el('span', { className: 'dashicons ' + cls, 'aria-hidden': 'true' }));
				})
			),
			el(c.TextControl, {
				label: __('Dashicon class', 'rawnaq'),
				help: __('Any class from the Dashicons set, for example dashicons-star-filled.', 'rawnaq'),
				value: value,
				onChange: function (next) {
					props.onChange((next || '').trim());
				}
			})
		);
	}

	// ── List attributes stored as JSON ─────────────────────────────────

	function parseList(raw) {
		try {
			var parsed = JSON.parse(raw || '[]');
			return Array.isArray(parsed) ? parsed : [];
		} catch (e) {
			return [];
		}
	}

	/**
	 * Helpers for one JSON list attribute.
	 *
	 * list(attributes, setAttributes, 'stepsJson') returns
	 * { items, set(items), patch(i, obj), add(item, at), duplicate(i), remove(i), move(i, dir) }.
	 */
	function list(attributes, setAttributes, key) {
		var items = parseList(attributes[key]);

		function set(next) {
			var update = {};
			update[key] = JSON.stringify(next);
			setAttributes(update);
		}

		return {
			items: items,
			set: set,
			patch: function (i, obj) {
				var next = items.slice();
				next[i] = Object.assign({}, next[i], obj);
				set(next);
			},
			add: function (item, at) {
				var next = items.slice();
				next.splice(at === undefined ? next.length : at, 0, item);
				set(next);
			},
			duplicate: function (i) {
				var next = items.slice();
				next.splice(i + 1, 0, JSON.parse(JSON.stringify(items[i])));
				set(next);
			},
			remove: function (i) {
				var next = items.slice();
				next.splice(i, 1);
				set(next);
			},
			move: function (i, dir) {
				var j = i + dir;
				if (j < 0 || j >= items.length) {
					return;
				}
				var next = items.slice();
				var tmp = next[i];
				next[i] = next[j];
				next[j] = tmp;
				set(next);
			}
		};
	}

	/**
	 * Small floating toolbar for one list item on the canvas.
	 *
	 * Props: index, count, onMove(dir), onDuplicate, onRemove, label.
	 */
	function ItemActions(props) {
		var label = props.label || __('Item', 'rawnaq');
		return el(
			'div',
			{ className: 'rawnaq-item-actions', role: 'toolbar', 'aria-label': label },
			el(c.Button, {
				icon: 'arrow-up-alt2',
				label: __('Move up', 'rawnaq'),
				size: 'small',
				disabled: props.index === 0,
				onClick: function () {
					props.onMove(-1);
				}
			}),
			el(c.Button, {
				icon: 'arrow-down-alt2',
				label: __('Move down', 'rawnaq'),
				size: 'small',
				disabled: props.index >= props.count - 1,
				onClick: function () {
					props.onMove(1);
				}
			}),
			props.onDuplicate
				? el(c.Button, { icon: 'admin-page', label: __('Duplicate', 'rawnaq'), size: 'small', onClick: props.onDuplicate })
				: null,
			el(c.Button, {
				icon: 'trash',
				label: __('Remove', 'rawnaq'),
				size: 'small',
				isDestructive: true,
				disabled: props.count <= 1,
				onClick: props.onRemove
			})
		);
	}

	// ── The look of the site ────────────────────────────────────────────
	// PHP puts the class on the published block; the canvas needs it as well.

	if (window.rawnaqSiteLook === 'quiet') {
		wp.hooks.addFilter('editor.BlockListBlock', 'rawnaq/look', function (BlockListBlock) {
			return function (props) {
				var own = (props.attributes && props.attributes.className) || '';
				if (!/^rawnaq(-pro)?\//.test(props.name) || /(^|\s)is-style-(?!default(\s|$))/.test(own)) {
					return el(BlockListBlock, props);
				}
				return el(BlockListBlock, Object.assign({}, props, {
					className: ((props.className || '') + ' is-style-quiet').trim()
				}));
			};
		});
	}

	window.rawnaqBlockLib = {
		el: el,
		textToHtml: textToHtml,
		htmlToText: htmlToText,
		Text: Text,
		withBlockProps: withBlockProps,
		LinkButton: LinkButton,
		MediaButtons: MediaButtons,
		ImageControl: ImageControl,
		ColorPanel: ColorPanel,
		IconPicker: IconPicker,
		parseList: parseList,
		list: list,
		ItemActions: ItemActions
	};
})(window.wp);
