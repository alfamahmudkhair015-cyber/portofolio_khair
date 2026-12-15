# Portofolio Khair — Backend: Setup Laravel

Latihan ini menyiapkan Laravel, routing MVC, koneksi MySQL, migrasi bawaan, dan halaman welcome yang menampilkan identitas pengembang serta database aktif.

## Versi dan prasyarat

- PHP CLI 8.4.27; ekstensi `pdo_mysql` aktif.
- Composer 2.11.0.
- Laravel Framework 12.69.3, dipertahankan dari proyek yang sudah ada atas pilihan pengembang. Panduan praktikum menyebut Laravel 10/11.
- MySQL lokal (Laragon) berjalan di `127.0.0.1:3306`.

## Menjalankan proyek

Di PowerShell pada direktori proyek:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Select-String -Path .env -Pattern '^APP_KEY=.+$' -Quiet)) { php artisan key:generate }
php artisan config:clear
php artisan migrate
php artisan serve
```

`.env.example` menggunakan database `portofolio_web`, username `root`, dan password kosong, sesuai konfigurasi Laragon standar. Sesuaikan `.env` secara lokal jika MySQL-mu memakai kredensial lain. Jangan pernah mengunggah `.env`; hanya `.env.example` yang boleh dibagikan.

Buat database bernama `portofolio_web` melalui phpMyAdmin atau MySQL sebelum menjalankan migrasi.

Buka `http://127.0.0.1:8000`. Halaman utama memverifikasi koneksi database dan menampilkan nama database. Identitas ditampilkan pada kartu di kanan bawah.

## Identitas pengembang

- Nama: Alfa Mahmud Khair
- NIM: 24312236

## Struktur Laravel

| Lokasi | Fungsi |
| --- | --- |
| `app/Http/Controllers/` | Controller yang menangani alur request dan menyiapkan data untuk view |
| `app/Models/` | Model Eloquent untuk merepresentasikan data/tabel |
| `bootstrap/` | Bootstrapping dan konfigurasi awal aplikasi Laravel 12 |
| `config/` | Konfigurasi aplikasi, database, dan identitas pengembang |
| `database/migrations/` | Definisi perubahan struktur tabel database |
| `public/` | Document root dan entry point web `index.php` |
| `resources/views/` | Tampilan Blade, termasuk halaman welcome |
| `routes/web.php` | Pemetaan URL web ke controller |
| `storage/` | Log, cache, dan file yang dihasilkan aplikasi |

## Perintah Artisan

| Perintah | Fungsi |
| --- | --- |
| `php artisan serve` | Menjalankan server pengembangan |
| `php artisan --version` | Menampilkan versi Laravel |
| `php artisan route:list` | Menampilkan route terdaftar |
| `php artisan migrate` | Menjalankan migration yang belum diterapkan |
| `php artisan migrate:status` | Memeriksa status migration |
| `php artisan migrate:rollback` | Membatalkan batch migration terakhir |
| `php artisan config:clear` | Membersihkan cache konfigurasi setelah perubahan `.env` |
| `php artisan key:generate` | Membuat application key untuk `.env` lokal |
| `php artisan test` | Menjalankan test proyek |

## Verifikasi

```powershell
php artisan migrate:status
php artisan tinker --execute="echo 'DB Aktif: ' . DB::connection()->getDatabaseName() . ' | Driver: ' . DB::connection()->getDriverName();"
php artisan test
```

### Bukti pengerjaan

![Halaman welcome dengan identitas dan database aktif](docs/screenshots/welcome-lat4a.png)

## Keamanan

- `.env` diabaikan Git; jangan commit kredensial atau `APP_KEY`.
- Gunakan `php artisan config:clear` saat pengembangan lokal; jangan menyimpan config cache lokal.
- Repository ini menggunakan Laravel 12 karena versi tersebut sudah menjadi baseline proyek dan dipertahankan atas pilihan pengembang.
