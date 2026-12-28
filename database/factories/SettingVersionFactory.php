<?php

namespace Database\Factories;

use App\Models\SettingVersion;
use App\Settings\SettingsSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SettingVersion>
 */
class SettingVersionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $snapshot = SettingsSnapshot::fromOverrides();

        return [
            'snapshot' => $snapshot->values,
            'snapshot_hash' => $snapshot->snapshotHash,
            'rules_hash' => $snapshot->rulesHash,
        ];
    }
}
