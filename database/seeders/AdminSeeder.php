<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() && config('admin.password') === 'password123') {
            $this->command?->warn('PERINGATAN: akun admin memakai password DEMO default. Setel ADMIN_EMAIL / ADMIN_PASSWORD '
                .'di environment hosting, atau ganti password setelah penilaian selesai.');
        }

        // updateOrCreate: aman dijalankan berulang (tidak membuat akun ganda).
        // Password otomatis di-hash (bcrypt) sebelum disimpan, tidak pernah plaintext.
        User::updateOrCreate(
            ['email' => config('admin.email')],
            [
                'name' => config('admin.name'),
                'password' => Hash::make(config('admin.password')),
            ]
        );
    }
}
