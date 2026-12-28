<?php

use App\Models\Profile;
use App\Models\Secret;
use App\Models\Setting;
use App\Models\SettingVersion;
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

test('setting models persist values and snapshots', function () {
    $setting = Setting::create([
        'key' => 'operational.ai_daily_cap',
        'value' => 50,
    ]);

    expect($setting->fresh()?->value)->toBe(50);
    expect($setting->updated_at)->not->toBeNull();

    $version = SettingVersion::create([
        'snapshot' => ['operational.ai_daily_cap' => 50],
        'snapshot_hash' => str_repeat('a', 64),
        'rules_hash' => str_repeat('b', 64),
    ]);

    expect($version->fresh()?->snapshot)->toBe(['operational.ai_daily_cap' => 50]);
    expect($version->created_at)->not->toBeNull();
});

test('secret hides ciphertext and profile applies defaults', function () {
    $secret = Secret::create([
        'key' => 'smtp:password',
        'ciphertext' => 'encrypted-value',
    ]);

    expect($secret->toArray())->not->toHaveKey('ciphertext');
    expect($secret->fresh()?->ciphertext)->toBe('encrypted-value');

    $profile = Profile::create([
        'target_positions' => ['backend'],
        'target_fields' => [],
        'preferences' => [],
    ]);

    $fresh = $profile->fresh();
    expect($fresh?->target_positions)->toBe(['backend']);
    expect($fresh?->certifications_none)->toBeFalse();
    expect($fresh?->current_version)->toBe(0);
    expect($fresh?->is_complete)->toBeFalse();
    expect($fresh?->profile_hash)->toBeNull();
});
