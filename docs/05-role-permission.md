# 05 — Role & Permission

## Daftar role

Role dibuat oleh `database/seeders/RoleSeeder.php` dan dikelola lewat Spatie Permission:

| Role | Kelompok | Fungsi utama |
| --- | --- | --- |
| `admin` | Administrasi | Master data, pengguna, role, permission, dan tindakan pemeriksaan agenda |
| `staf_protokol` | Protokol | Menyiapkan agenda (`draft`), menyunting, mengajukan |
| `kabag_protokol` | Protokol | Memeriksa agenda: setujui / revisi / tolak |
| `ajudan_bupati` | Ajudan | Agenda Bupati, konfirmasi kehadiran/disposisi |
| `ajudan_wabup` | Ajudan | Agenda Wakil Bupati, konfirmasi kehadiran/disposisi |
| `ajudan_sekda` | Ajudan | Agenda Sekda, konfirmasi kehadiran/disposisi |
| `sekpri_bupati` | Sekretariat | Membuat agenda Bupati |
| `sekpri_wabup` | Sekretariat | Membuat agenda Wakil Bupati |
| `sekpri_sekda` | Sekretariat | Membuat agenda Sekda |

Akun ajudan/sekpri **wajib** ditautkan ke `users.leader_id` agar filter agenda, default pimpinan, dan hak hapus bekerja sesuai.

## Mekanisme otorisasi yang dipakai

1. **Autentikasi aktif** — `LoginRequest` mensyaratkan `users.is_active = true`. Akun nonaktif gagal login.
2. **Middleware role** — grup route `role:admin` (alias Spatie) membatasi:
   - CRUD master data `edit/update/destroy` (pimpinan, lokasi, organisasi, petugas protokol, pakaian).
   - Seluruh resource `users`, `roles`, `permissions`.
3. **Pengecekan inline di controller**:
   - `ActivityDispositionController@store`: harus role mengandung `ajudan_`.
   - `ActivityController@destroy`: diizinkan bila pembuat agenda, role `ajudan_*`, atau `sekpri_*` yang `leader_id`-nya sama dengan pimpinan agenda.
4. **Keterkaitan akun–pimpinan** — memengaruhi data yang tampil dan default pilihan pimpinan.
5. **Permission Spatie** — tabel dan UI permission tersedia, tetapi route saat ini **belum** memakai middleware `permission:` secara langsung. Penegakan utama masih berbasis role + cek inline.

## Matriks hak akses

Keterangan penegakan: **Route** = dibatasi middleware, **Inline** = dicek di controller, **Terbuka** = route `auth` tanpa cek peran tambahan.

| Kapabilitas | admin | staf_protokol | kabag_protokol | ajudan_* | sekpri_* | Penegakan |
| --- | --- | --- | --- | --- | --- | --- |
| Lihat daftar & detail agenda | ✅ | ✅ | ✅ | ✅ | ✅ | Route `auth` |
| Tambah agenda | ✅ (draft) | ✅ (draft) | ✅ (draft) | ✅ (submitted) | ✅ (submitted) | Route `auth`; status ditentukan controller |
| Ubah agenda | ✅ | ✅ | ✅ | ✅ | ✅ | **Terbuka** (route `auth`) |
| Hapus agenda | ✅ | ✅ (jika pembuat) | ✅ (jika pembuat) | ✅ | ✅ (jika pimpinan sama) | Inline |
| Ubah status (setujui/revisi/tolak) | ✅ | ✅ | ✅ | ✅ | ✅ | **Terbuka** (route `auth`) |
| Konfirmasi hadir/skip/disposisi | ❌ | ❌ | ❌ | ✅ | ❌ | Inline (`ajudan_`) |
| Lihat master data | ✅ | ✅ | ✅ | ✅ | ✅ | Route `auth` |
| Tambah master data | ✅ | ✅ | ✅ | ✅ | ✅ | Route `auth` |
| Ubah/hapus master data | ✅ | ❌ | ❌ | ❌ | ❌ | Route `role:admin` |
| Kelola pengguna | ✅ | ❌ | ❌ | ❌ | ❌ | Route `role:admin` |
| Kelola role & permission | ✅ | ❌ | ❌ | ❌ | ❌ | Route `role:admin` |
| Akses dashboard | ✅ | ✅ | ✅ | ✅ | ✅ | Route `auth` + `verified` |

> Matriks ini menggambarkan **perilaku kode saat ini**, bukan hanya niat alur di panduan pengguna. Beberapa aksi agenda masih terbuka untuk semua pengguna login; lihat catatan di bawah.

## Catatan otorisasi (penting untuk handover)

1. **`Route::resource('activities', ...)` berada di grup `auth` tanpa pembatasan aksi.** Akibatnya `edit`, `update`, dan `updateStatus` dapat dipanggil oleh pengguna login mana pun yang mengetahui URL/ID, meskipun tombolnya tidak ditampilkan di UI.
2. **`ActivityController@updateStatus` tidak memeriksa role.** Siapa pun yang login dapat mengubah status menjadi `approved`, `rejected`, dan seterusnya lewat endpoint `PATCH /activities/{activity}/status`.
3. **`ActivityController@edit` dan `@update` tidak memeriksa kepemilikan/pimpinan.** Hanya `destroy` yang memiliki cek inline.
4. **Master data `store` terbuka untuk semua pengguna login** — ini disengaja agar ajudan/sekpri bisa menambah entri cepat, tetapi perlu dipastikan sesuai kebijakan instansi.
5. **`permission` belum dipakai di route.** Jika ingin kontrol lebih rinci, perlu memetakan permission ke route/Policy.

### Saran perbaikan (belum diterapkan)

- Buat `ActivityPolicy` untuk `view`, `create`, `update`, `delete`, `updateStatus`, `disposition`, lalu panggil `$this->authorize(...)` di controller.
- Batasi `updateStatus` ke role `kabag_protokol`/`admin` (sesuai alur), dan `edit/update` ke pembuat, staf, kabag, atau ajudan/sekpri pemilik pimpinan.
- Tambahkan middleware `permission:` bila ingin memakai Spatie Permission secara penuh.
- Nonaktifkan route registrasi publik bila akun hanya boleh dibuat admin.
