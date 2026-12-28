<?php

use App\Models\Profile;
use App\Models\Secret;
use App\Models\Setting;
use App\Settings\ConfigurationStatus;

test('profile is incomplete when no profile row exists and writes no status rows', function () {
    $status = ConfigurationStatus::resolve();

    expect($status->profileComplete)->toBeFalse();
    expect($status->llmConfigured)->toBeFalse();
    expect($status->emailConfigured)->toBeFalse();
    expect($status->releaseGateValidated)->toBeFalse();
    expect($status->notificationsOperational)->toBeFalse();
    expect($status->jobNotifications)->toBeFalse();
    expect(Setting::query()->count())->toBe(0);
    expect(Secret::query()->count())->toBe(0);
});

test('profile completeness follows profiles is_complete', function () {
    $profile = Profile::factory()->create();

    expect(ConfigurationStatus::resolve()->profileComplete)->toBeFalse();

    Profile::query()->whereKey($profile->id)->update(['is_complete' => true]);

    expect(ConfigurationStatus::resolve()->profileComplete)->toBeTrue();
    expect(ConfigurationStatus::resolve()->jobNotifications)->toBeFalse();
});
