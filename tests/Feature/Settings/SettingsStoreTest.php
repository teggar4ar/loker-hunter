<?php

use App\Models\Setting;
use App\Models\SettingVersion;
use App\Settings\SettingsStore;
use Illuminate\Validation\ValidationException;

test('returns defaults with no settings rows', function () {
    $store = new SettingsStore;

    expect($store->overrides())->toBe([]);
    expect($store->values())->toBe([
        'operational.ai_daily_cap' => 100,
        'operational.budget_cap_usd' => '15.00',
        'operational.budget_target_usd' => '10.00',
        'operational.budget_warning_pct' => 80,
        'operational.crawl_frequency_hours' => 6,
    ]);
    expect(Setting::query()->count())->toBe(0);
    expect(SettingVersion::query()->count())->toBe(0);
});

test('creates one snapshot per store scope', function () {
    $store = new SettingsStore;
    $snapshot = $store->snapshot();

    Setting::factory()->create(['key' => 'operational.ai_daily_cap', 'value' => 50]);

    expect($store->snapshot())->toBe($snapshot);
    expect(app(SettingsStore::class))->toBe(app(SettingsStore::class));
});

test('saves valid operational values as overrides and writes one version', function () {
    $store = new SettingsStore;

    $snapshot = $store->saveSection('operational', [
        'operational.crawl_frequency_hours' => '12',
        'operational.ai_daily_cap' => '100',
        'operational.budget_target_usd' => '10.00',
        'operational.budget_cap_usd' => '20',
        'operational.budget_warning_pct' => 90,
    ]);

    expect($store->overrides())->toBe([
        'operational.budget_cap_usd' => '20.00',
        'operational.budget_warning_pct' => 90,
        'operational.crawl_frequency_hours' => 12,
    ]);
    expect($snapshot->get('operational.crawl_frequency_hours'))->toBe(12);
    expect($snapshot->get('operational.budget_cap_usd'))->toBe('20.00');
    expect(Setting::query()->count())->toBe(3);
    expect(SettingVersion::query()->count())->toBe(1);

    $version = SettingVersion::query()->firstOrFail();
    expect($version->snapshot)->toBe($snapshot->values);
    expect($version->snapshot_hash)->toBe($snapshot->snapshotHash);
    expect($version->rules_hash)->toBe($snapshot->rulesHash);
    expect($version->created_at)->not->toBeNull();
});

test('saving a default value removes an existing override and writes one version', function () {
    Setting::factory()->create(['key' => 'operational.ai_daily_cap', 'value' => 50]);
    Setting::factory()->create(['key' => 'operational.budget_cap_usd', 'value' => '20.00']);
    $store = new SettingsStore;

    $snapshot = $store->saveSection('operational', [
        'operational.ai_daily_cap' => '100',
    ]);

    expect($store->overrides())->toBe(['operational.budget_cap_usd' => '20.00']);
    expect($snapshot->get('operational.ai_daily_cap'))->toBe(100);
    expect(SettingVersion::query()->count())->toBe(1);
});

test('a valid no-op save still writes one version', function () {
    $store = new SettingsStore;

    $snapshot = $store->saveSection('operational', [
        'operational.ai_daily_cap' => 100,
    ]);

    expect(Setting::query()->count())->toBe(0);
    expect(SettingVersion::query()->count())->toBe(1);
    expect(SettingVersion::query()->firstOrFail()->snapshot_hash)->toBe($snapshot->snapshotHash);
});

test('invalid saves change neither settings nor setting versions', function (array $input) {
    Setting::factory()->create(['key' => 'operational.ai_daily_cap', 'value' => 50]);
    $existingVersion = SettingVersion::factory()->create();
    $store = new SettingsStore;

    expect(fn () => $store->saveSection('operational', $input))
        ->toThrow(ValidationException::class);

    expect(Setting::query()->count())->toBe(1);
    expect(Setting::query()->find('operational.ai_daily_cap')?->value)->toBe(50);
    expect(SettingVersion::query()->count())->toBe(1);
    expect(SettingVersion::query()->find($existingVersion->id)?->snapshot)->toBe($existingVersion->snapshot);
})->with([
    'target above cap' => [[
        'operational.budget_target_usd' => '20.00',
        'operational.budget_cap_usd' => '15.00',
    ]],
    'foreign key' => [['notify.threshold' => 70]],
]);

test('partial saves validate relations against stored overrides', function () {
    $store = new SettingsStore;
    $store->saveSection('operational', [
        'operational.budget_target_usd' => '20.00',
        'operational.budget_cap_usd' => '30.00',
    ]);

    expect(fn () => $store->saveSection('operational', [
        'operational.budget_cap_usd' => '15.00',
    ]))->toThrow(ValidationException::class);

    expect($store->overrides())->toBe([
        'operational.budget_cap_usd' => '30.00',
        'operational.budget_target_usd' => '20.00',
    ]);
    expect(SettingVersion::query()->count())->toBe(1);

    $store->saveSection('operational', [
        'operational.budget_cap_usd' => '25.00',
    ]);

    expect($store->overrides())->toBe([
        'operational.budget_cap_usd' => '25.00',
        'operational.budget_target_usd' => '20.00',
    ]);
    expect(SettingVersion::query()->count())->toBe(2);
});

test('resetting a key removes its override and writes one version', function () {
    Setting::factory()->create(['key' => 'operational.ai_daily_cap', 'value' => 50]);
    Setting::factory()->create(['key' => 'operational.budget_cap_usd', 'value' => '20.00']);
    $store = new SettingsStore;

    $snapshot = $store->resetKey('operational', 'operational.ai_daily_cap');

    expect($store->overrides())->toBe(['operational.budget_cap_usd' => '20.00']);
    expect($snapshot->get('operational.ai_daily_cap'))->toBe(100);
    expect(SettingVersion::query()->count())->toBe(1);
    expect(SettingVersion::query()->firstOrFail()->snapshot)->toBe($snapshot->values);
});

test('resetting a key already at default still writes one version', function () {
    $store = new SettingsStore;

    $store->resetKey('operational', 'operational.ai_daily_cap');

    expect(Setting::query()->count())->toBe(0);
    expect(SettingVersion::query()->count())->toBe(1);
});

test('rejects resetting a foreign key without writing anything', function (string $section, string $key) {
    Setting::factory()->create(['key' => 'operational.ai_daily_cap', 'value' => 50]);
    $store = new SettingsStore;

    expect(fn () => $store->resetKey($section, $key))
        ->toThrow(InvalidArgumentException::class);

    expect($store->overrides())->toBe(['operational.ai_daily_cap' => 50]);
    expect(SettingVersion::query()->count())->toBe(0);
})->with([
    'unknown key' => ['operational', 'notify.threshold'],
    'wrong section' => ['lain', 'operational.ai_daily_cap'],
]);

test('rejects an unknown section save without writing anything', function () {
    $store = new SettingsStore;

    expect(fn () => $store->saveSection('notifikasi', []))
        ->toThrow(InvalidArgumentException::class);

    expect(Setting::query()->count())->toBe(0);
    expect(SettingVersion::query()->count())->toBe(0);
});

test('rejects resetting a key when the default breaks a relation', function () {
    $store = new SettingsStore;
    $store->saveSection('operational', [
        'operational.budget_target_usd' => '20.00',
        'operational.budget_cap_usd' => '25.00',
    ]);

    expect(fn () => $store->resetKey('operational', 'operational.budget_cap_usd'))
        ->toThrow(ValidationException::class);

    expect($store->overrides())->toBe([
        'operational.budget_cap_usd' => '25.00',
        'operational.budget_target_usd' => '20.00',
    ]);
    expect(SettingVersion::query()->count())->toBe(1);
});

test('allows resetting a key when the default keeps relations valid', function () {
    $store = new SettingsStore;
    $store->saveSection('operational', [
        'operational.budget_cap_usd' => '25.00',
    ]);

    $store->resetKey('operational', 'operational.budget_cap_usd');

    expect($store->overrides())->toBe([]);
    expect(SettingVersion::query()->count())->toBe(2);
});

test('versions are append-only with stable rules hash across operational changes', function () {
    $store = new SettingsStore;

    $store->saveSection('operational', ['operational.ai_daily_cap' => 50]);
    $store->saveSection('operational', ['operational.crawl_frequency_hours' => 12]);

    $versions = SettingVersion::query()->orderBy('id')->get();

    expect($versions)->toHaveCount(2);
    expect($versions[0]->snapshot['operational.ai_daily_cap'])->toBe(50);
    expect($versions[0]->snapshot['operational.crawl_frequency_hours'])->toBe(6);
    expect($versions[1]->snapshot['operational.ai_daily_cap'])->toBe(50);
    expect($versions[1]->snapshot['operational.crawl_frequency_hours'])->toBe(12);
    expect($versions[0]->rules_hash)->toBe($versions[1]->rules_hash);
    expect($versions[0]->snapshot_hash)->not->toBe($versions[1]->snapshot_hash);
});
