// Rebuild the .min assets.
//   npm install            (once; installs terser)
//   npm run build          (CSS and JS)
//   npm run build:js       (JS only)
const fs = require('fs');
const path = require('path');
const { minify } = require('terser'); // fail loudly: a weaker fallback would ship bloated files

function minifyCSS(css, label) {
    // calc()/clamp()/min()/max() require whitespace around +/- operators per spec
    // (e.g. "calc(a + b)"); protect these blocks before stripping whitespace
    // around combinators, or the collapsed "calc(a+b)" becomes invalid CSS.
    const mathBlocks = [];
    const withoutComments = css.replace(/\/\*[\s\S]*?\*\//g, '');
    // A negative lookbehind-style prefix capture keeps this from matching the
    // "max(" tail inside an unrelated function name like "minmax(".
    const protectedCss = withoutComments.replace(
        /(^|[^\w-])(calc|clamp|min|max)\(((?:[^()]|\([^()]*\))*)\)/g,
        function (match, prefix, fnName, inner) {
            const normalized = (fnName + '(' + inner + ')').replace(/\s+/g, ' ').trim();
            // "+" is always a binary operator inside calc()/clamp()/min()/max() (never
            // a unary prefix like "-" can be), so a bare "a+b" here is already broken
            // in the SOURCE file, independent of minification.
            if (/[^\s]\+[^\s]/.test(normalized)) {
                console.warn(`Warning: possibly invalid calc()-style math (missing space around "+") in ${label || 'CSS'}: ${normalized}`);
            }
            mathBlocks.push(normalized);
            return prefix + '@@MATHBLOCK' + (mathBlocks.length - 1) + '@@';
        }
    );

    const minified = protectedCss
        .replace(/\s+/g, ' ')
        .replace(/\s*([{}:;,>+~])\s*/g, '$1')
        .replace(/;}/g, '}')
        .trim();

    return minified.replace(/@@MATHBLOCK(\d+)@@/g, function (_, i) {
        return mathBlocks[Number(i)];
    });
}

const modules = [
    'smart-form',
    'bento-grid',
    'floating-dock',
    'scroll-story',
    'tilt-card',
    'scroll-timeline',
    'flow-chart',
    'hub-diagram',
    'case-study-grid',
    'scroll-progress-toc',
    'material-calc'
];

const cssDir = path.join(__dirname, '..', 'assets', 'css');
const jsDir = path.join(__dirname, '..', 'assets', 'js');

// Third-party library: keep the upstream minified build as shipped.
const VENDOR_JS = ['qrcode.js'];

function buildCSS() {
    // 'admin' is the wp-admin dashboard stylesheet, not a module.
    modules.concat('admin').forEach(mod => {
        const cssPath = path.join(cssDir, `${mod}.css`);
        if (!fs.existsSync(cssPath)) {
            return;
        }
        const raw = fs.readFileSync(cssPath, 'utf8');
        fs.writeFileSync(path.join(cssDir, `${mod}.min.css`), minifyCSS(raw, `${mod}.css`), 'utf8');
        console.log(`Minified CSS: ${mod}.min.css`);
    });
}

// Every source file is picked up, so a new script cannot be forgotten.
async function buildJS() {
    const sources = fs.readdirSync(jsDir).filter(
        file => file.endsWith('.js') && !file.endsWith('.min.js') && !VENDOR_JS.includes(file)
    );
    for (const file of sources) {
        const raw = fs.readFileSync(path.join(jsDir, file), 'utf8');
        const out = await minify({ [file]: raw }, { compress: {}, mangle: true, format: { comments: false } });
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
