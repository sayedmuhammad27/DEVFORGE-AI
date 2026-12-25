<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'role',
        'title',
        'is_active',
        'last_login_at',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isDirector(): bool
    {
        return $this->role === 'human_director';
    }

    public function canApproveLevel(int $level): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return match ($level) {
            1 => true,
            2 => in_array($this->role, ['human_director', 'admin'], true),
            3 => $this->role === 'human_director',
            default => false,
        };
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = array_map(fn (string $p): string => strtoupper(substr($p, 0, 1)), array_slice($parts, 0, 2));

        return implode('', $letters) ?: 'HD';
    }
}
