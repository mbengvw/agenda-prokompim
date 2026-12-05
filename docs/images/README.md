# Gambar Panduan Pengguna

Folder ini menyimpan screenshot untuk [`../../PANDUAN_PENGGUNA.md`](../../PANDUAN_PENGGUNA.md).

Saat ini semua file adalah **placeholder**. Ganti isinya dengan screenshot asli tanpa mengubah nama file, agar tautan di panduan tetap bekerja.

Nomor pada nama file juga dipakai sebagai nomor gambar di panduan (misalnya `04-form-agenda-umum.png` tampil sebagai *Gambar 04*).

## Daftar gambar

| File | Isi yang diharapkan |
| --- | --- |
| `01-login.png` | Form email dan kata sandi |
| `02-dashboard.png` | Ringkasan dan agenda yang butuh tindakan |
| `03-daftar-agenda.png` | Pencarian, filter, dan pilihan tampilan |
| `04-form-agenda-umum.png` | Nama kegiatan, tanggal, dan waktu |
| `05-form-agenda-peserta.png` | Lokasi, penyelenggara, pimpinan, pendamping |
| `06-form-agenda-detail.png` | Pakaian, kontak, PIC protokol, dan ADC |
| `07-detail-agenda.png` | Status, catatan revisi, dan riwayat aktivitas |
| `08-aksi-kabag.png` | Tombol setujui, minta revisi, atau tolak |
| `09-aksi-ajudan.png` | Pilihan hadir, tidak hadir/skip, atau disposisi |
| `10-master-data.png` | Menu master data |
| `11-pengguna.png` | Pengelolaan akun, status aktif, role, tautan pimpinan |
| `12-role-permission.png` | Pengelolaan role dan permission |
| `13-ekspor.png` | Panel ekspor PDF, PDF tabel, CSV, dan WhatsApp |
| `14-profil.png` | Halaman profil dan ubah kata sandi |

## Aturan capture

1. **Gunakan lingkungan staging**, bukan produksi. Isi dengan data contoh.
2. **Masking data sensitif** — nama pejabat, nomor HP, alamat email, dan agenda nyata. Gunakan data fiktif.
3. **Ukuran konsisten** — disarankan 1440×900 untuk desktop. Crop ke area yang relevan agar teks tetap terbaca.
4. **Anotasi** — tandai tombol/menu yang dimaksud dengan kotak, panah, atau nomor. Jangan menutupi teks penting.
5. **Format** — PNG untuk teks tajam; optimalkan ukuran sebelum commit.
6. **Alt text** — sudah disediakan di panduan; perbarui bila isi gambar berubah.
7. **Mobile** — tambahkan screenshot mobile (mis. 390×844) untuk alur ajudan bila diperlukan.

## Setelah mengganti gambar

1. Pastikan nama file sama.
2. Cek tampilan di GitHub/editor Markdown.
3. Perbarui bagian "Versi/tanggal pembaruan panduan" di `PANDUAN_PENGGUNA.md`.
4. Commit gambar bersama perubahan panduan.
