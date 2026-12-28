<?php

namespace App\Models;

use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $birth_year
 * @property string|null $domicile
 * @property array<array-key, mixed> $target_positions
 * @property array<array-key, mixed> $target_fields
 * @property array<array-key, mixed> $preferences
 * @property bool $certifications_none
 * @property int $current_version
 * @property string|null $profile_hash
 * @property bool $is_complete
 * @property Carbon|null $ever_complete_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'birth_year',
    'domicile',
    'target_positions',
    'target_fields',
    'preferences',
    'certifications_none',
])]
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_year' => 'integer',
            'target_positions' => 'array',
            'target_fields' => 'array',
            'preferences' => 'array',
            'certifications_none' => 'boolean',
            'current_version' => 'integer',
            'is_complete' => 'boolean',
            'ever_complete_at' => 'datetime',
        ];
    }
}
