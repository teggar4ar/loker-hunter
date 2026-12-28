<?php

use App\Providers\AppServiceProvider;
use App\Settings\SecretReader;
use App\Settings\SecretWriter;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;

test('web context can write secrets but cannot resolve reader', function () {
    $original = Application::getInstance();
    $webApp = null;

    try {
        $webApp = new class(base_path()) extends Application
        {
            public function runningInConsole(): bool
            {
                return false;
            }
        };

        (new AppServiceProvider($webApp))->register();

        expect($webApp->bound(SecretWriter::class))->toBeTrue();
        expect($webApp->make(SecretWriter::class))->toBeInstanceOf(SecretWriter::class);
        expect($webApp->bound(SecretReader::class))->toBeFalse();
        expect(fn () => $webApp->make(SecretReader::class))->toThrow(RuntimeException::class);
    } finally {
        Application::setInstance($original);
        Facade::setFacadeApplication($original);
    }
});

test('console context can resolve both writer and reader', function () {
    expect(app()->bound(SecretWriter::class))->toBeTrue();
    expect(app()->bound(SecretReader::class))->toBeTrue();
    expect(app(SecretWriter::class))->toBeInstanceOf(SecretWriter::class);
    expect(app(SecretReader::class))->toBeInstanceOf(SecretReader::class);
});
