<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property array<array-key, mixed> $snapshot
 * @property string $snapshot_hash
 * @property string $rules_hash
 * @property Carbon|null $created_at
 */
#[Fillable(['snapshot', 'snapshot_hash', 'rules_hash'])]
class SettingVersion extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
        ];
    }
}
