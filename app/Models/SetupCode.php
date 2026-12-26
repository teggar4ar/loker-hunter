<?php

namespace App\Models;

use Database\Factories\SetupCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code_hash
 * @property string $purpose
 * @property Carbon|null $created_at
 * @property Carbon|null $used_at
 */
#[Fillable(['code_hash', 'purpose', 'used_at'])]
class SetupCode extends Model
{
    /** @use HasFactory<SetupCodeFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }
}
