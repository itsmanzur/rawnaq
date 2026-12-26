/**
 * Smart Form block editor.
 *
 * The canvas draws the form as rawnaq_smart_form_markup() prints it on the
 * site, with stand-ins for the inputs so they do not take the focus. Click a
 * field to select it: its label, placeholder and help text are typed in
 * place, the block toolbar changes its type, width and required state, and
 * the sidebar holds the rest of its settings. Multi-step forms show one step
 * at a time; the step dots and the Next / Back buttons switch steps.
 * The fields stay in the fieldsJson attribute, so all builders read them.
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
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;

	var CFG = window.rawnaqSmartFormBlock || {};
	var PRESETS = CFG.presets || {};
	var THEMES = ['elevated', 'glass', 'obsidian', 'dark', 'spotlight'];
	var WIDTHS = ['100', '75', '66', '50', '33', '25'];
	var GROUP_TYPES = ['cards', 'radio', 'rating', 'signature'];
	var OPTION_TYPES = ['select', 'radio', 'cards'];
	var PADS = { sm: '10px 12px', md: '12px 14px', lg: '14px 16px' };

	function typeList() {
		return [
			['text', __('Text', 'rawnaq')],
			['email', __('Email', 'rawnaq')],
			['phone', __('Phone', 'rawnaq')],
			['textarea', __('Long text', 'rawnaq')],
			['select', __('Dropdown', 'rawnaq')],
			['radio', __('Choice buttons', 'rawnaq')],
			['cards', __('Choice cards', 'rawnaq')],
			['checkbox', __('Checkbox', 'rawnaq')],
			['date', __('Date', 'rawnaq')],
			['number', __('Number', 'rawnaq')],
			['url', __('Web address', 'rawnaq')],
			['range', __('Slider', 'rawnaq')],
			['rating', __('Star rating', 'rawnaq')],
			['file', __('File upload', 'rawnaq')],
			['signature', __('Signature', 'rawnaq')],
			['hidden', __('Hidden value', 'rawnaq')]
		];
	}

	function widthLabels() {
		return {
			'100': __('Full width', 'rawnaq'),
			'75': __('Three quarters', 'rawnaq'),
			'66': __('Two thirds', 'rawnaq'),
			'50': __('Half', 'rawnaq'),
			'33': __('One third', 'rawnaq'),
			'25': __('One quarter', 'rawnaq')
		};
	}

	// ── Helpers ─────────────────────────────────────────────────────────

	function choice(value, allowed, fallback) {
		return allowed.indexOf(value) !== -1 ? value : fallback;
	}

	function int(value, fallback) {
		var n = parseInt(value, 10);
		return isNaN(n) ? fallback : n;
	}

	function clamp(value, min, max, fallback) {
		return Math.min(max, Math.max(min, int(value, fallback)));
	}

	function isOn(value) {
		return !!value && value !== 'no' && value !== 'false';
	}

	/** Field type as the site reads it. */
	function typeOf(field) {
		var t = String(field.type || 'text');
		if (t === 'slider') {
			return 'range';
		}
		var known = typeList().map(function (row) { return row[0]; });
		return known.indexOf(t) !== -1 ? t : 'text';
	}

	/** Options the way rawnaq_smart_form_normalize_fields() splits them. */
	function parseOptions(raw) {
		if (Array.isArray(raw)) {
			return raw.map(function (o) { return String(o).trim(); }).filter(Boolean);
		}
		var str = String(raw || '');
		var parts = /[\r\n]/.test(str) ? str.split(/\r\n|\r|\n/) : str.split(',');
		return parts.map(function (o) { return o.trim(); }).filter(Boolean);
	}

	/** Field ID as sanitize_key() keeps it. */
	function cleanId(value) {
		return String(value || '').toLowerCase().replace(/[^a-z0-9_\-]/g, '');
	}

	function fieldId(field, index) {
		return cleanId(field.id || field.field_id) || 'field_' + (index + 1);
	}

	function uniqueId(base, fields, skip) {
		var used = {};
		fields.forEach(function (f, i) {
			if (i !== skip) {
				used[fieldId(f, i)] = true;
			}
		});
		var id = cleanId(base) || 'field';
		var n = 2;
		var out = id;
		while (used[out]) {
			out = id + '_' + n;
			n++;
		}
		return out;
	}

	function stepOf(field) {
		return Math.max(1, int(field.step, 1));
	}

	function parseFields(raw) {
		try {
			var list = JSON.parse(raw || '[]');
			return Array.isArray(list) ? list : [];
		} catch (e) {
			return [];
		}
	}

	// ── Field on the canvas ─────────────────────────────────────────────

	function FieldView(props) {
		var f = props.field;
		var i = props.index;
		var active = props.active;
		var type = typeOf(f);
		var id = fieldId(f, i);
		var required = isOn(f.required);
		var isGroup = GROUP_TYPES.indexOf(type) !== -1;
		var patch = props.onPatch;

		function text(key, tagName, className, placeholder, label, extra) {
			return el(Text, Object.assign({
				tagName: tagName,
				className: className,
				value: f[key] || '',
				onChange: function (v) {
					var u = {};
					u[key] = v;
					patch(u);
				},
				placeholder: placeholder,
				label: label
			}, extra || {}));
		}

		var star = required ? el('span', { className: 'req', 'aria-hidden': 'true' }, '*') : null;
		var labelEl = null;
		if (type !== 'checkbox' && type !== 'hidden') {
			labelEl = el('div', { className: 'rawnaq-sf-label' },
				text('label', 'span', 'rawnaq-sf-ed-label', id, __('Field label', 'rawnaq')),
				star ? ' ' : null,
				star
			);
		}

		function placeholderBox(className, fallback) {
			return el('div', { className: className + ' rawnaq-sf-ed-box' },
				active
					? text('placeholder', 'span', 'rawnaq-sf-ed-ph', fallback || __('Placeholder (optional)', 'rawnaq'), __('Placeholder', 'rawnaq'))
					: el('span', { className: 'rawnaq-sf-ed-ph' }, f.placeholder || fallback || '')
			);
		}

		var control;
		if (type === 'hidden') {
			control = el('div', { className: 'rawnaq-sf-ed-hidden' },
				el('span', { className: 'dashicons dashicons-hidden', 'aria-hidden': 'true' }),
				' ',
				sprintf(__('Hidden value "%1$s" = %2$s', 'rawnaq'), id, f.defaultValue || __('(empty)', 'rawnaq'))
			);
		} else if (type === 'cards' || type === 'radio') {
			var opts = parseOptions(f.options);
			control = el('div', { className: 'rawnaq-sf-cards-grid' },
				(opts.length ? opts : [__('Add options in the sidebar', 'rawnaq')]).map(function (opt, k) {
					var parts = opt.split('|');
					return el('div', { key: k, className: 'rawnaq-sf-card-option' },
						el('div', { className: 'rawnaq-sf-card-content' },
							el('span', { className: 'rawnaq-sf-card-radio-indicator', 'aria-hidden': 'true' }),
							el('div', { className: 'rawnaq-sf-card-text' },
								el('span', { className: 'rawnaq-sf-card-title' }, parts[0].trim()),
								parts[1] ? el('span', { className: 'rawnaq-sf-card-desc' }, parts.slice(1).join('|').trim()) : null
							)
						)
					);
				})
			);
		} else if (type === 'textarea') {
			control = el('div', { className: 'rawnaq-sf-input-wrap' }, placeholderBox('rawnaq-sf-textarea'));
		} else if (type === 'select') {
			control = el('div', { className: 'rawnaq-sf-input-wrap' }, placeholderBox('rawnaq-sf-select', __('Select…', 'rawnaq')));
		} else if (type === 'checkbox') {
			control = el('div', { className: 'rawnaq-sf-check' },
				el('span', { className: 'rawnaq-sf-ed-checkbox', 'aria-hidden': 'true' }),
				el('span', {},
					text('label', 'span', 'rawnaq-sf-ed-label', id, __('Checkbox text', 'rawnaq')),
					required ? el(Fragment, {}, ' ', el('span', { className: 'req' }, '*')) : null
				)
			);
		} else if (type === 'rating') {
			var max = clamp(f.ratingMax || f.rating_max, 3, 10, 5);
			var stars = [];
			for (var r = 1; r <= max; r++) {
				stars.push(el('span', { key: r, className: 'rawnaq-sf-star' }, '★'));
			}
			control = el('div', { className: 'rawnaq-sf-rating' }, stars);
		} else if (type === 'file') {
			control = el('div', { className: 'rawnaq-sf-dropzone' },
				el('span', { className: 'dashicons dashicons-upload rawnaq-sf-ed-upload', 'aria-hidden': 'true' }),
				el('span', { className: 'rawnaq-sf-dropzone-text' }, __('Choose a file or drag & drop here', 'rawnaq')),
				el('span', { className: 'rawnaq-sf-dropzone-sub' }, sprintf(__('Maximum file size: %d MB', 'rawnaq'), clamp(f.maxMb || f.max_mb, 1, 25, 5)))
			);
		} else if (type === 'range') {
			var min = int(f.min, 0);
			var maxV = int(f.max, 100);
			var def = f.defaultValue !== undefined && f.defaultValue !== '' ? int(f.defaultValue, min) : min;
			var pre = f.unit_prefix || '';
			var suf = f.unit_suffix || '';
			control = el('div', { className: 'rawnaq-sf-range-wrap' },
				el('div', { className: 'rawnaq-sf-range-header' }, el('span', { className: 'rawnaq-sf-range-val' }, pre + def + suf)),
				el('input', { className: 'rawnaq-sf-range-input', type: 'range', min: min, max: maxV, value: def, readOnly: true, tabIndex: -1 }),
				el('div', { className: 'rawnaq-sf-range-scale' }, el('span', {}, pre + min + suf), el('span', {}, pre + maxV + suf))
			);
		} else if (type === 'signature') {
			control = el('div', { className: 'rawnaq-sf-signature-wrap' },
				el('div', { className: 'rawnaq-sf-signature-canvas rawnaq-sf-ed-signature' }),
				el('div', { className: 'rawnaq-sf-signature-tools' },
					el('span', { className: 'rawnaq-sf-signature-toggle-mode' }, __('Type your name instead', 'rawnaq')),
					el('span', { className: 'rawnaq-sf-signature-clear' }, __('Clear signature', 'rawnaq'))
				)
			);
		} else if (type === 'phone' && isOn(f.countryPicker || f.country_picker)) {
			control = el('div', { className: 'rawnaq-sf-phone-wrap' },
				el('div', { className: 'rawnaq-sf-country-select-wrap' }, el('div', { className: 'rawnaq-sf-country-code rawnaq-sf-ed-box' }, '🇧🇩 +880')),
				el('div', { className: 'rawnaq-sf-input-wrap' }, placeholderBox('rawnaq-sf-input rawnaq-sf-phone-input', '1700-000000'))
			);
		} else {
			control = el('div', { className: 'rawnaq-sf-input-wrap' }, placeholderBox('rawnaq-sf-input'));
		}

		var help = (type !== 'hidden' && (f.helpText || active))
			? text('helpText', 'p', 'rawnaq-sf-help', __('Help text (optional)', 'rawnaq'), __('Help text', 'rawnaq'))
			: null;

		var condition = f.showIf
			? el('span', { className: 'rawnaq-sf-ed-note' }, sprintf(__('Shows when "%1$s" is "%2$s"', 'rawnaq'), f.showIf, f.showIfValue || ''))
			: null;

		return el(isGroup ? 'fieldset' : 'div', {
			className: 'rawnaq-sf-field' + (isGroup ? ' rawnaq-sf-fieldset' : '') + ' rawnaq-sf-ed-field' + (active ? ' is-ed-selected' : '') + (f.showIf ? ' is-ed-conditional' : ''),
			'data-field': id,
			'data-width': choice(String(f.width || '100'), WIDTHS, '100'),
			'data-type': type,
			onClick: function () {
				props.onSelect(i);
			}
		},
			active ? el(lib.ItemActions, {
				index: i,
				count: props.count,
				label: f.label || id,
				onMove: props.onMove,
				onDuplicate: props.onDuplicate,
				onRemove: props.onRemove
			}) : null,
			condition,
			labelEl,
			control,
			help
		);
	}

	// ── Block ───────────────────────────────────────────────────────────

	function Edit(props) {
		var a = props.attributes;
		var setAttributes = props.setAttributes;
		var fields = parseFields(a.fieldsJson);

		var selState = useState(-1);
		var selected = selState[0];
		var setSelected = selState[1];
		var stepState = useState(0);
		var viewStep = stepState[0];
		var setViewStep = stepState[1];
		var presetState = useState(a.preset || 'quick_contact');
		var preset = presetState[0];
		var setPreset = presetState[1];

		useEffect(function () {
			if (!props.isSelected && selected !== -1) {
				setSelected(-1);
			}
		}, [props.isSelected]);

		var active = props.isSelected && fields[selected] ? selected : -1;
		var field = active >= 0 ? fields[active] : null;

		// Steps in order, as the site numbers them.
		var stepNums = [];
		fields.forEach(function (f) {
			var s = stepOf(f);
			if (stepNums.indexOf(s) === -1) {
				stepNums.push(s);
			}
		});
		stepNums.sort(function (x, y) { return x - y; });
		if (!stepNums.length) {
			stepNums = [1];
		}
		var multi = stepNums.length > 1;
		var current = stepNums.indexOf(viewStep) !== -1 ? viewStep : stepNums[0];
		if (field && stepOf(field) !== current) {
			current = stepOf(field);
		}
		var currentIndex = stepNums.indexOf(current);
		var isLast = currentIndex === stepNums.length - 1;

		function save(next) {
			setAttributes({ fieldsJson: JSON.stringify(next) });
		}
		function patch(index, obj) {
			var next = fields.slice();
			next[index] = Object.assign({}, next[index], obj);
			save(next);
		}
		function select(index) {
			if (index !== selected) {
				setSelected(index);
			}
		}
		function showStep(num) {
			setViewStep(num);
			if (field && stepOf(field) !== num) {
				setSelected(-1);
			}
		}
		function newField(step) {
			return { id: uniqueId('field_' + (fields.length + 1), fields, -1), type: 'text', label: __('New field', 'rawnaq'), placeholder: '', helpText: '', required: false, options: '', width: '100', step: step };
		}
		function addField(at, step) {
			var next = fields.slice();
			var index = at === undefined ? next.length : at;
			next.splice(index, 0, newField(step || current));
			save(next);
			setSelected(index);
		}
		function addStep() {
			var step = stepNums[stepNums.length - 1] + 1;
			addField(fields.length, step);
			setViewStep(step);
		}
		function move(index, dir) {
			var to = index + dir;
			if (to < 0 || to >= fields.length) {
				return;
			}
			var next = fields.slice();
			if (stepOf(next[index]) !== stepOf(next[to])) {
				// At the edge of its step the field moves to the next step and keeps its place in the list.
				next[index] = Object.assign({}, next[index], { step: stepOf(next[to]) });
				save(next);
				setViewStep(stepOf(next[to]));
				return;
			}
			var tmp = next[index];
			next[index] = next[to];
			next[to] = tmp;
			save(next);
			setSelected(to);
		}
		function duplicate(index) {
			var copy = JSON.parse(JSON.stringify(fields[index]));
			copy.id = uniqueId(fieldId(copy, index), fields, -1);
			var next = fields.slice();
			next.splice(index + 1, 0, copy);
			save(next);
			setSelected(index + 1);
		}
		function remove(index) {
			var next = fields.slice();
			next.splice(index, 1);
			save(next);
			setSelected(-1);
		}
		function setType(index, type) {
			var obj = { type: type };
			if (OPTION_TYPES.indexOf(type) !== -1 && !parseOptions(fields[index].options).length) {
				obj.options = __('Option 1', 'rawnaq') + '\n' + __('Option 2', 'rawnaq');
			}
			patch(index, obj);
		}
		function applyPreset() {
			var pack = PRESETS[preset];
			if (!pack) {
				return;
			}
			if (fields.length && !window.confirm(__('Replace all fields with this ready-made form?', 'rawnaq'))) {
				return;
			}
			setAttributes({ preset: preset, fieldsJson: JSON.stringify(pack.fields) });
			setSelected(-1);
			setViewStep(1);
		}

		// ── Canvas ──

		var theme = choice(a.theme || a.formTheme, THEMES, 'elevated');
		var style = {
			'--sf-accent': a.accent || '#fbbf24',
			'--sf-accent-deep': a.accentDeep || '#0f766e',
			'--sf-btn-text': a.buttonText || '#92400e',
			'--sf-radius': /^\d+(\.\d+)?$/.test(String(a.radius || '')) ? a.radius + 'px' : (a.radius || '12px'),
			'--sf-input-pad': PADS[a.inputSize] || PADS.md
		};
		if (a.labelColor) {
			style['--sf-label'] = a.labelColor;
		}
		if (a.inputBg) {
			style['--sf-panel'] = a.inputBg;
		}
		if (a.inputBorder) {
			style['--sf-line'] = a.inputBorder;
		}
		if (a.inputText) {
			style['--sf-ink'] = a.inputText;
		}
		var blockProps = be.useBlockProps({
			className: 'rawnaq-smart-form rawnaq-sf-editor is-theme-' + theme + (a.buttonFullWidth ? ' is-btn-full' : ''),
			style: style
		});

		function setA(key) {
			return function (v) {
				var u = {};
				u[key] = v;
				setAttributes(u);
			};
		}

		var consent = a.consentEnabled ? el('div', { className: 'rawnaq-sf-field', 'data-field': 'consent', 'data-width': '100' },
			el('div', { className: 'rawnaq-sf-check' },
				el('span', { className: 'rawnaq-sf-ed-checkbox', 'aria-hidden': 'true' }),
				el('span', {},
					el(Text, { tagName: 'span', className: 'rawnaq-sf-ed-consent', value: a.consentText || '', onChange: setA('consentText'), placeholder: __('I agree to the processing of my data.', 'rawnaq'), label: __('Consent text', 'rawnaq') }),
					' ',
					el('span', { className: 'req' }, '*')
				)
			),
			a.autoResponderEnabled ? el('p', { className: 'rawnaq-sf-help rawnaq-sf-consent-subtext' }, __('You will receive a confirmation email upon submission.', 'rawnaq')) : null
		) : null;

		var panels = stepNums.map(function (num, si) {
			var shown = num === current;
			var items = [];
			fields.forEach(function (f, i) {
				if (stepOf(f) !== num) {
					return;
				}
				items.push(el(FieldView, {
					key: i + '-' + fieldId(f, i),
					field: f,
					index: i,
					count: fields.length,
					active: i === active,
					onSelect: select,
					onPatch: function (obj) { patch(i, obj); },
					onMove: function (dir) { move(i, dir); },
					onDuplicate: function () { duplicate(i); },
					onRemove: function () { remove(i); }
				}));
			});
			if (!multi && consent) {
				items.push(el(Fragment, { key: 'consent' }, consent));
			}
			if (!items.length) {
				items.push(el('p', { key: 'empty', className: 'rawnaq-sf-ed-empty' }, __('No fields yet. Add one below, or pick a ready-made form in the sidebar.', 'rawnaq')));
			}
			return el('div', {
				key: num,
				className: 'rawnaq-smart-form-fields rawnaq-sf-step-panel' + (shown ? ' is-active' : ''),
				'data-step': String(num),
				hidden: !shown
			}, items);
		});

		var stepBar = multi ? el('ol', { className: 'rawnaq-sf-steps', 'aria-label': __('Form steps', 'rawnaq') },
			el('div', { className: 'rawnaq-sf-progress-track', 'aria-hidden': 'true' },
				el('div', { className: 'rawnaq-sf-progress-fill', style: { width: (stepNums.length > 1 ? (currentIndex / (stepNums.length - 1)) * 100 : 0) + '%' } })
			),
			stepNums.map(function (num, si) {
				return el('li', {
					key: num,
					className: 'rawnaq-sf-step-dot' + (si === currentIndex ? ' is-active' : '') + (si < currentIndex ? ' is-done' : ''),
					'data-step': String(num),
					onClick: function () { showStep(num); }
				}, el('span', { className: 'rawnaq-sf-step-num' }, String(si + 1)));
			})
		) : null;

		var estimator = a.estimator ? el('div', { className: 'rawnaq-sf-estimator-card' },
			el('div', { className: 'rawnaq-sf-estimator-inner' },
				el('span', { className: 'rawnaq-sf-estimator-label' },
					el(Text, { tagName: 'span', value: a.estimatorLabel || '', onChange: setA('estimatorLabel'), placeholder: __('Estimated total', 'rawnaq'), label: __('Estimator label', 'rawnaq') }),
					':'
				),
				' ',
				el('span', { className: 'rawnaq-sf-estimator-total' }, (a.estimatorCurrency || '$') + '0')
			)
		) : null;

		var submit = el('div', { className: 'rawnaq-sf-submit' },
			el(Text, { tagName: 'span', className: 'rawnaq-sf-submit-label', value: a.submitLabel || '', onChange: setA('submitLabel'), placeholder: __('Send message', 'rawnaq'), label: __('Submit button text', 'rawnaq') })
		);

		var actions = el('div', { className: 'rawnaq-sf-actions' },
			multi && currentIndex > 0 ? el('span', { role: 'button', className: 'rawnaq-sf-prev rawnaq-sf-ed-nav', onClick: function () { showStep(stepNums[currentIndex - 1]); } }, __('Back', 'rawnaq')) : null,
			multi && !isLast ? el('span', { role: 'button', className: 'rawnaq-sf-next rawnaq-sf-ed-nav', onClick: function () { showStep(stepNums[currentIndex + 1]); } }, __('Next', 'rawnaq')) : null,
			(!multi || isLast) ? submit : null
		);

		var appender = props.isSelected ? el('div', { className: 'rawnaq-sf-ed-appender' },
			el(c.Button, { variant: 'secondary', icon: 'plus', onClick: function () { addField(undefined, current); } }, multi ? sprintf(__('Add field to step %d', 'rawnaq'), currentIndex + 1) : __('Add field', 'rawnaq')),
			fields.length ? el(c.Button, { variant: 'tertiary', icon: 'arrow-right-alt', onClick: addStep }, __('Add a step', 'rawnaq')) : null
		) : null;

		var canvas = el('div', blockProps,
			el('div', { className: 'rawnaq-smart-form-el' },
				stepBar,
				panels,
				multi && isLast && consent ? el('div', { className: 'rawnaq-sf-consent-wrap' }, consent) : null,
				estimator,
				actions
			),
			appender
		);

		// ── Toolbar ──

		var types = typeList();
		var widths = widthLabels();
		var toolbar = el(be.BlockControls, { group: 'block' },
			field ? el(c.ToolbarGroup, {},
				el(c.ToolbarDropdownMenu, {
					icon: 'forms',
					label: __('Field type', 'rawnaq'),
					controls: types.map(function (row) {
						return { title: row[1], isActive: typeOf(field) === row[0], onClick: function () { setType(active, row[0]); } };
					})
				}),
				el(c.ToolbarDropdownMenu, {
					icon: 'leftright',
					label: __('Field width', 'rawnaq'),
					controls: WIDTHS.map(function (w) {
						return { title: widths[w], isActive: String(field.width || '100') === w, onClick: function () { patch(active, { width: w }); } };
					})
				}),
				el(c.ToolbarButton, {
					icon: 'star-filled',
					label: __('Required', 'rawnaq'),
					isPressed: isOn(field.required),
					onClick: function () { patch(active, { required: !isOn(field.required) }); }
				}),
				el(c.ToolbarButton, { icon: 'plus', label: __('Add field after this one', 'rawnaq'), onClick: function () { addField(active + 1, stepOf(field)); } })
			) : el(c.ToolbarGroup, {},
				el(c.ToolbarButton, { icon: 'plus', label: __('Add field', 'rawnaq'), onClick: function () { addField(undefined, current); } })
			)
		);

		// ── Sidebar ──

		function fieldPanel() {
			if (!field) {
				return el(c.PanelBody, { title: __('Field', 'rawnaq'), initialOpen: true },
					el('p', { className: 'rawnaq-sf-ed-panel-note' }, __('Click a field in the form to edit it.', 'rawnaq'))
				);
			}
			var type = typeOf(field);
			var set = function (key) {
				return function (v) {
					var u = {};
					u[key] = v;
					patch(active, u);
				};
			};
			var others = fields.map(function (f, i) { return { f: f, i: i }; }).filter(function (o) { return o.i !== active; });
			var dep = null;
			others.forEach(function (o) {
				if (fieldId(o.f, o.i) === field.showIf) {
					dep = o.f;
				}
			});
			var depOptions = dep ? parseOptions(dep.options) : [];

			return el(c.PanelBody, { title: sprintf(__('Field: %s', 'rawnaq'), field.label || fieldId(field, active)), initialOpen: true },
				el(c.TextControl, { label: __('Label', 'rawnaq'), value: field.label || '', onChange: set('label') }),
				el(c.TextControl, {
					label: __('Field ID', 'rawnaq'),
					help: sprintf(__('Lowercase letters, numbers and _ only. Use {%s} in the WhatsApp message.', 'rawnaq'), fieldId(field, active)),
					value: field.id || '',
					onChange: function (v) { patch(active, { id: cleanId(v) }); },
					onBlur: function () { patch(active, { id: uniqueId(fieldId(field, active), fields, active) }); }
				}),
				el(c.SelectControl, {
					label: __('Type', 'rawnaq'),
					value: type,
					options: types.map(function (row) { return { label: row[1], value: row[0] }; }),
					onChange: function (v) { setType(active, v); }
				}),
				type === 'hidden' ? el(c.TextControl, { label: __('Hidden value', 'rawnaq'), help: __('Sent with every submission, for example the campaign name.', 'rawnaq'), value: field.defaultValue || '', onChange: set('defaultValue') }) : null,
				OPTION_TYPES.indexOf(type) !== -1 ? el(c.TextareaControl, {
					label: __('Options (one per line)', 'rawnaq'),
					help: type === 'cards' || type === 'radio' ? __('Add a description after a | sign, for example: Basic | For small rooms', 'rawnaq') : '',
					value: parseOptions(field.options).join('\n'),
					rows: 5,
					onChange: function (v) { patch(active, { options: v }); }
				}) : null,
				type !== 'hidden' && type !== 'checkbox' && type !== 'rating' && type !== 'file' && type !== 'signature' && type !== 'range' && type !== 'radio' && type !== 'cards'
					? el(c.TextControl, { label: __('Placeholder', 'rawnaq'), value: field.placeholder || '', onChange: set('placeholder') }) : null,
				type !== 'hidden' ? el(c.TextControl, { label: __('Help text', 'rawnaq'), value: field.helpText || '', onChange: set('helpText') }) : null,
				type !== 'hidden' ? el(c.ToggleControl, { label: __('Required', 'rawnaq'), checked: isOn(field.required), onChange: function (v) { patch(active, { required: !!v }); } }) : null,
				el(c.SelectControl, {
					label: __('Width', 'rawnaq'),
					value: choice(String(field.width || '100'), WIDTHS, '100'),
					options: WIDTHS.map(function (w) { return { label: widths[w], value: w }; }),
					onChange: set('width')
				}),
				el(c.RangeControl, {
					label: __('Step', 'rawnaq'),
					help: __('Fields with a higher step come on a later page of the form.', 'rawnaq'),
					value: stepOf(field),
					min: 1,
					max: 8,
					onChange: function (v) { patch(active, { step: v || 1 }); setViewStep(v || 1); }
				}),
				type === 'phone' ? el(Fragment, {},
					el(c.ToggleControl, { label: __('Country code picker', 'rawnaq'), checked: isOn(field.countryPicker || field.country_picker), onChange: function (v) { patch(active, { countryPicker: !!v, country_picker: '' }); } }),
					el(c.RangeControl, { label: __('Fewest digits', 'rawnaq'), value: clamp(field.phoneMin, 3, 30, 6), min: 3, max: 30, onChange: function (v) { patch(active, { phoneMin: v || 6 }); } }),
					el(c.RangeControl, { label: __('Most digits', 'rawnaq'), value: clamp(field.phoneMax, 3, 30, 16), min: 3, max: 30, onChange: function (v) { patch(active, { phoneMax: v || 16 }); } })
				) : null,
				type === 'file' ? el(Fragment, {},
					el(c.TextControl, { label: __('Allowed file types', 'rawnaq'), help: __('For example: .pdf,.doc,.jpg', 'rawnaq'), value: field.accept || '', onChange: set('accept') }),
					el(c.RangeControl, { label: __('Largest file (MB)', 'rawnaq'), value: clamp(field.maxMb || field.max_mb, 1, 25, 5), min: 1, max: 25, onChange: function (v) { patch(active, { maxMb: v || 5 }); } })
				) : null,
				type === 'rating' ? el(c.RangeControl, { label: __('Number of stars', 'rawnaq'), value: clamp(field.ratingMax || field.rating_max, 3, 10, 5), min: 3, max: 10, onChange: function (v) { patch(active, { ratingMax: v || 5 }); } }) : null,
				type === 'range' ? el(Fragment, {},
					el(c.TextControl, { label: __('Lowest value', 'rawnaq'), type: 'number', value: field.min !== undefined ? String(field.min) : '0', onChange: function (v) { patch(active, { min: int(v, 0) }); } }),
					el(c.TextControl, { label: __('Highest value', 'rawnaq'), type: 'number', value: field.max !== undefined ? String(field.max) : '100', onChange: function (v) { patch(active, { max: int(v, 100) }); } }),
					el(c.TextControl, { label: __('Step size', 'rawnaq'), type: 'number', value: field.step_val !== undefined ? String(field.step_val) : '1', onChange: function (v) { patch(active, { step_val: Math.max(1, int(v, 1)) }); } }),
					el(c.TextControl, { label: __('Start value', 'rawnaq'), type: 'number', value: field.defaultValue !== undefined ? String(field.defaultValue) : '', onChange: set('defaultValue') }),
					el(c.TextControl, { label: __('Before the number', 'rawnaq'), value: field.unit_prefix || '', onChange: set('unit_prefix') }),
					el(c.TextControl, { label: __('After the number', 'rawnaq'), value: field.unit_suffix || '', onChange: set('unit_suffix') })
				) : null,
				type === 'checkbox' && a.crmProvider === 'mailchimp' ? el(c.ToggleControl, { label: __('Ticking it subscribes to Mailchimp', 'rawnaq'), checked: isOn(field.optin_mailchimp), onChange: function (v) { patch(active, { optin_mailchimp: !!v }); } }) : null,
				el(c.SelectControl, {
					label: __('Show only when', 'rawnaq'),
					value: field.showIf || '',
					options: [{ label: __('Always show', 'rawnaq'), value: '' }].concat(others.map(function (o) {
						return { label: (o.f.label || fieldId(o.f, o.i)) + ' (' + fieldId(o.f, o.i) + ')', value: fieldId(o.f, o.i) };
					})),
					onChange: function (v) { patch(active, { showIf: v, showIfValue: v ? (field.showIfValue || '') : '' }); }
				}),
				field.showIf ? (depOptions.length
					? el(c.SelectControl, {
						label: __('has the answer', 'rawnaq'),
						value: field.showIfValue || '',
						options: [{ label: __('Choose…', 'rawnaq'), value: '' }].concat(depOptions.map(function (o) { var t = o.split('|')[0].trim(); return { label: t, value: t }; })),
						onChange: set('showIfValue')
					})
					: el(c.TextControl, { label: __('has the answer', 'rawnaq'), value: field.showIfValue || '', onChange: set('showIfValue') })) : null
			);
		}

		var presetKeys = Object.keys(PRESETS);
		var sidebar = el(be.InspectorControls, {},
			fieldPanel(),
			el(c.PanelBody, { title: __('Form', 'rawnaq'), initialOpen: !field },
				presetKeys.length ? el(Fragment, {},
					el(c.SelectControl, {
						label: __('Ready-made form', 'rawnaq'),
						value: PRESETS[preset] ? preset : presetKeys[0],
						options: presetKeys.map(function (k) { return { label: PRESETS[k].label, value: k }; }),
						onChange: setPreset
					}),
					el(c.Button, { variant: 'secondary', className: 'rawnaq-sf-ed-apply', onClick: applyPreset }, __('Use these fields', 'rawnaq'))
				) : null,
				el(c.TextControl, { label: __('Form name in the entries list', 'rawnaq'), value: a.formLabel || '', onChange: setA('formLabel') }),
				el(c.TextControl, { label: __('Submit button text', 'rawnaq'), value: a.submitLabel || '', onChange: setA('submitLabel') }),
				el(c.TextControl, { label: __('Thank-you message', 'rawnaq'), value: a.successMessage || '', onChange: setA('successMessage') }),
				el(c.TextControl, { label: __('Message when a field is missing', 'rawnaq'), value: a.errorMessage || '', onChange: setA('errorMessage') }),
				el(c.SelectControl, {
					label: __('After sending', 'rawnaq'),
					value: choice(a.afterSubmit, ['message', 'redirect', 'whatsapp'], 'message'),
					options: [
						{ label: __('Show the thank-you message', 'rawnaq'), value: 'message' },
						{ label: __('Go to another page', 'rawnaq'), value: 'redirect' },
						{ label: __('Open WhatsApp', 'rawnaq'), value: 'whatsapp' }
					],
					onChange: setA('afterSubmit')
				}),
				a.afterSubmit === 'redirect' ? el(c.TextControl, { label: __('Page address', 'rawnaq'), type: 'url', placeholder: 'https://', value: a.redirectUrl || '', onChange: setA('redirectUrl') }) : null,
				el(c.ToggleControl, { label: __('Consent checkbox', 'rawnaq'), checked: !!a.consentEnabled, onChange: function (v) { setAttributes({ consentEnabled: !!v }); } }),
				el(c.ToggleControl, { label: __('Fill fields from the page address', 'rawnaq'), help: __('For example ?name=Jane fills the name field.', 'rawnaq'), checked: !!a.urlPrefill, onChange: function (v) { setAttributes({ urlPrefill: !!v }); } }),
				el(c.ToggleControl, { label: __('Confetti after sending', 'rawnaq'), checked: !!a.celebrationEffect, onChange: function (v) { setAttributes({ celebrationEffect: !!v }); } }),
				el(c.ToggleControl, { label: __('Show a price estimate', 'rawnaq'), help: __('Adds up the prices in the chosen options.', 'rawnaq'), checked: !!a.estimator, onChange: function (v) { setAttributes({ estimator: !!v }); } }),
				a.estimator ? el(c.TextControl, { label: __('Currency sign', 'rawnaq'), value: a.estimatorCurrency || '', onChange: setA('estimatorCurrency') }) : null
			),
			el(c.PanelBody, { title: __('Where entries go', 'rawnaq'), initialOpen: false },
				el(c.ToggleControl, { label: __('Send by email', 'rawnaq'), checked: a.deliveryEmail !== false, onChange: function (v) { setAttributes({ deliveryEmail: !!v }); } }),
				a.deliveryEmail !== false ? el(Fragment, {},
					el(c.TextControl, { label: __('Email to', 'rawnaq'), help: __('Empty sends to the site admin email.', 'rawnaq'), type: 'email', value: a.emailTo || '', onChange: setA('emailTo') }),
					el(c.TextControl, { label: __('Email subject', 'rawnaq'), help: __('You can use {name}, {pageTitle} and {url}.', 'rawnaq'), value: a.emailSubject || '', onChange: setA('emailSubject') }),
					el(c.ToggleControl, { label: __('Designed (HTML) email', 'rawnaq'), checked: a.emailHtml !== false, onChange: function (v) { setAttributes({ emailHtml: !!v }); } })
				) : null,
				el(c.ToggleControl, { label: __('Send to WhatsApp', 'rawnaq'), checked: a.deliveryWhatsapp !== false, onChange: function (v) { setAttributes({ deliveryWhatsapp: !!v }); } }),
				a.deliveryWhatsapp !== false ? el(Fragment, {},
					el(c.TextControl, {
						label: __('WhatsApp number', 'rawnaq'),
						help: CFG.hasDefaultWa ? __('Empty uses the number in Rawnaq settings.', 'rawnaq') : __('No number is set in Rawnaq settings, so add one here.', 'rawnaq'),
						placeholder: '8801XXXXXXXXX',
						value: a.waNumber || '',
						onChange: setA('waNumber')
					}),
					el(c.TextareaControl, { label: __('WhatsApp message', 'rawnaq'), help: __('Use {field ID} for an answer, and {pageTitle} and {url} for the page.', 'rawnaq'), rows: 6, value: a.waTemplate || '', onChange: setA('waTemplate') })
				) : null,
				el(c.ToggleControl, { label: __('Keep entries in wp-admin', 'rawnaq'), checked: a.logSubmissions !== false, onChange: function (v) { setAttributes({ logSubmissions: !!v }); } }),
				el(c.ToggleControl, { label: __('Send to a webhook (Slack, Zapier…)', 'rawnaq'), checked: !!a.webhookEnabled, onChange: function (v) { setAttributes({ webhookEnabled: !!v }); } }),
				a.webhookEnabled ? el(c.TextControl, { label: __('Webhook address', 'rawnaq'), type: 'url', placeholder: 'https://', value: a.webhookUrl || '', onChange: setA('webhookUrl') }) : null,
				el(c.SelectControl, {
					label: __('Add to a mailing list', 'rawnaq'),
					help: __('The Mailchimp key or HubSpot portal is set in Rawnaq settings.', 'rawnaq'),
					value: choice(a.crmProvider, ['none', 'mailchimp', 'hubspot'], 'none'),
					options: [
						{ label: __('No', 'rawnaq'), value: 'none' },
						{ label: 'Mailchimp', value: 'mailchimp' },
						{ label: 'HubSpot', value: 'hubspot' }
					],
					onChange: setA('crmProvider')
				}),
				a.crmProvider === 'mailchimp' ? el(Fragment, {},
					el(c.TextControl, { label: __('Mailchimp audience ID', 'rawnaq'), value: a.crmAudience || '', onChange: setA('crmAudience') }),
					el(c.SelectControl, {
						label: __('New subscribers', 'rawnaq'),
						value: choice(a.mailchimpStatus, ['pending', 'subscribed'], 'pending'),
						options: [
							{ label: __('Confirm by email first', 'rawnaq'), value: 'pending' },
							{ label: __('Subscribe at once', 'rawnaq'), value: 'subscribed' }
						],
						onChange: setA('mailchimpStatus')
					})
				) : null,
				a.crmProvider === 'hubspot' ? el(c.TextControl, { label: __('HubSpot form GUID', 'rawnaq'), value: a.crmAudience || '', onChange: setA('crmAudience') }) : null,
				el(c.ToggleControl, {
					label: __('Spam check', 'rawnaq'),
					help: CFG.recaptchaReady ? '' : __('Add Cloudflare Turnstile or reCAPTCHA keys in the Rawnaq settings, or this does nothing.', 'rawnaq'),
					checked: !!a.recaptchaEnabled,
					onChange: function (v) { setAttributes({ recaptchaEnabled: !!v }); }
				})
			),
			el(c.PanelBody, { title: __('Reply to the sender', 'rawnaq'), initialOpen: false },
				el(c.ToggleControl, { label: __('Send a confirmation email', 'rawnaq'), help: __('Goes to the email address typed in the form.', 'rawnaq'), checked: !!a.autoResponderEnabled, onChange: function (v) { setAttributes({ autoResponderEnabled: !!v }); } }),
				a.autoResponderEnabled ? el(Fragment, {},
					el(c.TextControl, { label: __('Subject', 'rawnaq'), value: a.autoResponderSubject || '', onChange: setA('autoResponderSubject') }),
					el(c.TextareaControl, { label: __('Message', 'rawnaq'), help: __('You can use {name}, {first_name}, {email}, {site_title}, {form_title} and {date}.', 'rawnaq'), rows: 5, value: a.autoResponderMessage || '', onChange: setA('autoResponderMessage') }),
					el(c.TextControl, { label: __('Sender name', 'rawnaq'), help: __('Empty uses the site title.', 'rawnaq'), value: a.autoResponderFromName || '', onChange: setA('autoResponderFromName') })
				) : null
			),
			el(c.PanelBody, { title: __('Design', 'rawnaq'), initialOpen: false },
				el(c.SelectControl, {
					label: __('Design', 'rawnaq'),
					value: theme,
					options: [
						{ label: __('Raised card', 'rawnaq'), value: 'elevated' },
						{ label: __('Frosted glass', 'rawnaq'), value: 'glass' },
						{ label: __('Obsidian', 'rawnaq'), value: 'obsidian' },
						{ label: __('Dark', 'rawnaq'), value: 'dark' },
						{ label: __('Spotlight', 'rawnaq'), value: 'spotlight' }
					],
					onChange: setA('theme')
				}),
				el(c.SelectControl, {
					label: __('Field size', 'rawnaq'),
					value: choice(a.inputSize, ['sm', 'md', 'lg'], 'md'),
					options: [
						{ label: __('Small', 'rawnaq'), value: 'sm' },
						{ label: __('Medium', 'rawnaq'), value: 'md' },
						{ label: __('Large', 'rawnaq'), value: 'lg' }
					],
					onChange: setA('inputSize')
				}),
				el(c.RangeControl, {
					label: __('Corner radius (px)', 'rawnaq'),
					value: clamp(String(a.radius || '12').replace('px', ''), 0, 40, 12),
					min: 0,
					max: 40,
					onChange: function (v) { setAttributes({ radius: (v === undefined ? 12 : v) + 'px' }); }
				}),
				el(c.ToggleControl, { label: __('Full-width button', 'rawnaq'), checked: !!a.buttonFullWidth, onChange: function (v) { setAttributes({ buttonFullWidth: !!v }); } })
			)
		);

		function colorItem(label, key) {
			return { label: label, value: a[key], onChange: function (v) { var u = {}; u[key] = v || ''; setAttributes(u); } };
		}
		var colors = el(lib.ColorPanel, {
			title: __('Form colors', 'rawnaq'),
			colors: [
				colorItem(__('Button background', 'rawnaq'), 'accent'),
				colorItem(__('Button text', 'rawnaq'), 'buttonText'),
				colorItem(__('Accent (focus, steps)', 'rawnaq'), 'accentDeep'),
				colorItem(__('Labels', 'rawnaq'), 'labelColor'),
				colorItem(__('Field background', 'rawnaq'), 'inputBg'),
				colorItem(__('Field border', 'rawnaq'), 'inputBorder'),
				colorItem(__('Typed text', 'rawnaq'), 'inputText')
			]
		});

		return el(Fragment, {}, toolbar, sidebar, colors, canvas);
	}

	wp.blocks.registerBlockType('rawnaq/smart-form', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp, window.rawnaqBlockLib);
