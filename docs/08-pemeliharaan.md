# 08 — Pemeliharaan

## Perintah rutin

```bash
# Migrasi
php artisan migrate --force

# Bersihkan cache konfigurasi/route/view
php artisan optimize:clear

# Cache ulang untuk produksi
php artisan optimize

# Build aset
npm run build

# Format kode (setelah mengubah PHP)
vendor/bin/pint --dirty --format agent

# Test
php artisan test --compact
# atau file tertentu
php artisan test --compact tests/Feature/ActivityStatusTest.php
```

## Backup

Yang perlu dibackup:

1. **Basis data PostgreSQL** — seluruh tabel domain.
2. **File environment** (`.env`) — simpan di tempat aman, jangan di repo.
3. **Folder `storage/`** — bila nanti ada unggahan; saat ini aplikasi belum menyimpan file unggahan pengguna.
4. **Build aset** (`public/build`) dapat dibuat ulang dari source, tidak wajib dibackup.

Verifikasi hasil restore secara berkala di lingkungan non-produksi.

## Log dan audit

| Sumber | Lokasi | Isi |
| --- | --- | --- |
| Log aplikasi | `storage/logs/laravel.log` | Error/exception aplikasi |
| Spatie Activity Log | tabel `activity_log` | Riwayat perubahan agenda & disposisi, pelaku (`causer`), perubahan atribut |
| Log server/web | sesuai konfigurasi server | Akses dan error HTTP |

Log aktivitas ditampilkan di halaman detail agenda (`ActivityController@show`) dengan memfilter `subject_type = App\Models\Activity` dan `subject_id` agenda tersebut.

## Troubleshooting

### "Sesi Anda telah berakhir" (HTTP 419)

Aplikasi menangani 419 secara khusus (lihat `bootstrap/app.php`). Penyebab umum:

- `APP_KEY` berubah / kosong.
- Cookie/sesi kedaluwarsa atau domain cookie tidak cocok.
- `SESSION_DRIVER=database` tetapi tabel `sessions` belum dimigrasi.

Tindakan: pastikan `APP_KEY` tetap, jalankan `php artisan migrate`, lalu muat ulang halaman.

### "Unable to locate file in Vite manifest"

Aset belum dibuild atau `public/build` hilang.

```bash
npm install
npm run build
```

Untuk pengembangan jalankan `npm run dev` (atau `composer run dev`).

### Perubahan UI/aset tidak muncul

- Jalankan `npm run build` (produksi) atau pastikan Vite dev server aktif.
- Cek `/version.json`; hash manifest berubah saat build baru.
- Jalankan `php artisan optimize:clear` bila cache view/route menghalangi.

### Login gagal padahal email/password benar

- Cek `users.is_active` — login mensyaratkan `true`.
- Cek role Spatie pengguna (`model_has_roles`). User lama dari `DatabaseSeeder` **tidak** otomatis punya role.
- Cek `APP_KEY` dan driver sesi.

### Agenda tidak muncul untuk pengguna tertentu

- Akun dengan `users.leader_id` otomatis difilter ke pimpinan tersebut.
- Agenda hasil disposisi pindah `leader_id` ke pimpinan tujuan; cek `original_leader_id`.
- Pastikan `activity_date`, filter pimpinan/status, dan role akun sesuai.

### Tombol/aksi tidak muncul

- Tombol mengikuti role, status agenda, dan keterkaitan pimpinan.
- Cek role akun dan `leader_id`.
- Untuk master data, aksi ubah/hapus hanya `admin`.

### Perubahan role/permission tidak berefek

Spatie menyimpan cache permission. Jalankan:

```bash
php artisan permission:cache-reset
# atau
php artisan optimize:clear
```

### Koneksi database gagal

- Pastikan PostgreSQL berjalan dan `DB_*` di `.env` benar.
- Pastikan ekstensi `pdo_pgsql` aktif.
- Coba `php artisan config:clear` setelah mengubah `.env`.

## Pengujian

Proyek memakai Pest. Test yang tersedia mencakup alur agenda (status, validasi, pendamping, filter, info), ekspor PDF/CSV, versi aplikasi, autentikasi, profil, dan password.

```bash
php artisan test --compact
```

Setelah perubahan fitur, jalankan test paling spesifik dulu, lalu perluas. Untuk perubahan perilaku, tambahkan test regresi.

## Catatan teknis dan perbaikan yang disarankan

Catatan berikut adalah temuan dari kode saat ini. **Belum diubah** karena di luar lingkup dokumentasi.

1. **Otorisasi agenda belum ketat.** `Route::resource('activities')` hanya memakai `auth`; `updateStatus`, `edit`, dan `update` tidak memeriksa role/kepemilikan. Disarankan membuat `ActivityPolicy` dan memanggil `authorize()`.
2. **`RoleSeeder` tidak terpasang di `DatabaseSeeder`.** `php artisan db:seed` tidak membuat 9 role operasional; `RoleSeeder` harus dijalankan manual. Ini juga berbeda dari klaim di `README.md` lama.
3. **Default status migration tidak sesuai alur.** `activities.status` default `scheduled`, sedangkan aplikasi memakai `draft/submitted/revision/approved/rejected/cancelled`. Tidak berdampak selama `store` selalu mengisi status, tetapi sebaiknya diselaraskan lewat migrasi baru.
4. **Tabel legacy.** `activity_requests`, `activity_leaders`, `activity_tasks`, dan `activity_logs` tidak dipakai alur aktif. Jangan hapus tanpa memastikan tidak ada data/relasi yang masih dibutuhkan; `activities.activity_request_id` masih mereferensikan `activity_requests`.
5. **Kolom legacy `users.role`.** Enum lama tidak dipakai; role aktual via Spatie. Sebaiknya dihapus di migrasi terpisah setelah audit.
6. **Dua mekanisme log.** Gunakan `activity_log` (Spatie). Hindari menulis ke `activity_logs` yang lama.
7. **Ekspor WhatsApp berbeda dari ekspor PDF.** Filter `hadir` pada ekspor WhatsApp dikomentari, sehingga menampilkan seluruh agenda pimpinan pada tanggal itu. Samakan bila perilaku seragam diinginkan.
8. **Permission belum dipakai di route.** UI permission ada, tetapi penegakan masih role + cek inline.
9. **Registrasi publik aktif.** Route `/register` tersedia; pertimbangkan menonaktifkan di produksi.
10. **Belum ada antrean/job dan scheduled task.** Tidak masalah untuk kebutuhan saat ini, tetapi perlu ditambah bila muncul proses latar (mis. pengingat agenda).
11. **Master data `store` terbuka untuk semua pengguna login.** Sesuai desain saat ini; tinjau bila kebijakan instansi membatasi.

## Panduan upgrade

Sebelum menaikkan versi Laravel/paket:

1. Baca changelog paket (Laravel, Spatie Permission, Spatie Activity Log, DomPDF).
2. Jalankan test lengkap di branch terpisah.
3. Cek perubahan skema/migrasi baru.
4. Uji ekspor PDF/CSV karena bergantung pada DomPDF dan format tanggal.
5. Backup basis data sebelum `migrate --force` di produksi.
