/**
 * Before/After Slider block: editor.
 *
 * Pictures are picked on the canvas, labels and caption are written in place,
 * and dragging the handle sets where it starts on the site.
 */
(function (wp, lib, data) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useRef = wp.element.useRef;
	var useEffect = wp.element.useEffect;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var __ = wp.i18n.__;
	var Text = lib.Text;

	var RATIOS = (data && data.ratios) || {};
	var SIDES = ['before', 'after'];

	function Edit(props) {
		var a = props.attributes;
		var set = props.setAttributes;
		var root = useRef(null);
		var vertical = a.orientation === 'vertical';
		var ready = !!(a.beforeUrl && a.afterUrl);

		function pick(side) {
			return function (media) {
				var next = {};
				next[side + 'Url'] = media.url || '';
				next[side + 'Id'] = media.id || 0;
				next[side + 'Alt'] = media.alt || '';
				set(next);
			};
		}

		function clear(side) {
			return function () {
				pick(side)({});
			};
		}

		// The site script moves the handle; the block keeps where it was left.
		useEffect(function () {
			var node = root.current;
			if (!node || !ready) {
				return;
			}
			function keep(event) {
				set({ position: event.detail });
			}
			if (window.rawnaqBeforeAfter) {
				window.rawnaqBeforeAfter.init(node.parentNode);
			}
			node.addEventListener('rawnaq-ba-change', keep);
			return function () {
				node.removeEventListener('rawnaq-ba-change', keep);
			};
		}, [ready, vertical]);

		var names = {
			before: a.beforeLabel || __('Before', 'rawnaq'),
			after: a.afterLabel || __('After', 'rawnaq')
		};

		var toolbar = el(be.BlockControls, { group: 'other' },
			el(c.ToolbarGroup, {},
				el(c.ToolbarButton, {
					icon: vertical ? 'image-flip-vertical' : 'image-flip-horizontal',
					label: vertical ? __('Compare side by side', 'rawnaq') : __('Compare top and bottom', 'rawnaq'),
					onClick: function () { set({ orientation: vertical ? 'horizontal' : 'vertical' }); }
				})
			)
		);

		var sidebar = el(be.InspectorControls, {},
			el(c.PanelBody, { title: __('Pictures', 'rawnaq'), initialOpen: true },
				el('p', { className: 'components-base-control__help' }, __('Take both pictures from the same spot.', 'rawnaq')),
				SIDES.map(function (side) {
					return el('div', { key: side },
						el(lib.ImageControl, {
							label: names[side],
							url: a[side + 'Url'],
							id: a[side + 'Id'],
							onSelect: pick(side),
							onRemove: clear(side)
						}),
						a[side + 'Url'] ? el(c.TextControl, {
							label: __('What the picture shows (for screen readers)', 'rawnaq'),
							value: a[side + 'Alt'],
							onChange: function (v) {
								var next = {};
								next[side + 'Alt'] = v;
								set(next);
							}
						}) : null
					);
				})
			),
			el(c.PanelBody, { title: __('Slider', 'rawnaq'), initialOpen: true },
				el(c.SelectControl, {
					label: __('Direction', 'rawnaq'),
					value: a.orientation,
					options: [
						{ label: __('Side by side', 'rawnaq'), value: 'horizontal' },
						{ label: __('Top and bottom', 'rawnaq'), value: 'vertical' }
					],
					onChange: function (v) { set({ orientation: v }); }
				}),
				el(c.SelectControl, {
					label: __('Shape', 'rawnaq'),
					value: a.ratio,
					options: Object.keys(RATIOS).map(function (key) {
						return { label: RATIOS[key], value: key };
					}),
					onChange: function (v) { set({ ratio: v }); }
				}),
				el(c.RangeControl, {
					label: __('Start of the handle (%)', 'rawnaq'),
					help: __('Or drag the handle on the canvas.', 'rawnaq'),
					value: a.position,
					min: 0,
					max: 100,
					onChange: function (v) { set({ position: v === undefined ? 50 : v }); }
				}),
				el(c.ToggleControl, {
					label: __('Show the labels', 'rawnaq'),
					checked: !!a.showLabels,
					onChange: function (v) { set({ showLabels: !!v }); }
				}),
				el(c.ToggleControl, {
					label: __('Handle follows the mouse', 'rawnaq'),
					checked: !!a.followMouse,
					onChange: function (v) { set({ followMouse: !!v }); }
				})
			)
		);

		var style = { '--ba-pos': a.position + '%' };
		if (a.ratio !== 'auto') {
			style['--ba-ratio'] = a.ratio;
		}
		var blockProps = be.useBlockProps({ className: ready ? 'rawnaq-ba-edit' : 'rawnaq-ba-setup' });

		if (!ready) {
			return el(Fragment, {}, toolbar, sidebar,
				el('div', blockProps, SIDES.map(function (side) {
					return el(be.MediaPlaceholder, {
						key: side,
						icon: 'format-image',
						labels: {
							title: names[side],
							instructions: a[side + 'Url']
								? __('Done. Now the other picture.', 'rawnaq')
								: __('Choose or upload a picture.', 'rawnaq')
						},
						allowedTypes: ['image'],
						accept: 'image/*',
						mediaPreview: a[side + 'Url'] ? el('img', { src: a[side + 'Url'], alt: '' }) : null,
						disableMediaButtons: !!a[side + 'Url'],
						onSelect: pick(side),
						onSelectURL: function (url) { pick(side)({ url: url }); }
					});
				}))
			);
		}

		return el(Fragment, {}, toolbar, sidebar,
			el('div', blockProps,
				// A new key makes the script start again for the other direction.
				el('div', { key: a.orientation, ref: root, className: 'rawnaq-ba' + (vertical ? ' is-vertical' : '') + (a.ratio === 'auto' ? ' is-natural' : ''), 'data-rawnaq-ba': '', style: style },
					el('div', { className: 'rawnaq-ba-stage' },
						el('img', { className: 'rawnaq-ba-img rawnaq-ba-before', src: a.beforeUrl, alt: a.beforeAlt, draggable: false }),
						el('img', { className: 'rawnaq-ba-img rawnaq-ba-after', src: a.afterUrl, alt: a.afterAlt, draggable: false }),
						el('div', {
							className: 'rawnaq-ba-handle',
							role: 'slider',
							tabIndex: 0,
							'aria-label': names.before + ' / ' + names.after,
							'aria-orientation': vertical ? 'vertical' : 'horizontal',
							'aria-valuemin': 0,
							'aria-valuemax': 100,
							'aria-valuenow': a.position
						}, el('span', { className: 'rawnaq-ba-knob', 'aria-hidden': true },
							el('svg', { viewBox: '0 0 24 24', width: 20, height: 20, fill: 'none', stroke: 'currentColor', strokeWidth: 1.75, strokeLinecap: 'round', strokeLinejoin: 'round' },
								el('path', { d: 'M9 7l-5 5 5 5M15 7l5 5-5 5' }))))
					),
					// Outside the stage, so that writing a label does not move the handle.
					a.showLabels ? SIDES.map(function (side) {
						return el(Text, {
							key: side,
							className: 'rawnaq-ba-label is-' + side,
							value: a[side + 'Label'],
							placeholder: names[side],
							onChange: function (v) {
								var next = {};
								next[side + 'Label'] = v;
								set(next);
							}
						});
					}) : null
				),
				(a.caption || props.isSelected) ? el(Text, {
					tagName: 'div',
					className: 'rawnaq-ba-caption',
					value: a.caption,
					placeholder: __('Caption', 'rawnaq'),
					onChange: function (v) { set({ caption: v }); }
				}) : null
			)
		);
	}

	wp.blocks.registerBlockType('rawnaq/before-after', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp, window.rawnaqBlockLib, window.rawnaqBeforeAfterBlock);
