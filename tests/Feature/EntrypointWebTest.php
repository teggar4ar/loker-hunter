<?php

use Symfony\Component\Process\Process;

/**
 * @param  list<string>  $arguments
 * @return array{int|null, list<string>}
 */
function runEntrypointWebScript(array $arguments, int $issueExit = 0, int $fpmExit = 0): array
{
    $directory = sys_get_temp_dir().'/entrypoint-web-'.bin2hex(random_bytes(6));
    mkdir($directory);
    $log = $directory.'/calls.log';

    file_put_contents(
        $directory.'/php',
        "#!/bin/sh\nprintf 'php %s\\n' \"\$*\" >> \"\$STUB_LOG\"\nexit \"\${STUB_ISSUE_EXIT:-0}\"\n",
    );
    file_put_contents(
        $directory.'/php-fpm',
        "#!/bin/sh\nprintf 'php-fpm %s\\n' \"\$*\" >> \"\$STUB_LOG\"\nexit \"\${STUB_FPM_EXIT:-0}\"\n",
    );
    chmod($directory.'/php', 0755);
    chmod($directory.'/php-fpm', 0755);

    try {
        $process = new Process(
            ['/bin/sh', base_path('docker/entrypoint-web.sh'), ...$arguments],
            base_path(),
            [
                'PATH' => $directory.':/usr/bin:/bin',
                'STUB_LOG' => $log,
                'STUB_ISSUE_EXIT' => (string) $issueExit,
                'STUB_FPM_EXIT' => (string) $fpmExit,
            ],
        );
        $process->run();

        $calls = is_file($log)
            ? array_values(array_filter(
                array_map('rtrim', explode("\n", (string) file_get_contents($log))),
                fn (string $line): bool => $line !== '',
            ))
            : [];

        return [$process->getExitCode(), $calls];
    } finally {
        foreach (glob($directory.'/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($directory);
    }
}

test('web entrypoint issues setup code before php-fpm and keeps exit code', function () {
    [$exitCode, $calls] = runEntrypointWebScript(['php-fpm'], fpmExit: 7);

    expect($exitCode)->toBe(7);
    expect($calls)->toBe([
        'php artisan setup-code:issue',
        'php-fpm',
    ]);
});

test('web entrypoint treats a leading option as php-fpm', function () {
    [$exitCode, $calls] = runEntrypointWebScript(['-F']);

    expect($exitCode)->toBe(0);
    expect($calls)->toBe([
        'php artisan setup-code:issue',
        'php-fpm -F',
    ]);
});

test('web entrypoint still starts php-fpm when issuing code exits non-zero', function () {
    [$exitCode, $calls] = runEntrypointWebScript(['php-fpm'], issueExit: 1);

    expect($exitCode)->toBe(0);
    expect($calls)->toBe([
        'php artisan setup-code:issue',
        'php-fpm',
    ]);
});

test('non php-fpm commands never issue setup code', function (array $arguments, string $expectedCall) {
    [$exitCode, $calls] = runEntrypointWebScript($arguments);

    expect($exitCode)->toBe(0);
    expect($calls)->toBe([$expectedCall]);
})->with([
    'worker' => [['php', 'artisan', 'queue:work', '--sleep=3', '--tries=1'], 'php artisan queue:work --sleep=3 --tries=1'],
    'collector' => [['php', 'artisan', 'queue:work', '--queue=collector', '--sleep=3', '--tries=1'], 'php artisan queue:work --queue=collector --sleep=3 --tries=1'],
    'migrate' => [['php', 'artisan', 'migrate', '--force'], 'php artisan migrate --force'],
]);
