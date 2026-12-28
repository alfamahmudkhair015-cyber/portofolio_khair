<?php

use App\Http\Controllers\Api\Admin\MessageController;
use App\Http\Controllers\Api\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Api\Admin\SkillController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\PortfolioController;
use App\Http\Controllers\Api\ProjectController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Portofolio Publik
|--------------------------------------------------------------------------
| Semua rute otomatis berawalan "/api" dan memakai middleware "api"
| (stateless: tanpa session/cookie web).
|
| Contoh: GET http://127.0.0.1:8000/api/portfolio/projects
*/

Route::prefix('portfolio')->group(function () {
    // --- Endpoint READ-ONLY (GET), tanpa autentikasi ---
    Route::get('/profile', [PortfolioController::class, 'profile']);
    Route::get('/skills', [PortfolioController::class, 'skills']);
    Route::get('/projects', [PortfolioController::class, 'projects']);
    Route::get('/projects/{slug}', [PortfolioController::class, 'projectDetail']);
    Route::get('/experiences', [PortfolioController::class, 'experiences']);
    Route::get('/certificates', [PortfolioController::class, 'certificates']);

    // Endpoint MUTASI (POST), publik tetapi dibatasi 5 request/menit per IP
    // (lebih dari itu -> 429 Too Many Requests) untuk mencegah spam.
    Route::post('/messages', [PortfolioController::class, 'storeMessage'])
        ->middleware('throttle:5,1');
});

// Alias singkat untuk pengecekan cepat (mis. `curl -I https://domain/api/projects`).
Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/{id}', [ProjectController::class, 'show']);

// Alias API sederhana untuk form kontak.
Route::post('/contact-messages', [ContactMessageController::class, 'store'])
    ->middleware('throttle:10,1');

/*
|--------------------------------------------------------------------------
| Autentikasi & Panel Admin (Laravel Sanctum, Bearer Token)
|--------------------------------------------------------------------------
*/

// Login dibatasi 5 percobaan/menit per IP untuk memperlambat brute-force password.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Semua rute di bawah ini wajib menyertakan header: Authorization: Bearer <token>
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::prefix('admin')->group(function () {
        Route::apiResource('projects', AdminProjectController::class)->except(['create', 'edit']);
        Route::apiResource('skills', SkillController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('/messages', [MessageController::class, 'index']);
        Route::patch('/messages/{id}/read', [MessageController::class, 'markRead']);
        Route::delete('/messages/{id}', [MessageController::class, 'destroy']);
    });
});
