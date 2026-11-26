<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    public const TYPES = ['question' => 'Question', 'feedback' => 'Feedback', 'bug' => 'Report a problem', 'other' => 'Something else'];

    protected $fillable = ['user_id', 'name', 'email', 'type', 'subject', 'message', 'ip_hash'];
}
