/**
 * Takes the screenshots of the WordPress.org page from a local WordPress that has
 * Rawnaq, tests/e2e/mu-plugin.php and seed.php (see .github/workflows/screenshots.yml):
 *
 *   node bin/screenshots/shoot.cjs [numbers, such as 3,7]
 *
 * SCENES is in the order of the page. Its captions are the list under
 * "== Screenshots ==" in readme.txt: one line for each scene, in the same order.
 */
const fs = require( 'fs' );
const path = require( 'path' );
const { chromium } = require( 'playwright' );

const ROOT = path.join( __dirname, '../..' );
const OUT = path.join( ROOT, 'assets-wp-org/screenshots' );
const BASE = process.env.WP_URL || 'http://127.0.0.1:9400';
const SIZE = { width: 1360, height: 850 };

const wait = ( page, ms ) => page.waitForTimeout( ms );

/** Scroll until the element is this far from the top of the window. */
async function to( page, selector, offset = 0 ) {
	await page.locator( selector ).first().waitFor();
	// Pictures that load late would move the page.
	await page.evaluate( () => {
		document.documentElement.style.scrollBehavior = 'auto';
		const images = [ ...document.images ];
		images.forEach( ( image ) => ( image.loading = 'eager' ) );
		return Promise.allSettled( images.map( ( image ) => image.decode() ) );
	} );
	await page.evaluate( ( [ s, o ] ) => window.scrollTo( 0, document.querySelector( s ).getBoundingClientRect().top + window.scrollY - o ), [ selector, offset ] );
	await wait( page, 1200 );
}

/** Wait until the fonts and the pictures in view are there, in the page and in the frames in it. */
async function settle( page ) {
	const missing = () => Promise.all( page.frames().map( ( frame ) => frame.evaluate( async () => {
		const fonts = [ ...document.fonts ].filter( ( font ) => /Cardo|Inter|Space Grotesk/.test( font.family ) );
		await Promise.race( [ Promise.allSettled( fonts.map( ( font ) => font.load() ) ), new Promise( ( done ) => setTimeout( done, 5000 ) ) ] );
		const pictures = [ ...document.images ].filter( ( image ) => {
			const box = image.getBoundingClientRect();
			return box.width > 20 && box.height > 20 && box.bottom > 0 && box.top < window.innerHeight && image.checkVisibility() && ! ( image.complete && image.naturalWidth );
		} );
		return [ ...fonts.filter( ( font ) => font.status !== 'loaded' ).map( ( font ) => `font ${ font.family }` ), ...pictures.map( ( image ) => image.currentSrc || image.src ) ];
	} ).catch( ( error ) => ( frame.isDetached() ? [] : [ error.message.split( '\n' )[ 0 ] ] ) ) ) );
	let left = [];
	for ( let tries = 0; tries < 60; tries++ ) {
		left = ( await missing() ).flat();
		if ( ! left.length ) {
			return;
		}
		await wait( page, 1000 );
	}
	throw new Error( `Still not loaded: ${ left.slice( 0, 3 ).join( ', ' ) }` );
}

/** Open a page in the block editor. */
async function edit( page, id ) {
	await page.goto( `/wp-admin/post.php?post=${ id }&action=edit` );
	await page.waitForFunction( () => window.wp?.data?.select( 'core/block-editor' )?.getBlockCount() > 0, null, { timeout: 90000 } );
	await page.addStyleTag( { content: '.components-snackbar-list, .edit-post-meta-boxes-main, .edit-post-layout__metaboxes, #elementor-switch-mode, #elementor-editor-button, #elementor-edit-mode-button { display: none !important; }' } );
	await wait( page, 2500 );
}

/** Select the first block of a kind, show its settings and bring it into view. */
async function select( page, name ) {
	const canvas = page.frames().find( ( frame ) => frame.name() === 'editor-canvas' ) || page;
	const find = () => page.evaluate( ( wanted ) => {
		const { getBlockName, getClientIdsWithDescendants } = wp.data.select( 'core/block-editor' );
		return getClientIdsWithDescendants().find( ( one ) => getBlockName( one ) === wanted );
	}, name );
	// The grid makes its cards again while it opens, so an early id may be gone.
	let id = '';
	for ( let tries = 0; tries < 40; tries++ ) {
		id = await find();
		if ( id && ( await canvas.locator( `#block-${ id }` ).count() ) ) {
			break;
		}
		await canvas.evaluate( () => document.querySelector( '[data-type^="rawnaq/"]' )?.scrollIntoView() );
		await wait( page, 500 );
	}
	await page.evaluate( ( one ) => {
		wp.data.dispatch( 'core/block-editor' ).selectBlock( one );
		wp.data.dispatch( 'core/interface' )?.enableComplementaryArea( 'core', 'edit-post/block' );
		wp.data.dispatch( 'core/interface' )?.enableComplementaryArea( 'core/edit-post', 'edit-post/block' );
	}, id );
	await wait( page, 1500 );
	// Pictures of blocks further down load when they come into view.
	await canvas.evaluate( ( one ) => {
		const block = document.getElementById( `block-${ one }` );
		block.style.scrollMarginTop = '64px';
		block.scrollIntoView();
		document.querySelectorAll( 'img' ).forEach( ( image ) => ( image.loading = 'eager' ) );
	}, id );
	await wait( page, 2500 );
}

async function library( page ) {
	await page.goto( '/wp-admin/post-new.php?post_type=page' );
	await page.waitForFunction( () => window.wp?.blocks?.getBlockType( 'rawnaq/smart-form' ) );
	await page.evaluate( () => wp.data.dispatch( 'core/editor' ).editPost( { title: 'Home' } ) );
	await wait( page, 1500 );
	await page.getByRole( 'button', { name: 'Rawnaq Library' } ).click();
	const dialog = page.getByRole( 'dialog', { name: 'Rawnaq Library' } );
	await dialog.locator( '.rawnaq-library__card' ).first().waitFor();
	await wait( page, 1500 );
	return dialog;
}

const SCENES = [
	{
		name: 'home',
		run: ( page ) => page.goto( '/' ),
	},
	{
		name: 'projects',
		size: { width: 1360, height: 890 },
		async run( page, { pages } ) {
			await page.goto( pages[ 'projects-grid' ].link );
			await to( page, '.rawnaq-cs-filters', 32 );
		},
	},
	{
		name: 'before-after',
		async run( page, { pages } ) {
			await page.goto( pages[ 'before-after' ].link );
			await to( page, '.rawnaq-ba', 150 );
		},
	},
	{
		name: 'quote-form',
		async run( page, { pages } ) {
			await page.goto( pages[ 'quote-form' ].link );
			await page.locator( '.rawnaq-smart-form-el.sf-bound' ).waitFor();
			await page.getByText( 'New house ($180,000)' ).click();
			await wait( page, 500 );
		},
	},
	{
		name: 'library',
		run: ( page ) => library( page ),
	},
	{
		name: 'timeline',
		async run( page, { pages } ) {
			await page.goto( pages[ 'process-timeline' ].link );
			await to( page, 'main h2', 60 );
		},
	},
	{
		name: 'calculator',
		async run( page, { pages } ) {
			await page.goto( pages.calculator.link );
			await to( page, '[class*="rawnaq-calc"], .rawnaq-material-calc, [class*="rawnaq-mc"]', 90 );
		},
	},
	{
		name: 'editor',
		async run( page, { pages } ) {
			await edit( page, pages[ 'projects-grid' ].id );
			await select( page, 'rawnaq/case-study-card' );
		},
	},
	{
		name: 'elementor',
		needs: 'elementor',
		async run( page, { pages } ) {
			await page.goto( `/wp-admin/post.php?post=${ pages.elementor.id }&action=elementor` );
			await page.waitForFunction( () => window.elementor?.documents?.getCurrent?.()?.container, null, { timeout: 120000 } );
			const frame = page.frameLocator( '#elementor-preview-iframe' );
			await frame.locator( '.elementor-widget-rawnaq_before_after' ).waitFor( { timeout: 60000 } );
			await page.evaluate( () => {
				const container = elementor.getContainer( 'w000001' );
				$e.run( 'document/elements/select', { container } );
				$e.run( 'panel/editor/open', { model: container.model, view: container.view } );
			} );
			await page.waitForFunction( () => ! document.querySelector( '#elementor-loading' )?.checkVisibility() );
			await page.addStyleTag( { content: '#elementor-try-safe-mode, .elementor-safe-mode-toast, .dialog-widget, #e-announcements-root, #elementor-navigator, #elementor-panel .elementor-control-notice, #elementor-panel [class*="sticky-promotion"], #elementor-panel .elementor-panel-sticky-promotion, #elementor-panel [id*="sticky-promotion"] { display: none !important; }' } );
			// The line "Access all Pro widgets" under the panel is Elementor's own advertisement.
			await page.evaluate( () => {
				const line = [ ...document.querySelectorAll( '#elementor-panel *' ) ].find( ( node ) => /^Access all Pro widgets/.test( node.textContent.trim() ) );
				line?.style.setProperty( 'display', 'none' );
			} );
			await wait( page, 5000 );
		},
	},
	{
		name: 'project-page',
		size: { width: 1360, height: 1180 },
		async run( page, { projects } ) {
			await page.goto( projects[ 'Fin Library' ].link );
			await to( page, 'main', 0 );
		},
	},
	{
		name: 'project-window',
		async run( page, { pages } ) {
			await page.goto( pages[ 'projects-grid' ].link );
			await to( page, '.rawnaq-cs-filters', 32 );
			await page.locator( '.rawnaq-cs-card' ).first().click();
			await page.locator( '.rawnaq-cs-modal-title' ).waitFor();
			await wait( page, 1000 );
		},
	},
	{
		name: 'story',
		async run( page, { pages } ) {
			await page.goto( pages[ 'process-story' ].link );
			await to( page, '.rawnaq-story', 40 );
			await page.mouse.wheel( 0, 520 );
			await wait( page, 1500 );
		},
	},
	{
		name: 'form-files',
		size: { width: 1360, height: 930 },
		async run( page, { pages } ) {
			await page.goto( pages[ 'quote-form' ].link );
			await page.locator( '.rawnaq-smart-form-el.sf-bound' ).waitFor();
			await page.getByText( 'New house ($180,000)' ).click();
			await page.locator( '.rawnaq-sf-next' ).click();
			await page.locator( '.rawnaq-sf-textarea' ).fill( 'Morning light in the kitchen, and room for a long table.' );
			await page.locator( 'input[type="file"]' ).setInputFiles( { name: 'plot-plan.jpg', mimeType: 'image/jpeg', buffer: fs.readFileSync( path.join( OUT, 'screenshot-1.jpg' ) ) } );
			await page.locator( '.rawnaq-sf-signature-canvas' ).scrollIntoViewIfNeeded();
			const box = await page.locator( '.rawnaq-sf-signature-canvas' ).boundingBox();
			await page.mouse.move( box.x + 60, box.y + box.height * 0.6 );
			await page.mouse.down();
			for ( let i = 1; i <= 90; i++ ) {
				await page.mouse.move( box.x + 60 + i * 2.4, box.y + box.height * ( 0.55 - Math.sin( i / 5 ) * 0.22 * ( 1 - i / 130 ) ) );
			}
			await page.mouse.up();
			await page.evaluate( () => document.activeElement?.blur() );
			await to( page, '.rawnaq-smart-form-el', 50 );
		},
	},
	{
		name: 'bento',
		async run( page, { pages } ) {
			await page.goto( pages.bento.link );
			await to( page, 'main h2', 60 );
		},
	},
	{
		name: 'flow-chart',
		size: { width: 1120, height: 700 },
		async run( page, { pages } ) {
			await page.goto( pages[ 'flow-chart' ].link );
			await to( page, 'main h2', 60 );
		},
	},
	{
		name: 'hub-diagram',
		size: { width: 1120, height: 700 },
		async run( page, { pages } ) {
			await page.goto( pages[ 'hub-diagram' ].link );
			await to( page, 'main h2', 60 );
		},
	},
	{
		name: 'tilt-cards',
		async run( page, { pages } ) {
			await page.goto( pages[ 'services-cards' ].link );
			await to( page, 'main h2', 60 );
			const box = await page.locator( '.rawnaq-tilt-card, [class*="rawnaq-tilt"]' ).nth( 0 ).boundingBox();
			await page.mouse.move( box.x + box.width * 0.5, box.y + box.height * 0.5 );
			await page.mouse.move( box.x + box.width * 0.9, box.y + box.height * 0.2, { steps: 12 } );
			await wait( page, 900 );
		},
	},
	{
		name: 'dock',
		async run( page, { pages } ) {
			await page.goto( pages.dock.link );
			await wait( page, 800 );
			const box = await page.locator( '.rawnaq-dock-container [class*="rawnaq-dock-item"]' ).nth( 2 ).boundingBox();
			await page.mouse.move( box.x - 40, box.y + box.height / 2 );
			await page.mouse.move( box.x + box.width / 2, box.y + box.height / 2, { steps: 12 } );
			await wait( page, 900 );
		},
	},
	{
		name: 'whatsapp',
		size: { width: 1120, height: 700 },
		async run( page, { pages } ) {
			await page.goto( pages.whatsapp.link );
			await page.locator( '.rawnaq-wa-main-trigger' ).click();
			await wait( page, 1200 );
		},
	},
	{
		name: 'contents',
		async run( page, { pages } ) {
			await page.goto( pages.article.link );
			await to( page, 'main h2:nth-of-type(3)', 250 );
		},
	},
	{
		name: 'library-preview',
		async run( page ) {
			const dialog = await library( page );
			await dialog.getByRole( 'button', { name: /^Pages/ } ).click();
			await dialog.getByRole( 'button', { name: 'Preview “Architecture studio: home”' } ).click();
			await dialog.frameLocator( 'iframe' ).getByRole( 'heading', { level: 1 } ).waitFor();
			await dialog.getByRole( 'button', { name: 'Mobile' } ).click();
			await wait( page, 2500 );
		},
	},
	{
		name: 'form-editor',
		async run( page, { pages } ) {
			await edit( page, pages[ 'quote-form' ].id );
			await select( page, 'rawnaq/smart-form' );
		},
	},
	{
		name: 'case-study-fields',
		async run( page, { projects } ) {
			await edit( page, projects[ 'Fin Library' ].id );
			await page.evaluate( () => wp.data.dispatch( 'core/interface' ).disableComplementaryArea( 'core/edit-post' ) || wp.data.dispatch( 'core/interface' ).disableComplementaryArea( 'core' ) );
			await page.addStyleTag( { content: '.edit-post-layout__metaboxes, .edit-post-meta-boxes-main { display: block !important; } .edit-post-meta-boxes-main { height: 66vh !important; max-height: none !important; }' } );
			await wait( page, 800 );
			await page.locator( '#rawnaq_cs_size' ).evaluate( ( field ) => field.closest( '.postbox' ).scrollIntoView( { block: 'start' } ) );
		},
	},
	{
		name: 'submissions',
		run: ( page ) => page.goto( '/wp-admin/edit.php?post_type=rawnaq_sf_entry' ),
	},
	{
		name: 'elements',
		async run( page ) {
			await page.goto( '/wp-admin/admin.php?page=rawnaq' );
			await page.locator( '[data-tab="modules"]' ).click();
			await wait( page, 800 );
		},
	},
	{
		name: 'phones',
		// Three pages of the site, side by side, as a phone shows them.
		async run( page, { pages, context } ) {
			const shots = [];
			const phone = await context.browser().newContext( { baseURL: BASE, viewport: { width: 390, height: 800 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true } );
			for ( const [ url, selector, offset ] of [ [ '/', 'body', 0 ], [ pages[ 'projects-grid' ].link, '.rawnaq-cs-filters', 24 ], [ pages.calculator.link, 'main h2', 110 ] ] ) {
				const one = await phone.newPage();
				await one.goto( url );
				await to( one, selector, offset );
				shots.push( ( await one.screenshot( { type: 'png' } ) ).toString( 'base64' ) );
			}
			await phone.close();
			await page.setContent( `<style>body{margin:0;height:100vh;display:flex;justify-content:center;align-items:center;gap:56px;background:#e9e5de}img{width:356px;border-radius:26px;border:7px solid #1f2221}</style>${ shots.map( ( shot ) => `<img src="data:image/png;base64,${ shot }">` ).join( '' ) }` );
			await wait( page, 500 );
		},
	},
];

async function seed( context ) {
	const page = await context.newPage();
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', 'admin' );
	await page.fill( '#user_pass', process.env.WP_PASSWORD || 'password' );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/, { waitUntil: 'commit' } );
	await page.goto( '/', { waitUntil: 'commit' } ); // WordPress makes its own first menu when a page is seen.
	await page.goto( '/wp-admin/post-new.php?post_type=page', { waitUntil: 'commit' } );
	await page.waitForFunction( () => window.wp?.apiFetch && window.wp?.blocks ).catch( ( error ) => {
		throw new Error( `The editor did not open, the browser is at ${ page.url() }: ${ error.message }` );
	} );
	const data = await page.evaluate( () => wp.apiFetch( { path: '/rawnaq-shots/v1/seed', method: 'POST' } ) );
	await page.close();
	return data;
}

( async () => {
	const only = ( process.argv[ 2 ] || '' ).split( ',' ).filter( Boolean ).map( Number );
	const captions = fs.readFileSync( path.join( ROOT, 'readme.txt' ), 'utf8' ).split( '== Screenshots ==' )[ 1 ].split( '\n== ' )[ 0 ].match( /^\d+\. /gm ).length;
	if ( captions !== SCENES.length ) {
		console.error( `readme.txt has ${ captions } captions for ${ SCENES.length } screenshots` );
		process.exitCode = 1;
	}
	fs.mkdirSync( OUT, { recursive: true } );
	const browser = await chromium.launch();
	const context = await browser.newContext( { baseURL: BASE, viewport: SIZE, deviceScaleFactor: 2 } );
	// The first pages of a new site are slow.
	context.setDefaultTimeout( 90000 );
	const data = await seed( context );
	const jobs = SCENES.map( ( scene, i ) => ( { ...scene, number: i + 1 } ) ).filter( ( { number } ) => ! only.length || only.includes( number ) );

	const work = async () => {
		for ( let job = jobs.shift(); job; job = jobs.shift() ) {
			if ( job.needs && ! data.pages[ job.needs ] ) {
				console.log( `${ job.number } ${ job.name }: skipped, ${ job.needs } is not installed` );
				continue;
			}
			const page = await context.newPage();
			page.on( 'pageerror', ( error ) => console.log( `${ job.number } ${ job.name }: script error: ${ error.message }` ) );
			try {
				await page.emulateMedia( { reducedMotion: 'no-preference' } );
				if ( job.size ) {
					await page.setViewportSize( job.size );
				}
				await job.run( page, { ...data, context } );
				await settle( page );
				await wait( page, 700 );
				await page.screenshot( { path: path.join( OUT, `screenshot-${ job.number }.jpg` ), type: 'jpeg', quality: 86 } );
				console.log( `${ job.number } ${ job.name }` );
			} catch ( error ) {
				console.error( `${ job.number } ${ job.name }: ${ error.message.split( '\n' )[ 0 ] }` );
				if ( job.again ) {
					process.exitCode = 1;
				} else {
					jobs.push( { ...job, again: true } );
				}
			}
			await page.close();
		}
	};
	await Promise.all( [ work(), work(), work() ] );
	await browser.close();
} )();
