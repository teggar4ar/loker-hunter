<?php

use App\Settings\SettingDefinitions;

test('defines the five operational M1 keys with metadata', function () {
    $definitions = SettingDefinitions::definitions();

    expect(array_keys($definitions))->toBe([
        'operational.crawl_frequency_hours',
        'operational.ai_daily_cap',
        'operational.budget_target_usd',
        'operational.budget_cap_usd',
        'operational.budget_warning_pct',
    ]);

    expect($definitions['operational.crawl_frequency_hours'])->toMatchArray([
        'section' => 'operational',
        'level' => 'M',
        'type' => 'integer',
        'default' => 6,
        'min' => 1,
        'max' => 24,
        'label' => 'Frekuensi cek crawl',
        'unit' => 'jam',
    ]);
    expect($definitions['operational.ai_daily_cap'])->toMatchArray([
        'type' => 'integer',
        'default' => 100,
        'min' => 1,
        'max' => 100,
    ]);
    expect($definitions['operational.budget_target_usd'])->toMatchArray([
        'type' => 'decimal',
        'default' => '10.00',
        'min' => '0.01',
        'max' => '1000.00',
    ]);
    expect($definitions['operational.budget_cap_usd'])->toMatchArray([
        'type' => 'decimal',
        'default' => '15.00',
        'min' => '0.01',
        'max' => '1000.00',
    ]);
    expect($definitions['operational.budget_warning_pct'])->toMatchArray([
        'type' => 'integer',
        'default' => 80,
        'min' => 1,
        'max' => 99,
    ]);
});

test('returns section keys, defaults, and section labels', function () {
    $keys = SettingDefinitions::keysForSection('operational');

    expect($keys)->toHaveCount(5);
    expect(SettingDefinitions::defaults())->toBe([
        'operational.crawl_frequency_hours' => 6,
        'operational.ai_daily_cap' => 100,
        'operational.budget_target_usd' => '10.00',
        'operational.budget_cap_usd' => '15.00',
        'operational.budget_warning_pct' => 80,
    ]);
    expect(SettingDefinitions::sectionLabel('operational'))->toBe('Operasional');
    expect(SettingDefinitions::sections())->toBe(['operational' => 'Operasional']);
});

test('detects unknown and foreign keys', function () {
    expect(SettingDefinitions::has('operational.ai_daily_cap'))->toBeTrue();
    expect(SettingDefinitions::has('notify.threshold'))->toBeFalse();
    expect(SettingDefinitions::unknownKeys([
        'operational.ai_daily_cap',
        'notify.threshold',
        42,
    ], 'operational'))->toBe(['notify.threshold', 42]);
    expect(SettingDefinitions::unknownKeys(['operational.ai_daily_cap'], 'lain'))->toBe(['operational.ai_daily_cap']);
});

test('defines cross-field relations for the operational section', function () {
    expect(SettingDefinitions::relations())->toBe([
        [
            'type' => 'lte',
            'left' => 'operational.budget_target_usd',
            'right' => 'operational.budget_cap_usd',
        ],
        [
            'type' => 'lt',
            'left' => 'operational.budget_warning_pct',
            'right' => 100,
        ],
    ]);
});
