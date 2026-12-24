(function(blocks, editor, element, components, data) {
    var el = element.createElement;
    var registerBlockType = blocks.registerBlockType;
    var createBlock = blocks.createBlock;
    var InspectorControls = editor.InspectorControls;
    var InnerBlocks = editor.InnerBlocks;
    var MediaUpload = editor.MediaUpload;
    var MediaUploadCheck = editor.MediaUploadCheck;
    var PanelBody = components.PanelBody;
    var TextControl = components.TextControl;
    var TextareaControl = components.TextareaControl;
    var RangeControl = components.RangeControl;
    var Button = components.Button;
    var SelectControl = components.SelectControl;
    var ToggleControl = components.ToggleControl;
    var ColorPalette = components.ColorPalette;
    var withBlockProps = window.rawnaqBlockLib.withBlockProps;
    var useEffect = element.useEffect;
    var useRef = element.useRef;
    var Fragment = element.Fragment;
    var useSelect = data && data.useSelect;
    var useDispatch = data && data.useDispatch;
    if (!useSelect) {
        useSelect = function(fn) { return fn({ getBlock: function() { return null; } }); };
    }
    if (!useDispatch) {
        useDispatch = function() { return { replaceInnerBlocks: function() {} }; };
    }

    function safeParseJson(raw, fallback) {
        try {
            var parsed = JSON.parse(raw || '[]');
            return Array.isArray(parsed) ? parsed : fallback;
        } catch (e) {
            return fallback;
        }
    }

    function ColorControl(props) {
        var label = props.label;
        var value = props.value;
        var defaultValue = props.defaultValue || '';
        var onChange = props.onChange;
        var help = props.help;

        return el('div', { className: 'components-base-control rawnaq-gutenberg-color-control', style: { marginBottom: '16px' } },
            el('div', { className: 'components-base-control__field', style: { marginBottom: '6px' } },
                el('label', {
                    className: 'components-base-control__label',
                    style: { display: 'block', fontSize: '11px', fontWeight: 600, textTransform: 'uppercase', color: '#1e293b', letterSpacing: '0.02em', marginBottom: '6px' }
                }, label)
            ),
            el(ColorPalette, {
                value: (value !== undefined && value !== null && value !== '') ? value : defaultValue,
                enableAlpha: true,
                clearable: true,
                onChange: function(newVal) {
                    onChange(newVal !== undefined && newVal !== null ? newVal : '');
                }
            }),
            help ? el('p', { className: 'components-base-control__help', style: { fontSize: '12px', color: '#64748b', margin: '4px 0 0' } }, help) : null
        );
    }

    // ─────────────────────────────────────────────────────────
    // 6. SCROLL PROGRESS + TOC BLOCK
    // ─────────────────────────────────────────────────────────
    registerBlockType('rawnaq/scroll-progress-toc', {
        edit: withBlockProps(function(props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var manual = safeParseJson(attributes.manualJson, []);

            function updateManual(next) {
                setAttributes({ manualJson: JSON.stringify(next) });
            }

            var manualFields = manual.map(function(item, idx) {
                return el('div', { key: idx, style: { background: '#f3f4f6', padding: '8px', marginBottom: '8px', borderRadius: '6px' } },
                    el(TextControl, {
                        label: 'Label', value: item.title || '',
                        onChange: function(v) {
                            var u = manual.slice();
                            u[idx] = Object.assign({}, u[idx], { title: v });
                            updateManual(u);
                        }
                    }),
                    el(TextControl, {
                        label: 'Anchor ID', value: item.id || '',
                        onChange: function(v) {
                            var u = manual.slice();
                            u[idx] = Object.assign({}, u[idx], { id: v });
                            updateManual(u);
                        }
                    }),
                    el(Button, {
                        isDestructive: true, isSmall: true,
                        onClick: function() { updateManual(manual.filter(function(_, i) { return i !== idx; })); }
                    }, 'Remove')
                );
            });

            return el(Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, { title: 'Progress', initialOpen: true },
                        el(SelectControl, {
                            label: 'Progress Style',
                            value: attributes.progress || 'both',
                            options: [
                                { label: 'Bar', value: 'bar' },
                                { label: 'Ring', value: 'ring' },
                                { label: 'Both', value: 'both' },
                                { label: 'None', value: 'none' }
                            ],
                            onChange: function(v) { setAttributes({ progress: v }); }
                        }),
                        el(SelectControl, {
                            label: 'Progress based on',
                            value: attributes.progressTarget || 'page',
                            options: [
                                { label: 'Whole page', value: 'page' },
                                { label: 'Article/content area', value: 'article' },
                                { label: 'Custom CSS selector', value: 'custom' }
                            ],
                            onChange: function(v) { setAttributes({ progressTarget: v }); }
                        }),
                        attributes.progressTarget === 'custom' ? el(TextControl, {
                            label: 'Progress selector',
                            value: attributes.progressSelector || '',
                            help: 'CSS selector of the element to track, e.g. .entry-content or main',
                            onChange: function(v) { setAttributes({ progressSelector: v }); }
                        }) : null,
                        el(SelectControl, {
                            label: 'Bar Position',
                            value: attributes.barPosition || 'top',
                            options: [
                                { label: 'Top', value: 'top' },
                                { label: 'Bottom', value: 'bottom' }
                            ],
                            onChange: function(v) { setAttributes({ barPosition: v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Click to scroll to top',
                            checked: attributes.clickToTop !== false,
                            onChange: function(v) { setAttributes({ clickToTop: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Show % in ring',
                            checked: attributes.showPercent !== false,
                            onChange: function(v) { setAttributes({ showPercent: !!v }); }
                        }),
                        (attributes.progress === 'ring' || attributes.progress === 'both') && el(RangeControl, {
                            label: 'Ring size (px)',
                            value: attributes.ringSize || 56,
                            min: 40, max: 96,
                            onChange: function(v) { setAttributes({ ringSize: v || 56 }); }
                        })
                    ),
                    el(PanelBody, { title: 'Table of Contents', initialOpen: true },
                        el(SelectControl, {
                            label: 'TOC Position',
                            value: attributes.tocPosition || 'sticky',
                            options: [
                                { label: 'Sticky sidebar', value: 'sticky' },
                                { label: 'Floating', value: 'floating' },
                                { label: 'Inline', value: 'inline' },
                                { label: 'None', value: 'none' }
                            ],
                            onChange: function(v) { setAttributes({ tocPosition: v }); }
                        }),
                        el(TextControl, {
                            label: 'TOC Title',
                            value: attributes.tocTitle || 'Contents',
                            onChange: function(v) { setAttributes({ tocTitle: v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Collapsible TOC',
                            checked: attributes.tocCollapsible !== false,
                            onChange: function(v) { setAttributes({ tocCollapsible: !!v }); }
                        }),
                        attributes.tocPosition !== 'none' && el(TextControl, {
                            label: 'Sync Timeline ID',
                            value: attributes.syncTimeline || '',
                            help: 'Optional. Same Named Timeline ID as Scroll Sync Timeline — shows active step as Chapter near TOC.',
                            onChange: function(v) { setAttributes({ syncTimeline: v || '' }); }
                        }),
                        el(SelectControl, {
                            label: 'Source',
                            value: attributes.source || 'auto',
                            options: [
                                { label: 'Auto headings', value: 'auto' },
                                { label: 'Manual', value: 'manual' }
                            ],
                            onChange: function(v) { setAttributes({ source: v }); }
                        }),
                        el(TextControl, {
                            label: 'Heading levels (comma)',
                            value: attributes.levels || 'h2,h3',
                            help: 'e.g. h2,h3,h4',
                            onChange: function(v) { setAttributes({ levels: v }); }
                        }),
                        (attributes.source || 'auto') === 'auto' ? el(TextControl, {
                            label: 'Content container (CSS selector)',
                            value: attributes.contentSelector || '',
                            help: 'Blank = smart auto-detect. Set for FSE/block themes, e.g. .wp-block-post-content',
                            onChange: function(v) { setAttributes({ contentSelector: v }); }
                        }) : null,
                        el(RangeControl, {
                            label: 'Scroll offset',
                            value: attributes.scrollOffset || 80,
                            onChange: function(v) { setAttributes({ scrollOffset: v }); },
                            min: 0, max: 200
                        }),
                        el(ToggleControl, {
                            label: 'Hide on short pages',
                            checked: attributes.hideIfShort !== false,
                            onChange: function(v) { setAttributes({ hideIfShort: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Smooth scroll',
                            checked: attributes.smooth !== false,
                            onChange: function(v) { setAttributes({ smooth: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Reading time',
                            checked: attributes.readingTime !== false,
                            onChange: function(v) { setAttributes({ readingTime: !!v }); }
                        }),
                        attributes.readingTime !== false && el(ToggleControl, {
                            label: 'Section reading time badges',
                            checked: !!attributes.sectionReadingTime,
                            help: 'Show estimated reading time badge next to each heading',
                            onChange: function(v) { setAttributes({ sectionReadingTime: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Mobile FAB',
                            checked: attributes.mobileCollapse !== false,
                            onChange: function(v) { setAttributes({ mobileCollapse: !!v }); }
                        }),
                        (attributes.tocPosition === 'floating') && el(ToggleControl, {
                            label: 'Attach TOC to Floating Dock',
                            checked: !!attributes.dockAttach,
                            help: 'If a Floating Dock exists on the page, inject a Contents button and hide the TOC FAB.',
                            onChange: function(v) { setAttributes({ dockAttach: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Collapse Sub-headings',
                            checked: !!attributes.collapseSubs,
                            onChange: function(v) { setAttributes({ collapseSubs: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Show Search Bar',
                            checked: !!attributes.showSearch,
                            onChange: function(v) { setAttributes({ showSearch: !!v }); }
                        }),
                        el(ToggleControl, {
                            label: 'Sync URL hash',
                            checked: !!attributes.urlHashSync,
                            help: 'Update URL anchor hash as visitor scrolls or clicks headings',
                            onChange: function(v) { setAttributes({ urlHashSync: !!v }); }
                        })
                    ),
                    attributes.source === 'manual' ? el(PanelBody, { title: 'Manual Items', initialOpen: false },
                        manualFields,
                        el(Button, {
                            isSecondary: true,
                            onClick: function() {
                                updateManual(manual.concat({ title: 'Section', id: 'section', level: '2' }));
                            }
                        }, '+ Add Item')
                    ) : null
                ),
                el('div', {
                    style: {
                        border: '1px dashed #c5c5d0',
                        borderRadius: '12px',
                        padding: '16px',
                        background: '#faf9fc'
                    }
                },
                    el('strong', {}, 'Scroll Progress + TOC'),
                    el('p', { style: { margin: '8px 0 0', fontSize: '13px', color: '#6b6478' } },
                        'Progress: ' + (attributes.progress || 'both') + ' · TOC: ' + (attributes.tocPosition || 'sticky') + ' · Source: ' + (attributes.source || 'auto')
                    ),
                    el('p', { style: { margin: '6px 0 0', fontSize: '12px', color: '#6b6478' } },
                        'Preview on the frontend — headings are detected from the page content.'
                    )
                )
            );
        }),
        save: function() { return null; }
    });

})(
    window.wp.blocks,
    window.wp.blockEditor || window.wp.editor,
    window.wp.element,
    window.wp.components,
    window.wp.data
);
