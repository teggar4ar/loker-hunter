<?php

namespace Database\Factories;

use App\Models\SetupCode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SetupCode>
 */
class SetupCodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code_hash' => hash('sha256', Str::random(32)),
            'purpose' => 'create_account',
            'used_at' => null,
        ];
    }
}
