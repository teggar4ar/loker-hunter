<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

test('inertia page data is not compiled as blade', function () {
    Route::middleware('web')->get(
        '/_test/inertia-page',
        fn () => Inertia::render('test', ['probe' => '{{7*7}}']),
    );

    $response = $this->get('/_test/inertia-page');

    $response->assertOk();
    expect((string) $response->getContent())->toContain('{{7*7}}');
});
