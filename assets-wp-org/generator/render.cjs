/**
 * Renders the stills that build.py turns into the animated banner and icon.
 *
 *   node render.cjs WORKDIR
 *   python3 build.py WORKDIR OUTDIR     (needs Pillow and NumPy)
 *
 * Then copy only the .gif files to ../banners and ../icons. WordPress.org
 * prefers svg, png and jpg over gif, so a still next to them hides the animation.
 */
const fs = require( 'fs' );
const path = require( 'path' );
const { pathToFileURL } = require( 'url' );
const { chromium } = require( 'playwright' );

const out = process.argv[ 2 ];
if ( ! out ) {
	console.error( 'Usage: node render.cjs WORKDIR' );
	process.exit( 1 );
}
const page = ( name ) => pathToFileURL( path.join( __dirname, name ) ).href;

( async () => {
	fs.mkdirSync( path.join( out, 'ic' ), { recursive: true } );
	const browser = await chromium.launch();

	const banner = await browser.newPage( { viewport: { width: 1544, height: 500 } } );
	for ( const state of [ 'drawn', 'built' ] ) {
		await banner.goto( page( 'banner.html' ) + '?s=' + state );
		await banner.evaluate( () => document.fonts.ready );
		await banner.screenshot( { path: path.join( out, state + '.png' ) } );
	}

	// 6 seconds at 20 frames a second.
	const icon = await browser.newPage( { viewport: { width: 512, height: 512 } } );
	await icon.goto( page( 'icon.html' ) );
	for ( let i = 0; i < 120; i++ ) {
		await icon.evaluate( ( t ) => window.draw( t ), i / 20 );
		await icon.screenshot( { path: path.join( out, 'ic', String( i ).padStart( 3, '0' ) + '.png' ) } );
	}
	await browser.close();
} )();
