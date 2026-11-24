<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MediaController extends Controller
{
    /**
     * GET /api/media
     * Query opsional: ?search=titan  ?type=anime  ?with_users=1  ?page=2
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $media = Media::query()
            ->search($request->string('search')->trim()->toString())
            ->ofType($request->string('type')->toString())
            ->withCount('users')
            ->when($request->boolean('with_users'), fn ($query) => $query->with('users')) // eager loading
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /** POST /api/media */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))->response()->setStatusCode(201);
    }

    /** GET /api/media/{media} - detail + user yang memasukkannya ke koleksi */
    public function show(Media $media): MediaResource
    {
        $media->load('users')->loadCount('users');

        return new MediaResource($media);
    }

    /** PATCH /api/media/{media} */
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return new MediaResource($media);
    }

    /** DELETE /api/media/{media} */
    public function destroy(Media $media): JsonResponse
    {
        $media->delete(); // baris pivot ikut terhapus (cascadeOnDelete)

        return response()->json(['message' => 'Media deleted successfully']);
    }
}
