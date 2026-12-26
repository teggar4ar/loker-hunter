<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::post('/_test/state', fn () => 'ok')->middleware('web');
    Route::match(['get', 'head'], '/_test/read', fn () => 'ok')->middleware('web');
});

test('rejects state changing requests without a csrf token with 419', function () {
    $this->withoutHeader('X-CSRF-TOKEN')
        ->post('/_test/state')
        ->assertStatus(419);
});

test('rejects state changing requests without a session or token with 419', function () {
    $this->flushSession();

    $this->withoutHeader('X-CSRF-TOKEN')
        ->withoutHeader('Origin')
        ->withoutHeader('Referer')
        ->withoutHeader('referer')
        ->post('/_test/state')
        ->assertStatus(419);
});

test('rejects state changing requests with a wrong csrf token with 419', function () {
    $this->withHeader('X-CSRF-TOKEN', 'wrong-token')
        ->post('/_test/state')
        ->assertStatus(419);
});

test('does not let Sec-Fetch-Site same-origin bypass the csrf token', function () {
    $this->withoutHeader('X-CSRF-TOKEN')
        ->withHeader('Sec-Fetch-Site', 'same-origin')
        ->post('/_test/state')
        ->assertStatus(419);
});

test('checks the csrf token before the origin', function () {
    $this->withoutHeader('X-CSRF-TOKEN')
        ->withHeader('Origin', 'https://evil.example')
        ->post('/_test/state')
        ->assertStatus(419);
});

test('rejects cross-origin Origin with 403', function () {
    $this->withHeader('Origin', 'https://evil.example')
        ->post('/_test/state')
        ->assertForbidden();
});

test('rejects a null Origin with 403', function () {
    $this->withHeader('Origin', 'null')
        ->post('/_test/state')
        ->assertForbidden();
});

test('rejects missing Origin and Referer with 403', function () {
    $this->withoutHeader('Origin')
        ->withoutHeader('Referer')
        ->withoutHeader('referer')
        ->post('/_test/state')
        ->assertForbidden();
});

test('rejects a cross-origin Referer when Origin is absent with 403', function () {
    $this->withoutHeader('Origin')
        ->withHeader('Referer', 'https://evil.example/page')
        ->post('/_test/state')
        ->assertForbidden();
});

test('accepts a matching Origin', function () {
    $this->withHeader('Origin', rtrim(url('/'), '/'))
        ->post('/_test/state')
        ->assertOk();
});

test('normalizes case and default ports in Origin', function () {
    $origin = rtrim(url('/'), '/');
    $parts = parse_url($origin);
    expect($parts)->toBeArray();

    $normalized = strtoupper($parts['scheme']).'://'.strtoupper($parts['host']);
    $port = ($parts['scheme'] === 'https') ? ':443' : ':80';

    $this->withHeader('Origin', $normalized.$port)
        ->post('/_test/state')
        ->assertOk();
});

test('accepts a same-origin Referer when Origin is absent', function () {
    $this->withoutHeader('Origin')
        ->withHeader('Referer', rtrim(url('/'), '/').'/login')
        ->post('/_test/state')
        ->assertOk();
});

test('computes expected origin after caddy trusted proxy headers', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '172.28.0.10'])
        ->withHeader('X-Forwarded-Proto', 'https')
        ->withHeader('Origin', 'https://localhost')
        ->post('http://localhost/_test/state')
        ->assertOk();
});

test('ignores spoofed forwarded host and proto from outside caddy', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'evil.example',
        ])
        ->withHeader('Origin', 'http://localhost')
        ->post('http://localhost/_test/state')
        ->assertOk();
});

test('does not require csrf for GET or HEAD', function () {
    $this->withoutHeader('X-CSRF-TOKEN')
        ->withoutHeader('Origin')
        ->get('/_test/read')
        ->assertOk();

    $this->withoutHeader('X-CSRF-TOKEN')
        ->withoutHeader('Origin')
        ->head('/_test/read')
        ->assertOk();
});
