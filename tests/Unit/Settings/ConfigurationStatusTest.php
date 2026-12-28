<?php

use App\Settings\ConfigurationStatus;

test('derives M1 statuses as not configured without stored toggles', function () {
    $status = new ConfigurationStatus;

    expect($status->llmConfigured)->toBeFalse();
    expect($status->emailConfigured)->toBeFalse();
    expect($status->profileComplete)->toBeFalse();
    expect($status->releaseGateValidated)->toBeFalse();
    expect($status->notificationsOperational)->toBeFalse();
    expect($status->jobNotifications)->toBeFalse();
});

test('builds explicit banner data without links', function () {
    $status = new ConfigurationStatus;

    $banners = $status->banners();

    expect($banners['sections'])->toBe([
        [
            'key' => 'llm',
            'label' => 'LLM',
            'message' => 'Bagian LLM belum dikonfigurasi.',
        ],
        [
            'key' => 'email',
            'label' => 'Email',
            'message' => 'Bagian email belum dikonfigurasi.',
        ],
    ]);
    expect($banners['profile_incomplete'])->toBeTrue();
    expect($banners['profile_message'])->toBe('Profil belum lengkap.');
    expect(json_encode($banners, JSON_THROW_ON_ERROR))->not->toContain('url');
    expect(json_encode($banners, JSON_THROW_ON_ERROR))->not->toContain('link');
});

test('marks profile complete without hiding unconfigured sections', function () {
    $status = new ConfigurationStatus(profileComplete: true);

    expect($status->profileComplete)->toBeTrue();
    expect($status->banners()['profile_incomplete'])->toBeFalse();
    expect($status->banners()['profile_message'])->toBeNull();
    expect($status->banners()['sections'])->toHaveCount(2);
    expect($status->jobNotifications)->toBeFalse();
});

test('exposes explicit fields for UI props', function () {
    $status = new ConfigurationStatus;

    expect($status->toArray())->toBe([
        'llm_configured' => false,
        'email_configured' => false,
        'profile_complete' => false,
        'release_gate_validated' => false,
        'notifications_operational' => false,
        'job_notifications' => false,
        'banners' => $status->banners(),
    ]);
});
