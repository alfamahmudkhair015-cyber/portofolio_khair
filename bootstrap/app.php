<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tamu yang membuka rute web terproteksi diarahkan ke halaman login admin; untuk /api/*
        // tidak ada redirect (ditangani sebagai JSON 401 pada withExceptions di bawah).
        // Di PaaS (Railway/Render) aplikasi berada di belakang reverse proxy yang menangani HTTPS.
        // Percayai header X-Forwarded-* agar Laravel tahu request aslinya HTTPS (URL, cookie secure, HSTS).
        $middleware->trustProxies(at: '*');

        // Header keamanan untuk seluruh respons.
        $middleware->append(SecurityHeaders::class);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/admin/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 401: token tidak ada / salah / kedaluwarsa pada rute /api/*
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthenticated. Sertakan Bearer token yang valid.',
                    'data' => null,
                ], 401);
            }
        });

        // 422: validasi gagal pada rute /api/* memakai amplop yang sama dengan endpoint POST publik
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validasi data gagal. Silakan periksa kembali form isian Anda.',
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        // 404 untuk rute /api/* selalu memakai amplop JSON yang konsisten
        // (termasuk saat Model tidak ditemukan lewat firstOrFail()).
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan.',
                    'data' => null,
                ], 404);
            }
        });
    })->create();
