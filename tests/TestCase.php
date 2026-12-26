<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected string $csrfToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->csrfToken = Str::random(40);
        $this->withSession(['_token' => $this->csrfToken]);
        $this->withHeader('X-CSRF-TOKEN', $this->csrfToken);
        $this->withHeader('Origin', rtrim(url('/'), '/'));
    }

    /**
     * @param  string  $method
     * @param  string  $uri
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $cookies
     * @param  array<string, mixed>  $files
     * @param  array<string, mixed>  $server
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null): TestResponse
    {
        if (! $this->app['session']->isStarted()) {
            $this->withSession(['_token' => $this->csrfToken]);
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
