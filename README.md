# Portofolio Khair — Lat-4b: Database, Model & Seeder

Branch ini menambahkan **7 tabel database portofolio**, **Model Eloquent** beserta relasinya, dan **Seeder** data awal di atas proyek Laravel dari Lat-4a.

## Cara menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # jika memakai SQLite (atau atur DB_* untuk MySQL)
php artisan migrate:fresh --seed
npm install && npm run build
php artisan serve
```

## Skema database (7 tabel)

| Tabel | Isi |
| --- | --- |
| `profiles` | Identitas pemilik portofolio |
| `skills` | Keahlian (kategori Frontend/Backend/Database/Tools, level) |
| `projects` | Proyek (slug unik, summary, description, flag `is_featured`) |
| `project_skill` | **Pivot** many-to-many proyek ↔ skill (cascade delete) |
| `experiences` | Pendidikan, organisasi, magang, kerja |
| `certificates` | Sertifikat & penghargaan |
| `messages` | Pesan dari form kontak (`is_read` default `false`) |

Relasi: `Project belongsToMany Skill` dan `Skill belongsToMany Project` lewat `project_skill`.

## Model

`Profile`, `Skill`, `Project`, `Experience`, `Certificate`, `Message` (di `app/Models/`).
`Message` memakai whitelist `$fillable` tanpa `is_read` agar status baca tidak bisa dimanipulasi dari request.

## Seeder

`php artisan db:seed` memanggil berurutan: `ProfileSeeder`, `SkillSeeder`, `ProjectSeeder`, `ExperienceSeeder`, `CertificateSeeder`.
Seeder memakai `updateOrCreate`, jadi aman dijalankan berulang kali. Data sertifikat dan satu pengalaman bertanda **(Contoh)**: ganti dengan datamu.

## Pengujian

```bash
php artisan test
```
