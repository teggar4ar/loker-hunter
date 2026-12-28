<?php

use App\Models\Profile;
use App\Models\Setting;
use App\Models\SettingVersion;
use App\Models\User;
use App\Settings\SecretWriter;
use App\Settings\SettingDefinitions;
use App\Settings\SettingsSnapshot;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

describe('edit', function () {
    test('shows defaults without any settings rows', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.operational.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/operational', false)
                ->where('values', [
                    'operational.ai_daily_cap' => 100,
                    'operational.budget_cap_usd' => '15.00',
                    'operational.budget_target_usd' => '10.00',
                    'operational.budget_warning_pct' => 80,
                    'operational.crawl_frequency_hours' => 6,
                ])
                ->where('overrides', [])
                ->has('definitions', 5)
                ->where('definitions.0.key', SettingDefinitions::KEY_CRAWL_FREQUENCY_HOURS)
                ->where('definitions.0.label', 'Frekuensi cek crawl')
                ->where('definitions.0.unit', 'jam')
                ->where('definitions.0.default', 6)
                ->where('definitions.0.min', 1)
                ->where('definitions.0.max', 24)
                ->where('status.llm_configured', false)
                ->where('status.email_configured', false)
                ->where('status.profile_complete', false)
                ->where('status.release_gate_validated', false)
                ->where('status.notifications_operational', false)
                ->where('status.job_notifications', false)
                ->where('status.banners.sections.0.key', 'llm')
                ->where('status.banners.sections.0.label', 'LLM')
                ->where('status.banners.sections.0.message', 'Bagian LLM belum dikonfigurasi.')
                ->where('status.banners.sections.1.key', 'email')
                ->where('status.banners.sections.1.label', 'Email')
                ->where('status.banners.sections.1.message', 'Bagian email belum dikonfigurasi.')
                ->where('status.banners.profile_incomplete', true)
                ->where('status.banners.profile_message', 'Profil belum lengkap.')
                ->missing('snapshot_hash')
                ->missing('rules_hash')
                ->missing('snapshotHash')
                ->missing('rulesHash'),
            );

        expect(Setting::query()->count())->toBe(0);
        expect(SettingVersion::query()->count())->toBe(0);
    });

    test('reflects profile completeness', function () {
        $user = User::factory()->create();
        $profile = Profile::factory()->create();
        Profile::query()->whereKey($profile->id)->update(['is_complete' => true]);

        $this->actingAs($user)
            ->get(route('settings.operational.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('status.profile_complete', true)
                ->where('status.banners.profile_incomplete', false)
                ->where('status.banners.profile_message', null),
            );
    });

    test('never exposes secrets or hashes', function () {
        $user = User::factory()->create();
        $plaintext = 'sk-super-rahasia-halaman';
        (new SecretWriter)->put('llm:api_key', $plaintext);
        $ciphertext = DB::table('secrets')->where('key', 'llm:api_key')->value('ciphertext');

        $response = $this->actingAs($user)
            ->get(route('settings.operational.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/operational', false)
                ->missing('secrets')
                ->missing('snapshot_hash')
                ->missing('rules_hash'),
            );

        expect($response->getContent())->not->toContain($plaintext);
        expect(is_string($ciphertext) ? $ciphertext : '')->not->toBe('');
        expect($response->getContent())->not->toContain((string) $ciphertext);
    });
});

describe('update', function () {
    test('saving valid operational settings stores only overrides and writes one version', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->put(route('settings.operational.update'), [
                SettingDefinitions::KEY_CRAWL_FREQUENCY_HOURS => '12',
                SettingDefinitions::KEY_AI_DAILY_CAP => '100',
                SettingDefinitions::KEY_BUDGET_TARGET_USD => '10.00',
                SettingDefinitions::KEY_BUDGET_CAP_USD => '20',
                SettingDefinitions::KEY_BUDGET_WARNING_PCT => '90',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Setelan operasional disimpan.')
            ->assertRedirect(route('settings.operational.edit'));

        $overrides = [
            'operational.budget_cap_usd' => '20.00',
            'operational.budget_warning_pct' => 90,
            'operational.crawl_frequency_hours' => 12,
        ];

        expect(Setting::query()->orderBy('key')->pluck('value', 'key')->all())->toBe($overrides);
        expect(SettingVersion::query()->count())->toBe(1);

        $snapshot = SettingsSnapshot::fromOverrides($overrides);
        $version = SettingVersion::query()->firstOrFail();

        expect($version->snapshot)->toBe($snapshot->values);
        expect($version->snapshot_hash)->toBe($snapshot->snapshotHash);
        expect($version->rules_hash)->toBe($snapshot->rulesHash);
    });

    test('shares saved status flash with the next page visit', function () {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->put(route('settings.operational.update'), [
                SettingDefinitions::KEY_AI_DAILY_CAP => '50',
            ])
            ->assertSessionHasNoErrors();
        $this->get(route('settings.operational.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.status', 'Setelan operasional disimpan.'),
            );
    });

    test('saving a value equal to its default removes the override and writes one version', function () {
        $user = User::factory()->create();
        Setting::factory()->create(['key' => SettingDefinitions::KEY_AI_DAILY_CAP, 'value' => 50]);
        Setting::factory()->create(['key' => SettingDefinitions::KEY_BUDGET_CAP_USD, 'value' => '20.00']);

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->put(route('settings.operational.update'), [
                SettingDefinitions::KEY_AI_DAILY_CAP => '100',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('settings.operational.edit'));

        expect(Setting::query()->orderBy('key')->pluck('value', 'key')->all())->toBe([
            'operational.budget_cap_usd' => '20.00',
        ]);
        expect(SettingVersion::query()->count())->toBe(1);
    });

    test('saving a no-op valid payload still writes one version', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->put(route('settings.operational.update'), [
                SettingDefinitions::KEY_AI_DAILY_CAP => '100',
            ])
            ->assertSessionHasNoErrors();

        expect(Setting::query()->count())->toBe(0);
        expect(SettingVersion::query()->count())->toBe(1);
    });

    test('saving ignores framework control fields in the payload', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->put(route('settings.operational.update'), [
                '_token' => $this->csrfToken,
                '_method' => 'PUT',
                SettingDefinitions::KEY_AI_DAILY_CAP => '50',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('settings.operational.edit'));

        expect(Setting::query()->orderBy('key')->pluck('value', 'key')->all())->toBe([
            'operational.ai_daily_cap' => 50,
        ]);
    });

    test('saving rejects invalid payloads without changing settings or versions', function (array $payload, string $field, string $message) {
        $user = User::factory()->create();
        Setting::factory()->create(['key' => SettingDefinitions::KEY_AI_DAILY_CAP, 'value' => 50]);
        SettingVersion::factory()->create();
        $versionsBefore = SettingVersion::query()->count();

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->put(route('settings.operational.update'), $payload)
            ->assertSessionHasErrors([$field => $message])
            ->assertRedirect(route('settings.operational.edit'));

        expect(Setting::query()->orderBy('key')->pluck('value', 'key')->all())->toBe([
            'operational.ai_daily_cap' => 50,
        ]);
        expect(SettingVersion::query()->count())->toBe($versionsBefore);
    })->with([
        'integer type non numeric' => [
            [SettingDefinitions::KEY_AI_DAILY_CAP => 'banyak'],
            SettingDefinitions::KEY_AI_DAILY_CAP,
            'Harus berupa bilangan bulat.',
        ],
        'integer below range' => [
            [SettingDefinitions::KEY_CRAWL_FREQUENCY_HOURS => '0'],
            SettingDefinitions::KEY_CRAWL_FREQUENCY_HOURS,
            'Harus antara 1 dan 24.',
        ],
        'warning at 100' => [
            [SettingDefinitions::KEY_BUDGET_WARNING_PCT => '100'],
            SettingDefinitions::KEY_BUDGET_WARNING_PCT,
            'Harus antara 1 dan 99.',
        ],
        'unknown key' => [
            ['operational.unknown' => '1'],
            'operational.unknown',
            'Kunci pengaturan tidak dikenal.',
        ],
    ]);

    test('saving rejects target above cap with per-field errors', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->put(route('settings.operational.update'), [
                SettingDefinitions::KEY_BUDGET_TARGET_USD => '20.00',
                SettingDefinitions::KEY_BUDGET_CAP_USD => '15.00',
            ])
            ->assertSessionHasErrors([
                SettingDefinitions::KEY_BUDGET_TARGET_USD => 'Target biaya bulanan tidak boleh melebihi cap biaya bulanan.',
                SettingDefinitions::KEY_BUDGET_CAP_USD => 'Cap biaya bulanan tidak boleh lebih kecil dari target biaya bulanan.',
            ]);

        expect(Setting::query()->count())->toBe(0);
        expect(SettingVersion::query()->count())->toBe(0);
    });

    test('saving relation is checked against effective values including existing overrides', function () {
        $user = User::factory()->create();
        Setting::factory()->create(['key' => SettingDefinitions::KEY_BUDGET_TARGET_USD, 'value' => '30.00']);

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->put(route('settings.operational.update'), [
                SettingDefinitions::KEY_BUDGET_CAP_USD => '20.00',
            ])
            ->assertSessionHasErrors([
                SettingDefinitions::KEY_BUDGET_CAP_USD => 'Cap biaya bulanan tidak boleh lebih kecil dari target biaya bulanan.',
                SettingDefinitions::KEY_BUDGET_TARGET_USD => 'Target biaya bulanan tidak boleh melebihi cap biaya bulanan.',
            ]);

        expect(Setting::query()->orderBy('key')->pluck('value', 'key')->all())->toBe([
            'operational.budget_target_usd' => '30.00',
        ]);
        expect(SettingVersion::query()->count())->toBe(0);
    });

    test('rejects a missing csrf token with 419', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withoutHeader('X-CSRF-TOKEN')
            ->put(route('settings.operational.update'), [
                SettingDefinitions::KEY_AI_DAILY_CAP => '50',
            ])
            ->assertStatus(419);

        expect(Setting::query()->count())->toBe(0);
        expect(SettingVersion::query()->count())->toBe(0);
    });
});

describe('reset', function () {
    test('resetting a key removes its override and writes one version', function () {
        $user = User::factory()->create();
        Setting::factory()->create(['key' => SettingDefinitions::KEY_AI_DAILY_CAP, 'value' => 50]);
        Setting::factory()->create(['key' => SettingDefinitions::KEY_BUDGET_CAP_USD, 'value' => '20.00']);

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->delete(route('settings.operational.reset', ['key' => SettingDefinitions::KEY_AI_DAILY_CAP]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Setelan operasional direset.')
            ->assertRedirect(route('settings.operational.edit'));

        expect(Setting::query()->orderBy('key')->pluck('value', 'key')->all())->toBe([
            'operational.budget_cap_usd' => '20.00',
        ]);
        expect(SettingVersion::query()->count())->toBe(1);

        $snapshot = SettingsSnapshot::fromOverrides(['operational.budget_cap_usd' => '20.00']);
        $version = SettingVersion::query()->firstOrFail();

        expect($version->snapshot)->toBe($snapshot->values);
        expect($version->snapshot_hash)->toBe($snapshot->snapshotHash);
        expect($version->rules_hash)->toBe($snapshot->rulesHash);
    });

    test('resetting an already default key still writes one version', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->delete(route('settings.operational.reset', ['key' => SettingDefinitions::KEY_AI_DAILY_CAP]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('settings.operational.edit'));

        expect(Setting::query()->count())->toBe(0);
        expect(SettingVersion::query()->count())->toBe(1);
    });

    test('resetting a key whose default breaks a relation is rejected', function () {
        $user = User::factory()->create();
        Setting::factory()->create(['key' => SettingDefinitions::KEY_BUDGET_TARGET_USD, 'value' => '20.00']);
        Setting::factory()->create(['key' => SettingDefinitions::KEY_BUDGET_CAP_USD, 'value' => '25.00']);

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->delete(route('settings.operational.reset', ['key' => SettingDefinitions::KEY_BUDGET_CAP_USD]))
            ->assertSessionHasErrors([
                SettingDefinitions::KEY_BUDGET_CAP_USD => 'Cap biaya bulanan tidak boleh lebih kecil dari target biaya bulanan.',
                SettingDefinitions::KEY_BUDGET_TARGET_USD => 'Target biaya bulanan tidak boleh melebihi cap biaya bulanan.',
            ])
            ->assertRedirect(route('settings.operational.edit'));

        expect(Setting::query()->orderBy('key')->pluck('value', 'key')->all())->toBe([
            'operational.budget_cap_usd' => '25.00',
            'operational.budget_target_usd' => '20.00',
        ]);
        expect(SettingVersion::query()->count())->toBe(0);
    });

    test('resetting an unknown or foreign key is rejected', function (string $key) {
        $user = User::factory()->create();
        Setting::factory()->create(['key' => SettingDefinitions::KEY_AI_DAILY_CAP, 'value' => 50]);

        $this->actingAs($user)
            ->from(route('settings.operational.edit'))
            ->delete(route('settings.operational.reset', ['key' => $key]))
            ->assertNotFound();

        expect(Setting::query()->count())->toBe(1);
        expect(SettingVersion::query()->count())->toBe(0);
    })->with([
        'operational.unknown',
        'notifications.email_enabled',
        'ai_daily_cap',
    ]);

    test('rejects a cross-origin request with 403', function () {
        $user = User::factory()->create();
        Setting::factory()->create(['key' => SettingDefinitions::KEY_AI_DAILY_CAP, 'value' => 50]);

        $this->actingAs($user)
            ->withHeader('Origin', 'https://evil.example')
            ->delete(route('settings.operational.reset', ['key' => SettingDefinitions::KEY_AI_DAILY_CAP]))
            ->assertForbidden();

        expect(Setting::query()->count())->toBe(1);
        expect(SettingVersion::query()->count())->toBe(0);
    });
});

test('guests are redirected to login on operational settings mutations', function () {
    $this->put(route('settings.operational.update'), [
        SettingDefinitions::KEY_AI_DAILY_CAP => '50',
    ])->assertRedirect(route('login'));

    $this->delete(route('settings.operational.reset', ['key' => SettingDefinitions::KEY_AI_DAILY_CAP]))
        ->assertRedirect(route('login'));

    expect(Setting::query()->count())->toBe(0);
    expect(SettingVersion::query()->count())->toBe(0);
});
