# 06 — Route & Endpoint

Semua route web didaftarkan di `routes/web.php`; route autentikasi di `routes/auth.php`. **Tidak ada route API** dan tidak ada `routes/api.php`. Health check tersedia di `GET /up` (didaftarkan di `bootstrap/app.php`).

## Route publik

| Method | URI | Name | Keterangan |
| --- | --- | --- | --- |
| GET | `/version.json` | `app.version` | Versi aplikasi, versi klien minimum, hash manifest Vite |
| GET | `/` | — | Halaman sambutan (`welcome`) |
| GET | `/up` | — | Health check Laravel |

## Autentikasi (Breeze) — `routes/auth.php`

| Method | URI | Name | Middleware |
| --- | --- | --- | --- |
| GET/POST | `/register` | `register` | `guest` |
| GET/POST | `/login` | `login` | `guest` |
| GET/POST | `/forgot-password` | `password.request` / `password.email` | `guest` |
| GET/POST | `/reset-password/{token}` | `password.reset` / `password.store` | `guest` |
| GET | `/verify-email` | `verification.notice` | `auth` |
| GET | `/verify-email/{id}/{hash}` | `verification.verify` | `auth`, `signed`, `throttle:6,1` |
| POST | `/email/verification-notification` | `verification.send` | `auth`, `throttle:6,1` |
| GET/POST | `/confirm-password` | `password.confirm` | `auth` |
| PUT | `/password` | `password.update` | `auth` |
| POST | `/logout` | `logout` | `auth` |

## Dashboard & profil

| Method | URI | Name | Middleware / akses |
| --- | --- | --- | --- |
| GET | `/dashboard` | `dashboard` | `auth`, `verified` |
| GET | `/profile` | `profile.edit` | `auth` |
| PATCH | `/profile` | `profile.update` | `auth` |
| DELETE | `/profile` | `profile.destroy` | `auth` |

## Master data

Resource `index`, `show`, `store` tersedia untuk semua pengguna login. `create`, `edit`, `update`, `destroy` hanya untuk `admin`.

| Resource | URI dasar | Parameter | Semua `auth` | `role:admin` |
| --- | --- | --- | --- | --- |
| Pimpinan | `/leaders` | `leader` | `index`, `show`, `store` | `create`, `edit`, `update`, `destroy` |
| Lokasi | `/locations` | `location` | `index`, `show`, `store` | `create`, `edit`, `update`, `destroy` |
| Organisasi | `/organizations` | `organization` | `index`, `show`, `store` | `create`, `edit`, `update`, `destroy` |
| Petugas protokol | `/protocol-officers` | `protocolOfficer` | `index`, `show`, `store` | `create`, `edit`, `update`, `destroy` |
| Pakaian | `/dress-codes` | `dressCode` | `index`, `show`, `store` | `create`, `edit`, `update`, `destroy` |

Catatan: `show` beberapa master data belum diimplementasikan di controller (mis. `LeaderController@show` kosong).

## Administrasi akun (`role:admin`)

| Method | URI | Name |
| --- | --- | --- |
| Resource | `/users` | `users.*` |
| PATCH | `/users/{user}/toggle-status` | `users.toggle-status` |
| Resource | `/roles` | `roles.*` |
| Resource | `/permissions` | `permissions.*` |

## Agenda

Urutan pendaftaran penting: route ekspor didefinisikan **sebelum** `Route::resource('activities')` agar tidak tertangkap oleh parameter `{activity}`.

| Method | URI | Name | Aksi controller |
| --- | --- | --- | --- |
| GET | `/activities/export-pdf` | `activities.export-pdf` | `exportPdf` |
| GET | `/activities/export-pdf-table` | `activities.export-pdf-table` | `exportPdfTable` |
| GET | `/activities/export-whatsapp` | `activities.export-whatsapp` | `exportWhatsapp` |
| GET | `/activities/export-csv` | `activities.export-csv` | `exportCsv` |
| GET | `/activities` | `activities.index` | Daftar + filter + tampilan table/card/timeline |
| GET | `/activities/create` | `activities.create` | Form tambah |
| POST | `/activities` | `activities.store` | Simpan agenda |
| GET | `/activities/{activity}` | `activities.show` | Detail + log |
| GET | `/activities/{activity}/edit` | `activities.edit` | Form ubah |
| PUT/PATCH | `/activities/{activity}` | `activities.update` | Simpan perubahan |
| DELETE | `/activities/{activity}` | `activities.destroy` | Hapus (cek inline) |
| PATCH | `/activities/{activity}/status` | `activities.update-status` | Ubah status |
| POST | `/activities/{activity}/disposition` | `activities.disposition` | Kehadiran/disposisi (ajudan) |

Semua route agenda berada di grup middleware `auth`.

## Contoh request

```http
PATCH /activities/12/status
Content-Type: application/x-www-form-urlencoded

status=approved&_token=...
```

```http
POST /activities/12/disposition

status=disposisi&from_leader_id=1&to_leader_id=2&notes=Rapat%20dihadiri%20Wabup
```

Validasi status: `draft|submitted|revision|approved|rejected|cancelled`.
Validasi disposisi: `status in hadir,skip,disposisi`; `to_leader_id` wajib bila `disposisi`; `from_leader_id` wajib ada di `leaders`.
