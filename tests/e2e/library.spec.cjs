/**
 * The template library, in a real WordPress editor and on the front end.
 */
const { test, expect } = require( '@playwright/test' );

// Log in once and share the session between the tests.
let session;

async function openEditor( page, path = 'post-new.php?post_type=page' ) {
	if ( session ) {
		await page.context().addCookies( session );
	} else {
		await page.goto( '/wp-login.php' );
		await page.fill( '#user_login', 'admin' );
		await page.fill( '#user_pass', process.env.WP_PASSWORD || 'password' );
		await page.click( '#wp-submit' );
		await page.waitForURL( /wp-admin/, { waitUntil: 'commit' } );
		session = await page.context().cookies();
	}
	await page.goto( '/wp-admin/' + path );
	await page.waitForFunction(
		() => window.wp?.blocks?.getBlockType( 'rawnaq/smart-form' ) && window.wp.data?.select( 'core/editor' )?.getCurrentPostId(),
		null,
		{ timeout: 60000 }
	);
	// WordPress 6.5 opens a window with the theme's page patterns over an untouched page.
	await page.evaluate( () => wp.data.dispatch( 'core/editor' ).editPost( { title: 'Library test' } ) );
}

function collectErrors( page ) {
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	return errors;
}

const getItems = ( page ) => page.evaluate( () => wp.apiFetch( { path: '/rawnaq/v1/library' } ).then( ( list ) => list.filter( ( item ) => item.source === 'free' ) ) );
const names = ( page ) => page.evaluate( () => wp.data.select( 'core/block-editor' ).getBlocks().map( ( b ) => b.attributes.metadata?.name || b.name ) );

async function openLibrary( page ) {
	await page.getByRole( 'button', { name: 'Rawnaq Library' } ).click();
	const library = page.getByRole( 'dialog', { name: 'Rawnaq Library' } );
	await expect( library.locator( '.rawnaq-library__card' ).first() ).toBeVisible();
	return library;
}

test( 'every template is valid and fits phones, tablets and desktops', async ( { page } ) => {
	test.setTimeout( 300000 );
	const errors = collectErrors( page );
	await openEditor( page );
	const items = await getItems( page );
	expect( items.filter( ( item ) => item.type === 'section' ) ).toHaveLength( 16 );
	expect( items.filter( ( item ) => item.type === 'page' ) ).toHaveLength( 7 );
	expect( items.filter( ( item ) => item.type === 'site' ) ).toHaveLength( 1 );

	const invalid = await page.evaluate( ( list ) => {
		const bad = [];
		const look = ( id ) => ( block ) => {
			if ( ! block.isValid || [ 'core/missing', 'core/freeform' ].includes( block.name ) ) {
				bad.push( `${ id }: ${ block.name }` );
			}
			block.innerBlocks.forEach( look( id ) );
		};
		list.forEach( ( item ) => wp.blocks.parse( item.content ).forEach( look( item.id ) ) );
		return bad;
	}, items );
	expect( invalid ).toEqual( [] );

	for ( const item of items ) {
		expect( item.thumbnail, item.id ).toContain( item.id );
		await page.goto( item.preview );
		await expect( page.locator( 'main' ), item.id ).not.toContainText( /<\?php|\\u00/ );
		for ( const width of [ 375, 768, 1280 ] ) {
			await page.setViewportSize( { width, height: 900 } );
			const wide = await page.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
			expect( wide, `${ item.id } at ${ width }px` ).toBeLessThanOrEqual( 0 );
		}
	}
	expect( errors ).toEqual( [] );
} );

test( 'search, preview and insert a page with its pictures', async ( { page } ) => {
	const errors = collectErrors( page );
	await openEditor( page );
	const library = await openLibrary( page );

	await library.getByRole( 'searchbox' ).fill( 'testimonial' );
	await expect( library.locator( '.rawnaq-library__card' ) ).toHaveCount( 1 );
	await library.getByRole( 'searchbox' ).fill( '' );
	await library.getByRole( 'button', { name: /^Projects/ } ).click();
	await expect( library.locator( '.rawnaq-library__card' ) ).toHaveCount( 2 );

	await library.getByRole( 'button', { name: /^Pages/ } ).click();
	await library.getByRole( 'button', { name: 'Preview “Architecture studio: home”' } ).click();
	const frame = library.frameLocator( 'iframe' );
	await expect( frame.getByRole( 'heading', { level: 1 } ) ).toHaveText( 'Houses that belong to their ground' );
	await library.getByRole( 'button', { name: 'Mobile' } ).click();
	await expect.poll( () => frame.locator( 'body' ).evaluate( () => window.innerWidth ) ).toBe( 390 );

	await library.getByRole( 'button', { name: /^Insert/ } ).click();
	await expect( library ).toBeHidden( { timeout: 60000 } );
	expect( await names( page ) ).toEqual( [ 'Hero', 'About', 'Projects', 'Services', 'Process', 'Numbers', 'Client’s words', 'Questions', 'Contact' ] );

	// The pictures are the site's own now, also inside the Rawnaq blocks.
	const content = await page.evaluate( () => wp.data.select( 'core/editor' ).getEditedPostContent() );
	expect( content ).not.toContain( 'plugins/rawnaq/assets' );
	const copies = () => page.evaluate( () => wp.apiFetch( { path: '/wp/v2/media?search=rawnaq-&per_page=100' } ).then( ( list ) => list.length ) );
	const count = await copies();
	expect( count ).toBeGreaterThan( 7 );

	const url = await page.evaluate( async ( text ) =>
		( await wp.apiFetch( { path: '/wp/v2/pages', method: 'POST', data: { title: 'Studio', status: 'publish', content: text } } ) ).link, content );

	// Inserted again, it uses the same copies. One undo takes it all away.
	const again = await openLibrary( page );
	await again.getByRole( 'button', { name: /^Pages/ } ).click();
	await again.getByRole( 'button', { name: 'Insert “Architecture studio: home”' } ).click();
	await expect( again ).toBeHidden( { timeout: 60000 } );
	expect( await copies() ).toBe( count );
	expect( await names( page ) ).toHaveLength( 18 );

	await page.goto( url );
	await page.waitForTimeout( 1000 );
	expect( await page.evaluate( () => window.scrollY ), 'the page opens at its top' ).toBe( 0 );
	await expect( page.locator( '.rawnaq-story' ) ).toHaveCount( 1 );
	await expect( page.locator( '.rawnaq-cs-card' ) ).toHaveCount( 5 );
	const broken = await page.evaluate( async () => {
		const images = [ ...document.images ];
		images.forEach( ( image ) => ( image.loading = 'eager' ) );
		await Promise.allSettled( images.map( ( image ) => image.decode() ) );
		return images.filter( ( image ) => image.src.includes( 'rawnaq-' ) && ! image.naturalWidth ).map( ( image ) => image.src );
	} );
	expect( broken ).toEqual( [] );
	expect( errors ).toEqual( [] );
} );

test( 'a section goes under the selected one, and undo takes it away', async ( { page } ) => {
	await openEditor( page );
	await page.evaluate( () => {
		const { createBlock } = wp.blocks;
		const group = createBlock( 'core/group', { metadata: { name: 'First' } }, [ createBlock( 'core/paragraph', { content: 'Inside' } ) ] );
		wp.data.dispatch( 'core/block-editor' ).resetBlocks( [ group, createBlock( 'core/heading', { content: 'Last' } ) ] );
		wp.data.dispatch( 'core/block-editor' ).selectBlock( group.innerBlocks[ 0 ].clientId );
	} );
	const library = await openLibrary( page );
	await library.getByRole( 'button', { name: 'Insert “Questions and answers”' } ).click();
	await expect( library ).toBeHidden();
	expect( await names( page ) ).toEqual( [ 'First', 'Questions', 'core/heading' ] );
	await page.evaluate( () => wp.data.dispatch( 'core/editor' ).undo() );
	await expect.poll( () => names( page ) ).toEqual( [ 'First', 'core/heading' ] );
} );

test( 'a whole site is added, linked and removed again', async ( { page } ) => {
	test.setTimeout( 240000 );
	const errors = collectErrors( page );
	await openEditor( page );
	const settings = () => page.evaluate( () => wp.apiFetch( { path: '/wp/v2/settings' } ).then( ( all ) => [ all.show_on_front, all.page_on_front ] ) );
	const count = () => page.evaluate( () => Promise.all( [ 'pages', 'navigation', 'templates', 'template-parts' ].map( async ( path ) => {
		const response = await wp.apiFetch( { path: '/wp/v2/' + path, parse: false } );
		return Number( response.headers.get( 'X-WP-Total' ) ) || ( await response.json() ).length;
	} ) ) );
	const before = [ await settings(), await count() ];

	let library = await openLibrary( page );
	await library.getByRole( 'button', { name: /^Full sites/ } ).click();

	// The preview is a site to walk through.
	await library.getByRole( 'button', { name: 'Preview “Architecture studio”' } ).click();
	const frame = library.frameLocator( 'iframe' );
	await frame.locator( 'header' ).getByRole( 'link', { name: 'Services' } ).click();
	await expect( frame.getByRole( 'heading', { level: 1 } ) ).toHaveText( 'From the first walk to the last handle' );

	await library.getByRole( 'button', { name: 'Add the site “Architecture studio”' } ).click();
	await library.getByRole( 'checkbox' ).check();
	await library.getByRole( 'button', { name: 'Add site', exact: true } ).click();
	const view = library.getByRole( 'link', { name: 'View the site' } );
	await expect( view ).toBeVisible( { timeout: 120000 } );
	const [ pages, menus, templates, parts ] = before[ 1 ];
	expect( await count() ).toEqual( [ pages + 7, menus + 1, templates + 1, parts + 2 ] );

	// Every page, reached through the site's own links.
	const site = await page.context().newPage();
	const siteErrors = collectErrors( site );
	await site.goto( await view.getAttribute( 'href' ) );
	await expect( site.getByRole( 'heading', { level: 1 } ) ).toHaveText( 'Houses that belong to their ground' );
	expect( new URL( site.url() ).pathname ).toBe( '/' );
	const menu = await site.locator( 'header nav a' ).evaluateAll( ( links ) => links.map( ( link ) => link.href ) );
	expect( menu ).toHaveLength( 5 );
	const todo = [ ...menu ];
	const seen = new Set( [ site.url() ] );
	while ( todo.length ) {
		const url = todo.shift();
		if ( seen.has( url ) ) {
			continue;
		}
		seen.add( url );
		expect( ( await site.goto( url ) ).status(), url ).toBe( 200 );
		await expect( site.getByRole( 'heading', { level: 1 } ), url ).toHaveCount( 1 );
		await expect( site.locator( 'footer' ).last(), url ).toContainText( 'hello@example.com' );
		const found = await site.locator( 'main a[href]' ).evaluateAll( ( links ) => links.map( ( link ) => link.getAttribute( 'href' ) ) );
		todo.push( ...found.filter( ( href ) => href.startsWith( 'http' ) && ! href.includes( '/wp-content/' ) ) );
		const html = await site.content();
		expect( html, url ).not.toContain( 'plugins/rawnaq/assets/img/library' );
		expect( html, url ).not.toMatch( /["';]#(projects?|services|process|studio|contact)\b/ );
	}
	expect( seen.size ).toBe( 7 );
	expect( siteErrors ).toEqual( [] );

	// The editor finds nothing wrong with what was saved.
	const bad = await page.evaluate( async () => {
		const list = await wp.apiFetch( { path: '/wp/v2/pages?per_page=7&context=edit' } );
		const out = [];
		const look = ( block ) => {
			if ( ! block.isValid ) {
				out.push( block.name );
			}
			block.innerBlocks.forEach( look );
		};
		list.forEach( ( item ) => wp.blocks.parse( item.content.raw ).forEach( look ) );
		return out;
	} );
	expect( bad ).toEqual( [] );

	// Away again, as if it had never been there.
	await library.getByRole( 'button', { name: 'Back to the library' } ).click();
	await library.getByRole( 'button', { name: 'Remove the site “Architecture studio”' } ).click();
	await library.getByRole( 'button', { name: 'Move to trash' } ).click();
	await expect( library.getByRole( 'button', { name: 'Add the site “Architecture studio”' } ) ).toBeVisible( { timeout: 60000 } );
	expect( [ await settings(), await count() ] ).toEqual( before );
	expect( errors ).toEqual( [] );
} );

test( 'the preview needs a signed-in author and a fresh link', async ( { page, browser } ) => {
	await openEditor( page );
	const [ item ] = await getItems( page );
	const visitor = await browser.newContext();
	expect( ( await visitor.request.get( item.preview ) ).status() ).toBe( 403 );
	await visitor.close();
	expect( ( await page.request.get( item.preview.replace( /_wpnonce=\w+/, '_wpnonce=0' ) ) ).status() ).toBe( 403 );
} );
