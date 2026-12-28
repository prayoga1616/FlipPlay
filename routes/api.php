<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudioController;
use Illuminate\Support\Facades\Route;

// ---------- Public routes ----------
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/content', fn () => App\Models\Content::query()
    ->get(['id', 'creator_id', 'title', 'description', 'image_path'])
    ->makeHidden('image_path')->each->setAppends(['image_url'])->values());
Route::get('/content/{id}', fn (int $id) => App\Models\Content::with('creator:id,username')
    ->findOrFail($id)->makeHidden('image_path')->setAppends(['image_url']));

// ---------- Protected routes (JWT Bearer required) ----------
Route::middleware('auth:api')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ---------- Creator Studio: role creator only ----------
    Route::middleware('role:creator')->prefix('studio')->group(function () {
        Route::get('/content', [StudioController::class, 'index']);
        Route::post('/content', [StudioController::class, 'store']);
        Route::put('/content/{id}', [StudioController::class, 'update']);
        Route::delete('/content/{id}', [StudioController::class, 'destroy']);
        Route::post('/content/{id}/image', [StudioController::class, 'uploadImage']);
    });
});
