// Minifies the CSS/JS that every page loads. Run:  npm install && npm run build:assets
// Each output file starts with /*sk-src:<sha1 of the source>*/ so asset_min() (app/Helpers/view.php)
// serves it only while it still matches the source - a forgotten rebuild can never ship stale code.
import { readFileSync, writeFileSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { minify } from 'terser';
import CleanCSS from 'clean-css';

const FILES = [
  'public/assets/css/style.css',
  'public/assets/js/app.js',
  'public/assets/js/smart-search.js',
];

for (const file of FILES) {
  const source = readFileSync(file);
  const sha1 = createHash('sha1').update(source).digest('hex');
  const out = file.replace(/\.(css|js)$/, '.min.$1');
  let code;

  if (file.endsWith('.css')) {
    const result = new CleanCSS({ level: 1, returnPromise: false }).minify(source.toString());
    if (result.errors.length) throw new Error(file + ': ' + result.errors.join('; '));
    code = result.styles;
  } else {
    const result = await minify(source.toString(), { compress: true, mangle: true, format: { comments: false } });
    code = result.code;
  }

  writeFileSync(out, `/*sk-src:${sha1}*/\n${code}\n`);
  const before = source.length, after = Buffer.byteLength(code);
  console.log(`${file}  ${before} -> ${after} bytes (${Math.round((1 - after / before) * 100)}% smaller)`);
}
