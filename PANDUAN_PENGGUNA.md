# Panduan Pengguna SIPANDA

**Sistem Informasi Agenda Pimpinan Daerah (SIPANDA)**

Panduan ini menjelaskan alur yang tersedia di aplikasi. Nama menu atau tombol dapat sedikit berbeda mengikuti pembaruan antarmuka. Bagian yang hanya dapat dilakukan role tertentu ditandai.

> Sebagian gambar dalam panduan ini masih berupa **placeholder**. Ganti dengan screenshot asli sesuai daftar dan aturan di [`docs/images/README.md`](docs/images/README.md).

## 1. Masuk dan navigasi

1. Buka alamat SIPANDA yang diberikan administrator.
2. Masukkan email dan kata sandi akun, lalu pilih **Log In**.
3. Setelah masuk, gunakan **Dashboard** untuk ringkasan dan tindak lanjut, **Agenda** untuk melihat agenda, serta **Master Data** untuk data referensi.
4. Pilih nama akun di kanan atas untuk membuka profil atau keluar. Profil dapat digunakan untuk memperbarui informasi akun dan kata sandi.

![Halaman masuk SIPANDA](docs/images/01-login.png)

*Gambar 01. Halaman masuk SIPANDA.*

![Halaman profil](docs/images/14-profil.png)

*Gambar 14. Halaman profil dan perubahan kata sandi.*

Akun harus sudah dibuat oleh pengelola. Jika tidak dapat masuk atau akun tidak aktif, hubungi admin sistem. Jangan membagikan kata sandi.

## 2. Peran dan tanggung jawab

| Peran | Kegiatan utama |
| --- | --- |
| Admin (`admin`) | Mengelola master data, pengguna, role, dan permission; juga memiliki tindakan agenda Kabag. |
| Staf Protokol (`staf_protokol`) | Menyunting redaksi agenda, menyiapkan agenda, dan mengajukannya ke Kabag. |
| Kabag Protokol (`kabag_protokol`) | Meninjau agenda yang diajukan, lalu menyetujui, meminta revisi, atau menolak. Dapat mengedit redaksi. |
| Ajudan (`ajudan_bupati`, `ajudan_wabup`, `ajudan_sekda`) | Membuat/mengelola agenda pimpinan terkait dan mencatat kehadiran atau disposisi. Akun perlu ditautkan ke data pimpinan yang sesuai. |
| Sekpri (`sekpri_bupati`, `sekpri_wabup`, `sekpri_sekda`) | Membuat agenda untuk pimpinan terkait. Agenda yang dibuat masuk ke alur pengajuan. |

Semua pengguna yang sudah masuk dapat melihat daftar master data dan menambahkan entri melalui form yang tersedia. Perubahan/pengelolaan master data lainnya, serta pengelolaan akun dan role, dibatasi untuk admin. Hak tindakan juga bergantung pada role, status agenda, dan keterkaitan akun dengan pimpinan.

## 3. Melihat dan mencari agenda

![Daftar agenda](docs/images/03-daftar-agenda.png)

*Gambar 03. Daftar agenda dengan pencarian, filter, dan pilihan tampilan.*

1. Buka **Agenda**.
2. Gunakan pencarian, filter tanggal, pimpinan, atau status yang tersedia untuk mempersempit daftar.
3. Pilih judul agenda untuk melihat rincian, status, catatan revisi, dan riwayat aktivitas.
4. Dashboard menampilkan jumlah kegiatan hari ini dan, jika ada, agenda yang membutuhkan persetujuan atau konfirmasi. Pilih item untuk membuka rincian dan menindaklanjutinya.

![Dashboard](docs/images/02-dashboard.png)

*Gambar 02. Dashboard dengan ringkasan dan agenda yang butuh tindakan.*

## 4. Membuat agenda

Pilih **Tambah Agenda** dari halaman Agenda. Isi informasi sesuai undangan atau konfirmasi kegiatan:

- **Nama Kegiatan** dan **Tanggal**.
- **Waktu Pelaksanaan**: isi waktu mulai; waktu selesai boleh dikosongkan jika belum diketahui. Centang **Waktu belum ditentukan (Tentatif)** bila jam belum pasti.
- **Penyelenggara** dan **Lokasi**: pilih data yang tersedia atau gunakan tombol tambah. Jika nilai yang dimasukkan bukan pilihan master, aplikasi dapat menyimpannya sebagai teks.
- **Pimpinan (Utama)** dan **Pendamping**: pilih pimpinan yang hadir sesuai kewenangan akun.
- Lengkapi deskripsi, informasi tambahan, pakaian, kontak/narahubung, PIC protokol, serta ajudan (ADC) jika tersedia.

Periksa kembali data, lalu simpan. Akun yang terhubung ke pimpinan tertentu mungkin hanya dapat memilih pimpinan tersebut. Waktu selesai harus lebih akhir daripada waktu mulai. Agenda tentatif tidak memerlukan jam mulai/selesai.

![Form agenda bagian umum](docs/images/04-form-agenda-umum.png)

*Gambar 04. Bagian umum form agenda: nama kegiatan, tanggal, dan waktu.*

![Form agenda bagian peserta](docs/images/05-form-agenda-peserta.png)

*Gambar 05. Bagian peserta: lokasi, penyelenggara, pimpinan, dan pendamping.*

![Form agenda bagian detail](docs/images/06-form-agenda-detail.png)

*Gambar 06. Bagian detail: pakaian, kontak, PIC protokol, dan ADC.*

Agenda yang dibuat staf protokol tersimpan sebagai **Draf**. Agenda yang dibuat ajudan atau sekpri masuk sebagai **Diajukan**; agenda oleh ajudan juga otomatis diberi catatan kehadiran `hadir` untuk pimpinan yang terkait.

## 5. Alur pemeriksaan dan status agenda

Alur umum untuk agenda staf:

```text
Draf → Diajukan → Disetujui
                  ↘ Revisi → (diperbaiki) → Diajukan
                  ↘ Ditolak
```

| Status | Arti/tindakan |
| --- | --- |
| **Draf** (`draft`) | Disiapkan dan belum diajukan. Staf protokol dapat memilih **Ajukan ke Kabag**. |
| **Diajukan** (`submitted`) | Menunggu pemeriksaan. Kabag/admin dapat menyetujui, meminta revisi, atau menolak. |
| **Revisi** (`revision`) | Ada koreksi yang perlu dilakukan. Baca catatan revisi, perbaiki agenda, lalu ajukan kembali. |
| **Disetujui** (`approved`) | Agenda telah disetujui. Kabag/admin dapat membatalkan persetujuan untuk mengembalikannya ke status diajukan. |
| **Ditolak** (`rejected`) | Agenda ditolak. Hubungi pihak pemeriksa bila perlu klarifikasi atau tindak lanjut. |
| **Dibatalkan** (`cancelled`) | Agenda dibatalkan. |

Pada halaman detail, staf protokol dapat mengubah redaksi agenda dan mengajukan draf/revisi. Kabag/admin melihat tindakan pemeriksaan saat agenda berstatus diajukan. Untuk revisi, tuliskan catatan yang jelas agar pembuat agenda tahu apa yang harus diperbaiki.

![Detail agenda](docs/images/07-detail-agenda.png)

*Gambar 07. Detail agenda: status, catatan revisi, dan riwayat aktivitas.*

![Aksi pemeriksaan Kabag](docs/images/08-aksi-kabag.png)

*Gambar 08. Tombol pemeriksaan Kabag: setujui, minta revisi, atau tolak.*

## 6. Mencatat kehadiran atau disposisi

Fitur ini tersedia bagi ajudan pada agenda yang relevan.

1. Buka detail agenda.
2. Di bagian tindakan ajudan, pilih **Hadir**, **Tidak Hadir/Skip**, atau **Disposisi**.
3. Jika memilih disposisi, pilih pimpinan penerima. Tambahkan catatan bila dibutuhkan.
4. Simpan, lalu pastikan status kehadiran/disposisi terlihat pada detail agenda.

![Aksi ajudan](docs/images/09-aksi-ajudan.png)

*Gambar 09. Pilihan tindakan ajudan: hadir, tidak hadir/skip, atau disposisi.*

Konfirmasi/disposisi hanya dapat dikelola oleh ajudan. Akun harus dihubungkan dengan pimpinan yang benar agar agenda yang ditangani sesuai.

## 7. Mengubah atau menghapus agenda

- Pengguna dengan akses redaksional dapat membuka detail dan memilih **Edit Redaksional**.
- Penghapusan tersedia sesuai aturan aplikasi untuk pembuat agenda, ajudan, dan sekpri pada agenda pimpinan yang ditautkan. Jika tombol hapus tidak muncul atau akses ditolak, hubungi admin/staf protokol.
- Periksa tanggal, waktu, dan data peserta lagi setelah perubahan. Riwayat tindakan pada detail dapat membantu menelusuri perubahan status.

## 8. Ekspor dan berbagi agenda

Pada halaman Agenda, gunakan pilihan ekspor yang tersedia:

- **PDF agenda pimpinan**: pilih pimpinan dan tanggal. Ringkasan ini mengelompokkan agenda yang dihadiri dan yang didisposisikan.
- **PDF tabel**: pilih pimpinan dan periode harian, mingguan, bulanan, tahunan, atau rentang tanggal. Untuk rentang, tanggal mulai dan akhir wajib diisi; tanggal akhir tidak boleh lebih awal.
- **CSV**: pilih pimpinan dan periode yang diperlukan. File disiapkan agar dapat digunakan dengan fitur impor Google Calendar.
- **WhatsApp**: gunakan ekspor teks/berbagi WhatsApp jika tersedia pada halaman.

![Panel ekspor agenda](docs/images/13-ekspor.png)

*Gambar 13. Panel ekspor: PDF, PDF tabel, CSV, dan WhatsApp.*

Periksa kembali pimpinan dan periode sebelum mengunduh atau membagikan hasil ekspor. Isi ekspor mengikuti jenis laporan yang dipilih.

## 9. Master data dan pengelolaan akun

### Master data

Menu **Master Data** memuat:

- **Pimpinan** — nama, jabatan, dan hirarki yang dipakai pada agenda.
- **Lokasi** — nama dan alamat tempat kegiatan.
- **Organisasi** — data penyelenggara.
- **Petugas Protokol** — nama dan kontak petugas.
- **Pakaian** — pilihan pakaian/dress code.

Data yang benar membantu pengisian agenda dan tampilan ekspor. Admin mengelola perubahan pada data yang sudah ada dan status aktif, sesuai kontrol di aplikasi.

![Menu master data](docs/images/10-master-data.png)

*Gambar 10. Menu master data: pimpinan, lokasi, organisasi, petugas protokol, dan pakaian.*

### Pengguna, role, dan permission (admin)

1. Buka **Master Data → Pengguna** untuk membuat/memperbarui akun, mengatur status aktif, role, dan hubungan pimpinan bila diperlukan.
2. Buka **Role** untuk mengelola kelompok peran.
3. Buka **Permission** untuk mengelola izin tindakan.
4. Pastikan akun terhubung ke pimpinan dan role yang tepat. Perubahan akses yang keliru dapat membuat tombol atau data tidak tersedia bagi pengguna.

![Pengelolaan pengguna](docs/images/11-pengguna.png)

*Gambar 11. Pengelolaan pengguna: akun, status aktif, role, dan tautan pimpinan.*

![Role dan permission](docs/images/12-role-permission.png)

*Gambar 12. Pengelolaan role dan permission.*

## 10. Kendala umum

| Kendala | Yang dapat dilakukan |
| --- | --- |
| Tidak dapat masuk | Pastikan email dan kata sandi benar. Gunakan alur lupa kata sandi jika tersedia; jika akun tidak aktif, minta bantuan admin. |
| Menu atau tombol tidak muncul | Akses mungkin dibatasi berdasarkan role, status agenda, atau pimpinan yang terhubung. Minta admin memeriksa konfigurasi akun. |
| Agenda tidak tampak pada daftar | Hapus filter tanggal/status/pimpinan, lalu cari kembali. Pastikan tanggal dan pimpinan agenda benar. |
| Tidak dapat memilih pimpinan yang diharapkan | Pengguna mungkin dibatasi pada pimpinan terkait. Minta admin memeriksa tautan pimpinan akun dan data pimpinan aktif. |
| Ekspor gagal | Pilih pimpinan terlebih dahulu; untuk ekspor rentang, lengkapi kedua tanggal dan cek urutannya. Jika tetap gagal, hubungi admin dengan jenis ekspor dan periode yang dipilih. |
| Data master salah atau ganda | Minta admin memperbaiki data master; hindari menambah entri baru jika entri yang sama sudah tersedia. |

## 11. Kontak dukungan

Lengkapi bagian ini sebelum menerbitkan panduan:

- **Admin/pengelola SIPANDA:** [nama atau unit]
- **Kontak:** [telepon/email]
- **Alamat aplikasi:** [URL resmi]
- **Versi/tanggal pembaruan panduan:** [isi setelah ditinjau]

Jangan cantumkan kata sandi, token, atau informasi rahasia pada panduan.

