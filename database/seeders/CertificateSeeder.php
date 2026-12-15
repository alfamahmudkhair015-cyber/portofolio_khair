<?php

namespace Database\Seeders;

use App\Models\Certificate;
use Illuminate\Database\Seeder;

class CertificateSeeder extends Seeder
{
    /** Semua data di bawah adalah CONTOH. Ganti dengan sertifikat aslimu. */
    public function run(): void
    {
        Certificate::updateOrCreate(
            ['title' => '(Contoh) Belajar Dasar Pemrograman Web', 'issuer' => '(Contoh) Penyelenggara Kursus'],
            ['issued_date' => '2026-03-15', 'credential_url' => null, 'description' => 'Data contoh. Ganti dengan sertifikatmu.']
        );

        Certificate::updateOrCreate(
            ['title' => '(Contoh) Dasar Git & GitHub', 'issuer' => '(Contoh) Penyelenggara Kursus'],
            ['issued_date' => '2026-05-20', 'credential_url' => null, 'description' => 'Data contoh. Ganti dengan sertifikatmu.']
        );
    }
}
