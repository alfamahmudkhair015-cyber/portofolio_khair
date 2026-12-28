# Portofolio Khair — Lat-6: Integrasi Frontend & Backend (Fetch API)

Branch ini menyambungkan **landing page Tailwind** ke **REST API Laravel** memakai **Vanilla JavaScript `fetch()` asynchronous**.

> **Identitas:** Nama: Alfa Mahmud Khair · NPM: *(isi NPM kamu)*

## Cara menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
npm install && npm run build
php artisan serve        # buka http://127.0.0.1:8000
```

## Yang dirender dinamis dari API (`public/js/portfolio-fetch.js`)

| Bagian halaman | Endpoint | Wadah DOM |
| --- | --- | --- |
| Skills | `GET /api/portfolio/skills` | `#skills-container` |
| Proyek + pencarian debounced | `GET /api/portfolio/projects` | `#projects-container`, `#search-project` |
| Pengalaman | `GET /api/portfolio/experiences` | `#experience-container` |
| Sertifikat | `GET /api/portfolio/certificates` | `#certificates-container` |
| Form kontak | `POST /api/portfolio/messages` | `#contact-form` |
| Statistik GitHub (API eksternal) | `https://api.github.com/users/{username}` | `#github-stats-container` |

### Pola UX yang diterapkan

- **Loading skeleton** (`animate-pulse`) selama data ditarik.
- **Empty state** bila data kosong atau pencarian tanpa hasil.
- **Error state + tombol "Coba lagi"** bila request gagal atau timeout (10 detik, `AbortController`).
- **Debounce 300 ms** pada pencarian proyek (filter di sisi klien).
- **Form kontak via `POST fetch()`**: error validasi **422** ditampilkan inline per field, **201** memunculkan toast sukses lalu form di-reset, **429** memunculkan toast "terlalu banyak percobaan".
- **Widget GitHub** di-cache 10 menit di `sessionStorage` (batas 60 request/jam tanpa token) dan disembunyikan diam-diam bila gagal.

### Keamanan sisi klien

- Semua teks dari API melewati `esc()` sebelum masuk `innerHTML` (anti XSS).
- URL hanya diterima bila berprotokol `http/https` (`safeUrl()`).
- Isi awal halaman tetap dirender server (SEO dan pengguna tanpa JavaScript), lalu diganti data API oleh JavaScript.

## Catatan teknis

- Landing page ada di `/`; versi klasik server-side ada di `/classic`.
- Tailwind 4 memindai `public/js/*.js` (`@source` di `resources/css/app.css`) agar class di dalam template literal JavaScript ikut dibuild.
- Header `Accept: application/json` selalu dikirim agar Laravel membalas JSON (bukan redirect HTML) saat validasi gagal.

## Pengujian

```bash
php artisan test
```

### Bukti visual

*(Tempel screenshot: skeleton loading, kartu proyek dari API, hasil pencarian, error 422 inline, toast sukses, widget GitHub, dan tab Network DevTools.)*
