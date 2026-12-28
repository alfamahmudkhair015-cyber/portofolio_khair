# Portofolio Khair — Lat-7: Panel Admin CRUD & Autentikasi (Laravel Sanctum)

Branch ini menambahkan **autentikasi Bearer token (Laravel Sanctum)**, **API CRUD terproteksi**, dan **dashboard admin** di atas integrasi Lat-6.

> **Identitas:** Nama: Alfa Mahmud Khair · NPM: *(isi NPM kamu)*

## Cara menjalankan

```bash
composer install
composer require laravel/sanctum          # jika composer.lock belum memuat Sanctum
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed          # termasuk tabel personal_access_tokens + akun admin
npm install && npm run build
php artisan serve
```

> Catatan: `composer.json` sudah mencantumkan `laravel/sanctum`. Jika `composer install` memberi peringatan *lock file out of date*, jalankan `composer update laravel/sanctum` dan commit `composer.lock`.

## Akun admin demo

| | |
| --- | --- |
| URL login | `/admin/login` |
| Email | `admin@demo.com` |
| Password | `password123` |

Akun dibuat oleh `AdminSeeder` (password di-hash bcrypt). Untuk mengganti kredensial tanpa mengubah kode, isi `ADMIN_EMAIL`, `ADMIN_PASSWORD`, dan `ADMIN_NAME` di `.env`, lalu jalankan `php artisan db:seed --class=AdminSeeder`.

## Endpoint

| Method | URL | Auth | Fungsi |
| --- | --- | --- | --- |
| POST | `/api/login` | publik (maks 5/menit) | Tukar email + password dengan token |
| GET | `/api/me` | Bearer | Cek sesi |
| POST | `/api/logout` | Bearer | Cabut token yang sedang dipakai |
| GET/POST | `/api/admin/projects` | Bearer | Daftar / tambah proyek |
| GET/PUT/DELETE | `/api/admin/projects/{id}` | Bearer | Detail / ubah / hapus proyek |
| GET/POST | `/api/admin/skills` | Bearer | Daftar / tambah skill |
| PUT/DELETE | `/api/admin/skills/{id}` | Bearer | Ubah / hapus skill |
| GET | `/api/admin/messages` | Bearer | Kotak masuk (+ jumlah belum dibaca) |
| PATCH | `/api/admin/messages/{id}/read` | Bearer | Tandai sudah dibaca |
| DELETE | `/api/admin/messages/{id}` | Bearer | Hapus pesan |

Tanpa/dengan token salah → `401` JSON (`{"status":"error","message":"Unauthenticated. ..."}`), walau klien lupa header `Accept`.

### Contoh

```bash
# 1) Login, ambil token
curl -X POST http://127.0.0.1:8000/api/login -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@demo.com","password":"password123"}'

# 2) Pakai token
curl http://127.0.0.1:8000/api/admin/projects -H "Accept: application/json" -H "Authorization: Bearer 1|xxxxxxxx"
```

## Dashboard admin

- `/admin/login`: form login (error 401/422/429 ditampilkan inline).
- `/admin/dashboard`: tiga tab: **Proyek**, **Keahlian**, **Pesan** (badge jumlah belum dibaca).
- Tambah/ubah lewat modal dengan validasi server inline, hapus lewat **modal konfirmasi** (bukan `confirm()` bawaan browser), toast notifikasi.
- Respons 401 di mana pun otomatis menghapus token dan mengembalikan ke halaman login.
- Halaman dashboard hanya kerangka kosong; **semua data diambil lewat API ber-token**.

## Keamanan yang diterapkan

- Password di-hash (bcrypt); pesan login gagal **generik** dan waktu respons disamakan agar email terdaftar tidak bisa ditebak.
- Rate limit login 5/menit/IP; token **kedaluwarsa** otomatis (`SANCTUM_TOKEN_EXPIRATION`, default 1440 menit) dan dicabut saat logout.
- Validasi server: URL hanya `http/https` (menolak `javascript:`), `exists:skills,id`, slug unik, `strip_tags()` pada teks.
- Frontend: semua data lewat `esc()` sebelum `innerHTML`; isi pesan ditampilkan dengan `textContent`.
- Halaman admin diberi `noindex, nofollow`.
- Catatan jujur: token di `localStorage` rentan jika situs terkena XSS. Karena itu seluruh input disanitasi dan semua output di-escape.

## Pengujian

```bash
php artisan test
```

### Bukti pengujian

*(Tempel screenshot: login gagal, login sukses + token di Postman, akses tanpa token → 401, dashboard dengan tabel proyek/skill/pesan, modal tambah/edit, dan konfirmasi hapus.)*
