/**
 * The Before/After slider, the look of the site, project pages and the spam check.
 */
const { test, expect } = require( '@playwright/test' );
const { openEditor, collectErrors, callTest } = require( './helpers.cjs' );

/** Publish a post with some blocks and return its address. */
const publish = ( page, content ) =>
	page.evaluate( ( text ) => wp.apiFetch( { path: '/wp/v2/posts', method: 'POST', data: { title: 'Block test', status: 'publish', content: text } } ).then( ( post ) => post.link ), content );

test( 'the Before/After slider works in the editor and on the site', async ( { page } ) => {
	const errors = collectErrors( page );
	await openEditor( page );
	await page.evaluate( () => wp.data.dispatch( 'core/block-editor' ).insertBlock( wp.blocks.createBlock( 'rawnaq/before-after' ) ) );
	const frame = page.locator( 'iframe[name="editor-canvas"]' );
	const canvas = ( await frame.count() ) ? page.frameLocator( 'iframe[name="editor-canvas"]' ) : page;
	// A picker for each picture, then the slider itself.
	await expect( canvas.getByRole( 'button', { name: 'Media Library' } ) ).toHaveCount( 2 );
	await page.evaluate( () => {
		const [ block ] = wp.data.select( 'core/block-editor' ).getBlocks();
		const url = '/wp-content/plugins/rawnaq/assets/img/library/';
		wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( block.clientId, { beforeUrl: url + 'sketch.webp', afterUrl: url + 'pavilion.webp' } );
	} );
	const stage = canvas.locator( '.rawnaq-ba-stage' );
	await expect( stage.locator( 'img' ) ).toHaveCount( 2 );
	// Dragging on the canvas sets where the handle starts.
	const area = await stage.boundingBox();
	await page.mouse.move( area.x + area.width * 0.5, area.y + area.height / 2 );
	await page.mouse.down();
	await page.mouse.move( area.x + area.width * 0.3, area.y + area.height / 2, { steps: 5 } );
	await page.mouse.up();
	const start = () => page.evaluate( () => wp.data.select( 'core/block-editor' ).getBlocks()[ 0 ].attributes.position );
	await expect.poll( start ).toBeLessThan( 35 );
	expect( await page.evaluate( () => wp.data.select( 'core/block-editor' ).getBlocks().every( ( block ) => block.isValid ) ) ).toBe( true );

	const link = await publish( page, '<!-- wp:rawnaq/before-after {"beforeUrl":"/a.webp","afterUrl":"/b.webp","beforeLabel":"Old \\u003cb\\u003ehouse","position":40} /--><!-- wp:rawnaq/before-after {"beforeUrl":"/a.webp","afterUrl":"/b.webp","orientation":"vertical"} /-->' );
	await page.goto( link );
	const slider = page.locator( '.rawnaq-ba' ).first();
	const handle = slider.getByRole( 'slider' );
	await expect( handle ).toHaveAttribute( 'aria-valuenow', '40' );
	expect( await slider.locator( '.rawnaq-ba-label b' ).count() ).toBe( 0 );
	await handle.focus();
	await page.keyboard.press( 'ArrowRight' );
	expect( Number( await handle.getAttribute( 'aria-valuenow' ) ) ).toBeGreaterThan( 40 );

	const box = await slider.locator( '.rawnaq-ba-stage' ).boundingBox();
	await page.mouse.move( box.x + box.width * 0.5, box.y + box.height / 2 );
	await page.mouse.down();
	await page.mouse.move( box.x + box.width * 0.25, box.y + box.height / 2, { steps: 5 } );
	await page.mouse.up();
	await expect( handle ).toHaveAttribute( 'aria-valuenow', '25' );

	const upright = page.locator( '.rawnaq-ba.is-vertical' ).getByRole( 'slider' );
	await upright.focus();
	await page.keyboard.press( 'End' );
	await expect( upright ).toHaveAttribute( 'aria-valuenow', '100' );
	expect( errors ).toEqual( [] );
} );

test( 'new blocks take the look of the site, old pages keep theirs', async ( { page } ) => {
	await openEditor( page );
	const link = await publish( page, '<!-- wp:rawnaq/material-calc /--><!-- wp:rawnaq/material-calc {"className":"is-style-default"} /-->' );
	await callTest( page, 'settings', { look: 'quiet' } );
	await page.goto( link );
	const blocks = page.locator( '.wp-block-rawnaq-material-calc' );
	await expect( blocks ).toHaveCount( 2 );
	await expect( blocks.first() ).toHaveClass( /is-style-quiet/ );

	await openEditor( page );
	await callTest( page, 'settings', { look: 'classic' } );
	await page.goto( link );
	await expect( blocks.first() ).not.toHaveClass( /is-style-quiet/ );

	await openEditor( page );
	await callTest( page, 'settings', { look: 'quiet' } );
} );

test( 'a project page shows its facts, gallery and next project', async ( { page } ) => {
	const errors = collectErrors( page );
	await openEditor( page );
	const [ first ] = await callTest( page, 'projects' );
	await callTest( page, 'settings', { project_page: '1' } );
	const response = await page.goto( first );
	expect( response.status() ).toBe( 200 );
	await expect( page.locator( '.rawnaq-project-facts dd' ) ).toContainText( [ '1,200 m²', '2024' ] );
	await expect( page.getByText( 'Secret budget' ) ).toHaveCount( 0 );
	await expect( page.locator( '.rawnaq-project-gallery img' ) ).toHaveCount( 1 );
	await expect( page.locator( '.rawnaq-project-next' ) ).toContainText( 'Test House' );
	for ( const width of [ 375, 768, 1280 ] ) {
		await page.setViewportSize( { width, height: 900 } );
		expect( await page.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth ), `at ${ width }px` ).toBeLessThanOrEqual( 0 );
	}

	// A site that had the plugin before keeps its pages.
	await openEditor( page );
	await callTest( page, 'settings', { project_page: '0' } );
	await page.goto( first );
	await expect( page.locator( '.rawnaq-project-facts' ) ).toHaveCount( 0 );
	expect( errors ).toEqual( [] );
} );

test( 'the form asks Cloudflare Turnstile before it sends', async ( { page } ) => {
	let token = 'bad';
	await page.route( 'https://challenges.cloudflare.com/**', ( route ) =>
		route.fulfill( {
			contentType: 'text/javascript',
			body: `window.turnstile = { render: ( box, options ) => { window.sentKey = options.sitekey; setTimeout( () => options.callback( '${ token }' ), 0 ); return 'w'; }, remove() {}, reset() {}, execute() {}, ready: ( go ) => go() };`,
		} )
	);
	await openEditor( page );
	await callTest( page, 'settings', { spam_check: 'turnstile', turnstile_site_key: 'test-site', turnstile_secret_key: 'test-secret' } );
	const link = await publish( page, '<!-- wp:rawnaq/smart-form {"recaptchaEnabled":true,"deliveryWhatsapp":false,"emailTo":"owner@example.com"} /-->' );

	const send = async () => {
		await page.goto( link );
		const form = page.locator( '.rawnaq-smart-form form, form.rawnaq-smart-form, form.rawnaq-sf-form' ).first();
		await form.getByLabel( 'Name' ).fill( 'Test Person' );
		await form.getByLabel( 'Email' ).fill( 'person@example.com' );
		await form.getByLabel( 'Message' ).fill( 'Hello ' + token );
		// The form turns away anything sent faster than a person can type.
		await page.waitForTimeout( 3500 );
		const [ response ] = await Promise.all( [
			page.waitForResponse( ( r ) => r.url().includes( 'admin-ajax.php' ) && ( r.request().postData() || '' ).includes( 'rawnaq_recaptcha' ) ),
			form.locator( '[type="submit"]' ).click(),
		] );
		return response.json();
	};
	const refused = await send();
	expect( refused.success ).toBe( false );
	expect( refused.data.message ).toContain( 'Spam check failed' );
	expect( await page.evaluate( () => window.sentKey ) ).toBe( 'test-site' );

	token = 'good';
	expect( ( await send() ).success ).toBe( true );
} );

test( 'a click on a priced choice shows the estimate, and the project window keeps the accent', async ( { page } ) => {
	await openEditor( page );
	const link = await page.evaluate( async () => {
		const { createBlock, serialize } = wp.blocks;
		const form = createBlock( 'rawnaq/smart-form', {
			estimator: true,
			fieldsJson: JSON.stringify( [ { id: 'type', type: 'cards', label: 'Type', options: 'House ($100)\nFlat ($40)', step: 1, width: '100' } ] ),
		} );
		const grid = createBlock( 'rawnaq/case-study-grid', { accent: '#7b5f4c', projectsJson: JSON.stringify( [ { title: 'Ridge House', sector: 'Homes', detail: 'Story' } ] ) } );
		const post = await wp.apiFetch( { path: '/wp/v2/pages', method: 'POST', data: { title: 'Estimate', status: 'publish', content: serialize( [ form, grid ] ) } } );
		return post.link;
	} );
	await page.goto( link );
	await page.locator( '.rawnaq-smart-form-el.sf-bound' ).waitFor();
	await page.getByText( 'House ($100)' ).click();
	await expect( page.locator( '.rawnaq-sf-estimator-total' ) ).toHaveText( '$100' );

	await page.locator( '.rawnaq-cs-card' ).first().click();
	const modal = page.locator( 'body > .rawnaq-cs-modal' );
	await expect( modal ).toBeVisible();
	expect( await modal.evaluate( ( node ) => getComputedStyle( node ).getPropertyValue( '--cs-accent' ).trim() ) ).toBe( '#7b5f4c' );
} );

test( 'the dashboard saves the look, project pages and spam check', async ( { page } ) => {
	await openEditor( page );
	await page.goto( '/wp-admin/admin.php?page=rawnaq' );
	const saved = await page.evaluate( async () => {
		const form = document.querySelector( '[name="look"]' ).form;
		form.querySelector( '[name="look"]' ).value = 'classic';
		form.querySelector( '[name="project_page"]' ).value = '1';
		form.querySelector( '[name="spam_check"]' ).value = 'turnstile';
		form.querySelector( '[name="turnstile_site_key"]' ).value = 'my-key';
		form.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		return !! form;
	} );
	expect( saved ).toBe( true );
	await Promise.all( [
		page.waitForResponse( ( r ) => ( r.request().postData() || '' ).includes( 'rawnaq_save_modules' ) ),
		page.evaluate( () => document.querySelector( '[name="look"]' ).form.requestSubmit() ),
	] );
	await page.reload();
	await expect( page.locator( '[name="look"]' ) ).toHaveValue( 'classic' );
	await expect( page.locator( '[name="project_page"]' ) ).toHaveValue( '1' );
	await expect( page.locator( '[name="turnstile_site_key"]' ) ).toHaveValue( 'my-key' );
	// Every module, the new one too, is on in a new site.
	await expect( page.locator( '[name="modules[before-after]"]' ).first() ).toBeChecked();

	await openEditor( page );
	await callTest( page, 'settings', { look: 'quiet' } );
} );
