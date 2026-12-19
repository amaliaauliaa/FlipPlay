<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,

            // muncul saat user diambil lewat media->users (pivot dimuat)
            'progress' => $this->whenPivotLoaded('media_user', fn () => $this->pivot->progress),
            'added_at' => $this->whenPivotLoaded('media_user', fn () => $this->pivot->created_at),

            // muncul saat loadCount('media') / withCount('media') dipakai
            'collection_count' => $this->whenCounted('media'),
        ];
    }
}
