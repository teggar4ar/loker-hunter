<?php

use Illuminate\Support\Facades\DB;

test('guests can access health without login and it returns only ok', function () {
    $response = $this->get(route('health'));

    $response->assertOk();
    expect($response->getContent())->toBe('ok');
});

test('health sends a 200 status header for the FastCGI healthcheck', function () {
    $response = $this->get(route('health'));

    expect($response->headers->get('Status'))->toBe('200 OK');
});

test('health returns 503 and only gagal when database is unreachable', function () {
    $defaultConnection = config('database.default');

    config([
        'database.connections.broken' => [
            'driver' => 'sqlite',
            'database' => '/nonexistent/loker-hunter.sqlite',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
        'database.default' => 'broken',
    ]);

    try {
        $response = $this->get(route('health'));
    } finally {
        config(['database.default' => $defaultConnection]);
    }

    $response->assertServiceUnavailable();
    expect($response->getContent())->toBe('gagal');
});

test('health does not write rows to the sessions table', function () {
    config(['session.driver' => 'database']);

    $this->get(route('health'))->assertOk();

    expect(DB::table('sessions')->count())->toBe(0);
});
