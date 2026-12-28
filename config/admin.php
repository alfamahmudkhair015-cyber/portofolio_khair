<?php

/*
|--------------------------------------------------------------------------
| Akun Administrator
|--------------------------------------------------------------------------
| Dipakai oleh AdminSeeder. Default di bawah adalah AKUN DEMO untuk penilaian
| praktikum. Di server publik, isi ADMIN_EMAIL / ADMIN_PASSWORD di .env (atau
| variabel environment hosting) dengan kredensial milikmu sendiri.
*/

return [
    'name' => env('ADMIN_NAME', 'Admin Demo'),
    'email' => env('ADMIN_EMAIL', 'admin@demo.com'),
    'password' => env('ADMIN_PASSWORD', 'password123'),
];
