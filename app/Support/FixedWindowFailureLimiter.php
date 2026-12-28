<?php

namespace App\Support;

use Illuminate\Contracts\Cache\Repository;

final class FixedWindowFailureLimiter
{
    public const int DEFAULT_MAX_FAILURES = 5;

    public const int DEFAULT_WINDOW_SECONDS = 900;

    public const string SCOPE_SETUP = 'setup';

    public const string SCOPE_TWO_FACTOR = 'two-factor';

    public const string SCOPE_CONFIRM_PASSWORD = 'confirm-password';

    public function __construct(
        private readonly Repository $cache,
        private readonly int $maxFailures = self::DEFAULT_MAX_FAILURES,
        private readonly int $windowSeconds = self::DEFAULT_WINDOW_SECONDS,
    ) {}

    public function isBlocked(string $scope, string $ip): bool
    {
        return $this->failures($scope, $ip) >= $this->maxFailures;
    }

    public function ensureNotBlocked(string $scope, string $ip): void
    {
        abort_if($this->isBlocked($scope, $ip), 429, 'Too Many Requests');
    }

    public function failures(string $scope, string $ip): int
    {
        $failures = $this->cache->get($this->key($scope, $ip), 0);

        return is_numeric($failures) ? (int) $failures : 0;
    }

    public function recordFailure(string $scope, string $ip): int
    {
        $key = $this->key($scope, $ip);

        if ($this->cache->add($key, 1, $this->windowSeconds)) {
            return 1;
        }

        $failures = $this->cache->increment($key);

        if ($failures === false) {
            $this->cache->add($key, 1, $this->windowSeconds);

            return 1;
        }

        return (int) $failures;
    }

    public function reset(string $scope, string $ip): void
    {
        $this->cache->forget($this->key($scope, $ip));
    }

    private function key(string $scope, string $ip): string
    {
        return 'failure-limiter:'.$scope.':'.$ip;
    }
}
