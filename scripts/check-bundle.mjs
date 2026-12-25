import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';

const BUILD_DIR = 'public/build';
const MANIFEST_PATH = path.join(BUILD_DIR, 'manifest.json');
const BUDGET_BYTES = 300 * 1024;
const APP_ENTRY = 'resources/js/app.tsx';
// shortcut: list page not built yet; pass its manifest entry once added (app shell always counted)
const ENTRY = process.argv[2] || APP_ENTRY;

if (!fs.existsSync(MANIFEST_PATH)) {
    console.error(`Missing ${MANIFEST_PATH}; run pnpm build first.`);
    process.exit(1);
}

const manifest = JSON.parse(fs.readFileSync(MANIFEST_PATH, 'utf8'));
const seenKeys = new Set();
const files = new Set();

function collect(key) {
    if (seenKeys.has(key)) {
        return;
    }

    seenKeys.add(key);

    const item = manifest[key];

    if (!item) {
        console.error(`Missing manifest entry: ${key}`);
        process.exit(1);
    }

    if (item.file?.endsWith('.js')) {
        files.add(item.file);
    }

    for (const imported of item.imports ?? []) {
        collect(imported);
    }
}

collect(APP_ENTRY);
collect(ENTRY);

let total = 0;

for (const file of files) {
    const fullPath = path.join(BUILD_DIR, file);

    if (!fs.existsSync(fullPath)) {
        console.error(`Missing built file: ${fullPath}`);
        process.exit(1);
    }

    total += zlib.gzipSync(fs.readFileSync(fullPath)).length;
}

const kb = (total / 1024).toFixed(1);
const budgetKb = (BUDGET_BYTES / 1024).toFixed(0);

console.log(`${ENTRY}: ${kb} KB gzip (budget ${budgetKb} KB)`);

if (total > BUDGET_BYTES) {
    const over = ((total - BUDGET_BYTES) / 1024).toFixed(1);
    console.error(`Bundle exceeds budget by ${over} KB gzip.`);
    process.exit(1);
}
