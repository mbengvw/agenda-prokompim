# 04 — Model Data

Skema didefinisikan di `database/migrations`. Dokumen ini merangkum tabel domain, relasi, dan catatan tabel yang tidak lagi dipakai alur utama.

## ERD inti

```mermaid
erDiagram
    leaders ||--o{ users : "leader_id"
    leaders ||--o{ activities : "leader_id / original_leader_id / disposition_to_id"
    leaders ||--o{ activity_companions : "leader_id"
    leaders ||--o{ activity_dispositions : "from / to"
    activity_requests ||--o{ activities : "activity_request_id"
    activities ||--o{ activity_companions : "activity_id"
    activities ||--o{ activity_dispositions : "activity_id"
    activities ||--o{ activities : "parent_activity_id"
    locations ||--o{ activities : "location_id"
    organizations ||--o{ activities : "organization_id"
    protocol_officers ||--o{ activities : "protocol_officer_id"
    users ||--o{ activities : "created_by"
    users ||--o{ model_has_roles : "model_id"
    roles ||--o{ model_has_roles : "role_id"
    roles ||--o{ role_has_permissions : "role_id"
    permissions ||--o{ role_has_permissions : "permission_id"

    leaders {
        bigint id PK
        string name
        string position
        int hierarchy_level
        boolean is_active
    }
    users {
        bigint id PK
        string name
        string email
        boolean is_active
        bigint leader_id FK
    }
    activities {
        bigint id PK
        text title
        date activity_date
        time start_time
        time end_time
        boolean is_tentative
        string status
        bigint leader_id FK
        bigint original_leader_id FK
        bigint parent_activity_id FK
        bigint created_by FK
    }
    activity_companions {
        bigint id PK
        bigint activity_id FK
        bigint leader_id FK
    }
    activity_dispositions {
        bigint id PK
        bigint activity_id FK
        bigint from_leader_id FK
        bigint to_leader_id FK
        string status
    }
    locations {
        bigint id PK
        string name
    }
    organizations {
        bigint id PK
        string name
    }
    protocol_officers {
        bigint id PK
        string name
        boolean is_active
    }
    dress_codes {
        bigint id PK
        string name
        boolean is_active
    }
    roles {
        bigint id PK
        string name
    }
    permissions {
        bigint id PK
        string name
    }
```

## Kamus data

### `leaders` — pimpinan

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `name` | string | Nama pimpinan |
| `position` | string | Jabatan; dipakai untuk filter agenda dan label ekspor |
| `short_name` | string nullable | Dipakai pada nama file ekspor |
| `hierarchy_level` | integer, default `99` | 1 = tertinggi (Bupati), 2 = Wabup, 3 = Sekda, dst. |
| `is_active` | boolean, default `true` | Nonaktif tidak muncul di form |
| `timestamps` | | |

### `users` — akun pengguna

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `name` | string | |
| `role` | enum (`admin`, `sekpri-bupati`, `protokol`, `pendamping`) default `pendamping` | **Legacy**, tidak dipakai; role aktual via Spatie |
| `email` | string unique | |
| `email_verified_at` | timestamp nullable | |
| `password` | string | Hashed |
| `is_active` | boolean default `true` | Wajib `true` untuk bisa login |
| `leader_id` | FK `leaders` nullable, `nullOnDelete` | Menautkan akun ke pimpinan |
| `remember_token` | string nullable | |
| `timestamps` | | |

### `activities` — agenda kegiatan

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `activity_request_id` | FK `activity_requests` nullable | Terisi bila agenda berasal dari permintaan (UI belum tersedia) |
| `title` | text | Diubah dari string agar judul panjang tidak terpotong |
| `description` | text nullable | |
| `activity_date` | date | |
| `start_time` | time nullable | Null bila `is_tentative` |
| `end_time` | time nullable | Null bila `is_tentative` |
| `is_tentative` | boolean default `false` | Waktu belum ditentukan |
| `location_id` | FK `locations` nullable | |
| `location_text` | string nullable | Dipakai bila lokasi bukan dari master |
| `organization_id` | FK `organizations` nullable | |
| `organizer_text` | string nullable | Dipakai bila penyelenggara bukan dari master |
| `leader_id` | FK `leaders` nullable | Pimpinan yang saat ini memegang agenda |
| `original_leader_id` | FK `leaders` nullable | Pimpinan asal sebelum disposisi |
| `contact_person_name` | string nullable | |
| `contact_person_phone` | string nullable | |
| `adc` | string nullable | Ajudan/ADC |
| `is_disposition` | boolean default `false` | |
| `disposition_to_id` | FK `leaders` nullable | Tujuan disposisi terakhir |
| `protocol_officer_id` | FK `protocol_officers` nullable | PIC protokol |
| `dress_code` | string nullable | Disimpan sebagai teks (juga merujuk nama di `dress_codes`) |
| `status` | string default `scheduled` | Nilai aktual: lihat status di bawah |
| `notes` | text nullable | |
| `info` | text nullable | Informasi tambahan |
| `revision_notes` | text nullable | Catatan revisi dari pemeriksa |
| `created_by` | FK `users` nullable | |
| `parent_activity_id` | FK `activities` nullable | Agenda anak "Mendampingi …" |
| `timestamps`, `deleted_at` | | Soft delete aktif |

Status agenda yang dipakai aplikasi: `draft`, `submitted`, `revision`, `approved`, `rejected`, `cancelled`.

### `activity_companions` — pendamping agenda

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `activity_id` | FK `activities`, cascade | |
| `leader_id` | FK `leaders`, cascade | |
| `timestamps` | | |

### `activity_dispositions` — kehadiran/disposisi

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `activity_id` | FK `activities`, cascade | |
| `from_leader_id` | FK `leaders`, cascade | Pimpinan yang memberi disposisi/konfirmasi |
| `to_leader_id` | FK `leaders` nullable, cascade | Tujuan disposisi |
| `status` | string | `hadir`, `skip`, `disposisi` |
| `notes` | text nullable | |
| `timestamps` | | |

### Master data lain

| Tabel | Kolom penting | Catatan |
| --- | --- | --- |
| `locations` | `name`, `address`, `city`, `latitude`, `longitude`, `notes` | |
| `organizations` | `name`, `type`, `contact_person`, `phone`, `email`, `address`, `notes` | |
| `protocol_officers` | `name`, `employee_number`, `phone`, `email`, `position`, `is_active` | |
| `dress_codes` | `name` (unique), `description`, `is_active` | |

### Otorisasi (Spatie)

| Tabel | Isi |
| --- | --- |
| `roles` | `id`, `name`, `guard_name`, `timestamps` |
| `permissions` | `id`, `name`, `guard_name`, `timestamps` |
| `model_has_roles` | `role_id`, `model_type`, `model_id` |
| `model_has_permissions` | `permission_id`, `model_type`, `model_id` |
| `role_has_permissions` | `role_id`, `permission_id` |

### Log aktivitas

| Tabel | Status | Keterangan |
| --- | --- | --- |
| `activity_log` | **Dipakai** | Tabel Spatie Activity Log. Kolom: `log_name`, `description`, `subject_*`, `event`, `causer_*`, `attribute_changes`, `properties`, `timestamps` |
| `activity_logs` | **Legacy** | Tabel buatan awal (`activity_id`, `user_id`, `action`, `old_values`, `new_values`). Model `ActivityLog` kosong dan tidak dipakai |

## Tabel domain yang belum/tidak dipakai

Tabel berikut tetap ada di skema karena migrasi awal, tetapi tidak memiliki alur UI/logika aktif:

| Tabel | Kondisi |
| --- | --- |
| `activity_requests` | Direferensikan `activities.activity_request_id`, tetapi belum ada route/controller untuk mengelola permintaan |
| `activity_leaders` | Digantikan oleh `activity_companions`; tidak dipakai |
| `activity_tasks` | Tidak ada route/controller/logika |
| `activity_logs` | Digantikan `activity_log` milik Spatie |

## Tabel framework

`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` — standar Laravel. `sessions` dan `cache` memakai driver `database` sesuai `.env.example`.
