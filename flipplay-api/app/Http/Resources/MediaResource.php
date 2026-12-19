<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'type_label' => $this->type_label,
            'genres' => $this->genres ?? [],
            'score' => $this->score,
            'total_units' => $this->total_units,
            'unit_name' => $this->unit_name,
            'action' => $this->action_verb,
            'creator' => $this->creator,

            // path di storage dan URL publiknya (null kalau belum ada poster)
            'poster_path' => $this->poster_path,
            'poster_url' => $this->poster_url,

            // hanya muncul kalau media diambil lewat koleksi user (pivot dimuat)
            'progress' => $this->whenPivotLoaded('media_user', fn () => $this->pivot->progress),
            'added_at' => $this->whenPivotLoaded('media_user', fn () => $this->pivot->created_at),

            // hanya muncul kalau relasi / count dimuat (eager loading)
            'collected_by_count' => $this->whenCounted('users'),
            'users' => UserResource::collection($this->whenLoaded('users')),
        ];
    }
}
