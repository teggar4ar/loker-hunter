<?php

use App\Support\SafeNextPath;

test('accepts same-origin relative paths', function (string $next) {
    expect(SafeNextPath::resolve($next, '/dashboard'))->toBe($next);
})->with([
    '/dashboard',
    '/jobs?page=2',
    '/jobs?page=2#top',
    '/jobs/../settings/security',
    '/./relative',
    '/path/with:colon',
]);

test('resolves only string next values', function (mixed $next, string $expected) {
    expect(SafeNextPath::resolveOrEmpty($next))->toBe($expected);
})->with([
    'safe string' => ['/dashboard', '/dashboard'],
    'unsafe string' => ['https://evil.example', ''],
    'null' => [null, ''],
    'array' => [['/dashboard'], ''],
]);

test('falls back to the provided default for unsafe values', function (string $next) {
    expect(SafeNextPath::resolve($next, '/dashboard'))->toBe('/dashboard');
})->with([
    'empty' => '',
    'no leading slash' => 'dashboard',
    'leading space' => ' /dashboard',
    'absolute http' => 'http://evil.example/dashboard',
    'absolute https' => 'https://evil.example',
    'protocol relative' => '//evil.example/dashboard',
    'triple slash' => '///evil.example',
    'backslash authority' => '/\\evil.example',
    'backslash path' => '/jobs\\evil',
    'crlf' => "/jobs\r\nSet-Cookie: x=1",
    'control character' => "/jobs\x00evil",
    'delete control' => "/jobs\x7Fevil",
    'scheme only' => '//',
]);
