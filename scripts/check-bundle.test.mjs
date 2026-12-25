import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const script = fileURLToPath(new URL('./check-bundle.mjs', import.meta.url));

function runBundle(content) {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), 'lh-bundle-'));

    try {
        const buildDir = path.join(root, 'public/build');
        fs.mkdirSync(path.join(buildDir, 'assets'), { recursive: true });
        fs.writeFileSync(
            path.join(buildDir, 'manifest.json'),
            JSON.stringify({
                'resources/js/app.tsx': { file: 'assets/app.js' },
            }),
        );
        fs.writeFileSync(path.join(buildDir, 'assets/app.js'), content);

        return spawnSync(process.execPath, [script], {
            cwd: root,
            encoding: 'utf8',
        });
    } finally {
        fs.rmSync(root, { recursive: true, force: true });
    }
}

test('bundle check passes under the gzip budget', () => {
    const result = runBundle('console.log("ok");');

    assert.equal(result.status, 0);
    assert.match(result.stdout, /budget 300 KB/);
});

test('bundle check fails over the gzip budget', () => {
    const result = runBundle(randomBytes(320 * 1024));

    assert.equal(result.status, 1);
    assert.match(result.stderr, /exceeds budget/);
});
