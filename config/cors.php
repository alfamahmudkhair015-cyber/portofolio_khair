<?php

/*
|--------------------------------------------------------------------------
| CORS (Cross-Origin Resource Sharing)
|--------------------------------------------------------------------------
| Frontend yang dilayani dari domain/port berbeda dari API butuh izin CORS.
| Asal (origin) yang diizinkan diatur lewat CORS_ALLOWED_ORIGINS di .env,
| dipisah koma. Default '*' HANYA untuk pengembangan lokal. Di production (APP_ENV=production)
| default otomatis menjadi APP_URL, mis. https://portofolio-kamu.up.railway.app.
| Landing page dan API satu domain (same-origin), sehingga CORS longgar tidak diperlukan.
*/

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('CORS_ALLOWED_ORIGINS', env('APP_ENV') === 'production' ? env('APP_URL', '') : '*'))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
