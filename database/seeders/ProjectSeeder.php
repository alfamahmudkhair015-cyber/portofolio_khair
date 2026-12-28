<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Skill;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan baris proyek lama yang tidak memiliki ringkasan dan relasi skill.
        Project::whereNull('summary')
            ->whereDoesntHave('skills')
            ->delete();

        $projects = [
            // --- Proyek yang tampil di landing page (sama dengan config/portfolio.php) ---
            [
                'title' => 'ARUNIKA',
                'slug' => 'arunika',
                'summary' => 'Aplikasi pemesanan tiket wisata dengan antarmuka modern dan pengalaman pengguna yang intuitif.',
                'description' => 'Tourism Booking Platform: aplikasi pemesanan tiket wisata dengan antarmuka modern dan pengalaman pengguna yang intuitif.',
                'is_featured' => true,
                'skills' => ['Flutter', 'Dart', 'Firebase'],
            ],
            [
                'title' => 'KASIRKU',
                'slug' => 'kasirku',
                'summary' => 'Aplikasi kasir untuk mengelola produk, pencarian, dan transaksi penjualan.',
                'description' => 'Cashier Management: aplikasi kasir untuk mengelola produk, pencarian, dan transaksi penjualan.',
                'is_featured' => true,
                'skills' => ['Flutter', 'Dart', 'SQLite'],
            ],
            [
                'title' => 'DIGITAL PLAYGROUND',
                'slug' => 'digital-playground',
                'summary' => 'Eksperimen website interaktif dengan fokus pada desain visual dan pengalaman pengguna.',
                'description' => 'Web Experience: eksperimen website interaktif dengan fokus pada desain visual dan pengalaman pengguna.',
                'is_featured' => true,
                'skills' => ['Laravel', 'PHP', 'JavaScript'],
            ],
            // --- Proyek lain ---
            [
                'title' => 'Website Wisata Lombok Timur',
                'slug' => 'website-wisata-lombok-timur',
                'summary' => 'Website informasi destinasi wisata Lombok Timur lengkap dengan kategori dan peta lokasi.',
                'description' => 'Website informasi destinasi wisata Lombok Timur lengkap dengan kategori, detail tempat, dan peta lokasi. Dibuat untuk mempromosikan wisata daerah.',
                'is_featured' => false,
                'skills' => ['Laravel', 'MySQL', 'Tailwind CSS'],
            ],
            [
                'title' => 'Aplikasi Kasir UMKM',
                'slug' => 'aplikasi-kasir-umkm',
                'summary' => 'Aplikasi kasir sederhana untuk usaha kecil: produk, transaksi, stok, dan laporan harian.',
                'description' => 'Aplikasi kasir sederhana untuk usaha kecil: kelola produk, transaksi penjualan, stok, dan laporan harian.',
                'is_featured' => false,
                'skills' => ['Laravel', 'MySQL', 'Bootstrap'],
            ],
            [
                'title' => 'Sistem Informasi Akademik',
                'slug' => 'sistem-informasi-akademik',
                'summary' => 'Pengelolaan data mahasiswa, mata kuliah, dan nilai dengan hak akses admin dan dosen.',
                'description' => 'Sistem pengelolaan data mahasiswa, mata kuliah, dan nilai dengan hak akses berbeda untuk admin dan dosen.',
                'is_featured' => false,
                'skills' => ['Laravel', 'MySQL', 'Blade'],
            ],
            [
                'title' => 'Aplikasi Catatan & To-Do',
                'slug' => 'aplikasi-catatan-todo',
                'summary' => 'Pencatat tugas harian dengan kategori, prioritas, dan pengingat tenggat waktu.',
                'description' => 'Aplikasi pencatat tugas harian dengan kategori, prioritas, dan pengingat tenggat waktu.',
                'is_featured' => false,
                'skills' => ['Laravel', 'JavaScript', 'SQLite'],
            ],
        ];

        foreach ($projects as $data) {
            $skillNames = $data['skills'];
            $data['tech_stack'] = implode(', ', $skillNames);
            unset($data['skills']);

            $project = Project::updateOrCreate(['slug' => $data['slug']], $data);

            // Hubungkan ke skill lewat tabel pivot project_skill (tanpa duplikat).
            $project->skills()->sync(Skill::whereIn('name', $skillNames)->pluck('id'));
        }
    }
}
