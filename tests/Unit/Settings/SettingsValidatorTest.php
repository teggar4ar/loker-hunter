<?php

use App\Settings\SettingDefinitions;
use App\Settings\SettingsValidator;

/**
 * @param  array<array-key, mixed>  $input
 * @param  array<string, int|string>  $overrides
 * @return array<string, string>
 */
function settingsValidatorErrors(array $input, array $overrides = []): array
{
    return SettingsValidator::errors(SettingDefinitions::SECTION_OPERATIONAL, $input, $overrides);
}

test('normalizes valid numeric strings and integers', function () {
    $normalized = SettingsValidator::validateSection('operational', [
        'operational.crawl_frequency_hours' => '12',
        'operational.ai_daily_cap' => 50,
        'operational.budget_target_usd' => '10',
        'operational.budget_cap_usd' => '15.5',
        'operational.budget_warning_pct' => '085',
    ]);

    expect($normalized)->toBe([
        'operational.crawl_frequency_hours' => 12,
        'operational.ai_daily_cap' => 50,
        'operational.budget_target_usd' => '10.00',
        'operational.budget_cap_usd' => '15.50',
        'operational.budget_warning_pct' => 85,
    ]);
});

test('normalizes decimal variants to two decimal places', function (int|string $input, string $expected) {
    $normalized = SettingsValidator::validateSection('operational', [
        'operational.budget_target_usd' => $input,
    ]);

    expect($normalized['operational.budget_target_usd'])->toBe($expected);
})->with([
    'string integer' => ['10', '10.00'],
    'string one decimal' => ['10.0', '10.00'],
    'string two decimals' => ['10.00', '10.00'],
    'string leading zero decimal' => ['0.50', '0.50'],
    'integer' => [10, '10.00'],
]);

test('accepts a partial subset of section keys', function () {
    $normalized = SettingsValidator::validateSection('operational', [
        'operational.ai_daily_cap' => '75',
    ]);

    expect($normalized)->toBe(['operational.ai_daily_cap' => 75]);
});

test('rejects invalid value types per field', function (string $key, mixed $value) {
    $errors = settingsValidatorErrors([$key => $value]);

    expect($errors)->toHaveKey($key);
})->with([
    'integer bool' => ['operational.crawl_frequency_hours', true],
    'integer array' => ['operational.crawl_frequency_hours', [6]],
    'integer text' => ['operational.ai_daily_cap', 'banyak'],
    'integer float fraction' => ['operational.ai_daily_cap', 10.5],
    'integer string fraction' => ['operational.ai_daily_cap', '10.5'],
    'integer null' => ['operational.ai_daily_cap', null],
    'decimal text' => ['operational.budget_target_usd', 'sepuluh'],
    'decimal bool' => ['operational.budget_target_usd', false],
    'decimal array' => ['operational.budget_cap_usd', ['15.00']],
    'decimal float' => ['operational.budget_cap_usd', 15.0],
    'decimal too many places' => ['operational.budget_target_usd', '10.123'],
    'decimal negative' => ['operational.budget_target_usd', '-1.00'],
]);

test('rejects values outside the allowed range', function (string $key, mixed $value) {
    $errors = settingsValidatorErrors([$key => $value]);

    expect($errors)->toHaveKey($key);
})->with([
    'crawl too low' => ['operational.crawl_frequency_hours', '0'],
    'crawl too high' => ['operational.crawl_frequency_hours', '25'],
    'ai cap too low' => ['operational.ai_daily_cap', 0],
    'ai cap too high' => ['operational.ai_daily_cap', 101],
    'target too low' => ['operational.budget_target_usd', '0.00'],
    'target too high' => ['operational.budget_target_usd', '1000.01'],
    'cap too low' => ['operational.budget_cap_usd', '0.00'],
    'cap too high' => ['operational.budget_cap_usd', '1000.01'],
    'warning too low' => ['operational.budget_warning_pct', 0],
    'warning at 100' => ['operational.budget_warning_pct', 100],
    'warning above 100' => ['operational.budget_warning_pct', 150],
]);

test('rejects target above cap with errors on both fields', function () {
    $errors = settingsValidatorErrors([
        'operational.budget_target_usd' => '20.00',
        'operational.budget_cap_usd' => '15.00',
    ]);

    expect($errors)->toHaveKeys([
        'operational.budget_target_usd',
        'operational.budget_cap_usd',
    ]);
});

test('evaluates relations against stored overrides after merging', function () {
    $errors = settingsValidatorErrors(
        ['operational.budget_cap_usd' => '15.00'],
        ['operational.budget_target_usd' => '20.00'],
    );

    expect($errors)->toHaveKey('operational.budget_cap_usd');
    expect($errors)->toHaveKey('operational.budget_target_usd');
});

test('allows lowering target and cap together', function () {
    $normalized = SettingsValidator::validateSection('operational', [
        'operational.budget_target_usd' => '5',
        'operational.budget_cap_usd' => '5',
    ]);

    expect($normalized)->toBe([
        'operational.budget_target_usd' => '5.00',
        'operational.budget_cap_usd' => '5.00',
    ]);
});

test('rejects unknown and foreign keys', function (string $key) {
    $errors = settingsValidatorErrors([$key => 50]);

    expect($errors)->toHaveKey($key);
})->with([
    'unknown section key' => ['notify.threshold'],
    'unknown operational key' => ['operational.unknown'],
]);

test('rejects unknown section names', function () {
    expect(fn () => SettingsValidator::validateSection('notifikasi', []))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => SettingsValidator::errors('notifikasi', []))
        ->toThrow(InvalidArgumentException::class);
});

test('returns Indonesian error messages per field', function () {
    expect(settingsValidatorErrors(['operational.ai_daily_cap' => 'banyak']))
        ->toBe(['operational.ai_daily_cap' => 'Harus berupa bilangan bulat.']);
    expect(settingsValidatorErrors(['operational.crawl_frequency_hours' => 25]))
        ->toBe(['operational.crawl_frequency_hours' => 'Harus antara 1 dan 24.']);
    expect(settingsValidatorErrors(['operational.budget_target_usd' => '10.123']))
        ->toBe(['operational.budget_target_usd' => 'Harus berupa angka desimal dengan maksimal 2 angka di belakang koma.']);
    expect(settingsValidatorErrors([
        'operational.budget_target_usd' => '20.00',
        'operational.budget_cap_usd' => '15.00',
    ]))->toBe([
        'operational.budget_target_usd' => 'Target biaya bulanan tidak boleh melebihi cap biaya bulanan.',
        'operational.budget_cap_usd' => 'Cap biaya bulanan tidak boleh lebih kecil dari target biaya bulanan.',
    ]);
    expect(settingsValidatorErrors(['notify.threshold' => 70]))
        ->toBe(['notify.threshold' => 'Kunci pengaturan tidak dikenal.']);
});
