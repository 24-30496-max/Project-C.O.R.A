<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentCommand extends Model
{
    protected $fillable = ['device_id', 'equipment_id', 'action', 'requested_by', 'status', 'note'];

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime', 'applied_at' => 'datetime'];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
