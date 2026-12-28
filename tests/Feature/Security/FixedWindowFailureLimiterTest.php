<?php

use App\Support\FixedWindowFailureLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

test('blocks after five failures within fifteen minutes', function () {
    $limiter = app(FixedWindowFailureLimiter::class);

    foreach (range(1, 4) as $attempt) {
        expect($limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, '203.0.113.10'))->toBe($attempt);
        expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, '203.0.113.10'))->toBeFalse();
    }

    expect($limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, '203.0.113.10'))->toBe(5);
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, '203.0.113.10'))->toBeTrue();
});

test('attempts while blocked do not extend the fixed window', function () {
    $limiter = app(FixedWindowFailureLimiter::class);
    $ip = '203.0.113.11';

    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip);
    }

    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBeTrue();

    $this->travel(800)->seconds();
    $limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip);
    $limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip);
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBeTrue();

    $this->travel(100)->seconds();
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBeFalse();
    expect($limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBe(1);
});

test('allows again after the window ends', function () {
    $limiter = app(FixedWindowFailureLimiter::class);
    $ip = '203.0.113.12';

    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip);
    }

    $this->travel(899)->seconds();
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBeTrue();

    $this->travel(1)->seconds();
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBeFalse();
    expect($limiter->failures(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBe(0);
});

test('separates scopes and ips and can reset', function () {
    $limiter = app(FixedWindowFailureLimiter::class);
    $ip = '203.0.113.13';

    foreach (range(1, 5) as $_) {
        $limiter->recordFailure(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip);
    }

    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBeTrue();
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_SETUP, $ip))->toBeFalse();
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, '203.0.113.14'))->toBeFalse();

    $limiter->reset(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip);
    expect($limiter->isBlocked(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBeFalse();
    expect($limiter->failures(FixedWindowFailureLimiter::SCOPE_TWO_FACTOR, $ip))->toBe(0);
});

test('database cache store restarts the window after nine hundred seconds', function () {
    $limiter = new FixedWindowFailureLimiter(Cache::store('database'));
    $ip = '203.0.113.15';
    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $attempt) {
        expect($limiter->recordFailure('database-test', $ip))->toBe($attempt);
    }

    expect($limiter->isBlocked('database-test', $ip))->toBeTrue();

    $this->travel(900)->seconds();

    expect($limiter->isBlocked('database-test', $ip))->toBeFalse();
    expect($limiter->recordFailure('database-test', $ip))->toBe(1);
});

test('rejects the sixth attempt with 429 even with correct input without extending the window', function () {
    Route::post('/_test/guarded', function (Request $request, FixedWindowFailureLimiter $limiter) {
        $ip = $request->ip();
        $limiter->ensureNotBlocked('guarded-test', $ip);

        if ($request->input('password') !== 'correct') {
            $limiter->recordFailure('guarded-test', $ip);

            return response()->json(['ok' => false], 401);
        }

        return response()->json(['ok' => true]);
    });

    $this->travelTo(now()->startOfSecond());

    foreach (range(1, 5) as $_) {
        $this->post('/_test/guarded', ['password' => 'wrong'])->assertUnauthorized();
    }

    $this->travel(800)->seconds();
    $this->post('/_test/guarded', ['password' => 'correct'])->assertTooManyRequests();

    $this->travel(100)->seconds();
    $this->post('/_test/guarded', ['password' => 'correct'])
        ->assertOk()
        ->assertJsonPath('ok', true);
});

test('uses the real client ip from trusted proxy for the bucket', function () {
    Route::post('/_test/limit', function (Request $request, FixedWindowFailureLimiter $limiter) {
        $ip = $request->ip();
        $limiter->ensureNotBlocked('limit-test', $ip);
        $limiter->recordFailure('limit-test', $ip);

        return response()->json([
            'ip' => $ip,
            'failures' => $limiter->failures('limit-test', $ip),
        ]);
    });

    foreach (range(1, 5) as $attempt) {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.'.$attempt])
            ->post('/_test/limit');

        $response->assertOk()
            ->assertJsonPath('ip', '198.51.100.30')
            ->assertJsonPath('failures', $attempt);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.99'])
        ->post('/_test/limit')
        ->assertTooManyRequests();
});

test('uses the forwarded ip when the request comes from caddy', function () {
    Route::post('/_test/limit-caddy', function (Request $request, FixedWindowFailureLimiter $limiter) {
        $ip = $request->ip();
        $limiter->ensureNotBlocked('limit-caddy', $ip);
        $limiter->recordFailure('limit-caddy', $ip);

        return response()->json(['ip' => $ip]);
    });

    foreach (range(1, 5) as $_) {
        $this->withServerVariables(['REMOTE_ADDR' => '172.28.0.10'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.40'])
            ->post('/_test/limit-caddy')
            ->assertOk()
            ->assertJsonPath('ip', '203.0.113.40');
    }

    $this->withServerVariables(['REMOTE_ADDR' => '172.28.0.10'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.40'])
        ->post('/_test/limit-caddy')
        ->assertTooManyRequests();

    $this->withServerVariables(['REMOTE_ADDR' => '172.28.0.10'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.41'])
        ->post('/_test/limit-caddy')
        ->assertOk()
        ->assertJsonPath('ip', '203.0.113.41');
});
