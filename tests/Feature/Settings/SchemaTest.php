<?php

use App\Models\Profile;
use App\Models\Secret;
use App\Models\Setting;
use App\Models\SettingVersion;
use App\Settings\SettingsSnapshot;
use Illuminate\Support\Facades\Schema;

test('settings tables exist with expected columns', function () {
    expect(Schema::hasColumns('settings', ['key', 'value', 'updated_at']))->toBeTrue();
    expect(Schema::hasColumns('setting_versions', ['id', 'snapshot', 'snapshot_hash', 'rules_hash', 'created_at']))->toBeTrue();
    expect(Schema::hasColumns('secrets', ['key', 'ciphertext', 'updated_at']))->toBeTrue();
    expect(Schema::hasColumns('profiles', [
        'id',
        'birth_year',
        'domicile',
        'target_positions',
        'target_fields',
        'preferences',
        'certifications_none',
        'current_version',
        'profile_hash',
        'is_complete',
        'ever_complete_at',
        'created_at',
        'updated_at',
    ]))->toBeTrue();
});

test('setting persists value and updated timestamp', function () {
    $setting = Setting::factory()->create([
        'key' => 'operational.ai_daily_cap',
        'value' => 50,
    ]);

    expect($setting->fresh()?->value)->toBe(50);
    expect($setting->updated_at)->not->toBeNull();
});

test('setting version persists snapshot and created timestamp', function () {
    $version = SettingVersion::factory()->create();
    $snapshot = SettingsSnapshot::fromOverrides();

    expect($version->fresh()?->snapshot)->toBe($version->snapshot);
    expect($version->snapshot_hash)->toBe($snapshot->snapshotHash);
    expect($version->rules_hash)->toBe($snapshot->rulesHash);
    expect($version->created_at)->not->toBeNull();
});

test('setting versions reject updates and deletes', function () {
    $version = SettingVersion::factory()->create();

    expect(fn () => $version->update(['snapshot_hash' => str_repeat('a', 64)]))
        ->toThrow(LogicException::class);
    expect(fn () => $version->delete())->toThrow(LogicException::class);
    expect(SettingVersion::query()->count())->toBe(1);
});

test('secret hides ciphertext', function () {
    $secret = Secret::factory()->create(['ciphertext' => 'encrypted-value']);

    expect($secret->toArray())->not->toHaveKey('ciphertext');
    expect($secret->fresh()?->ciphertext)->toBe('encrypted-value');
});

test('profile applies defaults', function () {
    $profile = Profile::factory()->create();

    $fresh = $profile->fresh();
    expect($fresh?->target_positions)->toBe(['backend']);
    expect($fresh?->certifications_none)->toBeFalse();
    expect($fresh?->current_version)->toBe(0);
    expect($fresh?->is_complete)->toBeFalse();
    expect($fresh?->profile_hash)->toBeNull();
});
