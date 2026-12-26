<?php

use Illuminate\Foundation\Vite;
use Illuminate\Testing\TestResponse;

function cspNonceFrom(string $header): ?string
{
    if (preg_match("/'nonce-([^']+)'/", $header, $matches) !== 1) {
        return null;
    }

    return $matches[1];
}

function assertSecurityHeaders(TestResponse $response): void
{
    $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('Referrer-Policy', 'same-origin');
    $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    $response->assertHeader('Content-Security-Policy');
    $response->assertHeaderMissing('Content-Security-Policy-Report-Only');
}

test('health response carries all security headers and stays ok', function () {
    $response = $this->get(route('health'));

    $response->assertOk();
    expect($response->getContent())->toBe('ok');
    assertSecurityHeaders($response);

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'");
    expect($csp)->toContain("script-src 'self' 'nonce-");
    expect($csp)->toContain("style-src 'self' 'unsafe-inline'");
    expect($csp)->toContain("img-src 'self' data:");
    expect($csp)->toContain("connect-src 'self'");
    expect($csp)->toContain("object-src 'none'");
    expect($csp)->toContain("base-uri 'self'");
    expect($csp)->toContain("form-action 'self'");
    expect($csp)->toContain("frame-ancestors 'none'");
    expect(cspNonceFrom($csp))->not->toBeNull();
});

test('production csp script-src has no unsafe-inline or unsafe-eval', function () {
    $response = $this->get(route('health'));

    $csp = (string) $response->headers->get('Content-Security-Policy');
    preg_match('/script-src ([^;]+)/', $csp, $matches);
    $scriptSrc = $matches[1] ?? '';

    expect($scriptSrc)->not->toContain("'unsafe-inline'");
    expect($scriptSrc)->not->toContain("'unsafe-eval'");
    expect($csp)->not->toContain('http://localhost:5173');
    expect($csp)->not->toContain('ws://localhost:5173');
});

test('blade content uses the same nonce as the csp header', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
    assertSecurityHeaders($response);

    $csp = (string) $response->headers->get('Content-Security-Policy');
    $nonce = cspNonceFrom($csp);
    expect($nonce)->not->toBeNull();

    $content = (string) $response->getContent();
    expect($content)->toContain('nonce="'.$nonce.'"');
    expect($content)->not->toMatch('/<script(?![^>]*nonce=)/');
});

test('nonce changes between requests', function () {
    $first = cspNonceFrom((string) $this->get(route('health'))->headers->get('Content-Security-Policy'));
    $second = cspNonceFrom((string) $this->get(route('health'))->headers->get('Content-Security-Policy'));

    expect($first)->not->toBeNull();
    expect($second)->not->toBeNull();
    expect($first)->not->toBe($second);
});

test('csp allows vite hot reload origins only while hot', function () {
    $hotFile = tempnam(sys_get_temp_dir(), 'vite-hot-');
    expect($hotFile)->toBeString();
    file_put_contents($hotFile, 'http://localhost:5173');

    try {
        $this->app->detectEnvironment(fn () => 'local');
        $this->withVite();
        app(Vite::class)->useHotFile($hotFile);

        $csp = (string) $this->get(route('health'))->headers->get('Content-Security-Policy');

        expect($csp)->toContain('http://localhost:5173');
        expect($csp)->toContain('ws://localhost:5173');
    } finally {
        @unlink($hotFile);
    }
});

test('vite script tags use the same nonce as the csp header', function () {
    $hotFile = tempnam(sys_get_temp_dir(), 'vite-hot-');
    expect($hotFile)->toBeString();
    file_put_contents($hotFile, 'http://localhost:5173');

    try {
        $this->withVite();
        app(Vite::class)->useHotFile($hotFile);

        $response = $this->get(route('login'));
    } finally {
        @unlink($hotFile);
    }

    $response->assertOk();
    assertSecurityHeaders($response);

    $nonce = cspNonceFrom((string) $response->headers->get('Content-Security-Policy'));
    expect($nonce)->not->toBeNull();

    preg_match_all('/<script\b[^>]*>/', (string) $response->getContent(), $matches);
    expect($matches[0])->not->toBeEmpty();
    foreach ($matches[0] as $tag) {
        expect($tag)->toContain('nonce="'.$nonce.'"');
    }
});

test('health stays ok when csp nonce is disabled', function () {
    config(['csp.nonce_enabled' => false]);
    $this->app->offsetUnset('csp-nonce');

    $response = $this->get(route('health'));

    $response->assertOk();
    assertSecurityHeaders($response);
    expect((string) $response->headers->get('Content-Security-Policy'))->not->toContain("'nonce-");
});

test('post too large responses carry security headers', function () {
    config(['app.debug' => false]);

    $response = $this->withServerVariables([
        'CONTENT_LENGTH' => (string) (1024 * 1024 * 1024),
    ])->post('/health');

    $response->assertStatus(413);
    assertSecurityHeaders($response);
});

test('maintenance responses carry security headers', function () {
    config(['app.debug' => false]);
    $this->app->maintenanceMode()->activate([]);

    try {
        $response = $this->get(route('health'));
    } finally {
        $this->app->maintenanceMode()->deactivate();
    }

    $response->assertServiceUnavailable();
    assertSecurityHeaders($response);
});

test('error responses also carry security headers', function () {
    config(['app.debug' => false]);
    Route::get('/_test/boom', fn () => abort(500));

    $notFound = $this->get('/does-not-exist');
    $notFound->assertNotFound();
    assertSecurityHeaders($notFound);

    $forbidden = $this->withHeader('Origin', 'https://evil.example')
        ->post(route('login.store'));
    $forbidden->assertForbidden();
    assertSecurityHeaders($forbidden);

    $serverError = $this->get('/_test/boom');
    $serverError->assertInternalServerError();
    assertSecurityHeaders($serverError);
});
