<?php

/*
|--------------------------------------------------------------------------
| CORS (Cross-Origin Resource Sharing)
|--------------------------------------------------------------------------
| Frontend yang dilayani dari domain/port berbeda dari API butuh izin CORS.
| Asal (origin) yang diizinkan diatur lewat CORS_ALLOWED_ORIGINS di .env,
| dipisah koma. Default '*' HANYA untuk pengembangan lokal. Di production
| isi dengan domain aplikasimu, mis. https://portofolio-kamu.up.railway.app
*/

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('CORS_ALLOWED_ORIGINS', '*'))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
