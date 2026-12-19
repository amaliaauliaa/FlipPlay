<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    public const TYPES = ['anime', 'drama', 'manga', 'novel'];

    // "media" bentuk jamak dan tunggalnya sama, jadi nama tabel ditulis eksplisit
    protected $table = 'media';

    protected $fillable = ['title', 'type', 'genres', 'score', 'total_units', 'creator', 'poster_path'];

    protected function casts(): array
    {
        return [
            'genres' => 'array',
            'score' => 'float',
            'total_units' => 'integer',
        ];
    }

    // ---------- Relationship (many-to-many lewat pivot media_user) ----------

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('progress')
            ->withTimestamps();
    }

    // ---------- Mutator & Accessor ----------

    // Mutator: judul di-trim sebelum disimpan
    protected function title(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => trim($value));
    }

    // Accessor: URL publik poster (null kalau belum ada poster).
    // asset() memakai host/port dari request, jadi tetap benar di 127.0.0.1:8000
    protected function posterUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->poster_path ? asset('storage/' . $this->poster_path) : null
        );
    }

    // Accessor: sama seperti getType() di Modul 3
    protected function typeLabel(): Attribute
    {
        return Attribute::make(get: fn (): string => match ($this->type) {
            'novel' => 'Light Novel',
            default => ucfirst((string) $this->type),
        });
    }

    // Accessor: sama seperti getUnitName() di Modul 3
    protected function unitName(): Attribute
    {
        return Attribute::make(get: fn (): string => match ($this->type) {
            'anime', 'drama' => 'episodes',
            'manga' => 'chapters',
            default => 'volumes',
        });
    }

    // Accessor: sama seperti getActionVerb() di Modul 3
    protected function actionVerb(): Attribute
    {
        return Attribute::make(get: fn (): string => match ($this->type) {
            'anime', 'drama' => 'Watch',
            default => 'Read',
        });
    }

    // ---------- Query scope ----------

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        return $query->when($keyword !== '', fn (Builder $q) => $q->where('title', 'like', "%{$keyword}%"));
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->when($type !== '', fn (Builder $q) => $q->where('type', $type));
    }
}
