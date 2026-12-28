<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menambahkan header keamanan standar pada SETIAP respons (web maupun API).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Cegah browser "menebak" tipe konten (MIME sniffing).
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Cegah situs ini dimasukkan ke <iframe> situs lain (clickjacking).
        $response->headers->set('X-Frame-Options', 'DENY');
        // Jangan bocorkan URL lengkap ke situs lain saat pengguna klik tautan keluar.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Matikan fitur perangkat yang tidak dipakai situs.
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // HSTS: paksa browser selalu memakai HTTPS. Hanya di production dan hanya lewat koneksi aman.
        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
