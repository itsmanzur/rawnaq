/**
 * 3D Tilt Card block: editor.
 *
 * The canvas shows the same markup as the PHP renderer, and every text on the
 * card is edited in place. Image, links, alignment and the back face are in the
 * block toolbar; the rest is in the sidebar.
 */
(function (wp, lib) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var __ = wp.i18n.__;
	var Text = lib.Text;

	function pct(value, fallback) {
		var n = parseFloat(value);
		return Math.round((isNaN(n) ? fallback : n) * 100);
	}

	function Edit(props) {
		var a = props.attributes;
		var set = props.setAttributes;
		var selected = props.isSelected;

		var sideState = useState('front');
		var showBack = !!a.enableFlip && sideState[0] === 'back';
		var setSide = sideState[1];

		var hasImage = !!a.imageUrl;
		var enableFlip = !!a.enableFlip;
		var align = a.contentAlign || 'bottom';
		var newTab = a.target === '_blank';

		var cardClass = ['rawnaq-tilt-card', 'align-' + align, 'rawnaq-is-editing'];
		if (hasImage) cardClass.push('has-image');
		if (a.enableSpotlight) cardClass.push('has-spotlight');
		if (enableFlip) cardClass.push('is-flip');
		if (showBack) cardClass.push('is-flipped');

		var cardStyle = {
			borderRadius: (parseInt(a.radius, 10) || 0) + 'px',
			height: (parseInt(a.height, 10) || 380) + 'px',
			'--overlay': String(a.overlay),
			'--glare': String(a.glare),
			'--hover-scale': String(a.hoverScale),
			'--tilt-card-bg': a.cardBg || '#ffffff',
			'--tilt-badge-bg': a.badgeBg || '#6366f1',
			'--tilt-badge-color': a.badgeColor || '#ffffff',
			'--tilt-btn-bg': a.btnBg || '#6366f1',
			'--tilt-btn-color': a.btnColor || '#ffffff'
		};
		if (a.titleColor) cardStyle['--tilt-title'] = a.titleColor;
		if (a.descColor) cardStyle['--tilt-desc'] = a.descColor;
		if (a.iconColor) cardStyle['--tilt-icon'] = a.iconColor;

		function onSelectImage(media) {
			set({
				imageUrl: (media && media.url) || '',
				imageId: (media && media.id) || 0,
				imageAlt: (media && media.alt) || ''
			});
		}
		function removeImage() {
			set({ imageUrl: '', imageId: 0, imageAlt: '' });
		}

		// ── Front face ──
		var front = [
			hasImage ? el('img', { key: 'img', className: 'rawnaq-tilt-image', src: a.imageUrl, alt: a.imageAlt || a.title || '' }) : null,
			hasImage ? el('span', { key: 'ov', className: 'rawnaq-tilt-overlay', 'aria-hidden': 'true' }) : null,
			el('span', { key: 'gl', className: 'rawnaq-tilt-glare', 'aria-hidden': 'true' }),
			a.enableHolo ? el('span', { key: 'ho', className: 'rawnaq-tilt-holo', 'aria-hidden': 'true' }) : null,
			(a.badge || selected)
				? el(Text, {
						key: 'bd',
						className: 'rawnaq-tilt-badge',
						value: a.badge,
						placeholder: __('Badge', 'rawnaq'),
						onChange: function (v) { set({ badge: v }); }
				  })
				: null,
			a.icon ? el('span', { key: 'ic', className: 'rawnaq-tilt-icon dashicons ' + a.icon, 'aria-hidden': 'true' }) : null,
			el('div', { key: 'ct', className: 'rawnaq-tilt-content' },
				el(Text, {
					tagName: 'h3',
					className: 'rawnaq-tilt-title',
					value: a.title,
					placeholder: __('Card title', 'rawnaq'),
					onChange: function (v) { set({ title: v }); }
				}),
				(a.desc || selected)
					? el(Text, {
							tagName: 'p',
							className: 'rawnaq-tilt-desc',
							value: a.desc,
							multiline: true,
							placeholder: __('Description', 'rawnaq'),
							onChange: function (v) { set({ desc: v }); }
					  })
					: null,
				(a.ctaText || selected)
					? el(Text, {
							className: 'rawnaq-tilt-btn',
							value: a.ctaText,
							placeholder: __('Button text', 'rawnaq'),
							onChange: function (v) { set({ ctaText: v }); }
					  })
					: null
			)
		];

		var cardChildren = front;
		if (enableFlip) {
			cardChildren = el('div', { className: 'rawnaq-tilt-flip' },
				el('div', { className: 'rawnaq-tilt-face rawnaq-tilt-front' }, front),
				el('div', {
					className: 'rawnaq-tilt-back',
					style: { '--tilt-back-bg': a.backBg || '#4338ca', '--tilt-back-color': a.backColor || '#ffffff' }
				},
					el('div', { className: 'rawnaq-tilt-back-inner' },
						el(Text, {
							tagName: 'h3',
							className: 'rawnaq-tilt-back-title',
							value: a.backTitle,
							placeholder: __('Back title', 'rawnaq'),
							onChange: function (v) { set({ backTitle: v }); }
						}),
						(a.backDesc || selected)
							? el(Text, {
									tagName: 'p',
									className: 'rawnaq-tilt-back-desc',
									value: a.backDesc,
									multiline: true,
									placeholder: __('Back description', 'rawnaq'),
									onChange: function (v) { set({ backDesc: v }); }
							  })
							: null,
						(a.backCtaText || selected)
							? el(Text, {
									className: 'rawnaq-tilt-btn rawnaq-tilt-back-btn',
									value: a.backCtaText,
									placeholder: __('Button text', 'rawnaq'),
									onChange: function (v) { set({ backCtaText: v }); }
							  })
							: null
					)
				)
			);
		}

		var blockProps = be.useBlockProps({ className: 'rawnaq-tilt-container' });

		// ── Toolbar ──
		var toolbar = el(Fragment, {},
			el(be.BlockControls, { group: 'block' },
				el(be.BlockVerticalAlignmentToolbar, {
					value: align,
					onChange: function (v) { set({ contentAlign: v || 'bottom' }); }
				})
			),
			el(be.BlockControls, { group: 'other' },
				showBack ? null : el(lib.MediaButtons, {
					id: a.imageId,
					url: a.imageUrl,
					label: __('Add background image', 'rawnaq'),
					onSelect: onSelectImage,
					onRemove: removeImage
				}),
				el(c.ToolbarGroup, {},
					showBack
						? el(lib.LinkButton, {
								icon: 'button',
								label: __('Back button link', 'rawnaq'),
								url: a.backCtaLink,
								withNewTab: false,
								onChange: function (v) { set({ backCtaLink: v.url }); }
						  })
						: el(lib.LinkButton, {
								icon: 'button',
								label: __('Button link', 'rawnaq'),
								url: a.ctaLink,
								newTab: newTab,
								onChange: function (v) { set({ ctaLink: v.url, target: v.newTab ? '_blank' : '_self' }); }
						  }),
					(enableFlip || showBack) ? null : el(lib.LinkButton, {
						icon: 'admin-links',
						label: __('Whole-card link', 'rawnaq'),
						url: a.link,
						newTab: newTab,
						onChange: function (v) { set({ link: v.url, target: v.newTab ? '_blank' : '_self' }); }
					})
				),
				enableFlip
					? el(c.ToolbarGroup, {},
						el(c.ToolbarButton, {
							icon: 'image-flip-horizontal',
							label: showBack ? __('Edit front side', 'rawnaq') : __('Edit back side', 'rawnaq'),
							isPressed: showBack,
							onClick: function () { setSide(showBack ? 'front' : 'back'); }
						})
					  )
					: null
			)
		);

		// ── Sidebar ──
		var sidebar = el(be.InspectorControls, {},
			el(c.PanelBody, { title: __('Image', 'rawnaq'), initialOpen: true },
				el(lib.ImageControl, {
					id: a.imageId,
					url: a.imageUrl,
					onSelect: onSelectImage,
					onRemove: removeImage
				}),
				hasImage ? el(c.TextareaControl, {
					label: __('Alternative text', 'rawnaq'),
					help: __('Describe the image for screen readers. Left empty, the card title is used.', 'rawnaq'),
					value: a.imageAlt,
					onChange: function (v) { set({ imageAlt: v }); }
				}) : null
			),
			el(c.PanelBody, { title: __('Icon', 'rawnaq'), initialOpen: false },
				el(lib.IconPicker, {
					value: a.icon,
					onChange: function (v) { set({ icon: v }); }
				})
			),
			el(c.PanelBody, { title: __('Links', 'rawnaq'), initialOpen: false },
				el(c.TextControl, {
					label: __('Button link', 'rawnaq'),
					type: 'url',
					value: a.ctaLink,
					onChange: function (v) { set({ ctaLink: v }); }
				}),
				el(c.TextControl, {
					label: __('Whole-card link', 'rawnaq'),
					help: enableFlip
						? __('Not used while the flip is on, so the card can turn over.', 'rawnaq')
						: __('Makes the whole card clickable. Used as the button link too when that is empty.', 'rawnaq'),
					type: 'url',
					value: a.link,
					onChange: function (v) { set({ link: v }); }
				}),
				el(c.ToggleControl, {
					label: __('Open links in a new tab', 'rawnaq'),
					checked: newTab,
					onChange: function (v) { set({ target: v ? '_blank' : '_self' }); }
				})
			),
			el(c.PanelBody, { title: __('Layout and motion', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('Content position', 'rawnaq'),
					value: align,
					options: [
						{ label: __('Top', 'rawnaq'), value: 'top' },
						{ label: __('Center', 'rawnaq'), value: 'center' },
						{ label: __('Bottom', 'rawnaq'), value: 'bottom' }
					],
					onChange: function (v) { set({ contentAlign: v }); }
				}),
				el(c.RangeControl, { label: __('Card height (px)', 'rawnaq'), value: a.height, min: 220, max: 560, onChange: function (v) { set({ height: v === undefined ? 380 : v }); } }),
				el(c.RangeControl, { label: __('Corner radius (px)', 'rawnaq'), value: a.radius, min: 0, max: 48, onChange: function (v) { set({ radius: v === undefined ? 20 : v }); } }),
				el(c.RangeControl, { label: __('Maximum tilt (degrees)', 'rawnaq'), value: a.maxTilt, min: 0, max: 45, onChange: function (v) { set({ maxTilt: v === undefined ? 15 : v }); } }),
				el(c.RangeControl, {
					label: __('Image overlay (%)', 'rawnaq'),
					value: pct(a.overlay, 0.7), min: 0, max: 100,
					onChange: function (v) { set({ overlay: (v === undefined ? 70 : v) / 100 }); }
				}),
				el(c.RangeControl, {
					label: __('Glare (%)', 'rawnaq'),
					value: pct(a.glare, 0.45), min: 0, max: 100,
					onChange: function (v) { set({ glare: (v === undefined ? 45 : v) / 100 }); }
				}),
				el(c.RangeControl, {
					label: __('Hover zoom (%)', 'rawnaq'),
					value: pct(a.hoverScale, 1.03), min: 100, max: 108,
					onChange: function (v) { set({ hoverScale: (v === undefined ? 103 : v) / 100 }); }
				}),
				el(c.ToggleControl, {
					label: __('Spotlight that follows the pointer', 'rawnaq'),
					checked: !!a.enableSpotlight,
					onChange: function (v) { set({ enableSpotlight: !!v }); }
				}),
				el(c.ToggleControl, {
					label: __('Holographic shine', 'rawnaq'),
					checked: !!a.enableHolo,
					onChange: function (v) { set({ enableHolo: !!v }); }
				}),
				el(c.ToggleControl, {
					label: __('Tilt with phone motion', 'rawnaq'),
					help: __('On phones and tablets the card follows the device tilt.', 'rawnaq'),
					checked: !!a.enableGyro,
					onChange: function (v) { set({ enableGyro: !!v }); }
				})
			),
			el(c.PanelBody, { title: __('Flip and back side', 'rawnaq'), initialOpen: false },
				el(c.ToggleControl, {
					label: __('Flip to a back side', 'rawnaq'),
					help: __('The 3D tilt pauses while the flip is on.', 'rawnaq'),
					checked: enableFlip,
					onChange: function (v) {
						set({ enableFlip: !!v });
						if (!v) { setSide('front'); }
					}
				}),
				enableFlip ? el(c.SelectControl, {
					label: __('Flip when the visitor', 'rawnaq'),
					value: a.flipTrigger === 'click' ? 'click' : 'hover',
					options: [
						{ label: __('Hovers over the card', 'rawnaq'), value: 'hover' },
						{ label: __('Clicks or taps the card', 'rawnaq'), value: 'click' }
					],
					onChange: function (v) { set({ flipTrigger: v }); }
				}) : null,
				enableFlip ? el(c.TextControl, {
					label: __('Back button link', 'rawnaq'),
					type: 'url',
					value: a.backCtaLink,
					onChange: function (v) { set({ backCtaLink: v }); }
				}) : null,
				enableFlip ? el(c.Button, {
					variant: 'secondary',
					onClick: function () { setSide(showBack ? 'front' : 'back'); }
				}, showBack ? __('Edit front side', 'rawnaq') : __('Edit back side', 'rawnaq')) : null
			)
		);

		var colors = el(lib.ColorPanel, {
			title: __('Card colors', 'rawnaq'),
			colors: [
				{ label: __('Card background', 'rawnaq'), value: a.cardBg, onChange: function (v) { set({ cardBg: v }); } },
				{ label: __('Title', 'rawnaq'), value: a.titleColor, onChange: function (v) { set({ titleColor: v }); } },
				{ label: __('Description', 'rawnaq'), value: a.descColor, onChange: function (v) { set({ descColor: v }); } },
				{ label: __('Icon', 'rawnaq'), value: a.iconColor, onChange: function (v) { set({ iconColor: v }); } },
				{ label: __('Badge background', 'rawnaq'), value: a.badgeBg, onChange: function (v) { set({ badgeBg: v }); } },
				{ label: __('Badge text', 'rawnaq'), value: a.badgeColor, onChange: function (v) { set({ badgeColor: v }); } },
				{ label: __('Button background', 'rawnaq'), value: a.btnBg, onChange: function (v) { set({ btnBg: v }); } },
				{ label: __('Button text', 'rawnaq'), value: a.btnColor, onChange: function (v) { set({ btnColor: v }); } },
				enableFlip ? { label: __('Back side background', 'rawnaq'), value: a.backBg, onChange: function (v) { set({ backBg: v }); } } : null,
				enableFlip ? { label: __('Back side text', 'rawnaq'), value: a.backColor, onChange: function (v) { set({ backColor: v }); } } : null
			]
		});

		return el(Fragment, {},
			toolbar,
			sidebar,
			colors,
			el('div', blockProps,
				el('div', {
					className: cardClass.join(' '),
					style: cardStyle,
					'data-tilt-max': a.maxTilt,
					'data-hover-scale': a.hoverScale,
					'data-glare': a.glare
				}, cardChildren)
			)
		);
	}

	wp.blocks.registerBlockType('rawnaq/tilt-card', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp, window.rawnaqBlockLib);
