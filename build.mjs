// Local build (Node 18+): LESS → minified CSS, ES modules → one minified JS bundle, SVG icons → sprite.
import { readFile, writeFile, readdir, mkdir } from 'node:fs/promises';
import less from 'less';
import * as esbuild from 'esbuild';

const watch = process.argv.includes('--watch');

async function css() {
  await mkdir('assets/css', { recursive: true });
  const bundles = { 'site.less': 'site.min.css', 'app.less': 'app.min.css', 'admin-bundle.less': 'admin.min.css' };
  await Promise.all(Object.entries(bundles).map(async ([entry, file]) => {
    const src = await readFile(`src/less/${entry}`, 'utf8');
    const out = await less.render(src, { filename: `src/less/${entry}` });
    const min = await esbuild.transform(out.css, { loader: 'css', minify: true, target: ['chrome100', 'safari15', 'firefox100'] });
    await writeFile(`assets/css/${file}`, min.code);
  }));
}

async function js() {
  await esbuild.build({
    entryPoints: ['src/js/app.js'],
    bundle: true,
    minify: true,
    format: 'iife',
    target: ['chrome100', 'safari15', 'firefox100'],
    outfile: 'assets/js/app.min.js',
  });
  // Visit statistics: a classic script of its own, it relies on document.currentScript.
  await esbuild.build({
    entryPoints: ['src/js/navstevy.js'],
    bundle: false,
    minify: true,
    target: ['chrome100', 'safari15', 'firefox100'],
    outfile: 'assets/js/navstevy.min.js',
  });
}

async function sprite() {
  const files = (await readdir('src/icons')).filter((f) => f.endsWith('.svg')).sort();
  const symbols = await Promise.all(files.map(async (f) => {
    const svg = await readFile(`src/icons/${f}`, 'utf8');
    const viewBox = svg.match(/viewBox="([^"]+)"/)[1];
    const inner = svg.replace(/^[\s\S]*?<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '');
    return `<symbol id="i-${f.replace('.svg', '')}" viewBox="${viewBox}">${inner}</symbol>`;
  }));
  await mkdir('assets/icons', { recursive: true });
  await writeFile('assets/icons/sprite.svg', `<svg xmlns="http://www.w3.org/2000/svg">${symbols.join('')}</svg>\n`);
}

async function all() {
  await Promise.all([css(), js(), sprite()]);
  console.log(`[build] ${new Date().toLocaleTimeString()} ok`);
}

await all();
if (watch) {
  const { watch: fsWatch } = await import('node:fs');
  for (const dir of ['src', 'components']) {
    fsWatch(dir, { recursive: true }, () => all().catch((e) => console.error(e.message)));
  }
}
