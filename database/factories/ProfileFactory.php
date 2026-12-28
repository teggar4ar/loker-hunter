<?php

namespace Database\Factories;

use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'birth_year' => null,
            'domicile' => null,
            'target_positions' => ['backend'],
            'target_fields' => [],
            'preferences' => [],
            'certifications_none' => false,
        ];
    }
}
