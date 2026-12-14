// Rebuild the .min assets.
//   npm install            (once; installs clean-css and terser)
//   npm run build          (CSS and JS)
//   npm run build:js       (JS only)
const fs = require('fs');
const path = require('path');
// Fail loudly: a weaker fallback would ship bloated or broken files.
const CleanCSS = require('clean-css');
const { minify } = require('terser');

function minifyCSS(css, label) {
    // Comments and whitespace only. clean-css's value rewriting is off because it
    // changes meaning (e.g. a .01ms reduced-motion duration becomes 0s, which
    // stops transitionend firing). rebase: false keeps url() paths as written.
    const out = new CleanCSS({
        rebase: false,
        // "0px" must stay: a bare 0 is invalid inside calc() and env() fallbacks.
        compatibility: { properties: { zeroUnits: false } },
        level: {
            1: {
                all: false,
                removeEmpty: true,
                removeWhitespace: true,
                selectorsSortingMethod: 'none',
                specialComments: 0,
                tidyAtRules: true,
                tidyBlockScopes: true,
                tidySelectors: true
            }
        }
    }).minify(css);
    const problems = out.errors.concat(out.warnings);
    if (problems.length) {
        throw new Error(`${label}: ${problems.join('; ')}`);
    }
    return out.styles;
}

const cssDir = path.join(__dirname, '..', 'assets', 'css');
const jsDir = path.join(__dirname, '..', 'assets', 'js');

// Third-party library: keep the upstream minified build as shipped.
const VENDOR_JS = ['qrcode.js'];

// Every source file is picked up, so a new stylesheet cannot be forgotten.
function buildCSS() {
    const sources = fs.readdirSync(cssDir).filter(file => file.endsWith('.css') && !file.endsWith('.min.css'));
    for (const file of sources) {
        const raw = fs.readFileSync(path.join(cssDir, file), 'utf8');
        const out = minifyCSS(raw, file);
        const minName = file.replace(/\.css$/, '.min.css');
        fs.writeFileSync(path.join(cssDir, minName), out, 'utf8');
        console.log(`Minified CSS: ${minName} (${raw.length} -> ${out.length})`);
    }
}

// Same for scripts.
async function buildJS() {
    const sources = fs.readdirSync(jsDir).filter(
        file => file.endsWith('.js') && !file.endsWith('.min.js') && !VENDOR_JS.includes(file)
    );
    for (const file of sources) {
        const raw = fs.readFileSync(path.join(jsDir, file), 'utf8');
        const out = await minify({ [file]: raw }, { compress: {}, mangle: true, format: { comments: false, wrap_func_args: true } });
        const minName = file.replace(/\.js$/, '.min.js');
        fs.writeFileSync(path.join(jsDir, minName), out.code, 'utf8');
        console.log(`Minified JS: ${minName} (${raw.length} -> ${out.code.length})`);
    }
}

(async () => {
    if (!process.argv.includes('--js-only')) {
        buildCSS();
    }
    await buildJS();
    console.log('All assets minified successfully!');
})().catch(error => {
    console.error(error.message || error);
    process.exit(1);
});
