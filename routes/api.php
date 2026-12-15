<?php

use App\Http\Controllers\Api\PortfolioController;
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
