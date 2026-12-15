<?php

namespace Database\Seeders;

use App\Models\Experience;
use Illuminate\Database\Seeder;

class ExperienceSeeder extends Seeder
{
    public function run(): void
    {
        Experience::updateOrCreate(
            ['title' => 'Mahasiswa S1 Informatika', 'organization' => 'Universitas Teknokrat Indonesia'],
            [
                'type' => 'Pendidikan',
                'start_date' => '2025-09-01', // sesuaikan tanggal sebenarnya
                'end_date' => null,
                'is_current' => true,
                'description' => 'Aktif dalam perkuliahan, mengerjakan berbagai proyek, dan mengembangkan skill pemrograman.',
            ]
        );

        // Data contoh agar daftar pengalaman tidak kosong: ganti dengan pengalamanmu.
        Experience::updateOrCreate(
            ['title' => '(Contoh) Staff Divisi IT', 'organization' => '(Contoh) Organisasi Kampus'],
            [
                'type' => 'Organisasi',
                'start_date' => '2025-10-01',
                'end_date' => '2026-06-30',
                'is_current' => false,
                'description' => 'Data contoh. Ganti atau hapus lewat panel admin.',
            ]
        );
    }
}
