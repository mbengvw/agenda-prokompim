# 02 — Arsitektur

## Gambaran besar

SIPANDA adalah aplikasi **monolit Laravel server-rendered**. Halaman dirender dengan Blade; Alpine.js dipakai untuk interaksi kecil di sisi klien. Data disimpan di PostgreSQL. Tidak ada frontend SPA terpisah dan tidak ada API publik.

```mermaid
flowchart LR
    B[Browser] -->|HTTP| R[Route web.php]
    R --> M[Middleware: auth / verified / role]
    M --> C[Controller]
    C -->|baca| Q[QueryService]
    C -->|tulis| S[Service]
    S --> Rep[Repository]
    Q --> E[Eloquent Model]
    Rep --> E
    E --> DB[(PostgreSQL)]
    C --> V[Blade View]
    V --> B
    C -->|ekspor| P[DomPDF / CSV / JSON]
```

## Pola lapisan (standar Bam)

Proyek memakai pemisahan **jalur baca** dan **jalur tulis**:

| Jalur | Alur | Tanggung jawab |
| --- | --- | --- |
| Baca | `Controller → QueryService → Model` | Menyusun query, filter, pagination, agregasi tampilan |
| Tulis | `Controller → Service → Repository → Model` | Aturan bisnis, transaksi, sinkronisasi relasi, persistensi |

Aturan praktisnya:

- **Controller** tipis: validasi lewat FormRequest, panggil QueryService/Service, kembalikan view/redirect/response.
- **QueryService** (`app/QueryServices`) khusus membaca. Contoh: `ActivityQueryService::getPaginatedActivities()`.
- **Service** (`app/Services`) memegang aturan bisnis dan `DB::transaction`. Contoh: `ActivityService`, `ActivityDispositionService`.
- **Repository** (`app/Repositories`) membungkus operasi CRUD Eloquent. Contoh: `ActivityRepository`, `LeaderRepository`.
- **Model** (`app/Models`) memuat fillable, cast, dan relasi.

Contoh alur tulis agenda:

```text
POST /activities
  → StoreActivityRequest (validasi)
  → ActivityController@store (normalisasi input lokasi/organizer, tentukan status)
  → ActivityService@createActivity (transaksi, simpan, sync pendamping, buat agenda anak)
  → ActivityRepository@create
  → redirect + flash message
```

## Struktur folder

```text
app/
├── Http/
│   ├── Controllers/        # controller web
│   └── Requests/           # FormRequest validasi
├── Models/                 # Eloquent model
├── QueryServices/          # jalur baca
├── Repositories/           # akses data tulis
├── Services/               # aturan bisnis
├── View/Components/        # komponen layout Blade
└── Providers/
routes/
├── web.php                 # route utama
├── auth.php                # route Breeze (login, register, reset, verifikasi)
└── console.php
database/
├── migrations/             # definisi skema
├── seeders/                # role, pimpinan, pakaian
└── factories/
resources/views/            # Blade per domain (activities, users, roles, master data)
docs/                       # dokumentasi ini
```

## Penanganan request dan error

- Route utama didaftarkan di `bootstrap/app.php` (`web`) dengan health check `/up`.
- Middleware alias Spatie didaftarkan: `role`, `permission`, `role_or_permission`.
- **Sesi/CSRF kedaluwarsa (HTTP 419)** ditangani khusus: request JSON mendapat balasan JSON, request web diarahkan kembali dengan pesan "Sesi Anda telah berakhir" dan input dipertahankan (kecuali field sensitif).
- JSON otomatis dirender untuk `api/*` atau request yang meminta JSON.

## Autentikasi

- Login memakai `LoginRequest@authenticate` yang menambahkan syarat `is_active = true`. Akun nonaktif tidak bisa login.
- Fitur Breeze aktif: login, register, lupa/reset password, verifikasi email, konfirmasi password.
- Route yang butuh login memakai middleware `auth`; dashboard memakai `auth` + `verified`.
- Setelah login, pengguna diarahkan ke dashboard.

## Otorisasi

- **Level route:** grup `role:admin` membatasi CRUD master data tertentu serta pengguna/role/permission.
- **Level controller:** beberapa aksi memeriksa role secara inline, misalnya:
  - `ActivityDispositionController@store` hanya untuk role yang mengandung `ajudan_`.
  - `ActivityController@destroy` mengizinkan pembuat agenda, ajudan, atau sekpri yang terhubung ke pimpinan agenda.
- **Level akun:** `users.leader_id` menautkan akun ajudan/sekpri ke pimpinan, memengaruhi filter agenda dan disposisi.

> Catatan: belum ada `app/Policies` dan route `activities` tidak dibatasi per aksi. Detail celah ini ada di [08 — Pemeliharaan](08-pemeliharaan.md#catatan-teknis-dan-perbaikan-yang-disarankan).

## Pencatatan aktivitas

Dua mekanisme log yang ada di basis data:

1. **Spatie Activity Log** (`activity_log`) — dipakai aktif melalui trait `LogsActivity` pada model `Activity` dan pemanggilan helper `activity()` di controller/service.
2. **`activity_logs`** — tabel lama buatan aplikasi, model `ActivityLog` kosong, dan tidak dipakai oleh alur saat ini.

## Frontend

- Layout: `resources/views/layouts/app.blade.php` dan `guest.blade.php`.
- Navigasi: `resources/views/layouts/navigation.blade.php`.
- Komponen reusable: `resources/views/components/*` (mis. `searchable-select`, `time-picker`, `master-modals`, `pwa-update-guard`).
- Build aset dengan Vite: `npm run dev` (pengembangan) atau `npm run build` (produksi).
- Ada mekanisme versi aplikasi: route `/version.json` mengembalikan `version`, `min_client_version`, dan hash manifest Vite.
