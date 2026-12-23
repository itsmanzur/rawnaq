/**
 * Material Quantity Calculator block: editor.
 *
 * Title, intro and the quote button are edited in place. The calculator itself
 * (tabs, unit switch, fields and results) is the real thing: the same markup as
 * the PHP renderer, driven by the site script, in a part of the canvas React
 * does not manage. Calculators, units and colour are in the sidebar.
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

	var DEFS = (data && data.calculators) || {};
	var STR = (data && data.strings) || {};
	var ORDER = Object.keys(DEFS);
	var UNIT_TEXT = { len: 'm', cm: 'cm', mm: 'mm', area: 'm²', cov: 'm²/L', pct: '%' };

	function esc(text) {
		return String(text === undefined || text === null ? '' : text)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function chosenList(raw) {
		var list = String(raw || '').split(',').map(function (s) { return s.trim(); });
		var out = ORDER.filter(function (k) { return list.indexOf(k) !== -1; });
		return out.length ? out : ORDER.slice();
	}

	/** The tabs, unit switch and panels, as rawnaq_mc_markup() prints them. */
	function calculatorHtml(uid, keys, unit) {
		var first = keys[0];
		var html = '<div class="rawnaq-mc-bar">';
		html += '<div class="rawnaq-mc-tabs" role="tablist" aria-label="' + esc(STR.calcType) + '">';
		keys.forEach(function (key) {
			var on = key === first;
			html += '<button type="button" role="tab" class="rawnaq-mc-tab" id="' + uid + '-tab-' + key + '" aria-controls="' + uid + '-panel-' + key +
				'" aria-selected="' + (on ? 'true' : 'false') + '" tabindex="' + (on ? '0' : '-1') + '" data-calc="' + key + '">' + esc(DEFS[key].label) + '</button>';
		});
		html += '</div><div class="rawnaq-mc-units" role="group" aria-label="' + esc(STR.units) + '">';
		html += '<button type="button" class="rawnaq-mc-unit-btn" data-set-unit="metric" aria-pressed="' + (unit === 'metric' ? 'true' : 'false') + '">' + esc(STR.metric) + '</button>';
		html += '<button type="button" class="rawnaq-mc-unit-btn" data-set-unit="imperial" aria-pressed="' + (unit === 'imperial' ? 'true' : 'false') + '">' + esc(STR.imperial) + '</button>';
		html += '</div></div>';

		keys.forEach(function (key) {
			var def = DEFS[key];
			html += '<div class="rawnaq-mc-panel" role="tabpanel" id="' + uid + '-panel-' + key + '" aria-labelledby="' + uid + '-tab-' + key + '" data-calc="' + key + '"' + (key === first ? '' : ' hidden') + '>';
			html += '<p class="rawnaq-mc-hint">' + esc(def.hint) + '</p><div class="rawnaq-mc-body"><div class="rawnaq-mc-fields">';
			(def.fields || []).forEach(function (f) {
				var id = uid + '-' + key + '-' + f.k;
				html += '<div class="rawnaq-mc-field"><label for="' + id + '">' + esc(f.label);
				if (UNIT_TEXT[f.t]) {
					html += ' <em class="rawnaq-mc-unit" data-unit="' + f.t + '">(' + UNIT_TEXT[f.t] + ')</em>';
				}
				html += '</label>';
				if (f.t === 'select') {
					html += '<select id="' + id + '" data-k="' + esc(f.k) + '" data-t="select">';
					Object.keys(f.options || {}).forEach(function (val) {
						html += '<option value="' + esc(val) + '"' + (String(f.d) === String(val) ? ' selected' : '') + '>' + esc(f.options[val]) + '</option>';
					});
					html += '</select>';
				} else {
					html += '<input type="number" id="' + id + '" inputmode="decimal" min="0" step="any" data-k="' + esc(f.k) + '" data-t="' + esc(f.t) + '" value="' + esc(f.d) + '" />';
				}
				html += '</div>';
			});
			html += '</div><div class="rawnaq-mc-result" aria-live="polite"></div></div></div>';
		});
		return html;
	}

	/** Mount the live calculator in a node React leaves alone, and rebuild it when the settings change. */
	function LiveCalculator(props) {
		var host = useRef(null);
		var key = props.keys.join(',') + '|' + props.unit;

		useEffect(function () {
			var node = host.current;
			if (!node) {
				return;
			}
			var doc = node.ownerDocument;
			var live = doc.createElement('div');
			live.className = 'rawnaq-mc-live';
			live.setAttribute('data-rawnaq-mc', '');
			live.setAttribute('data-unit', props.unit);
			live.innerHTML = calculatorHtml(props.uid, props.keys, props.unit);
			node.textContent = '';
			node.appendChild(live);

			// The unit switch on the canvas also sets the block's default unit.
			live.addEventListener('click', function (e) {
				var btn = e.target && e.target.closest ? e.target.closest('[data-set-unit]') : null;
				if (btn) {
					props.onUnit(btn.getAttribute('data-set-unit'));
				}
			});

			if (window.rawnaqMaterialCalc && window.rawnaqMaterialCalc.init) {
				window.rawnaqMaterialCalc.init(node);
			}
		}, [key]);

		return el('div', { ref: host, className: 'rawnaq-mc-live-host' });
	}

	function Edit(props) {
		var a = props.attributes;
		var set = props.setAttributes;
		var selected = props.isSelected;
		var keys = chosenList(a.calculators);
		var unit = a.unit === 'imperial' ? 'imperial' : 'metric';
		var uid = 'rwmc-ed-' + props.clientId.slice(0, 8);

		function toggle(calc, on) {
			var next = keys.filter(function (k) { return k !== calc; });
			if (on) {
				next.push(calc);
			}
			if (!next.length) {
				return; // At least one calculator stays on.
			}
			set({ calculators: ORDER.filter(function (k) { return next.indexOf(k) !== -1; }).join(',') });
		}

		var blockProps = be.useBlockProps({
			className: 'rawnaq-mc',
			style: a.accent ? { '--mc-accent': a.accent } : undefined
		});

		var toolbar = el(be.BlockControls, { group: 'other' },
			el(c.ToolbarGroup, {},
				el(c.ToolbarButton, {
					icon: 'button',
					label: a.showCta ? __('Hide quote button', 'rawnaq') : __('Show quote button', 'rawnaq'),
					isPressed: !!a.showCta,
					onClick: function () { set({ showCta: !a.showCta }); }
				}),
				a.showCta ? el(lib.LinkButton, {
					label: __('Quote button link', 'rawnaq'),
					url: a.ctaUrl,
					withNewTab: false,
					onChange: function (v) { set({ ctaUrl: v.url }); }
				}) : null
			)
		);

		var sidebar = el(be.InspectorControls, {},
			el(c.PanelBody, { title: __('Calculators', 'rawnaq'), initialOpen: true },
				el('p', { className: 'components-base-control__help' }, __('Pick the calculators to show as tabs. At least one stays on.', 'rawnaq')),
				ORDER.map(function (k) {
					var on = keys.indexOf(k) !== -1;
					return el(c.ToggleControl, {
						key: k,
						label: DEFS[k].label,
						checked: on,
						disabled: on && keys.length === 1,
						onChange: function (v) { toggle(k, v); }
					});
				})
			),
			el(c.PanelBody, { title: __('Units', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('Units the calculator opens with', 'rawnaq'),
					help: __('Visitors can still switch between them.', 'rawnaq'),
					value: unit,
					options: [
						{ label: __('Metric (m, cm, mm)', 'rawnaq'), value: 'metric' },
						{ label: __('Feet and inches', 'rawnaq'), value: 'imperial' }
					],
					onChange: function (v) { set({ unit: v }); }
				})
			),
			el(c.PanelBody, { title: __('Quote button', 'rawnaq'), initialOpen: false },
				el(c.ToggleControl, {
					label: __('Show a quote button under the calculator', 'rawnaq'),
					checked: !!a.showCta,
					onChange: function (v) { set({ showCta: !!v }); }
				}),
				a.showCta ? el(c.TextControl, {
					label: __('Button link', 'rawnaq'),
					help: __('For example your contact page or the Smart Form section (#quote). Without a link the button stays hidden on the site.', 'rawnaq'),
					type: 'url',
					value: a.ctaUrl,
					onChange: function (v) { set({ ctaUrl: v }); }
				}) : null
			)
		);

		var colors = el(lib.ColorPanel, {
			title: __('Calculator colors', 'rawnaq'),
			colors: [
				{ label: __('Accent', 'rawnaq'), value: a.accent, onChange: function (v) { set({ accent: v }); } }
			]
		});

		var showHead = a.title || a.intro || selected;

		return el(Fragment, {},
			toolbar,
			sidebar,
			colors,
			el('div', blockProps,
				showHead ? el('div', { className: 'rawnaq-mc-head' },
					(a.title || selected) ? el(Text, {
						tagName: 'h3',
						className: 'rawnaq-mc-title',
						value: a.title,
						placeholder: __('Calculator title', 'rawnaq'),
						onChange: function (v) { set({ title: v }); }
					}) : null,
					(a.intro || selected) ? el(Text, {
						tagName: 'p',
						className: 'rawnaq-mc-intro',
						value: a.intro,
						placeholder: __('Short introduction', 'rawnaq'),
						onChange: function (v) { set({ intro: v }); }
					}) : null
				) : null,
				el(LiveCalculator, {
					uid: uid,
					keys: keys,
					unit: unit,
					onUnit: function (next) {
						if (next !== a.unit) {
							set({ unit: next });
						}
					}
				}),
				el('p', { className: 'rawnaq-mc-note' }, STR.note),
				a.showCta ? el('div', { className: 'rawnaq-mc-cta-wrap' },
					el(Text, {
						className: 'rawnaq-mc-cta' + (a.ctaUrl ? '' : ' is-unlinked'),
						value: a.ctaText,
						placeholder: __('Button text', 'rawnaq'),
						onChange: function (v) { set({ ctaText: v }); }
					}),
					(!a.ctaUrl && selected)
						? el('span', { className: 'rawnaq-mc-cta-hint' }, __('Add a link from the toolbar, or the button stays hidden on the site.', 'rawnaq'))
						: null
				) : null
			)
		);
	}

	wp.blocks.registerBlockType('rawnaq/material-calc', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp, window.rawnaqBlockLib, window.rawnaqMaterialCalcBlock);
