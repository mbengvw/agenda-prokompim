# 07 — Instalasi & Deployment

## Prasyarat

- PHP 8.3+ (runtime proyek saat ini PHP 8.5) dengan ekstensi standar Laravel (termasuk `pdo_pgsql` untuk PostgreSQL).
- Composer 2.
- PostgreSQL.
- Node.js + npm (untuk build aset Vite).
- Web server dengan document root mengarah ke folder `public/`.

## Menjalankan di lingkungan pengembangan

Cara cepat (mengikuti skrip `composer.json`):

```bash
composer run setup
```

Perintah di atas menjalankan `composer install`, menyalin `.env`, membuat `APP_KEY`, migrasi, `npm install`, dan `npm run build`.

Langkah manual:

```bash
# 1. Dependensi PHP
composer install

# 2. Konfigurasi
cp .env.example .env
php artisan key:generate

# 3. Sesuaikan koneksi database di .env, lalu:
php artisan migrate

# 4. Data awal
php artisan db:seed

# 5. Dependensi & aset frontend
npm install
npm run build      # produksi
# atau
npm run dev        # pengembangan (Vite dev server)

# 6. Jalankan aplikasi
php artisan serve
```

Untuk pengembangan gabungan (server + Vite + queue/log):

```bash
composer run dev
```

## Konfigurasi environment penting

| Variabel | Contoh | Keterangan |
| --- | --- | --- |
| `APP_NAME` | `SIPANDA` | Nama aplikasi |
| `APP_ENV` | `local` / `production` | |
| `APP_KEY` | hasil `key:generate` | Wajib; jangan dibagikan |
| `APP_DEBUG` | `true` lokal, `false` produksi | |
| `APP_URL` | `http://localhost:8000` | |
| `APP_VERSION` | `1.0.0` | Dipakai `/version.json` |
| `APP_MIN_CLIENT_VERSION` | `1.0.0` | Versi klien minimum |
| `DB_CONNECTION` | `pgsql` | Default proyek |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | | Kredensial basis data |
| `SESSION_DRIVER` | `database` | Tabel `sessions` |
| `CACHE_STORE` | `database` | Tabel `cache` |
| `QUEUE_CONNECTION` | `database` | Belum ada job aktif |
| `LOG_CHANNEL` / `LOG_LEVEL` | `stack` / `debug` | |
| `MAIL_MAILER` | `log` | Default menulis email ke log |
| `VITE_APP_NAME` | `${APP_NAME}` | |

## Data awal dan akun default

`php artisan db:seed` menjalankan `DatabaseSeeder`, yang saat ini:

- Membuat 4 user lama dari `User::factory()` dengan kolom enum `role`: `admin@example.com`, `sekpri-bupati@example.com`, `protokol@example.com`, `pendamping@example.com` (password default factory: `password`). **User ini belum punya role Spatie.**
- Menjalankan `LeaderSeeder` (3 pimpinan) dan `DressCodeSeeder`.

> **Penting:** `RoleSeeder` (9 role operasional + akun `*@example.com`) **tidak dipanggil** oleh `DatabaseSeeder`. Jalankan terpisah bila diperlukan:
>
> ```bash
> php artisan db:seed --class=RoleSeeder
> ```
>
> Seeder ini membuat akun uji dengan password `password`. **Jangan gunakan akun/kredensial bawaan di produksi**; buat akun nyata lewat menu Pengguna dan tetapkan password aman.

Akun operasional perlu ditautkan ke `users.leader_id` (Pimpinan) agar filter agenda dan disposisi benar.

## Deployment produksi

Contoh urutan aman:

```bash
# 1. Ambil kode & dependensi tanpa dev
composer install --no-dev --optimize-autoloader

# 2. Environment produksi
cp .env.example .env
php artisan key:generate
# Set APP_ENV=production, APP_DEBUG=false, APP_URL, kredensial DB, dsb.

# 3. Migrasi (tanpa seed akun uji)
php artisan migrate --force

# 4. Aset frontend
npm ci
npm run build

# 5. Cache konfigurasi/route/view
php artisan optimize

# 6. Pastikan permission storage & bootstrap/cache dapat ditulis
```

Checklist:

- [ ] `APP_DEBUG=false` dan `APP_ENV=production`.
- [ ] Kredensial rahasia disimpan di environment/secret manager, bukan repo.
- [ ] Document root web server = `public/`.
- [ ] HTTPS aktif.
- [ ] Backup basis data sebelum migrasi berisiko.
- [ ] Akun uji `*@example.com` dihapus/dinonaktifkan.
- [ ] Registrasi publik (`/register`) dinonaktifkan bila akun hanya dibuat admin.
- [ ] `php artisan optimize:clear` bila ada perubahan konfigurasi/rute.

## Catatan operasional

- **Tidak ada scheduled task** yang didefinisikan di `routes/console.php` (hanya perintah `inspire`). Tidak perlu cron scheduler untuk saat ini.
- **Tidak ada job queue aktif.** Tabel `jobs` tersedia tetapi belum dipakai.
- **Versi klien:** endpoint `/version.json` bisa dipakai frontend/PWA untuk memaksa muat ulang saat versi berubah.
- **PWA:** ada komponen `pwa-update-guard` dan `ios-pwa-prompt`; pastikan manifest/service worker (bila ada di `public/`) ikut ter-deploy.
