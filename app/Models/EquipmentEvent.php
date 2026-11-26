<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['equipment_id', 'is_on', 'source', 'user_id'];

    protected function casts(): array
    {
        return ['is_on' => 'boolean'];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
