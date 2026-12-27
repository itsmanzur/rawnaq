// Checks versions, readme and package contents before a release.
//   node bin/release-check.mjs PLUGIN_DIR             the repository
//   node bin/release-check.mjs UNPACKED_ZIP --built   the folder inside the zip
import fs from 'node:fs';
import path from 'node:path';
const [dir, ...flags] = process.argv.slice(2);
const built = flags.includes('--built');
const fails = [], warns = [];
const read = (f) => fs.readFileSync(path.join(dir, f), 'utf8').replace(/\r\n/g, '\n');
const main = fs.readdirSync(dir).filter((f) => f.endsWith('.php'))
  .find((f) => /^[ \t\/*#@]*Plugin Name:/mi.test(read(f).slice(0, 8192)));
if (!main) { console.error('FAIL no main plugin file in ' + dir); process.exit(1); }
const php = read(main);
const head = (k) => (php.slice(0, 8192).match(new RegExp('^[ \\t/*#@]*' + k + ':[ \\t]*(.+)$', 'mi')) || [])[1]?.trim();
const version = head('Version');
if (!/^\d+(\.\d+)+$/.test(version || '')) fails.push(`Version header is "${version}"`);
for (const m of php.matchAll(/define\(\s*['"](\w*VERSION)['"]\s*,\s*['"]([^'"]+)['"]/g)) {
  if (/(^|_)(DB|MIN|MAX|SCHEMA|API|PHP|WP|REQUIRED)_/.test(m[1])) continue;
  if (m[2] !== version) fails.push(`${m[1]} is ${m[2]}, header is ${version}`);
}
if (!fs.existsSync(path.join(dir, 'readme.txt'))) fails.push('readme.txt is missing');
else {
  const r = read('readme.txt');
  const field = (k) => (r.match(new RegExp('^' + k + ':[ \\t]*(.+)$', 'mi')) || [])[1]?.trim();
  if (field('Stable tag') !== version) fails.push(`Stable tag is ${field('Stable tag')}, header is ${version}`);
  const log = r.split(/^==\s*Changelog\s*==\s*$/mi)[1] || '';
  const esc = (version || '').replace(/\./g, '\\.');
  if (!new RegExp('^(=|#+)\\s*\\[?v?' + esc + '(?![\\d.])', 'm').test(log)) fails.push(`readme.txt has no changelog entry for ${version}`);
  if (!/^\d+\.\d+$/.test(field('Tested up to') || '')) warns.push(`Tested up to is "${field('Tested up to')}", use major.minor`);
  for (const k of ['Requires at least', 'Requires PHP'])
    if (head(k) && field(k) && head(k) !== field(k)) fails.push(`${k}: header ${head(k)}, readme ${field(k)}`);
  if (!field('License')) fails.push('readme.txt has no License');
  const tags = (field('Tags') || '').split(',').filter((t) => t.trim());
  if (tags.length > 5) warns.push(`${tags.length} tags, WordPress.org uses 5`);
  const short = r.split(/^==[^=]/m)[0].split('\n').slice(1).filter((l) => l.trim() && !/^[\w ]+:\s/.test(l)).pop() || '';
  if (short.length > 150) warns.push(`short description has ${short.length} characters, limit is 150`);
}
if (built) {
  const bad = /(^|\/)(\.[^/]+|node_modules|tests?|Thumbs\.db|composer\.phar|wp-cli\.phar|package-lock\.json)(\/|$)|\.(zip|sql|log|bak|pem|key|psd|ps1|sh)$/i;
  const walk = (d) => {
    for (const e of fs.readdirSync(path.join(dir, d), { withFileTypes: true })) {
      const rel = d ? `${d}/${e.name}` : e.name;
      if (e.isSymbolicLink()) fails.push(`symlink in package: ${rel}`);
      else if (bad.test(rel)) (/(^|\/)vendor\//.test(rel) ? warns : fails).push(`should not ship: ${rel}`);
      else if (e.isDirectory()) walk(rel);
    }
  };
  walk('');
}
warns.forEach((w) => console.log('WARN ' + w));
fails.forEach((f) => console.log('FAIL ' + f));
console.log(`${main} ${version}: ${fails.length} failed, ${warns.length} warnings`);
process.exit(fails.length ? 1 : 0);
