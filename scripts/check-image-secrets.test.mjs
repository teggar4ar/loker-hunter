import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';
const script = fileURLToPath(
    new URL('./check-image-secrets.sh', import.meta.url),
);
function runCheck(files) {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), 'lh-image-secrets-'));
    try {
        const fsRoot = path.join(root, 'fs');
        const bin = path.join(root, 'bin');
        fs.mkdirSync(fsRoot);
        fs.mkdirSync(bin);
        for (const file of files) {
            const full = path.join(fsRoot, file);
            fs.mkdirSync(path.dirname(full), { recursive: true });
            fs.writeFileSync(full, '');
        }
        const docker = path.join(bin, 'docker');
        fs.writeFileSync(
            docker,
            [
                '#!/usr/bin/env bash',
                'case "$1" in',
                '  create) echo fake-cid ;;',
                '  rm) exit 0 ;;',
                '  export) tar -cf - -C "$FAKE_ROOT" . ;;',
                'esac',
                '',
            ].join('\n'),
            { mode: 0o755 },
        );
        return spawnSync('bash', [script, 'fake:test'], {
            encoding: 'utf8',
            env: {
                ...process.env,
                FAKE_ROOT: fsRoot,
                PATH: `${bin}:${process.env.PATH}`,
            },
        });
    } finally {
        fs.rmSync(root, { recursive: true, force: true });
    }
}
test('flags .env files in the image', () => {
    const result = runCheck(['app/.env', 'app/index.php']);
    assert.equal(result.status, 1);
    assert.match(result.stderr, /\.env/);
});
test('does not flag CA certificates ending in .pem', () => {
    const result = runCheck([
        'etc/ssl/certs/ca-certificates.crt',
        'etc/ca.pem',
    ]);
    assert.equal(result.status, 0);
});
