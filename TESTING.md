# Panduan Pengujian (Automated Testing) — MotorDiag

Seluruh pengujian otomatis menggunakan database uji terpisah (`motordiag_test`) sebagaimana dikonfigurasi pada `phpunit.xml` sehingga **tidak pernah menyentuh database development (`motordiag`)**.

---

## 1. Menjalankan Test Python Expert System (Pytest)

```powershell
cd expert-system
.\.venv\Scripts\pytest.exe -v
```

### Cakupan Test Python (`18 test cases`)
- `tests/test_health.py` — Endpoint `GET /health`.
- `tests/test_evaluator.py` — Kondisi `AND`, `unknown` tidak pernah dianggap `no`, gejala absen default `unknown`, skip rule nonaktif/non-approved.
- `tests/test_engine.py` — Semua kondisi terpenuhi, mismatch satu kondisi, jawaban `unknown`, jawaban kosong, multi-rule terurut prioritas, multi-rule ke kerusakan sama (OR via rule terpisah), rule nonaktif/draft.
- `tests/test_api.py` — Autentikasi internal Bearer token (401 jika kosong/salah), kontrak JSON `/infer`, validasi schema ketat (rule tanpa kondisi, kode gejala ilegal, jawaban ilegal -> 422 `VALIDATION_ERROR`).

---

## 2. Menjalankan Test Laravel (PHPUnit)

Pastikan layanan MariaDB (`motordiag_test`) dan Python FastAPI (`http://127.0.0.1:8001`) aktif untuk menguji integrasi live end-to-end:

```powershell
php artisan test
```

### Cakupan Test Laravel (`72 test cases`, `495+ assertions`)
| Suite | Fokus Pengujian |
|---|---|
| `FoundationTest` | Boot Laravel, `/api/v1/health`, isolasi DB `motordiag_test`, konfigurasi `motordiag.php` |
| `DatabaseFoundationTest` | Keberadaan 13 tabel ERD, relasi Eloquent, FK constraint, unique composite constraint, soft delete, simulasi marker |
| `AuthAndAuthorizationTest` | Registrasi (password hash, anti-eskalasi role), duplikasi email, login/logout Web & Sanctum API, profil & ubah password, middleware `role:admin,expert` |
| `MotorcycleManagementTest` | CRUD Web & API, multi-motor, switching motor aktif, private photo upload & ownership 403, validasi MIME/input |
| `KnowledgeBaseManagementTest` | CRUD gejala/kerusakan/rule, kode unik, pencegahan duplikasi gejala dalam rule, guard `BR-002` (tidak bisa aktif sebelum `approved` + `expert_reference`), proteksi hapus data terpakai |
| `ExpertSystemIntegrationTest` | Filter rule `approved+active`, deteksi manipulasi kode rule/damage (`TC-ES-09`), respons malformed, HTTP 401, timeout (504), offline (503), dan **live HTTP end-to-end ke FastAPI :8001** |
| `DiagnosisModuleTest` | Wizard, eksekusi live dengan Python, multi-rule + peringatan keselamatan rem/ABS (`referred`), `unknown` & `no_match`, Python offline -> `failed` tanpa hasil palsu, ownership, API `/api/v1/diagnoses` |
| `HistoryBasedDiagnosisTest` | Pencarian riwayat motor sama (`same_damage` vs `same_system_category`), label *kemungkinan terdahulu* vs *dikonfirmasi mekanik*, isolasi lintas motor & lintas user, histori tidak memengaruhi Forward Chaining |
| `ServiceRecordsTest` | CRUD servis rutin & tertaut diagnosis/damage, foto bukti privat + validasi MIME & ukuran >5MB, ownership Web/File/API |
| `OdometerTrackingTest` | Pembacaan naik, foto terkonfirmasi, km turun tanpa konfirmasi -> ditolak (`409 ODOMETER_CONFLICT`), km turun dengan konfirmasi + alasan -> `is_correction=true` tanpa menghapus histori, backdated reading |
| `OilManagementTest` | CRUD oli, foto botol/odometer privat, verifikasi kalkulasi real (`2100 -> 3000 -> 4100 = pakai 900 km / sisa 1100 km`), auto-reminder, target kosong (`TC-OIL-02`), validasi & ownership |
| `ReminderManagementTest` | Transisi `active/upcoming/due/overdue` (date, km, `both` BR-011), sinkronisasi saat odometer dicatat, idempotency command `reminders:check`, complete/dismiss, ownership |
| `ExpenseSummaryTest` | Agregasi bulanan/tahunan/total dari `oil_changes` + `service_records`, pengecualian status `cancelled`, filter tanggal, bebas double-counting, isolasi user |
| `DashboardTest` | Empty state user baru, data real DB, update setelah ganti motor aktif, isolasi user Web & API |
| `UiUxAcceptanceTest` | Smoke test seluruh 19 halaman Web (public, user, admin/expert), landmark aksesibilitas, navigasi desktop & mobile |

---

## 3. Verifikasi Build Frontend & Scheduler

```powershell
npm run build
php artisan reminders:check
```
