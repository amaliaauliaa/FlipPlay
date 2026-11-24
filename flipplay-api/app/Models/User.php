<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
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
            'password' => 'hashed', // password otomatis di-hash saat disimpan
        ];
    }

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
