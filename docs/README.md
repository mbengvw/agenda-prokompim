# Dokumentasi Sistem SIPANDA

Dokumentasi teknis **SIPANDA — Sistem Informasi Agenda Pimpinan Daerah** untuk kebutuhan pengembang dan serah terima (handover). Isi dokumen diturunkan langsung dari kode aplikasi, migrasi basis data, dan route yang aktif.

## Untuk siapa dokumen ini

- Pengembang yang akan merawat atau melanjutkan aplikasi.
- Tim operasional/IT yang memasang dan memelihara aplikasi.
- Pihak yang menerima serah terima sistem.

Panduan pemakaian untuk pengguna akhir ada di [`../PANDUAN_PENGGUNA.md`](../PANDUAN_PENGGUNA.md). Ringkasan proyek dan cara cepat menjalankan aplikasi ada di [`../README.md`](../README.md).

## Daftar isi

| Dokumen | Isi |
| --- | --- |
| [01 — Ringkasan Sistem](01-ringkasan-sistem.md) | Tujuan, ruang lingkup, fitur, aktor, dan teknologi |
| [02 — Arsitektur](02-arsitektur.md) | Pola lapisan, struktur folder, alur request, autentikasi |
| [03 — Alur Bisnis](03-alur-bisnis.md) | Siklus status agenda, disposisi, pendamping, dashboard |
| [04 — Model Data](04-model-data.md) | ERD, kamus data, relasi, dan tabel legacy |
| [05 — Role & Permission](05-role-permission.md) | Peran, matriks hak akses, dan catatan otorisasi |
| [06 — Route & Endpoint](06-route-endpoint.md) | Daftar route, middleware, dan aksi controller |
| [07 — Instalasi & Deployment](07-instalasi-deployment.md) | Prasyarat, langkah pasang, konfigurasi, produksi |
| [08 — Pemeliharaan](08-pemeliharaan.md) | Perintah rutin, backup, log, troubleshooting, technical debt |
| [Buku Panduan (cetak)](cetak/README.md) | Versi PDF/DOCX A4 siap cetak |

## Prinsip dokumentasi ini

- **Kode adalah sumber kebenaran.** Bila dokumen dan kode berbeda, ikuti kode lalu perbarui dokumen.
- **Versi mengikuti lockfile.** Versi paket aktual ada di `composer.lock` dan `package-lock.json`, bukan hanya batas versi di manifest.
- **Catatan jujur.** Bagian yang belum ideal (misalnya tabel legacy atau celah otorisasi) dicatat di [08 — Pemeliharaan](08-pemeliharaan.md), bukan disembunyikan.
