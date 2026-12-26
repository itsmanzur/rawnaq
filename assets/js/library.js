/**
 * Template library: a button in the editor's top bar that opens a window with
 * the sections and pages of includes/gutenberg/class-rawnaq-library.php.
 * Plain ES5 with wp.element.createElement, so no build step.
 */
(function (wp, data) {
	'use strict';

	if (!wp || !data || !wp.plugins || !wp.element) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useEffect = wp.element.useEffect;
	var useState = wp.element.useState;
	var c = wp.components;
	var __ = wp.i18n.__;
	var _n = wp.i18n._n;
	var sprintf = wp.i18n.sprintf;

	// Icon, name and width in pixels.
	var WIDTHS = [
		['desktop', __('Desktop', 'rawnaq'), 1280],
		['tablet', __('Tablet', 'rawnaq'), 768],
		['smartphone', __('Mobile', 'rawnaq'), 390]
	];

	// Asked for once, when the window first opens.
	var loading = null;

	function load() {
		if (!loading) {
			loading = wp.apiFetch({ path: '/rawnaq/v1/library' }).catch(function (error) {
				loading = null;
				throw error;
			});
		}
		return loading;
	}

	// ── Putting a template on the page ──

	/**
	 * Copy the pictures of a template to the Media Library.
	 *
	 * @return {Promise<Object>} {address in the plugin: {id, url}}. A picture that
	 *                           could not be copied is left out and stays as it is.
	 */
	function copyImages(content, onProgress) {
		var found = {};
		Object.keys(data.images).forEach(function (source) {
			content.split(data.images[source]).slice(1).forEach(function (rest) {
				var name = rest.match(/^([a-z0-9-]+)\.webp/);
				if (name) {
					found[data.images[source] + name[0]] = { source: source, name: name[1] };
				}
			});
		});
		var urls = Object.keys(found);
		var copies = {};
		if (!data.canUpload) {
			return Promise.resolve(copies);
		}
		return urls.reduce(function (before, url, i) {
			return before.then(function () {
				onProgress(i + 1, urls.length);
				return wp.apiFetch({ path: '/rawnaq/v1/library/image', method: 'POST', data: found[url] }).then(function (image) {
					copies[url] = image;
				}, function () {});
			});
		}, Promise.resolve()).then(function () {
			return copies;
		});
	}

	function makeBlocks(content, copies) {
		var ids = {};
		Object.keys(copies).forEach(function (from) {
			content = content.split(from).join(copies[from].url);
			ids[copies[from].url] = copies[from].id;
		});

		function setIds(block) {
			if ((block.name === 'core/image' || block.name === 'core/cover') && ids[block.attributes.url]) {
				block.attributes.id = ids[block.attributes.url];
			}
			block.innerBlocks.forEach(setIds);
			return block;
		}
		return wp.blocks.parse(content).map(setIds);
	}

	/** The block that holds the page's content, when the editor shows it inside its template. */
	function findPostContent(blocks) {
		for (var i = 0; i < blocks.length; i++) {
			if (blocks[i].name === 'core/post-content') {
				return blocks[i].clientId;
			}
			var inside = findPostContent(blocks[i].innerBlocks);
			if (inside) {
				return inside;
			}
		}
		return '';
	}

	/** Put the blocks under the section that is selected, or at the end. */
	function insert(blocks) {
		var editor = wp.data.select('core/block-editor');
		var actions = wp.data.dispatch('core/block-editor');
		var root = wp.data.select('core/editor').getCurrentPostType() === 'wp_template' ? '' : findPostContent(editor.getBlocks());
		var selected = editor.getSelectedBlockClientId() || editor.getLastMultiSelectedBlockClientId();
		var path = selected ? editor.getBlockParents(selected).concat(selected) : [];
		var at = root ? path.indexOf(root) + 1 : 0;
		var section = !root || at > 0 ? path[at] : undefined;

		if (section && wp.blocks.isUnmodifiedDefaultBlock(editor.getBlock(section))) {
			actions.replaceBlocks(section, blocks);
			return;
		}
		var order = editor.getBlockOrder(root);
		var index = section ? editor.getBlockIndex(section) + 1 : order.length;
		// In a site template the end is above the footer.
		if (!section && order.length > 1 && editor.getBlockName(order[order.length - 1]) === 'core/template-part') {
			index--;
		}
		actions.insertBlocks(blocks, index, root);
	}

	/**
	 * A page template has its own large heading. Leave out the theme's title above
	 * it, when the theme has a template for that and none was chosen yet.
	 */
	function hideTitle() {
		var editor = wp.data.select('core/editor');
		var templates = editor.getEditorSettings().availableTemplates || {};
		if (editor.getCurrentPostType() === 'page' && !editor.getEditedPostAttribute('template') && templates['page-no-title']) {
			wp.data.dispatch('core/editor').editPost({ template: 'page-no-title' });
		}
	}

	// ── The window ──

	function Missing(props) {
		var names = props.item.missing.join(', ');
		return el('p', { className: 'rawnaq-library__missing' },
			/* translators: %s: names of modules. */
			sprintf(_n('Switched off: %s.', 'Switched off: %s.', props.item.missing.length, 'rawnaq'), names),
			data.modulesUrl ? el(Fragment, {}, ' ', el(c.ExternalLink, { href: data.modulesUrl }, __('Switch on', 'rawnaq'))) : null);
	}

	function InsertButton(props) {
		if (props.item.type === 'site') {
			return el(c.Button, {
				variant: props.item.installed ? 'secondary' : 'primary',
				disabled: !!props.busy || !data.canAddSite || (props.item.missing.length > 0 && !props.item.installed),
				'aria-label': sprintf(props.item.installed
					/* translators: %s: name of a site. */
					? __('Remove the site “%s”', 'rawnaq')
					/* translators: %s: name of a site. */
					: __('Add the site “%s”', 'rawnaq'), props.item.title),
				onClick: function () {
					props.onSite(props.item);
				}
			}, props.item.installed ? __('Remove…', 'rawnaq') : __('Add site…', 'rawnaq'));
		}
		return el(c.Button, {
			variant: 'primary',
			disabled: !!props.busy || props.item.missing.length > 0,
			isBusy: props.busy === props.item.id,
			'aria-label': sprintf(/* translators: %s: name of a template. */ __('Insert “%s”', 'rawnaq'), props.item.title),
			onClick: function () {
				props.onInsert(props.item);
			}
		}, __('Insert', 'rawnaq'));
	}

	function Card(props) {
		var item = props.item;
		return el('li', { className: 'rawnaq-library__card is-' + item.type },
			el('button', {
				type: 'button',
				className: 'rawnaq-library__picture',
				'aria-label': sprintf(/* translators: %s: name of a template. */ __('Preview “%s”', 'rawnaq'), item.title),
				onClick: function () {
					props.onPreview(item);
				}
			}, item.thumbnail ? el('img', { src: item.thumbnail, alt: '', loading: 'lazy' }) : null),
			el('div', { className: 'rawnaq-library__about' },
				el('div', {},
					el('h2', { className: 'rawnaq-library__name' }, item.title, item.label ? el('span', { className: 'rawnaq-library__label' }, item.label) : null),
					el('p', { className: 'rawnaq-library__text' }, item.description)),
				el(InsertButton, props)),
			item.missing.length ? el(Missing, props) : null);
	}

	function Preview(props) {
		var width = useState(WIDTHS[0]);
		var stage = wp.element.useRef();
		var space = useState(0);

		useEffect(function () {
			function measure() {
				space[1](stage.current ? stage.current.clientWidth : 0);
			}
			measure();
			window.addEventListener('resize', measure);
			return function () {
				window.removeEventListener('resize', measure);
			};
		}, []);

		// The page is drawn at its real width and made smaller when it does not fit.
		var scale = space[0] ? Math.min(1, space[0] / width[0][2]) : 1;

		return el('div', { className: 'rawnaq-library__preview' },
			el('div', { className: 'rawnaq-library__bar' },
				el(c.Button, { variant: 'tertiary', onClick: props.onBack }, '← ' + __('All templates', 'rawnaq')),
				el('div', { className: 'rawnaq-library__widths', role: 'group', 'aria-label': __('Width of the preview', 'rawnaq') }, WIDTHS.map(function (option) {
					return el(c.Button, {
						key: option[0],
						icon: option[0],
						label: option[1],
						isPressed: option === width[0],
						onClick: function () {
							width[1](option);
						}
					});
				})),
				el(InsertButton, props)),
			el('div', { className: 'rawnaq-library__stage', ref: stage },
				el('div', { className: 'rawnaq-library__page', style: { width: width[0][2] * scale } },
					el('iframe', {
						src: props.item.preview,
						title: props.item.title,
						style: { width: width[0][2], height: 100 / scale + '%', transform: 'scale(' + scale + ')' }
					}))));
	}

	/**
	 * Before a whole site is added or removed: what will happen. After it was
	 * added: where to find it.
	 */
	function Site(props) {
		var item = props.item;
		var front = useState(!data.frontPage);
		var heading = wp.element.useRef();
		var step = props.added ? 'added' : item.installed ? 'remove' : 'add';

		useEffect(function () {
			heading.current.focus();
		}, [step]);

		function title(text) {
			return el('h2', { className: 'rawnaq-library__heading', tabIndex: -1, ref: heading }, text);
		}
		var back = el(c.Button, { variant: 'tertiary', disabled: !!props.busy, onClick: props.onBack }, __('Back to the library', 'rawnaq'));

		if (step === 'added') {
			return el('div', { className: 'rawnaq-library__site' },
				title(/* translators: %s: name of a site. */ sprintf(__('“%s” is on your site', 'rawnaq'), item.title)),
				el('p', {}, __('Next, put your own words and pictures in it. The email address, phone number and names are samples.', 'rawnaq')),
				el('div', { className: 'rawnaq-library__actions' },
					el(c.Button, { variant: 'primary', href: props.added.view, target: '_blank' }, __('View the site', 'rawnaq')),
					el(c.Button, { variant: 'secondary', href: props.added.edit, target: '_blank' }, __('Edit the home page', 'rawnaq')),
					back));
		}
		if (step === 'remove') {
			return el('div', { className: 'rawnaq-library__site' },
				title(/* translators: %s: name of a site. */ sprintf(__('Remove “%s”?', 'rawnaq'), item.title)),
				el('p', {}, __('Its pages, menu, header and footer go to the trash, also what you changed in them. If its home page is your front page, the earlier front page comes back.', 'rawnaq')),
				el('p', {}, __('The pictures stay in your Media Library. Your other pages stay as they are.', 'rawnaq')),
				el('div', { className: 'rawnaq-library__actions' },
					el(c.Button, { variant: 'primary', isDestructive: true, isBusy: !!props.busy, disabled: !!props.busy, onClick: props.onRemove }, __('Move to trash', 'rawnaq')),
					back));
		}
		return el('div', { className: 'rawnaq-library__site' },
			title(/* translators: %s: name of a site. */ sprintf(__('Add “%s” to your site', 'rawnaq'), item.title)),
			el('p', {}, __('This will be published at once:', 'rawnaq')),
			el('ul', { className: 'rawnaq-library__facts' },
				el('li', {},
					/* translators: %d: number of pages. */
					sprintf(_n('%d page:', '%d pages:', item.pages.length, 'rawnaq'), item.pages.length) + ' ' + item.pages.map(function (page) {
						return page.title;
					}).join(', ')),
				data.blockTheme ? el('li', {}, __('A menu, a header and a footer, used only on these pages', 'rawnaq')) : null,
				el('li', {}, __('The pictures, copied to your Media Library', 'rawnaq'))),
			data.blockTheme ? null : el('p', {}, __('Your theme has its own header, footer and menu, so add the pages to your menu yourself.', 'rawnaq')),
			el(c.CheckboxControl, {
				__nextHasNoMarginBottom: true,
				label: __('Use its home page as my front page', 'rawnaq'),
				/* translators: %s: title of a page. */
				help: data.frontPage ? sprintf(__('Your front page is “%s” now. It stays, at its own address.', 'rawnaq'), data.frontPage) : __('Your front page shows your latest posts now.', 'rawnaq'),
				checked: front[0],
				disabled: !!props.busy,
				onChange: front[1]
			}),
			el('p', {}, __('Your other pages are not changed. You can remove the site here again.', 'rawnaq')),
			el('div', { className: 'rawnaq-library__actions' },
				el(c.Button, {
					variant: 'primary',
					isBusy: !!props.busy,
					disabled: !!props.busy,
					onClick: function () {
						props.onAdd(front[0]);
					}
				}, __('Add site', 'rawnaq')),
				back));
	}

	function Library(props) {
		var items = useState(null);
		var error = useState('');
		var search = useState('');
		var type = useState('section');
		var category = useState('');
		var preview = useState(null);
		var site = useState(null);
		var added = useState(null);
		var busy = useState('');
		var progress = useState('');

		function fetchItems() {
			error[1]('');
			load().then(items[1], function (problem) {
				error[1](problem.message || __('The library could not be loaded.', 'rawnaq'));
			});
		}
		useEffect(fetchItems, []);

		function onInsert(item) {
			busy[1](item.id);
			copyImages(item.content, showProgress).then(function (copies) {
				insert(makeBlocks(item.content, copies));
				if (item.type === 'page') {
					hideTitle();
				}
				wp.data.dispatch('core/notices').createSuccessNotice(
					sprintf(/* translators: %s: name of a template. */ __('“%s” is on the page.', 'rawnaq'), item.title),
					{ type: 'snackbar' }
				);
				props.onClose();
			}).catch(function (problem) {
				busy[1]('');
				progress[1]('');
				error[1](problem.message);
			});
		}

		function showProgress(done, all) {
			/* translators: 1: number of the picture, 2: number of pictures. */
			progress[1](sprintf(__('Copying picture %1$d of %2$d to your Media Library…', 'rawnaq'), done, all));
		}

		function openSite(item) {
			preview[1](null);
			error[1]('');
			site[1](item);
		}

		/** Do something with the whole site; the list is read again after it. */
		function changeSite(promise, onDone) {
			busy[1](site[0].id);
			error[1]('');
			promise.then(function (result) {
				loading = null;
				return load().then(function (list) {
					items[1](list);
					onDone(result);
				});
			}).catch(function (problem) {
				error[1](problem.message);
			}).then(function () {
				busy[1]('');
				progress[1]('');
			});
		}

		function addSite(front) {
			var item = site[0];
			var templates = {};
			items[0].forEach(function (other) {
				templates[other.id] = other.content;
			});
			var all = item.pages.map(function (page) {
				return templates[page.template];
			}).join('\n');
			changeSite(copyImages(all, showProgress).then(function (copies) {
				var contents = {};
				item.pages.forEach(function (page) {
					contents[page.key] = wp.blocks.serialize(makeBlocks(templates[page.template], copies));
				});
				progress[1](__('Adding the pages…', 'rawnaq'));
				return wp.apiFetch({ path: '/rawnaq/v1/library/site', method: 'POST', data: { id: item.id, front: front, contents: contents } });
			}), added[1]);
		}

		function removeSite() {
			changeSite(wp.apiFetch({ path: '/rawnaq/v1/library/site?id=' + site[0].id, method: 'DELETE' }), function () {
				site[1](null);
				progress[1]('');
				wp.data.dispatch('core/notices').createSuccessNotice(__('The site is in the trash.', 'rawnaq'), { type: 'snackbar' });
			});
		}

		var words = search[0].toLowerCase().split(/\s+/).filter(Boolean);
		var ofType = (items[0] || []).filter(function (item) {
			return item.type === type[0];
		});
		var shown = ofType.filter(function (item) {
			var text = [item.title, item.description, item.keywords, data.categories[item.category]].join(' ').toLowerCase();
			return (!category[0] || item.category === category[0]) && words.every(function (word) {
				return text.indexOf(word) >= 0;
			});
		});

		function choice(key, label, count, current, onChoose) {
			return el('li', { key: key },
				el('button', {
					type: 'button',
					className: 'rawnaq-library__choice',
					'aria-pressed': current === key,
					onClick: function () {
						onChoose(key);
					}
				}, label, el('span', { className: 'rawnaq-library__count' }, count)));
		}

		var body;
		if (!items[0]) {
			body = error[0] ? el(c.Button, { variant: 'secondary', onClick: fetchItems }, __('Try again', 'rawnaq')) : el(c.Spinner);
		} else if (site[0]) {
			body = el(Site, {
				item: site[0],
				added: added[0],
				busy: busy[0],
				onAdd: addSite,
				onRemove: removeSite,
				onBack: function () {
					site[1](null);
					added[1](null);
					error[1]('');
				}
			});
		} else if (preview[0]) {
			body = el(Preview, {
				item: preview[0],
				busy: busy[0],
				onInsert: onInsert,
				onSite: openSite,
				onBack: function () {
					preview[1](null);
				}
			});
		} else {
			body = el('div', { className: 'rawnaq-library__columns' },
				el('div', { className: 'rawnaq-library__side' },
					el(c.SearchControl, { label: __('Search templates', 'rawnaq'), placeholder: __('Search', 'rawnaq'), value: search[0], onChange: search[1], __nextHasNoMarginBottom: true }),
					el('ul', { className: 'rawnaq-library__types' },
						[['section', __('Sections', 'rawnaq')], ['page', __('Pages', 'rawnaq')], ['site', __('Full sites', 'rawnaq')]].map(function (option) {
							var count = items[0].filter(function (item) {
								return item.type === option[0];
							}).length;
							return choice(option[0], option[1], count, type[0], function (key) {
								type[1](key);
								category[1]('');
							});
						})),
					el('ul', {},
						[choice('', __('All', 'rawnaq'), ofType.length, category[0], category[1])].concat(Object.keys(data.categories).map(function (key) {
							var count = ofType.filter(function (item) {
								return item.category === key;
							}).length;
							return count ? choice(key, data.categories[key], count, category[0], category[1]) : null;
						})))),
				el('div', { className: 'rawnaq-library__list' },
					shown.length
						? el('ul', { className: 'rawnaq-library__grid is-' + type[0] }, shown.map(function (item) {
							return el(Card, { key: item.id, item: item, busy: busy[0], onInsert: onInsert, onSite: openSite, onPreview: preview[1] });
						}))
						: el('p', {}, __('No template has these words. Try another word or category.', 'rawnaq'))));
		}

		return el(c.Modal, {
			title: __('Rawnaq Library', 'rawnaq'),
			className: 'rawnaq-library',
			isFullScreen: true,
			onRequestClose: function () {
				if (!busy[0]) {
					props.onClose();
				}
			}
		},
			error[0] ? el(c.Notice, { status: 'error', isDismissible: false }, error[0]) : null,
			el('p', { className: 'rawnaq-library__progress', role: 'status' }, progress[0]),
			body);
	}

	// ── The button ──

	// The top bar has no slot for plugins, so the button gets a place of its own
	// beside the editor's tools. The options menu has the library too.
	var place = document.createElement('div');
	place.className = 'rawnaq-library-place';

	function keepPlace() {
		if (!place.isConnected) {
			var tools = document.querySelector('.editor-document-tools, .edit-post-header-toolbar');
			if (tools) {
				tools.insertAdjacentElement('afterend', place);
			}
		}
	}

	function Plugin() {
		var open = useState(false);
		var MenuItem = (wp.editor && wp.editor.PluginMoreMenuItem) || (wp.editPost && wp.editPost.PluginMoreMenuItem);

		useEffect(function () {
			keepPlace();
			return wp.data.subscribe(keepPlace);
		}, []);

		function show() {
			open[1](true);
		}

		return el(Fragment, {},
			wp.element.createPortal(
				el(c.Button, { variant: 'secondary', size: 'compact', className: 'rawnaq-library-button', onClick: show }, __('Rawnaq Library', 'rawnaq')),
				place
			),
			MenuItem ? el(MenuItem, { icon: 'layout', onClick: show }, __('Rawnaq Library', 'rawnaq')) : null,
			open[0] ? el(Library, {
				onClose: function () {
					open[1](false);
				}
			}) : null);
	}

	wp.plugins.registerPlugin('rawnaq-library', { render: Plugin });
})(window.wp, window.rawnaqLibrary);
