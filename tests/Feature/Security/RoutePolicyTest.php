<?php

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

function isLocalVendorRoute(RoutingRoute $route): bool
{
    $uri = $route->uri();

    return str_starts_with($uri, '_boost/')
        || str_starts_with($uri, '_inertia/devtools/');
}

function routeHasAuth(RoutingRoute $route): bool
{
    foreach ($route->gatherMiddleware() as $middleware) {
        if ($middleware === 'auth' || str_starts_with($middleware, 'auth:')) {
            return true;
        }
    }

    return false;
}

test('every application route requires auth except the explicit allowlist', function () {
    $allowlist = ['login', 'two-factor-challenge', 'health', 'setup'];
    $offenders = [];

    foreach (Route::getRoutes() as $route) {
        if (isLocalVendorRoute($route)) {
            continue;
        }

        $uri = ltrim($route->uri(), '/');

        if (in_array($uri, $allowlist, true)) {
            continue;
        }

        if (! routeHasAuth($route)) {
            $offenders[] = $route->methods()[0].' /'.$uri;
        }
    }

    expect($offenders)->toBe([]);
});

test('storage routes are not registered', function () {
    expect(Route::has('storage.local'))->toBeFalse();
    expect(Route::has('storage.local.upload'))->toBeFalse();
    $this->get('/storage/example.txt')->assertNotFound();
});

test('guests are redirected to login on application routes', function (string $uri) {
    $this->get($uri)->assertRedirect(route('login'));
})->with([
    '/',
    '/dashboard',
    '/settings',
    '/settings/operational',
    '/settings/account',
    '/settings/account/confirm',
]);

test('health stays public without writing a session', function () {
    config(['session.driver' => 'database']);

    $response = $this->withoutHeader('X-CSRF-TOKEN')
        ->withoutHeader('Origin')
        ->get(route('health'));

    $response->assertOk();
    expect($response->getContent())->toBe('ok');
    expect(DB::table('sessions')->count())->toBe(0);
});
