# 01 — Ringkasan Sistem

## Identitas

| Item | Nilai |
| --- | --- |
| Nama aplikasi | **SIPANDA** |
| Kepanjangan | Sistem Informasi Agenda Pimpinan Daerah |
| Jenis | Aplikasi web monolitik (server-rendered) |
| Domain | Administrasi agenda/protokol pimpinan daerah |
| Bahasa antarmuka | Indonesia |
| Repositori | `sim-pimpinan` |

## Tujuan

Membantu pengelolaan agenda pimpinan daerah mulai dari pencatatan, pemeriksaan redaksi, persetujuan, distribusi/disposisi, sampai publikasi agenda dalam bentuk PDF, CSV, dan teks WhatsApp.

## Ruang lingkup fitur

1. **Agenda kegiatan** — tanggal, waktu (termasuk tentatif), lokasi, penyelenggara, pimpinan utama, pendamping, pakaian, narahubung, PIC protokol, dan ADC.
2. **Alur pemeriksaan** — draf → diajukan → disetujui / revisi / ditolak / dibatalkan.
3. **Konfirmasi kehadiran & disposisi** — ajudan mencatat hadir, tidak hadir/skip, atau mendisposisikan agenda ke pimpinan lain.
4. **Pendamping otomatis** — agenda pimpinan utama menghasilkan agenda "Mendampingi …" untuk tiap pendamping.
5. **Dashboard tindak lanjut** — menampilkan agenda yang perlu persetujuan atau konfirmasi.
6. **Ekspor & berbagi** — PDF ringkasan, PDF tabel periode, CSV Google Calendar, dan teks WhatsApp.
7. **Master data** — pimpinan, lokasi, organisasi, petugas protokol, dan pakaian.
8. **Administrasi akun** — pengguna, role, permission, status aktif, dan keterkaitan akun dengan pimpinan.
9. **Log aktivitas** — riwayat perubahan agenda dan disposisi.

## Aktor utama

Role yang di-seed (lihat `database/seeders/RoleSeeder.php`):

`admin`, `staf_protokol`, `kabag_protokol`, `ajudan_bupati`, `ajudan_wabup`, `ajudan_sekda`, `sekpri_bupati`, `sekpri_wabup`, `sekpri_sekda`.

Rincian hak akses ada di [05 — Role & Permission](05-role-permission.md).

## Teknologi

Versi di bawah adalah versi terpasang saat dokumen ini dibuat (dari `composer.lock` / `package-lock.json`).

| Lapisan | Teknologi |
| --- | --- |
| Bahasa | PHP 8.5 (runtime), `composer.json` mensyaratkan `^8.3` |
| Framework | Laravel 13.34.0 |
| Basis data | PostgreSQL (default `pgsql`) |
| Templating | Blade |
| Interaksi klien | Alpine.js 3.17 |
| Styling | Tailwind CSS + PostCSS + Vite 8 |
| Autentikasi | Laravel Breeze 2.4 |
| Otorisasi | `spatie/laravel-permission` 8.3 |
| Log aktivitas | `spatie/laravel-activitylog` 5.1 |
| Ekspor PDF | `barryvdh/laravel-dompdf` 3.1 (`dompdf/dompdf` 3.1.6) |
| Pengujian | Pest 5.2 / PHPUnit 13 |
| Formatter | Laravel Pint 1.32 |

Catatan: `package.json` memuat `tailwindcss ^3.1.0` sekaligus `@tailwindcss/vite ^4.0.0`. Versi terpasang di lockfile adalah Tailwind 3.4.19. Konfigurasi build mengikuti `vite.config.js` dan `tailwind.config.js` yang ada.

## Batasan sistem saat ini

- Tidak ada route API (`routes/api.php` tidak ada). Semua interaksi lewat web + sebagian respons JSON (mis. ekspor WhatsApp, store master data via `wantsJson`).
- Tidak ada job/queue yang didefinisikan; tabel `jobs` tersedia tetapi belum dipakai untuk proses latar.
- Tidak ada notifikasi otomatis (email/WhatsApp) — ekspor WhatsApp menghasilkan teks untuk dibagikan manual.
- Registrasi mandiri tersedia di route Breeze (`/register`), tetapi akun operasional idealnya dibuat admin. Pertimbangkan menonaktifkan registrasi di produksi.
- Otorisasi agenda belum memakai Policy; sebagian pengecekan dilakukan inline di controller. Lihat catatan di [08](08-pemeliharaan.md).
