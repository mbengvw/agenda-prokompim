# SIPANDA

**Sistem Informasi Agenda Pimpinan Daerah (SIPANDA)** membantu pencatatan, pemeriksaan, persetujuan, distribusi, dan publikasi agenda pimpinan daerah.

## Dokumentasi

- [Dokumentasi teknis](docs/README.md) — arsitektur, alur bisnis, model data, role, route, instalasi, dan pemeliharaan.
- [Panduan Pengguna SIPANDA](PANDUAN_PENGGUNA.md) — cara menggunakan agenda, disposisi, master data, dan administrasi akun.
- [Buku panduan versi cetak](docs/cetak/panduan-pengguna-sipanda.pdf) — PDF A4 siap cetak; versi DOCX ada di [`docs/cetak`](docs/cetak/README.md).
- Dokumen ini — ringkasan sistem dan petunjuk instalasi/pemeliharaan teknis.

## Fitur utama

- Pengelolaan agenda kegiatan dengan tanggal, waktu tentatif, lokasi, penyelenggara, pimpinan, pendamping, pakaian, kontak, PIC protokol, dan ajudan.
- Alur verifikasi oleh staf dan Kabag Protokol, termasuk revisi, persetujuan, dan penolakan.
- Konfirmasi hadir, tidak hadir, atau disposisi agenda oleh ajudan.
- Filter dan tampilan agenda serta ekspor PDF, CSV, dan format untuk dibagikan melalui WhatsApp.
- Master data pimpinan, lokasi, organisasi, petugas protokol, dan pakaian.
- Pengelolaan pengguna, role, serta permission oleh admin.

## Peran aplikasi

Role yang tersedia pada seeder: `admin`, `staf_protokol`, `kabag_protokol`, `ajudan_bupati`, `ajudan_wabup`, `ajudan_sekda`, `sekpri_bupati`, `sekpri_wabup`, dan `sekpri_sekda`. Hak atas tindakan agenda bergantung pada role, pimpinan yang terhubung ke akun, dan status agenda. Ringkasan alurnya ada di [panduan pengguna](PANDUAN_PENGGUNA.md).

## Teknologi

- PHP ^8.3 (panduan proyek menyatakan runtime PHP 8.5)
- Laravel ^13.17
- Spatie Laravel Permission ^8.3
- Blade, Alpine.js, Tailwind CSS, dan Vite
- DomPDF untuk ekspor PDF

Versi di atas berasal dari batas versi pada `composer.json` dan `package.json`; versi terpasang dapat berbeda sesuai lockfile.

## Menjalankan di lingkungan pengembangan

Persyaratan: PHP dan ekstensi yang dibutuhkan Laravel, Composer, Node.js/npm, serta basis data yang sesuai konfigurasi `.env`.

1. Pasang dependensi PHP:

   ```bash
   composer install
   ```

2. Siapkan konfigurasi lokal dan kunci aplikasi:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Atur koneksi basis data pada `.env`.

3. Jalankan migrasi dan data awal:

   ```bash
   php artisan migrate --seed
   ```

4. Pasang dependensi frontend dan jalankan Vite:

   ```bash
   npm install
   npm run dev
   ```

5. Di terminal lain, jalankan aplikasi:

   ```bash
   php artisan serve
   ```

Seeder bawaan (`DatabaseSeeder`) membuat akun contoh `*@example.com` dengan kata sandi `password` dan data pimpinan/pakaian. `RoleSeeder` — yang membuat 9 role operasional beserta akun ujinya — tidak dipanggil otomatis; jalankan `php artisan db:seed --class=RoleSeeder` bila diperlukan. Akun tersebut hanya untuk lingkungan lokal/uji; tetapkan kredensial aman dan jangan gunakan kredensial bawaan di lingkungan yang dapat diakses pengguna.

## Perintah pemeliharaan umum

```bash
php artisan migrate --force
php artisan optimize:clear
npm run build
```

Sebelum pembaruan produksi, buat dan verifikasi backup basis data serta berkas unggahan sesuai prosedur operasional instansi. Simpan rahasia produksi di pengelola rahasia atau konfigurasi server, bukan di repositori.

## Struktur data ringkas

Entitas utama mencakup pengguna dan role, pimpinan, lokasi, organisasi, petugas protokol, pakaian, agenda, pendamping agenda, disposisi, permintaan agenda, dan log aktivitas. Migrasi di `database/migrations` menjadi sumber definisi struktur basis data.

## Catatan operasional

- Daftarkan akun dan hubungkan akun ajudan/sekpri ke data pimpinan yang benar agar penyaringan agenda dan disposisi sesuai.
- Pastikan data master aktif dan mutakhir sebelum dipakai saat memasukkan agenda.
- Agenda berstatus draf, diajukan, revisi, disetujui, ditolak, atau dibatalkan; ketersediaan tombol tindakan mengikuti role.
- Panduan ini disusun dari kode aplikasi. Sesuaikan bagian operasional (alamat aplikasi, kontak dukungan, kebijakan backup, dan penanggung jawab) dengan lingkungan instansi sebelum dibagikan.
