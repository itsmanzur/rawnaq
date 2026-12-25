const { defineConfig } = require( '@playwright/test' );

module.exports = defineConfig( {
	testDir: './tests/e2e',
	timeout: 90000,
	// WordPress Playground answers one request at a time on CI.
	expect: { timeout: 20000 },
	workers: process.env.CI ? 1 : 2,
	retries: 0,
	reporter: 'list',
	use: {
		actionTimeout: 30000,
		baseURL: process.env.WP_URL || 'http://127.0.0.1:9400',
		viewport: { width: 1400, height: 1000 },
	},
} );
