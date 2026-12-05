# 03 — Alur Bisnis

## 1. Siklus status agenda

Status disimpan sebagai string pada `activities.status`. Nilai yang diterima oleh `ActivityController@updateStatus`: `draft`, `submitted`, `revision`, `approved`, `rejected`, `cancelled`.

```mermaid
stateDiagram-v2
    [*] --> draft: dibuat staf/admin
    [*] --> submitted: dibuat ajudan/sekpri
    draft --> submitted: ajukan ke Kabag
    submitted --> approved: Kabag setujui
    submitted --> revision: Kabag minta revisi
    submitted --> rejected: Kabag tolak
    revision --> submitted: perbaiki lalu ajukan ulang
    approved --> submitted: batalkan persetujuan
    approved --> cancelled: batalkan agenda
    draft --> cancelled: batalkan
    revision --> cancelled: batalkan
    submitted --> cancelled: batalkan
```

| Status | Arti | Pelaku umum |
| --- | --- | --- |
| `draft` | Draf, belum diajukan | Staf protokol/admin |
| `submitted` | Menunggu pemeriksaan | Dibuat ajudan/sekpri, atau hasil pengajuan staf |
| `revision` | Perlu perbaikan, disertai `revision_notes` | Kabag/admin |
| `approved` | Disetujui | Kabag/admin |
| `rejected` | Ditolak | Kabag/admin |
| `cancelled` | Dibatalkan | Pengelola agenda |

Catatan implementasi:

- Saat `store`, status ditentukan otomatis: role yang mengandung `ajudan_` atau `sekpri_` → `submitted`; selain itu → `draft`.
- `ActivityService@updateStatus` ikut menyinkronkan status ke **agenda anak** (agenda pendamping) bila agenda induk berubah status.
- Migration awal memberi default `scheduled`, padahal alur aplikasi memakai nilai di atas. Nilai default ini tidak pernah dipakai karena `store` selalu mengisi status. Lihat [08](08-pemeliharaan.md).

## 2. Pembuatan agenda per peran

```mermaid
flowchart TD
    A[User membuat agenda] --> B{Role?}
    B -->|staf_protokol / admin| C[status = draft]
    B -->|sekpri_*| D[status = submitted]
    B -->|ajudan_*| E[status = submitted + catat kehadiran 'hadir' otomatis]
    C --> F[Simpan agenda]
    D --> F
    E --> F
    F --> G[Pendamping dipilih?]
    G -->|ya| H[Buat agenda anak 'Mendampingi ...']
    G -->|tidak| I[Selesai]
    H --> I
```

- Agenda anak hanya dibuat untuk agenda induk (`parent_activity_id = null`).
- Tiap pendamping mendapat satu agenda anak dengan `parent_activity_id` mengarah ke induk.
- Saat agenda diperbarui, daftar agenda anak disinkronkan (buat/ubah/soft-delete) oleh `ActivityService@syncCompanionActivities`.
- Saat agenda dihapus, agenda anak ikut dihapus.

## 3. Kehadiran dan disposisi (ajudan)

Endpoint: `POST /activities/{activity}/disposition` (`ActivityDispositionController@store`).

Status disposisi yang valid: `hadir`, `skip`, `disposisi`.

```mermaid
flowchart TD
    A[Ajudan membuka agenda] --> B{Pilih status}
    B -->|hadir| C[Simpan disposisi: hadir]
    B -->|skip| D[Simpan disposisi: skip]
    B -->|disposisi| E[Pilih pimpinan tujuan]
    E --> F[Simpan disposisi: disposisi]
    F --> G[leader_id agenda = pimpinan tujuan]
    G --> H[is_disposition = true]
    H --> I[Hapus agenda anak 'Mendampingi' pimpinan tujuan bila ada]
    C --> J[Selesai]
    D --> J
```

Detail penting:

- Disposisi dicatat di `activity_dispositions` dengan pasangan `activity_id` + `from_leader_id`; jika sudah ada, datanya diperbarui (`updateOrCreate`).
- Saat `disposisi`, `activities.leader_id` diganti ke pimpinan tujuan agar agenda muncul di dashboard pimpinan tersebut, dan `original_leader_id` tetap menyimpan pimpinan asal.
- Bila pimpinan tujuan sebelumnya adalah pendamping, agenda anak "Mendampingi" miliknya dihapus agar tidak duplikat.
- Bila ajudan mengubah disposisi kembali ke `hadir`/`skip`, agenda dikembalikan ke pimpinan asal dan agenda anak yang sempat di-soft-delete dipulihkan.
- Hanya role yang mengandung `ajudan_` yang boleh memanggil endpoint ini (cek inline di controller).

## 4. Dashboard tindak lanjut

`GET /dashboard` menampilkan agenda yang butuh aksi:

- Status `submitted` (menunggu pemeriksaan), **atau**
- Status `approved` tetapi pimpinan pada agenda belum punya disposisi dengan `from_leader_id = activities.leader_id` (belum dikonfirmasi).

Jika akun terhubung ke `leader_id`, daftar dibatasi ke agenda pimpinan tersebut. Urutan: tanggal lalu jam mulai.

## 5. Filter dan tampilan agenda

- Halaman `activities.index` mendukung pencarian teks (judul, deskripsi, `location_text`), filter pimpinan (berdasarkan `position`), filter tanggal, dan filter status.
- Akun dengan `leader_id` otomatis difilter ke pimpinan tersebut.
- Akun tanpa `leader_id` dan tanpa filter pimpinan diarahkan ke halaman pilih pimpinan (`activities.select-leader`).
- Tampilan tersedia: `table`, `card`, `timeline`. Timeline menghitung posisi agenda per pimpinan dalam rentang 04:00–22:00 dan menandai konflik jadwal.

## 6. Ekspor dan berbagi

| Route | Output | Sumber data |
| --- | --- | --- |
| `activities.export-pdf` | PDF ringkasan harian per pimpinan | Agenda `approved`/`submitted`, dipisah "dihadiri" dan "didisposisi" |
| `activities.export-pdf-table` | PDF tabel A4 landscape | Periode harian/mingguan/bulanan/tahunan/rentang |
| `activities.export-csv` | CSV kompatibel Google Calendar | Periode yang sama dengan PDF tabel |
| `activities.export-whatsapp` | JSON `{ text }` untuk dibagikan | Agenda harian per pimpinan |

Catatan perilaku:

- Ekspor PDF ringkasan memakai disposisi berstatus `hadir` untuk daftar dihadiri dan `disposisi` untuk daftar didisposisikan.
- Ekspor tabel/CSV memakai agenda milik pimpinan (`leader_id`) atau yang pernah menjadi pimpinan asal (`original_leader_id`).
- Ekspor WhatsApp mengabaikan filter disposisi `hadir` (baris `whereHas` dikomentari) sehingga menampilkan seluruh agenda pimpinan pada tanggal tersebut. Perbedaan ini perlu diketahui saat mengubah perilaku ekspor.

## 7. Master data

- Semua pengguna login dapat melihat (`index`) dan menambah (`store`) master data.
- Perubahan dan penghapusan (`edit`, `update`, `destroy`) hanya untuk `admin`.
- Master data aktif (`is_active = true`) yang muncul di form agenda; data nonaktif tetap tersimpan untuk riwayat.
