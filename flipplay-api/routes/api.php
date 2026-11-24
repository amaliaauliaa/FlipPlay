<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Standard CRUD untuk Media (index, show, store, update, destroy)
Route::apiResource('media', MediaController::class)
    ->parameters(['media' => 'media']);

// Users
Route::get('/users', [UserController::class, 'index']);
Route::get('/users/{user}', [UserController::class, 'show']);

// Custom actions: koleksi media milik user (relasi many-to-many)
Route::get('/users/{user}/collection', [UserController::class, 'collection']);
Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);
Route::patch('/users/{user}/collection/{media}', [UserController::class, 'updateProgress']);
Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);
