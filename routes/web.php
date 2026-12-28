<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// Landing page portofolio (data dinamis dimuat lewat Fetch API dari /api/portfolio/*)
Route::view('/', 'portofolio.home')->name('portfolio');

// Versi klasik (server-side rendering penuh)
Route::get('/classic', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/projects', [PageController::class, 'projects'])->name('projects');
Route::get('/projects/{project}', [PageController::class, 'show'])->name('projects.show');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

// Panel admin. Halamannya terbuka, tetapi SEMUA data dimuat lewat API ber-token (auth:sanctum);
// tanpa token valid, admin.js mengarahkan kembali ke halaman login.
Route::view('/admin/login', 'admin.login')->name('admin.login');
Route::view('/admin/dashboard', 'admin.dashboard')->name('admin.dashboard');
