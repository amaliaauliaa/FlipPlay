<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCollectionRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateProgressRequest;
use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    // ---------------------------------------------------------------
    // CRUD User
    // ---------------------------------------------------------------

    /** GET /api/users  (opsional: ?search=budi) */
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->search($request->string('search')->trim()->toString())
            ->withCount('media')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /** POST /api/users */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    /** GET /api/users/{user} */
    public function show(User $user): UserResource
    {
        $user->loadCount('media');

        return new UserResource($user);
    }

    /** PATCH /api/users/{user} */
    public function update(StoreUserRequest $request, User $user): UserResource
    {
        $user->update($request->validated());

        return new UserResource($user);
    }

    /** DELETE /api/users/{user} */
    public function destroy(User $user): JsonResponse
    {
        $user->delete(); // koleksinya ikut terhapus (cascadeOnDelete di pivot)

        return response()->json(['message' => 'User deleted successfully']);
    }

    // ---------------------------------------------------------------
    // Koleksi media milik user (custom actions)
    // ---------------------------------------------------------------

    /** GET /api/users/{user}/collection  (opsional: ?search=monster ?type=anime) */
    public function collection(Request $request, User $user): AnonymousResourceCollection
    {
        $media = $user->media()
            ->search($request->string('search')->trim()->toString())
            ->ofType($request->string('type')->toString())
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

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
