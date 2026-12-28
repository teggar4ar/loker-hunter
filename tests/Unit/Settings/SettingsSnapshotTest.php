<?php

use App\Settings\SettingsSnapshot;

test('builds a deterministic snapshot from defaults', function () {
    $snapshot = SettingsSnapshot::fromOverrides();

    expect($snapshot->values)->toBe([
        'operational.ai_daily_cap' => 100,
        'operational.budget_cap_usd' => '15.00',
        'operational.budget_target_usd' => '10.00',
        'operational.budget_warning_pct' => 80,
        'operational.crawl_frequency_hours' => 6,
    ]);
    expect($snapshot->get('operational.ai_daily_cap'))->toBe(100);
    expect($snapshot->get('operational.budget_target_usd'))->toBe('10.00');
    expect($snapshot->snapshotHash)->toBe(hash('sha256', json_encode($snapshot->values, JSON_THROW_ON_ERROR)));
    expect($snapshot->rulesHash)->toBe(hash('sha256', '{"rules_version":"1","s_values":[]}'));
});

test('applies overrides and ignores insertion order for the hash', function () {
    $first = SettingsSnapshot::fromOverrides([
        'operational.ai_daily_cap' => 50,
        'operational.budget_cap_usd' => '20.00',
    ]);
    $second = SettingsSnapshot::fromOverrides([
        'operational.budget_cap_usd' => '20.00',
        'operational.ai_daily_cap' => 50,
    ]);

    expect($first->get('operational.ai_daily_cap'))->toBe(50);
    expect($first->get('operational.budget_cap_usd'))->toBe('20.00');
    expect($first->values)->toBe($second->values);
    expect($first->snapshotHash)->toBe($second->snapshotHash);
    expect($first->snapshotHash)->not->toBe(SettingsSnapshot::fromOverrides()->snapshotHash);
});

test('changing operational values changes snapshot hash but not rules hash', function () {
    $defaults = SettingsSnapshot::fromOverrides();
    $changed = SettingsSnapshot::fromOverrides(['operational.crawl_frequency_hours' => 12]);

    expect($changed->snapshotHash)->not->toBe($defaults->snapshotHash);
    expect($changed->rulesHash)->toBe($defaults->rulesHash);
    expect($changed->rulesHash)->toBe(SettingsSnapshot::rulesHash());
});

test('serializes values and hashes explicitly', function () {
    $snapshot = SettingsSnapshot::fromOverrides();

    $expected = [
        'values' => $snapshot->values,
        'snapshot_hash' => $snapshot->snapshotHash,
        'rules_hash' => $snapshot->rulesHash,
    ];

    expect($snapshot->toArray())->toBe($expected);
    expect(json_decode(json_encode($snapshot, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR))->toBe($expected);
});

test('rejects unknown setting keys', function () {
    expect(fn () => SettingsSnapshot::fromOverrides(['notify.threshold' => 70]))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => SettingsSnapshot::fromOverrides()->get('notify.threshold'))
        ->toThrow(InvalidArgumentException::class);
});
