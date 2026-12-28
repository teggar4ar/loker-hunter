<?php

namespace Database\Factories;

use App\Models\SettingVersion;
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
        $snapshot = [
            'operational.ai_daily_cap' => 100,
            'operational.budget_cap_usd' => '15.00',
            'operational.budget_target_usd' => '10.00',
            'operational.budget_warning_pct' => 80,
            'operational.crawl_frequency_hours' => 6,
        ];

        return [
            'snapshot' => $snapshot,
            'snapshot_hash' => hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)),
            'rules_hash' => hash('sha256', 'rules:v1'),
        ];
    }
}
