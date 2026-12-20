# FlipPlay

FlipPlay: satu aplikasi untuk **menonton anime & drama dan membaca manga & light novel**.
Proyek praktikum Web Programming (Modul 1 sampai 6): landing page, backend OOP PHP, REST API Laravel
(JWT, role, upload), dan frontend yang terhubung ke API.

## Fitur

- **Katalog** dari API (cari judul, filter tipe, urutkan, paginasi) dengan cover.
- **Register / login / logout** dengan JWT. Token disimpan di `localStorage` dan dilampirkan ke setiap request terproteksi.
- **Koleksi pribadi** (tambah, lihat progress, hapus) untuk user yang login.
- **Creator Studio** (khusus role `creator`): tambah, ubah, hapus konten + upload cover memakai `FormData`.
- Loading state dan pesan error (termasuk error validasi per field) di semua proses fetch.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Frontend | HTML, JavaScript murni (fetch, FormData, localStorage), Tailwind CSS v4 (CLI) |
| Backend | Laravel 12, Eloquent ORM, Form Request, API Resource |
| Autentikasi | JWT (`tymon/jwt-auth`), middleware `auth:api`, `role`, `owner` |
| Database | MySQL |
| Deployment | Railway (API), Vercel (frontend) |

## Struktur folder

```
FlipPlay/
├── src/                  Frontend statis (HTML, JS murni)
│   ├── index.html, vibe-grid.html   Landing + Discover (data Kitsu/TVmaze)
│   ├── login.html, register.html    Autentikasi
│   ├── catalog.html                 Halaman utama konten dari API FlipPlay
│   ├── studio.html                  Creator Studio (khusus creator)
│   └── js/
│       ├── config.js    Base URL API (DIBUAT otomatis dari environment variable)
│       ├── api.js       Sesi/token, apiFetch, helper form & DOM
│       ├── nav.js       Navbar dinamis berdasarkan role
│       └── login.js, register.js, catalog.js, studio.js
├── scripts/generate-config.mjs      API_BASE_URL (env) -> src/js/config.js
├── flipplay-api/         Backend Laravel 12 (REST API)
├── backend/              Simulasi OOP PHP (Modul 3)
├── docs/                 Koleksi Postman
├── .env.example          Konfigurasi frontend (API_BASE_URL)
└── vercel.json           Pengaturan deploy frontend
```

## Instalasi dari awal

Prasyarat: PHP 8.2+, Composer, Node.js 18+, MySQL (Laragon/XAMPP).

**1. Backend**
```bash
cd flipplay-api
composer install
cp .env.example .env            # lalu isi DB_DATABASE/DB_USERNAME/DB_PASSWORD
php artisan key:generate
php artisan jwt:secret
# buat database "flipplay" di MySQL, lalu:
php artisan migrate --seed
php artisan storage:link
```

**2. Frontend** (dari root `FlipPlay/`)
```bash
npm install
cp .env.example .env            # API_BASE_URL=http://127.0.0.1:8000/api
npm run build:config            # menulis src/js/config.js dari API_BASE_URL
```

## Cara menjalankan

Tiga terminal:

```bash
cd flipplay-api && php artisan serve        # API di http://127.0.0.1:8000
npm run dev                                 # Tailwind watcher (membangun src/output.css)
# VS Code: klik kanan src/catalog.html -> Open with Live Server (http://127.0.0.1:5500)
```

Akun demo (password `password`):

| Email | Role |
|---|---|
| budi@email.com | user |
| siti@email.com | user |
| creator@email.com | creator |

Jika frontend dibuka dari alamat selain `127.0.0.1:5500` / `localhost:5500` / `:5173`, tambahkan alamat itu ke
`CORS_ALLOWED_ORIGINS` di `flipplay-api/.env`, lalu `php artisan config:clear`.

## Konfigurasi

| Variabel | Lokasi | Fungsi |
|---|---|---|
| `API_BASE_URL` | `.env` (root) / Vercel | Alamat API untuk frontend |
| `DB_*`, `APP_KEY`, `JWT_SECRET` | `flipplay-api/.env` | Database dan kunci |
| `CORS_ALLOWED_ORIGINS` | `flipplay-api/.env` / Railway | Origin frontend yang diizinkan |
| `JWT_TTL` | `flipplay-api/.env` | Masa berlaku token (menit) |

Lihat `.env.example` (frontend) dan `flipplay-api/.env.example` (backend). File `.env` tidak boleh di-commit.

## Dokumentasi API

Base URL lokal: `http://127.0.0.1:8000/api` (production: `https://<nama-api>.up.railway.app/api`).
Semua request mengirim `Accept: application/json`. Endpoint ber-Auth **Yes** wajib memakai header
`Authorization: Bearer <access_token>` (token dari `POST /api/auth/login`).

**Role:** `-` = tanpa pembatasan, `any` = user atau creator yang sudah login,
`owner` = hanya pemilik akun (`{id}` di URL harus sama dengan user yang login), `creator` = hanya role creator.

| Method | Endpoint | Auth | Role | Description |
|---|---|---|---|---|
| POST | `/api/auth/register` | No | - | Daftar akun baru. Field: `name`, `email`, `password` (min. 8), `role` opsional (`user` default / `creator`) |
| POST | `/api/auth/login` | No | - | Login, mengembalikan token JWT dan data user (termasuk `role`) |
| GET | `/api/auth/me` | Yes (Bearer) | any | Profil user yang sedang login (alias: `GET /api/me`) |
| POST | `/api/auth/logout` | Yes (Bearer) | any | Mengakhiri sesi, token dimasukkan ke blacklist server |
| GET | `/api/media` | No | - | Daftar media, 10 per halaman. Query: `search`, `type`, `sort` (`title` atau default terbaru), `with_users`, `page` |
| GET | `/api/media/{id}` | No | - | Detail satu media beserta user yang mengoleksinya |
| GET | `/api/users` | Yes (Bearer) | creator | Daftar semua user (`?search=`) |
| GET | `/api/users/{id}` | Yes (Bearer) | owner | Detail akun sendiri |
| PATCH | `/api/users/{id}` | Yes (Bearer) | owner | Ubah nama / email / password akun sendiri (role tidak bisa diubah) |
| DELETE | `/api/users/{id}` | Yes (Bearer) | owner | Hapus akun sendiri beserta koleksinya |
| GET | `/api/users/{id}/collection` | Yes (Bearer) | owner | Koleksi media milik user + progress (`?search=`, `?type=`, `?page=`) |
| POST | `/api/users/{id}/collection` | Yes (Bearer) | owner | Tambah media ke koleksi. Body: `{ "media_id": 1 }` |
| PATCH | `/api/users/{id}/collection/{media_id}` | Yes (Bearer) | owner | Ubah progress. Body: `{ "progress": 12 }` |
| DELETE | `/api/users/{id}/collection/{media_id}` | Yes (Bearer) | owner | Hapus media dari koleksi |
| GET | `/api/studio/media` | Yes (Bearer) | creator | Daftar media untuk Creator Studio (terbaru dulu) |
| POST | `/api/studio/media` | Yes (Bearer) | creator | Tambah media. Mendukung upload cover (`multipart/form-data`, field `poster`) |
| GET | `/api/studio/media/{id}` | Yes (Bearer) | creator | Detail media di Creator Studio |
| PATCH | `/api/studio/media/{id}` | Yes (Bearer) | creator | Ubah media. Untuk kirim file: `POST` dengan field `_method=PATCH` (method spoofing) |
| DELETE | `/api/studio/media/{id}` | Yes (Bearer) | creator | Hapus media (file cover ikut terhapus) |

**Upload cover (`poster`):** tipe `jpg`, `jpeg`, `png`, `webp`; maksimal 2 MB; disimpan di `storage/app/public/posters`
(database hanya menyimpan `poster_path`); URL publik ada di `poster_url`. Saat memakai `FormData`, jangan mengisi
header `Content-Type` manual (browser menambahkan `boundary`). Genre dikirim sebagai `genres[]` berulang.

**Kode status:**

| Status | Arti | Contoh |
|---|---|---|
| 200 | OK | Data berhasil diambil / diubah / dihapus |
| 201 | Created | Register, media baru, media masuk koleksi |
| 401 | Unauthenticated | Token tidak ada, kedaluwarsa, atau sudah di-logout; email/password salah saat login |
| 403 | Forbidden | Sudah login tapi bukan creator (Studio), atau membuka akun/koleksi milik user lain |
| 404 | Not Found | ID tidak ditemukan, atau media tidak ada di koleksi |
| 409 | Conflict | Media sudah ada di koleksi |
| 422 | Unprocessable Entity | Validasi gagal (termasuk file cover salah tipe atau lebih dari 2 MB); respons memuat `errors` per field |

Koleksi Postman (52 request: auth, role, upload, skenario gagal):
[`docs/FlipPlay.postman_collection.json`](docs/FlipPlay.postman_collection.json).

## Pengetesan

Reset data: `php artisan migrate:fresh --seed`, lalu cek alur berikut di browser (DevTools: Network dan Local Storage):

1. Register tanpa isi -> error muncul di bawah tiap field. Register valid -> `login.html?registered=1`.
2. Login -> token `flipplay_token` tersimpan; navbar menampilkan nama + role + Logout; **tidak ada** menu Creator Studio.
3. Catalog -> **Add to collection** -> tombol menjadi **In collection**; tab **My collection** menampilkan item.
4. Buka `studio.html` sebagai user -> "Access denied". Tanpa login -> dialihkan ke login.
5. Logout -> request `logout` terkirim, token terhapus. Token lama dipakai lagi -> `401`.
6. Login `creator@email.com` -> menu **Creator Studio** muncul; tambah konten + cover (`FormData`) -> cover tampil
   lewat `poster_url`, konten baru langsung muncul paling atas di Catalog.
7. Skenario gagal: password salah, form Studio kosong, file `.txt`, gambar lebih dari 2 MB, server dimatikan
   (pesan error + tombol Try again).

## Deployment (opsional)

Backend di Railway, frontend di Vercel.

- **Railway (Laravel):** Root Directory `/flipplay-api`, tambahkan database MySQL, isi variabel
  (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://REPLACE_WITH_RAILWAY_API_DOMAIN`,
  `APP_KEY=<secret-baru>`, `JWT_SECRET=<secret-baru>`, `DB_*`, `FILESYSTEM_DISK=public`,
  `LOG_CHANNEL=stderr`, `LOG_STDERR_FORMATTER=\Monolog\Formatter\JsonFormatter`,
  `CORS_ALLOWED_ORIGINS=https://REPLACE_WITH_VERCEL_FRONTEND_DOMAIN`), jalankan
  `php artisan migrate --force` dan `php artisan storage:link` di Shell, lalu pasang Volume di
  `/app/storage/app/public`.
- **Vercel (frontend):** Build Command `npm run build`, Output Directory `src` (sudah di `vercel.json`),
  environment variable `API_BASE_URL=https://REPLACE_WITH_RAILWAY_API_DOMAIN/api`.
- Setelah dua-duanya hidup, pastikan domain Vercel ada di `CORS_ALLOWED_ORIGINS`.

## Catatan keamanan

- Token JWT disimpan di `localStorage` (cukup untuk level modul ini). Risikonya: skrip yang berjalan di halaman
  (mis. lewat celah XSS) bisa membacanya. Karena itu seluruh konten dari API dirender dengan `textContent`/DOM API,
  **tidak pernah** lewat `innerHTML`. Alternatif yang lebih aman: cookie `httpOnly` atau pola access token di memori +
  refresh token di cookie `httpOnly`.
- Pilihan "Creator" saat register hanya kemudahan demo. Di aplikasi sungguhan, role creator diberikan admin.
- Pembatasan akses ditegakkan di **server** (middleware `auth:api`, `role:creator`, `owner`); penyembunyian menu di
  frontend hanya untuk pengalaman pengguna.