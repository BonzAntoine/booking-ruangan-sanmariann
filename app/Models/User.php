<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'username',
    'email',
    'no_wa',
    'kategori',
    'nama_unit',
    'role',
    'status',
    'rejection_reason',
    'verified_by',
    'verified_at',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const KATEGORI_LIST = [
        'BGKP',
        'DPP',
        'Kategorial',
        'Komunitas',
        'Lingkungan',
        'Sekretariat',
        'Seksi',
        'Wilayah',
    ];

    public const ROLE_ADMIN = 'admin';
    public const ROLE_SEKRETARIAT = 'sekretariat';
    public const ROLE_USER = 'user';

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_REJECTED = 'rejected';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSekretariat(): bool
    {
        return $this->role === self::ROLE_SEKRETARIAT;
    }

    public function canApprove(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SEKRETARIAT], true);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public static function isSanmariannEmail(string $email): bool
    {
        return str_ends_with(strtolower(trim($email)), '@sanmariann.org');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
