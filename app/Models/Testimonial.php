<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = ['user_id', 'name', 'role_title', 'body', 'consent_given'];

    protected function casts(): array
    {
        return ['is_sample' => 'boolean', 'consent_given' => 'boolean'];
    }
}
