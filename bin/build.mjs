// Gera as versões .min.css e .min.js usadas em produção.
// Uso: npm install && npm run build
import { build } from 'esbuild';
import { readdirSync, statSync } from 'node:fs';
import { join } from 'node:path';

const root = new URL('../app/assets/', import.meta.url).pathname;

function sources(dir) {
  return readdirSync(dir).flatMap((name) => {
    const full = join(dir, name);
    if (statSync(full).isDirectory()) return sources(full);
    return /\.(css|js)$/.test(name) && !/\.min\.(css|js)$/.test(name) ? [full] : [];
  });
}

const files = sources(root);

await Promise.all(files.map((file) => build({
  entryPoints: [file],
  outfile: file.replace(/\.(css|js)$/, '.min.$1'),
  minify: true,
  target: ['es2017', 'chrome80', 'firefox78', 'safari13'],
  legalComments: 'none',
  logLevel: 'warning',
})));

console.log(`${files.length} arquivos minificados.`);
