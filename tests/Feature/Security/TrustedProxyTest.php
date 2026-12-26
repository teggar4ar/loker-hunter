<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_test/request-info', fn (Request $request) => response()->json([
        'ip' => $request->ip(),
        'scheme' => $request->getScheme(),
        'http_host' => $request->getHttpHost(),
        'origin' => $request->getSchemeAndHttpHost(),
    ]));
});

test('trusts forwarded client ip and proto only from the caddy proxy address', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.28.0.10'])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.55',
            'X-Forwarded-Proto' => 'https',
        ])
        ->get('http://localhost/_test/request-info');

    $response->assertOk()
        ->assertJsonPath('ip', '203.0.113.55')
        ->assertJsonPath('scheme', 'https')
        ->assertJsonPath('origin', 'https://localhost');
});

test('ignores spoofed ip and proto headers from clients outside caddy', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.1',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'evil.example',
            'X-Real-IP' => '203.0.113.2',
        ])
        ->get('http://localhost/_test/request-info');

    $response->assertOk()
        ->assertJsonPath('ip', '198.51.100.20')
        ->assertJsonPath('scheme', 'http')
        ->assertJsonPath('http_host', 'localhost')
        ->assertJsonPath('origin', 'http://localhost');
});

test('does not trust X-Real-IP', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.28.0.10'])
        ->withHeaders(['X-Real-IP' => '203.0.113.9'])
        ->get('/_test/request-info');

    $response->assertOk()
        ->assertJsonPath('ip', '172.28.0.10');
});
