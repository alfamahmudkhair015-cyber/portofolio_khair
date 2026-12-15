# Portofolio Khair — Lat-5b: RESTful API (POST, Form Request & Validasi)

Branch ini menambahkan endpoint **`POST /api/portfolio/messages`** (kirim pesan kontak) lengkap dengan **FormRequest**, **sanitasi XSS**, dan **rate limiting**, di atas API GET dari Lat-5a.

> **Identitas:** Nama: Alfa Mahmud Khair · NPM: *(isi NPM kamu)*

## Cara menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

## Endpoint (base URL `http://127.0.0.1:8000/api/portfolio`)

| Method | URL | Keterangan | Status |
| --- | --- | --- | --- |
| GET | `/profile` | Profil pemilik portofolio | 200 / 404 jika belum diisi |
| GET | `/skills` | Semua skill (urut kategori & nama) | 200 |
| GET | `/projects` | Semua proyek + skill-nya | 200 |
| GET | `/projects/{slug}` | Detail satu proyek | 200 / 404 jika slug tidak ada |
| GET | `/experiences` | Riwayat pengalaman | 200 |
| GET | `/certificates` | Sertifikat | 200 |
| **POST** | `/messages` | Kirim pesan kontak (maks 5 request/menit per IP) | **201** / **422** / 429 |

`/projects` juga mendukung query opsional: `?featured=true`, `?search=kata`, `?sort=latest|oldest|title`, `?page=1&per_page=6` (maks 20). Tanpa `page`/`per_page` semua proyek dikembalikan; dengan keduanya respons memuat blok `meta` paginasi.

### Format respons (amplop konsisten)

```json
{
  "status": "success",
  "message": "Detail proyek berhasil diambil.",
  "data": { "id": 2, "title": "Aplikasi Kasir UMKM", "slug": "aplikasi-kasir-umkm", "skills": [ { "id": 5, "name": "Bootstrap", "category": "Frontend" } ] }
}
```

Error memakai bentuk yang sama: `{"status":"error","message":"Data tidak ditemukan.","data":null}` (HTTP 404).
Kolom `created_at`/`updated_at` sengaja tidak ditampilkan.

## Endpoint POST: `/api/portfolio/messages`

Body JSON (semua wajib):

| Field | Aturan |
| --- | --- |
| `sender_name` | string, 3–100 karakter |
| `sender_email` | email valid (`email:rfc,dns`), maks 255 |
| `subject` | string, 3–150 karakter |
| `body` | string, 10–2000 karakter |

**Sukses: `201 Created`**

```json
{ "status": "success", "message": "Pesan Anda berhasil dikirim! Terima kasih telah menghubungi saya.",
  "data": { "id": 1, "sender_name": "Budi Santoso", "sender_email": "budi@example.com", "subject": "Ajakan kolaborasi", "body": "...", "created_at": "15 Desember 2026, 10:30" } }
```

**Gagal validasi: `422 Unprocessable Entity`** (selalu JSON, walau tanpa header `Accept`)

```json
{ "status": "error", "message": "Validasi data gagal. Silakan periksa kembali form isian Anda.",
  "errors": { "subject": ["Subjek pesan wajib diisi."] } }
```

**Terlalu banyak request: `429 Too Many Requests`** (middleware `throttle:5,1`).

### Contoh cURL

```bash
curl -X POST http://127.0.0.1:8000/api/portfolio/messages \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"sender_name":"Budi Santoso","sender_email":"budi@gmail.com","subject":"Halo","body":"Saya tertarik bekerja sama denganmu."}'
```

### Lapisan keamanan

- **FormRequest** (`app/Http/Requests/StoreMessageRequest.php`): aturan validasi terpisah dari controller.
- **Whitelist `$fillable`** di model `Message`: `is_read` tidak bisa diisi dari request (mass assignment aman).
- **`strip_tags()`** pada nama, subjek, dan isi pesan: mencegah Stored XSS.
- **Rate limiting** 5 request/menit/IP: mencegah spam.
- Validasi DNS pada email (`email:rfc,dns`) aktif di production; dilewati hanya saat `APP_ENV=testing`.

## Apa itu N+1 Query Problem? *(tulis ulang dengan kata-katamu sendiri)*

Bayangkan mengambil 10 proyek, lalu untuk **tiap proyek** kita mengambil daftar skill-nya. Tanpa persiapan, Laravel menjalankan 1 query untuk proyek, lalu 10 query tambahan (satu per proyek) = **11 query**. Itulah N+1: makin banyak data, makin lambat.
Solusinya **Eager Loading**: `Project::with('skills')` meminta Laravel mengambil semua skill sekaligus, sehingga total hanya **2 query** berapa pun jumlah proyeknya. Ini dibuktikan oleh test `test_projects_memakai_eager_loading_tanpa_n_plus_1`.

## Laravel 10 vs Laravel 11/12: mengaktifkan routing API

- **Laravel 10:** `routes/api.php` sudah ada sejak instalasi dan terdaftar otomatis lewat `RouteServiceProvider`.
- **Laravel 11/12 (proyek ini memakai Laravel 12):** file tersebut **tidak ada secara default**. Harus diaktifkan dengan `php artisan install:api`, atau secara manual dengan menambahkan baris `api: __DIR__.'/../routes/api.php'` pada `withRouting(...)` di `bootstrap/app.php` (cara yang dipakai di branch ini).

## CORS

`config/cors.php` membaca `CORS_ALLOWED_ORIGINS` dari `.env` (pisahkan dengan koma). Default `*` hanya untuk pengembangan lokal; di production isi dengan domain aplikasi.

## Pengujian

```bash
php artisan test
php artisan route:list --path=api/portfolio   # harus tampil 6 rute GET
```

### Bukti pengujian Postman / Thunder Client

*(Tempel screenshot di sini: POST gagal → 422, POST berhasil → 201, dan baris data di tabel `messages`.)*
