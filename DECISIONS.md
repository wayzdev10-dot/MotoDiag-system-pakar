# ARCHITECTURAL & DESIGN DECISIONS — MotorDiag

Dokumen ini mencatat seluruh keputusan teknis dan resolusi atas perbedaan minor antara Master Prompt dan paket dokumentasi perancangan (`MD-DOC-00` s.d. `MD-OPS-10`). Tidak ada requirement inti yang diubah secara diam-diam.

---

### DEC-001: Role Pengguna (`users.role`)
- **Sumber Perbedaan:** Master Prompt §8.1 menyebut role `user` dan `admin`, sedangkan `MD-SRS-02` §2 & `MD-DATA-05` §4.1 mendefinisikan `ENUM('user','admin','expert')`.
- **Keputusan:** Menggunakan 3 role: `user`, `admin`, dan `expert`.
- **Alasan:** Mendukung pemisahan peran Pakar/Mekanik (`expert`) yang meninjau/menyetujui rule sesuai syarat akademik dan `TC-KB-01`, sementara `admin` mengelola operasional dan juga dapat mengelola master data KB serta persetujuan operasional sesuai kebijakan sistem.

### DEC-002: Status Persetujuan Rule (`rules.approval_status`)
- **Sumber Perbedaan:** Master Prompt §8.3 menyebut status `draft`, `review`, dan `active`, sedangkan `MD-DATA-05` §4.5 mendefinisikan `approval_status ENUM('draft','approved','rejected')` + `is_active BOOLEAN DEFAULT FALSE`.
- **Keputusan:** Menggunakan `approval_status ENUM('draft','review','approved','rejected')` ditambah kolom `is_active BOOLEAN DEFAULT FALSE`, `expert_reference`, dan `approved_at`.
- **Alasan:** Mengakomodasi alur review eksplisit sekaligus menegakkan aturan bisnis `BR-002` bahwa hanya rule dengan `approval_status = 'approved'` dan `is_active = true` yang dapat dipakai oleh mesin inferensi Python.

### DEC-003: Struktur Paket Python Expert System
- **Sumber Perbedaan:** Master Prompt §6.4 menampilkan file langsung di `expert-system/{main.py,engine.py,evaluator.py,schemas.py}`, sedangkan `MD-ARC-04` §6 & `MD-OPS-10` §6 menggunakan `expert-system/app/{main.py,engine.py,evaluator.py,schemas.py}`.
- **Keputusan:** Menggunakan struktur paket bersih `expert-system/app/{__init__.py,main.py,engine.py,evaluator.py,schemas.py}` dengan `expert-system/tests/{test_engine.py,test_evaluator.py,test_api.py}` serta `expert-system/main.py` sebagai entrypoint kompatibilitas agar dapat dijalankan baik melalui `uvicorn app.main:app --port 8001` maupun `uvicorn main:app --port 8001`.
- **Alasan:** Konsisten penuh dengan `MD-OPS-10` sekaligus kompatibel dengan ekspektasi struktur pada Master Prompt.

### DEC-004: Kontrak Response `/infer` Python FastAPI
- **Sumber Perbedaan:** Master Prompt §6.5 mencantumkan `success`, `matched_rules`, `damage_codes`, `matched_conditions`, `explanation`; sedangkan `MD-ES-06` §9.2 & `MD-API-08` §7 mencantumkan `success`, `request_id`, `matched`, `matched_rules`.
- **Keputusan:** Mengembalikan superset yang konsisten dan tervalidasi Pydantic:
  - Top-level: `success`, `request_id`, `matched`, `matched_rules`, `damage_codes`, `matched_conditions`, `explanation`.
  - Item `matched_rules`: `rule_code`, `damage_code`, `priority`, `matched_symptoms`, `matched_conditions`, `explanation`.
- **Alasan:** Memenuhi kedua spesifikasi tanpa konflik dan memberikan transparansi penuh untuk penjelasan hasil diagnosis.

### DEC-005: Prefix Endpoint REST API Laravel
- **Sumber Perbedaan:** Master Prompt §10 memberi contoh `/api/...`, sedangkan `MD-API-08` §2 menetapkan `/api/v1/...`.
- **Keputusan:** Menggunakan `/api/v1/...` sebagai endpoint REST API terversi sesuai `MD-API-08`, dengan autentikasi Laravel Sanctum Bearer token dan respons JSON terstruktur.
- **Alasan:** Best practice API versioning dan kesesuaian langsung dengan dokumen spesifikasi API.

### DEC-006: Status Reminder (`reminders.status`)
- **Sumber Perbedaan:** Master Prompt §8.10 mensyaratkan status `upcoming`, `due`, `overdue`, `completed`, `dismissed`; sedangkan `MD-DATA-05` §4.13 mencantumkan `ENUM('active','upcoming','due','completed','dismissed')`.
- **Keputusan:** Menggunakan `ENUM('active','upcoming','due','overdue','completed','dismissed')`.
- **Alasan:** Memungkinkan pembedaan jelas antara reminder aktif belum mendekati target (`active`), mendekati ambang (`upcoming`), tepat jatuh tempo (`due`), dan sudah melewati target (`overdue`).

### DEC-007: Penambahan Kolom Opsional Non-Breaking pada ERD
- **Keputusan:** Menjaga seluruh 13 tabel dan kolom inti `MD-DATA-05` tetap utuh, dengan penambahan kolom opsional yang diminta Master Prompt:
  - `motorcycles`: `photo_path` (nullable), `is_active` (boolean default false untuk motor aktif terpilih), `deleted_at` (soft delete).
  - `service_records`: `component_name` (nullable VARCHAR(150)).
  - `oil_changes`: `notes` (nullable TEXT).
  - `odometer_logs`: `is_correction` (boolean default false) untuk menandai koreksi/penggantian odometer secara eksplisit.
  - `symptoms`, `damages`, `rules`: `is_simulation` (boolean default false) agar data contoh/simulasi selalu tertandai jelas dan tidak disamarkan sebagai rule produksi yang tervalidasi pakar.
- **Alasan:** Memenuhi seluruh kebutuhan Master Prompt §8.2, §8.7, §8.8, §8.9, §5.2 tanpa melanggar ERD baseline.

### DEC-008: Penyimpanan Foto Privat & Akses Terotorisasi
- **Keputusan:** Seluruh foto (motor, oli, nota, odometer, bukti servis) disimpan di Laravel private disk (`storage/app/private/uploads/user_{id}/motorcycle_{id}/...`) menggunakan nama file acak UUID, validasi MIME (`jpg/jpeg/png/webp`), ukuran maksimal 5 MB, dan disajikan melalui controller terotorisasi (`GET /files/{type}/{id}/{field}`) yang memeriksa autentikasi dan kepemilikan motor.
- **Alasan:** Memenuhi `NFR-005`, `TC-UP-01`, `TC-UP-02`, dan §11 Security Requirements.

### DEC-009: Strategi Database Development & Testing
- **Keputusan:** Menggunakan MariaDB 10.4 (XAMPP) dengan dua database terpisah: `motordiag` untuk development dan `motordiag_test` untuk PHPUnit (`phpunit.xml`), sehingga automated tests berjalan pada MySQL/MariaDB nyata (bukan hanya SQLite) tanpa pernah menyentuh database development.
- **Alasan:** Menjamin 100% paritas constraint FK, ENUM, JSON, dan transaksi antara test dan runtime produksi.
