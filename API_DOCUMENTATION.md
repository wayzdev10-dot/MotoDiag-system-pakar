# Dokumentasi API & Integrasi — MotorDiag

Seluruh API publik menggunakan prefix `/api/v1` dengan respons JSON UTF-8 dan autentikasi **Laravel Sanctum** (`Authorization: Bearer <token>`).

---

## 1. Public & Authentication Endpoints

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `GET` | `/api/v1/health` | Publik | Status layanan Laravel & koneksi database |
| `POST` | `/api/v1/register` | Publik | Registrasi akun baru (`name`, `email`, `password`, `password_confirmation`, `phone?`) -> returns Sanctum token |
| `POST` | `/api/v1/login` | Publik | Login (`email`, `password`, rate limited 10/min) -> returns Sanctum token |
| `POST` | `/api/v1/logout` | Sanctum | Mencabut token aktif saat ini |
| `GET` | `/api/v1/user` | Sanctum | Profil user terautentikasi |

---

## 2. Resource Endpoints (Memerlukan `Authorization: Bearer <token>`)

### Motorcycles & History
| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/api/v1/motorcycles` | Daftar motor milik user (paginated) |
| `POST` | `/api/v1/motorcycles` | Tambah motor (mendukung `photo` multipart) |
| `GET` | `/api/v1/motorcycles/{id}` | Detail motor (ownership check -> 403 jika bukan milik user) |
| `PUT/PATCH` | `/api/v1/motorcycles/{id}` | Perbarui motor |
| `DELETE` | `/api/v1/motorcycles/{id}` | Soft-delete motor |
| `PATCH` | `/api/v1/motorcycles/{id}/activate` | Tetapkan motor aktif |
| `GET` | `/api/v1/motorcycles/{id}/history` | Rekam medis gabungan diagnosis & servis motor |

### Diagnosis (Sistem Pakar)
| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/api/v1/diagnoses` | Daftar diagnosis user (filter opsional `?motorcycle_id=`) |
| `POST` | `/api/v1/diagnoses` | Jalankan sesi diagnosis via Python Forward Chaining + History Checker |
| `GET` | `/api/v1/diagnoses/{id}` | Detail hasil diagnosis, rule cocok, safety warning, & `related_history` |

### Odometer, Oli, Servis, Reminder, Pengeluaran & Dashboard
| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` / `POST` | `/api/v1/odometer-logs` | Daftar & catat pembacaan odometer (`409 ODOMETER_CONFLICT` jika km turun tanpa konfirmasi) |
| `GET` / `POST` | `/api/v1/oil-changes` | Daftar & catat penggantian oli + foto privat |
| `GET` / `PUT` / `DELETE` | `/api/v1/oil-changes/{id}` | Detail, ubah, hapus catatan oli |
| `GET` | `/api/v1/motorcycles/{id}/oil-changes` | Riwayat oli & ringkasan kalkulasi jarak pemakaian oli |
| `GET` / `POST` | `/api/v1/service-records` | Daftar & catat servis/perbaikan |
| `GET` / `PUT` / `DELETE` | `/api/v1/service-records/{id}` | Detail, ubah, hapus catatan servis |
| `GET` | `/api/v1/motorcycles/{id}/service-records` | Riwayat servis per motor |
| `GET` / `POST` | `/api/v1/reminders` | Daftar & buat pengingat (`date`, `kilometer`, `both`) |
| `GET` / `PUT` / `DELETE` | `/api/v1/reminders/{id}` | Detail, ubah/selesaikan, hapus pengingat |
| `GET` | `/api/v1/expenses` | Ringkasan biaya bulanan, tahunan, total & daftar transaksi (`?motorcycle_id=&from=&to=`) |
| `GET` | `/api/v1/dashboard` | Ringkasan dashboard motor aktif user |

---

## 3. API Internal Python FastAPI (`http://127.0.0.1:8001`)

- `GET /health` — Health check layanan Python.
- `POST /infer` — Memerlukan header `Authorization: Bearer <SERVICE_TOKEN>`.
  - **Request:** `{ "request_id": "diag-1", "answers": { "G001": "yes" }, "rules": [ ... ] }`
  - **Response:** `{ "success": true, "request_id": "diag-1", "matched": true, "matched_rules": [...], "damage_codes": [...], "matched_conditions": [...], "explanation": "..." }`

---

## 4. Standar Error Code

| HTTP | Code | Arti |
|---|---|---|
| 401 | `UNAUTHENTICATED` | Token user atau internal service tidak valid |
| 403 | `FORBIDDEN` | Pelanggaran ownership atau role |
| 404 | `RESOURCE_NOT_FOUND` | Resource tidak ditemukan |
| 409 | `ODOMETER_CONFLICT` | Kilometer lebih rendah dari pembacaan terakhir tanpa konfirmasi koreksi |
| 422 | `VALIDATION_ERROR` | Payload tidak memenuhi aturan validasi |
| 429 | `RATE_LIMITED` | Melewati batas rate limiting |
| 502/503 | `EXPERT_SERVICE_UNAVAILABLE` / `EXPERT_INTEGRITY_ERROR` | Layanan Python gagal, offline, atau mengembalikan kode rule/damage tidak dikenal |
| 504 | `EXPERT_SERVICE_TIMEOUT` | Layanan Python melewati batas waktu tunggu |
