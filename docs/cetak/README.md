# Buku Panduan Pengguna (versi cetak)

Folder ini berisi buku panduan untuk dicetak.

| File | Keterangan |
| --- | --- |
| `panduan-pengguna-sipanda.pdf` | **Siap cetak**, A4 portrait, 18 halaman, sudah ada nomor halaman dan daftar isi |
| `panduan-pengguna-sipanda.docx` | Versi **editable** untuk revisi/approval instansi |
| `build/build_panduan.py` | Skrip pembangun dari `PANDUAN_PENGGUNA.md` |

## Yang sudah diformat

- Ukuran A4 portrait (210×297 mm), margin dalam 2,5 cm untuk jilid.
- Sampul: logo Kabupaten Kuningan, judul, edisi, dan kredit pengembang.
- Header "Panduan Pengguna SIPANDA" dan footer "Halaman X dari Y".
- Daftar isi otomatis dengan nomor halaman.
- Setiap bab dimulai di halaman baru.
- Tabel memakai garis penuh dan baris judul tebal.
- Gambar dibatasi 13 cm agar tidak memenuhi halaman.

## Sebelum cetak final

1. **Ganti placeholder screenshot** di `docs/images/` dengan screenshot asli (nama file sama).
2. Lengkapi **Kontak dukungan** di `PANDUAN_PENGGUNA.md` (nama unit, telepon/email, URL resmi).
3. Periksa kembali **halaman sampul**: nama instansi diasumsikan "Pemerintah Kabupaten Kuningan" dan kredit "Dikembangkan oleh LEAD-IT" berdasarkan aset di `public/images/`.
4. Sesuaikan **edisi/tahun** di `build/build_panduan.py` bila perlu.
5. Bangun ulang:

   ```bash
   python3 docs/cetak/build/build_panduan.py
   ```

## Prasyarat build

- `pandoc`
- LibreOffice + Python UNO (`python3 -c "import uno"`)
- Python `Pillow` (`PIL`) untuk membaca rasio logo
- Font: Times New Roman / Arial (LibreOffice memakai Liberation Serif/Sans sebagai substitusi metrik)

## Catatan

- Sumber teks tetap `PANDUAN_PENGGUNA.md`. Jangan menyunting `body.md` karena file itu dibuat ulang oleh skrip.
- Skrip menjalankan LibreOffice headless dengan profil terpisah di `/tmp`, sehingga tidak mengganggu dokumen LibreOffice yang sedang dibuka.
- Jika build gagal karena proses LibreOffice tertinggal, tutup LibreOffice lalu jalankan ulang.
