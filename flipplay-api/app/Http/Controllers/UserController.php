<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCollectionRequest;
use App\Http\Requests\UpdateProgressRequest;
use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    /** GET /api/users */
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::withCount('media')->paginate(10));
    }

    /** GET /api/users/{user} */
    public function show(User $user): UserResource
    {
        $user->loadCount('media');

        return new UserResource($user);
    }

    /** GET /api/users/{user}/collection - media milik user beserta progress */
    public function collection(User $user): AnonymousResourceCollection
    {
        $media = $user->media()->orderBy('title')->paginate(10);

        return MediaResource::collection($media)->additional([
            'user' => ['id' => $user->id, 'name' => $user->name],
        ]);
    }

    /** POST /api/users/{user}/collection  body: { "media_id": 1 } */
    public function addToCollection(AddToCollectionRequest $request, User $user): JsonResponse
    {
        $media = Media::findOrFail($request->validated('media_id'));

        if ($this->inCollection($user, $media)) {
            return response()->json(['message' => 'Media is already in the collection'], 409);
        }

        $user->media()->attach($media->id);

        return (new MediaResource($user->media()->find($media->id)))
            ->additional(['message' => 'Media added to collection successfully'])
            ->response()
            ->setStatusCode(201);
    }

    /** PATCH /api/users/{user}/collection/{media}  body: { "progress": 12 } */
    public function updateProgress(UpdateProgressRequest $request, User $user, Media $media): JsonResponse|MediaResource
    {
        if (! $this->inCollection($user, $media)) {
            return response()->json(['message' => 'Media is not in this user\'s collection'], 404);
        }

        $user->media()->updateExistingPivot($media->id, [
            'progress' => $request->validated('progress'),
        ]);

        return new MediaResource($user->media()->find($media->id));
    }

    /** DELETE /api/users/{user}/collection/{media} */
    public function removeFromCollection(User $user, Media $media): JsonResponse
    {
        if (! $this->inCollection($user, $media)) {
            return response()->json(['message' => 'Media is not in this user\'s collection'], 404);
        }

        $user->media()->detach($media->id);

        return response()->json(['message' => 'Media removed from collection successfully']);
    }

    private function inCollection(User $user, Media $media): bool
    {
        return $user->media()->wherePivot('media_id', $media->id)->exists();
    }
}
