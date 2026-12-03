<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimonial extends Model
{
    protected $fillable = [
        'user_id',
        'author_name',
        'author_email',
        'author_role',
        'name',
        'role_title',
        'body',
        'consent_given',
        'is_approved',
    ];

    protected function casts(): array
    {
        return [
            'is_sample' => 'boolean',
            'consent_given' => 'boolean',
            'is_approved' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
