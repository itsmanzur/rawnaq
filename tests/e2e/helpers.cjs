/**
 * What the tests share.
 */

// Log in once and share the session between the tests of a file.
let session;

async function login( page ) {
	if ( session ) {
		await page.context().addCookies( session );
		return;
	}
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', 'admin' );
	await page.fill( '#user_pass', process.env.WP_PASSWORD || 'password' );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/, { waitUntil: 'commit' } );
	session = await page.context().cookies();
}

async function openEditor( page, path = 'post-new.php?post_type=page' ) {
	await login( page );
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

/** Call the test routes of mu-plugin.php, from an open editor. */
const callTest = ( page, route, data = {} ) =>
	page.evaluate( ( [ path, body ] ) => wp.apiFetch( { path, method: 'POST', data: body } ), [ `/rawnaq-test/v1/${ route }`, data ] );

module.exports = { login, openEditor, collectErrors, callTest };
