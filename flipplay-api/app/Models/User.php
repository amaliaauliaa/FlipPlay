<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_CREATOR = 'creator';
    public const ROLES = [self::ROLE_USER, self::ROLE_CREATOR];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Nilai awal supaya role selalu terisi walau tidak dikirim saat create
    protected $attributes = [
        'role' => self::ROLE_USER,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', // password otomatis di-hash saat disimpan
        ];
    }

    // ---------- JWTSubject (wajib untuk tymon/jwt-auth) ----------

    // Nilai yang disimpan di klaim "sub" pada payload token
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    // Klaim tambahan di payload token
    public function getJWTCustomClaims(): array
    {
        return ['role' => $this->role];
    }

    // ---------- Role ----------

    public function isCreator(): bool
    {
        return $this->role === self::ROLE_CREATOR;
    }

    // ---------- Relationship ----------

    // Koleksi media milik user (many-to-many), progress disimpan di tabel pivot
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class)
            ->withPivot('progress')
            ->withTimestamps();
    }

    // Query scope: cari berdasarkan nama atau email
    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        return $query->when($keyword !== '', fn (Builder $q) => $q->where(
            fn (Builder $w) => $w->where('name', 'like', "%{$keyword}%")
                ->orWhere('email', 'like', "%{$keyword}%")
        ));
    }
}
