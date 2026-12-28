# 🌐 Website Portofolio Mahasiswa (Live Production)

* **URL Website Live :** `https://[nama-proyek].up.railway.app` ← *ISI setelah deploy*
* **Status Hosting   :** ⚪ *Belum di-deploy. Ubah menjadi 🟢 Online & Terenkripsi HTTPS setelah deploy berhasil*
* **Branch penilaian :** `Lat-8_Deployment`

## 🔑 Kredensial Akun Demo Pengujian Admin (Latihan 8)

* **URL Login Admin  :** `https://[nama-proyek].up.railway.app/admin/login`
* **Email Admin      :** `admin@demo.com`
* **Kata Sandi       :** `password123`

> Akun ini khusus demo penilaian. Setelah dinilai, ganti dengan mengisi `ADMIN_EMAIL` / `ADMIN_PASSWORD` di environment hosting lalu jalankan `php artisan db:seed --class=AdminSeeder --force`.

> **Identitas:** Nama: Alfa Mahmud Khair · NPM: *(isi NPM kamu)*

---

# Lat-8: Deployment Cloud, Cloud Database & Production Hardening

## ⚠️ Langkah WAJIB sebelum deploy pertama

`composer.json` sudah memuat `laravel/sanctum`, tetapi `composer.lock` di repo belum diperbarui. Jalankan sekali di komputermu, lalu commit:

```bash
composer update laravel/sanctum
git add composer.lock && git commit -m "chore: perbarui composer.lock (Sanctum)"
```

Tanpa ini, `composer install --no-dev` di server tidak memasang Sanctum dan aplikasi error.

## Berkas yang ditambahkan di branch ini

| Berkas | Fungsi |
| --- | --- |
| `Procfile`, `nixpacks.toml` | Menjalankan aplikasi di **Railway** (build, migrasi otomatis, cache, serve) |
| `Dockerfile`, `docker/start.sh`, `render.yaml`, `.dockerignore` | Menjalankan aplikasi di **Render** (Apache + PHP 8.3, document root `public/`) |
| `.env.production.example` | Daftar variabel production (tanpa rahasia asli) |
| `app/Http/Middleware/SecurityHeaders.php` | Header keamanan di semua respons |
| `public/.htaccess` | Memblokir semua berkas tersembunyi (`.env`, `.git`, ...) |
| `public/build/` | Aset Tailwind/Vite hasil `npm run build`, **ikut di-commit** |

## Jalur A: Railway

1. Buat database MySQL di Railway/Aiven/TiDB (atau PostgreSQL di Supabase/Neon). Catat host, port, nama DB, user, password.
2. Railway → **New Project → Deploy from GitHub repo** → pilih repo ini, branch **`Lat-8_Deployment`**.
3. Tab **Variables**: salin isi `.env.production.example` dan isi nilainya. `APP_KEY` didapat dari `php artisan key:generate --show` di komputer lokal.
4. **Settings → Networking → Generate Domain** untuk mendapat URL `https://...up.railway.app`, lalu isi `APP_URL` dengan URL itu.
5. Setelah status 🟢 Active, jalankan **sekali** di Console/CLI Railway:
   ```bash
   php artisan db:seed --force
   ```
   Migrasi sudah otomatis di perintah start (`migrate --force`). Seeder sengaja **tidak** otomatis agar data yang kamu edit lewat panel admin tidak tertimpa setiap deploy.

## Jalur B: Render

1. Render → **New → Blueprint** → pilih repo, branch `Lat-8_Deployment` (membaca `render.yaml`).
2. Isi variabel bertanda *sync: false* (`APP_KEY`, `APP_URL`, `DB_*`) di dashboard.
3. Setelah deploy, buka **Shell** dan jalankan `php artisan db:seed --force` sekali.

> Catatan: Aiven MySQL mewajibkan SSL; unggah `ca.pem` dan isi `MYSQL_ATTR_SSL_CA`. Berkas Docker/Render/Nixpacks di repo ini disusun mengikuti dokumentasi masing-masing platform, tetapi belum dijalankan di lingkungan hosting sungguhan oleh pembuatnya, jadi periksa log build pertama.

## Production Hardening yang diterapkan

| Aspek | Penerapan |
| --- | --- |
| Debug mati | `APP_DEBUG=false`, `APP_ENV=production`, `LOG_CHANNEL=stderr` (detail galat hanya di log server) |
| Berkas sensitif | Document root = `public/`; `.htaccess` menolak semua dotfile; `/.env` → 403/404 |
| HTTPS | `URL::forceScheme('https')`, `trustProxies` (di belakang proxy PaaS), HSTS di production, `SESSION_SECURE_COOKIE=true` |
| Header keamanan | `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, HSTS |
| CORS | Di production default hanya `APP_URL` (landing page dan API satu domain) |
| Rahasia | `.env` di `.gitignore`; semua rahasia hanya di Variables hosting |
| Brute-force & spam | Login 5/menit, kirim pesan 5/menit, API admin 60/menit; token Sanctum kedaluwarsa 24 jam |
| Performa | `config:cache`, `route:cache`, `view:cache`, `composer --no-dev --optimize-autoloader`, aset di-minify |

Alias `GET /api/projects` disediakan untuk pengecekan cepat (setara `/api/portfolio/projects`).

## Verifikasi setelah deploy (Gate Checkpoint 2)

```bash
curl -I https://[URL-LIVE]/api/projects      # HTTP 200
curl -I https://[URL-LIVE]/.env              # HTTP 403 atau 404
curl -I https://[URL-LIVE]/rute-palsu-123    # 404 bersih, tanpa stack trace
curl -I https://[URL-LIVE]/ | grep -i -E "strict-transport|x-frame"
```

Cek juga manual: landing page memuat proyek/skill dari Cloud DB, form kontak menampilkan toast sukses, login admin di production berhasil, dan tampilan baik di ponsel asli.

## Mengapa `APP_DEBUG=false` wajib di production? *(tulis ulang dengan kata-katamu sendiri)*

Saat `APP_DEBUG=true`, setiap galat menampilkan halaman debug yang memuat path server, potongan kode, dan variabel lingkungan (kadang kredensial database). Penyerang bisa memakainya untuk memetakan sistem. Dengan `false`, pengunjung hanya melihat pesan umum, sedangkan detail teknis tersimpan di log server. Test `test_error_server_di_api_tidak_membocorkan_stack_trace` membuktikan pesan galat internal tidak ikut terkirim.

## Pengujian lokal

```bash
composer install && cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate:fresh --seed
npm install && npm run build
php artisan test
```

### Bukti (tempel screenshot)

1. Website live dengan ikon gembok HTTPS.
2. Dashboard hosting: status 🟢 Active, branch `Lat-8_Deployment`, domain publik.
3. Hasil `curl -I` untuk `/api/projects` (200) dan `/.env` (403/404).
4. Halaman 404 bersih (tanpa stack trace) dan dashboard admin yang berjalan di production.
