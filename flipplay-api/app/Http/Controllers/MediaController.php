<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Katalog publik (tanpa login): hanya membaca.
 * Tambah/ubah/hapus ada di StudioMediaController (khusus creator).
 */
class MediaController extends Controller
{
    /**
     * GET /api/media
     * Query opsional:
     *   ?search=titan   cari judul
     *   ?type=anime     filter tipe (anime, drama, manga, novel)
     *   ?sort=title     urut A-Z (default: terbaru dulu, supaya konten baru langsung tampil di halaman 1)
     *   ?with_users=1   sertakan user yang mengoleksi (eager loading)
     *   ?page=2         halaman
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $media = Media::query()
            ->search($request->string('search')->trim()->toString())
            ->ofType($request->string('type')->toString())
            ->withCount('users')
            ->when($request->boolean('with_users'), fn ($query) => $query->with('users')) // eager loading
            ->when(
                $request->string('sort')->toString() === 'title',
                fn ($query) => $query->orderBy('title'),
                fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id')
            )
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /** GET /api/media/{media} - detail + user yang memasukkannya ke koleksi */
    public function show(Media $media): MediaResource
    {
        $media->load('users')->loadCount('users');

        return new MediaResource($media);
    }
}
