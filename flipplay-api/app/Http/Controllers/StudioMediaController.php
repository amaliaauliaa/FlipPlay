<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Creator Studio: CRUD media + upload poster. Hanya role creator
 * (dijaga di routes/api.php: auth:api + role:creator).
 *
 * index() dan show() diwarisi dari MediaController (inheritance seperti Modul 3).
 */
class StudioMediaController extends MediaController
{
    /** POST /api/studio/media  (JSON atau multipart/form-data dengan field "poster") */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        // "poster" adalah file, bukan kolom database, jadi dikeluarkan dari data
        $data = $request->safe()->except('poster');

        if ($request->hasFile('poster')) {
            // disimpan di storage/app/public/posters, yang dicatat di DB hanya path-nya
            $data['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

        $media = Media::create($data);

        return (new MediaResource($media))->response()->setStatusCode(201);
    }

    /**
     * PATCH /api/studio/media/{media}
     * Catatan: PHP tidak membaca multipart pada PATCH asli. Untuk kirim file,
     * pakai POST dengan field tambahan _method=PATCH.
     */
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $data = $request->safe()->except('poster');

        if ($request->hasFile('poster')) {
            // hapus poster lama supaya storage tidak menumpuk
            if ($media->poster_path) {
                Storage::disk('public')->delete($media->poster_path);
            }
            $data['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

        $media->update($data);

        return new MediaResource($media);
    }

    /** DELETE /api/studio/media/{media} */
    public function destroy(Media $media): JsonResponse
    {
        if ($media->poster_path) {
            Storage::disk('public')->delete($media->poster_path);
        }

        $media->delete(); // baris pivot ikut terhapus (cascadeOnDelete)

        return response()->json(['message' => 'Media deleted successfully']);
    }
}
