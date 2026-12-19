<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_OWNER = 'owner';   // Owner/Admin
    public const ROLE_STAFF = 'staff';   // Farm Staff

    // role and is_approved are NOT mass-assignable on purpose.
    protected $fillable = ['name', 'email', 'password', 'preferences'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_approved' => 'boolean',
            'sms_alerts' => 'boolean',
            'preferences' => 'array',
            'password_change_otp_expires_at' => 'datetime',
            'password_change_otp_sent_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isOwner(): bool
    {
        return in_array($this->role, [self::ROLE_OWNER, self::ROLE_SUPER_ADMIN], true);
    }

    /** Approved Farm Staff, Owner/Admin, or Super Admin. Newly registered members wait for approval. */
    public function canUseDashboard(): bool
    {
        return $this->is_approved && in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_OWNER, self::ROLE_STAFF], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_OWNER => 'Owner/Admin',
            default => 'Farm Staff',
        };
    }

    public function pref(string $key, mixed $default = null): mixed
    {
        return data_get($this->preferences ?? [], $key, $default);
    }

    public function pageViews(): HasMany
    {
        return $this->hasMany(PageView::class);
    }
}
