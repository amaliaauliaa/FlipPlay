// Membuat src/js/config.js dari environment variable API_BASE_URL.
//
// Urutan sumber nilai:
//   1. environment variable proses (mis. yang diisi di dashboard Vercel)
//   2. file .env di root project (untuk development lokal)
//   3. default http://127.0.0.1:8000/api
//
// Jalankan: npm run build:config   (otomatis ikut saat `npm run build`)

import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const DEFAULT_URL = 'http://127.0.0.1:8000/api';

function readDotEnv(path) {
  if (!existsSync(path)) return {};
  const vars = {};
  for (const line of readFileSync(path, 'utf8').split(/\r?\n/)) {
    if (line.trim().startsWith('#')) continue;
    const match = line.match(/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*?)\s*$/);
    if (match) vars[match[1]] = match[2].replace(/^(['"])(.*)\1$/, '$2');
  }
  return vars;
}

const fileVars = readDotEnv(resolve(root, '.env'));
const apiBaseUrl = (process.env.API_BASE_URL || fileVars.API_BASE_URL || DEFAULT_URL).replace(/\/+$/, '');

if (!/^https?:\/\//i.test(apiBaseUrl)) {
  console.error(`[config] API_BASE_URL tidak valid: "${apiBaseUrl}" (harus diawali http:// atau https://)`);
  process.exit(1);
}

const target = resolve(root, 'src/js/config.js');
mkdirSync(dirname(target), { recursive: true });

writeFileSync(
  target,
  `// FILE INI DIBUAT OTOMATIS oleh scripts/generate-config.mjs. Jangan edit manual.
// Ubah nilainya lewat environment variable API_BASE_URL (.env lokal atau dashboard Vercel).
window.APP_CONFIG = {
  API_BASE_URL: ${JSON.stringify(apiBaseUrl)},
};
`
);

console.log(`[config] API_BASE_URL = ${apiBaseUrl}`);