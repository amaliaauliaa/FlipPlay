<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\StudioMediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES - tanpa token
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Katalog media boleh dilihat siapa saja
Route::get('/media', [MediaController::class, 'index']);
Route::get('/media/{media}', [MediaController::class, 'show']);

/*
|--------------------------------------------------------------------------
| PROTECTED ROUTES - wajib login (Bearer token JWT)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {

    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
    Route::get('/me', [AuthController::class, 'me']); // alias /api/me sesuai teks demo

    // Daftar semua user: hanya role creator
    Route::get('/users', [UserController::class, 'index'])->middleware('role:creator');

    // Akun dan koleksi: hanya boleh diakses pemiliknya (middleware "owner")
    Route::middleware('owner')->group(function () {
        Route::apiResource('users', UserController::class)->only(['show', 'update', 'destroy']);

        Route::get('/users/{user}/collection', [UserController::class, 'collection']);
        Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);
        Route::patch('/users/{user}/collection/{media}', [UserController::class, 'updateProgress']);
        Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);
    });
});

/*
|--------------------------------------------------------------------------
| CREATOR STUDIO - login DAN role creator
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:api', 'role:creator'])->prefix('studio')->group(function () {
    Route::apiResource('media', StudioMediaController::class)
        ->parameters(['media' => 'media'])
        ->names('studio.media');
});
