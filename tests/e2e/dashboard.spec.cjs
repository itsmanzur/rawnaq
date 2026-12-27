/**
 * The plugin's own dashboard: tabs, filters, saving and small screens.
 */
const { test, expect } = require( '@playwright/test' );
const { login, collectErrors } = require( './helpers.cjs' );

const TABS = [ 'welcome', 'modules', 'docs', 'dock-stats', 'system' ];
const open = async ( page, tab ) => {
	await page.goto( `/wp-admin/admin.php?page=rawnaq&tab=${ tab }#${ tab }` );
	await expect( page.locator( `#tab-${ tab }` ) ).toBeVisible();
};

test( 'every tab opens and fits phones and desktops', async ( { page } ) => {
	const errors = collectErrors( page );
	await login( page );
	for ( const width of [ 390, 1280 ] ) {
		await page.setViewportSize( { width, height: 800 } );
		for ( const tab of TABS ) {
			await open( page, tab );
			const extra = await page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth );
			expect( extra, `${ tab } at ${ width }px` ).toBeLessThanOrEqual( 0 );
		}
	}
	expect( errors ).toEqual( [] );
} );

test( 'elements can be found, switched off and saved', async ( { page } ) => {
	await login( page );
	await open( page, 'modules' );
	const cards = page.locator( '.module-card:visible' );

	await page.fill( '#rq-mod-search', 'hub diagram' );
	await expect( cards ).toHaveCount( 1 );
	await page.fill( '#rq-mod-search', '' );
	await page.click( '[data-cat="__pro"]' );
	await expect( cards.first() ).toHaveAttribute( 'data-pro', '1' );
	await page.click( '[data-cat=""]' );

	const hub = page.locator( 'input[name="modules[hub-diagram]"]' );
	for ( const on of [ false, true ] ) {
		await hub.setChecked( on, { force: true } );
		await page.click( '#btn-save-settings' );
		await expect( page.locator( '.rq-toast.is-success' ) ).toBeVisible();
		await open( page, 'welcome' );
		await expect( page.locator( '.rq-el-chip', { hasText: 'Hub Diagram' } ).locator( '.rq-el-state' ) ).toHaveText( on ? 'On' : 'Off' );
		await open( page, 'modules' );
		expect( await hub.isChecked() ).toBe( on );
	}
} );
