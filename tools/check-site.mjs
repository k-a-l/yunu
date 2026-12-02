#!/usr/bin/env node
/**
 * Pre-deploy checks for the portfolio in htdocs/. No dependencies — plain Node.
 *
 *  • every local file referenced by index.html, css/style.css and js/*.js exists
 *  • share-image URLs in the <meta> tags point at real files
 *  • js/config.js loads; its photographs exist, have sizes, alt text and valid tags
 *  • social links are absolute https URLs and each has an icon in the sprite
 *  • site.webmanifest parses and its icons exist
 *
 * Exits with code 1 (failing the workflow) when anything is wrong.
 */
import { readFile, readdir, access } from 'node:fs/promises';
import { dirname, join, normalize, posix } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', 'htdocs');
const errors = [];
const warnings = [];
let checked = 0;

const read = (p) => readFile(join(root, p), 'utf8');
const exists = async (p) => {
  try {
    await access(join(root, p));
    return true;
  } catch {
    return false;
  }
};
const isLocal = (u) => !!u && !/^(?:[a-z][a-z0-9+.-]*:|\/\/|#)/i.test(u);

/** Resolve `ref` as written inside `from` and confirm the file exists. */
async function checkRef(from, ref, label = ref) {
  if (!isLocal(ref) || !isLocal(decodeURIComponent(ref))) return;
  const bare = decodeURI(ref.split('#')[0].split('?')[0]);
  if (!bare) return;
  const path = bare.startsWith('/') ? bare.slice(1) : normalize(posix.join(posix.dirname(from), bare));
  checked++;
  if (!(await exists(path))) errors.push(`${from}: "${label}" → ${path} does not exist`);
}

/* 1 · index.html */
const html = await read('index.html');
for (const [, ref] of html.matchAll(/\s(?:src|href|poster)="([^"]+)"/g)) await checkRef('index.html', ref);

const canonical = html.match(/<link rel="canonical" href="([^"]+)"/)?.[1];
for (const [, url] of html.matchAll(/<meta (?:property|name)="(?:og:image|twitter:image)" content="([^"]+)"/g)) {
  if (canonical && url.startsWith(canonical)) await checkRef('index.html', url.slice(canonical.length), url);
  else warnings.push(`index.html: share image ${url} is not on ${canonical}`);
}

/* 2 · stylesheet */
const css = (await read('css/style.css')).replace(/url\(\s*(["'])data:.*?\1\s*\)/gs, ''); // ignore inline data: URIs
for (const [, ref] of css.matchAll(/url\(\s*["']?([^"')]+)["']?\s*\)/g)) await checkRef('css/style.css', ref);

/* 3 · module imports */
for (const file of (await readdir(join(root, 'js'))).filter((f) => f.endsWith('.js'))) {
  const src = await read(`js/${file}`);
  for (const [, spec] of src.matchAll(/(?:\bfrom\s*|\bimport\s*\(\s*)['"](\.{1,2}\/[^'"]+)['"]/g)) {
    await checkRef(`js/${file}`, spec);
  }
}

/* 4 · configuration */
// load config.js as an ES module whatever Node's defaults are (data: URLs are always ESM)
const configSource = await read('js/config.js');
const { CONFIG } = await import(`data:text/javascript;base64,${Buffer.from(configSource).toString('base64')}`);
const categories = new Set((CONFIG.categories || []).map((c) => c.id));

for (const [key, img] of Object.entries(CONFIG.images || {})) {
  await checkRef('index.html', img.src, `images.${key}.src`);
  if (!img.alt) warnings.push(`config images.${key}: alt text is empty`);
}

(CONFIG.gallery || []).forEach((g, i) => {
  const at = `config gallery[${i}] (${g.title || g.src})`;
  if (!(g.width > 0 && g.height > 0)) errors.push(`${at}: width and height must be positive numbers`);
  if (!(g.ratio > 0)) errors.push(`${at}: ratio must be a positive number`);
  if (!g.alt) errors.push(`${at}: alt text is required`);
  for (const tag of g.tags || []) if (!categories.has(tag)) errors.push(`${at}: tag "${tag}" is not a category id`);
});
for (const [i, g] of (CONFIG.gallery || []).entries()) await checkRef('index.html', g.src, `gallery[${i}].src`);

for (const s of CONFIG.social || []) {
  let url;
  try {
    url = new URL(s.url);
  } catch {
    errors.push(`config social "${s.id}": "${s.url}" is not a valid URL`);
    continue;
  }
  if (url.protocol !== 'https:') errors.push(`config social "${s.id}": use an https:// link`);
  if (!html.includes(`id="i-${s.id}"`)) errors.push(`config social "${s.id}": no <symbol id="i-${s.id}"> icon in index.html`);
  checked++;
}

/* 5 · web app manifest */
try {
  const manifest = JSON.parse(await read('site.webmanifest'));
  for (const icon of manifest.icons || []) await checkRef('site.webmanifest', icon.src);
} catch (err) {
  errors.push(`site.webmanifest: ${err.message}`);
}

/* report */
warnings.forEach((w) => console.log(`::warning::${w}`));
if (errors.length) {
  errors.forEach((e) => console.log(`::error::${e}`));
  console.log(`\n✗ ${errors.length} problem(s) found (${checked} references checked).`);
  process.exit(1);
}
console.log(
  `✓ ${checked} references checked — ${(CONFIG.gallery || []).length} photographs, ${(CONFIG.social || []).length} social links, all present.`
);
