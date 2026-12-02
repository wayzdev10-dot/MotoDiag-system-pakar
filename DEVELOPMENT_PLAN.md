# DEVELOPMENT PLAN — MotorDiag (Motor Diagnostic)

**Tanggal Audit:** 3 Desember 2026  
**Workspace:** `c:\xampp\htdocs\MotoDiag`  
**Arsitektur:** Modular Monolith (Laravel + MySQL/MariaDB) + Dedicated Python Expert System Service (FastAPI)

---

## 1. Kondisi Awal Repository (Phase 0 Audit)

### 1.1 File yang Ditemukan
Repository belum diinisialisasi Git (`.git` belum ada) dan belum berisi source code aplikasi. Seluruh 12 dokumen perancangan resmi tersedia dan telah dibaca tuntas:
- `README_Paket_Dokumentasi.docx` (MD-README)
- `00_Panduan_Paket_Dokumentasi.docx` (MD-DOC-00)
- `01_Project_Charter_Product_Vision.docx` (MD-CH-01)
- `02_Software_Requirements_Specification.docx` (MD-SRS-02)
- `03_Analisis_Proses_dan_UML.docx` (MD-UML-03)
- `04_System_Architecture_Technical_Design.docx` (MD-ARC-04)
- `05_Database_ERD_Data_Dictionary.docx` (MD-DATA-05)
- `06_Expert_System_Python_Specification.docx` (MD-ES-06)
- `07_UI_UX_Visual_Design_System.docx` (MD-UX-07)
- `08_API_Integration_Specification.docx` (MD-API-08)
- `09_Software_Test_Plan.docx` (MD-TEST-09)
- `10_Implementation_Deployment_Plan.docx` (MD-OPS-10)
- `MotorDiag_Paket_Dokumentasi_DOCX.zip`

### 1.2 Toolchain & Lingkungan yang Terdeteksi
| Komponen | Status | Detail |
|---|---|---|
| PHP | Tersedia | PHP 8.4.28 NTS (`C:\tools\php-8.4-nts\php.exe`), lengkap ekstensi `pdo_mysql`, `pdo_sqlite`, `gd`, `fileinfo`, `curl`, `intl`, `mbstring`, `openssl`, `zip`, `bcmath` |
| Composer | Tersedia | Composer 2.11.2 |
| Node.js & npm | Tersedia | Node.js v22.20.0 + npm |
| Git | Tersedia | `C:\Program Files\Git\cmd\git.exe` |
| MySQL / MariaDB | Terinstal (belum berjalan) | XAMPP MariaDB 10.4.32 (`C:\xampp\mysql\bin\mysqld.exe`, port 3306 belum aktif) |
| Python | Belum terinstal di PATH | Akan disiapkan via `uv` (isolated Python 3.12 virtualenv pada `expert-system/.venv`) pada Phase 1 |
| Laravel & Frontend | Belum terinstal | Akan diinisialisasi pada Phase 1 (Laravel 12, Livewire 3, Tailwind CSS, Alpine.js, Vite, Sanctum) |

---

## 2. Arsitektur & Batasan Utama

1. **Laravel (Backend & Web Frontend):** Satu-satunya pemilik database MySQL/MariaDB, auth/RBAC (`user`, `admin`, `expert`), CRUD, upload file privat (dengan ownership check), orchestrator diagnosis, History Checker, Scheduler & Reminder, REST API `/api/v1/*`, dan antarmuka Blade + Livewire + Alpine.js + Tailwind CSS.
2. **Python FastAPI (`expert-system/`):** Stateless Forward Chaining Inference Engine (`GET /health`, `POST /infer`), dilindungi Bearer token internal, validasi Pydantic, tanpa koneksi DB langsung.
3. **Database MySQL/MariaDB:** 13 tabel sesuai `MD-DATA-05` (`users`, `motorcycles`, `symptoms`, `damages`, `rules`, `rule_details`, `diagnoses`, `diagnosis_details`, `diagnosis_results`, `service_records`, `odometer_logs`, `oil_changes`, `reminders`) dengan dua database terpisah: `motordiag` (dev) dan `motordiag_test` (automated test).
4. **Prinsip Keselamatan & Pakar:** Tidak ada persentase confidence palsu, tidak ada AI/LLM diagnosis, jawaban `unknown` tidak pernah dianggap `no`, riwayat kerusakan lama hanya konteks (bukan bukti kerusakan berulang), peringatan keselamatan khusus untuk rem/ABS/kemudi/ban/bahan bakar/overheating, data simulasi ditandai jelas.

---

## 3. Dependensi & Risiko Teknis

| Risiko | Mitigasi |
|---|---|
| MariaDB belum berjalan di port 3306 | Jalankan `mysqld.exe` sebagai daemon XAMPP lokal pada Phase 1 dan verifikasi koneksi ke `motordiag` & `motordiag_test`. |
| Python belum tersedia di PATH | Pasang `uv` lalu buat `.venv` Python 3.12 di `expert-system/` dengan `fastapi`, `uvicorn`, `pydantic`, `pytest`, `httpx`. |
| Konflik minor antar dokumen & master prompt | Seluruh perbedaan telah diaudit dan didokumentasikan pada `DECISIONS.md` tanpa mengubah requirement inti. |
| File `.docx` ada di root workspace | Instal Laravel via staging directory sementara lalu pindahkan ke root tanpa menyentuh file `.docx`. |
| Isolasi data antar-user & file privat | Semua resource dilindungi Laravel Policy/ownership check dan file disimpan di disk `local` (`storage/app/private`) melalui endpoint terotorisasi. |

---

## 4. Roadmap Implementasi & Quality Gates (Phase 0 – Phase 17)

| Phase | Nama Tahap | Deliverable Utama | Gate Kriteria |
|---|---|---|---|
| **0** | Repository Audit | Audit repo/docs/toolchain, `DEVELOPMENT_PLAN.md`, `IMPLEMENTATION_LOG.md`, `DECISIONS.md` | Audit tuntas & roadmap ditetapkan |
| **1** | Project Foundation | Init Git, Laravel + Livewire + Tailwind + Sanctum + Vite, MariaDB (`motordiag` & `motordiag_test`), Python FastAPI skeleton (`/health`), base Soft Automotive Tech layout | Laravel boots, Python `/health` 200, DB terkoneksi, Vite build sukses |
| **2** | Database Foundation | 13 migrations sesuai urutan `MD-DATA-05`, Models, Relationships, Factories, Simulation Seeders | Migrate, rollback, fresh, FK & isolation tests lulus |
| **3** | Auth & Authorization | Register, Login, Logout, Profile, RBAC (`user`, `admin`, `expert`), Sanctum API auth, Rate Limiting | Semua auth & RBAC tests lulus |
| **4** | Motorcycle Management | CRUD Motor, Multi-motor, Active motorcycle selection, photo upload privat, ownership Policy | CRUD, ownership, multi-motor tests lulus |
| **5** | Knowledge Base Management | Admin/Expert CRUD Symptoms, Damages, Rules, Rule Details, workflow `draft -> review -> approved/rejected`, active guard | KB validation, approval & auth tests lulus |
| **6** | Python Expert System | `app/schemas.py`, `app/evaluator.py`, `app/engine.py`, `app/main.py`, Bearer token auth, structured logging | Seluruh 10+ skenario pytest lulus |
| **7** | Laravel-Python Integration | `PythonExpertClient`, `ExpertSystemService`, timeout/error/integrity check (reject unknown rule/damage codes) | Integration & failure-mode tests lulus |
| **8** | Diagnosis Module | Diagnosis Wizard (step progress, yes/no/unknown, back/next), Persistence, Result View, Safety Warning, Diagnosis History, API | End-to-end diagnosis & persistence tests lulus |
| **9** | History-Based Diagnosis | `HistoryService` (strict `motorcycle_id`, pisahkan diagnosis dugaan vs servis terkonfirmasi, kategori terkait) | History isolation & labeling tests lulus |
| **10** | Service Records | CRUD servis/perbaikan, link ke diagnosis/damage, verification status, private photo upload | Service CRUD, upload & ownership tests lulus |
| **11** | Odometer Tracking | Input km manual, foto odometer privat, konfirmasi km, deteksi km turun/backdated + alasan koreksi | Odometer validation & history tests lulus |
| **12** | Oil Management | CRUD penggantian oli, foto oli & odometer, snapshot km, kalkulasi jarak terpakai & sisa km, auto-reminder | Oil CRUD, calc & upload tests lulus |
| **13** | Reminder Management | Date, Kilometer, Both (trigger pertama tercapai), Scheduler command/job, anti-duplicate (`last_notified_at`), status transitions | Reminder & scheduler tests lulus |
| **14** | Expense Summary | Agregasi biaya dari `oil_changes` + `service_records` (bulanan, tahunan, total, riwayat) | Aggregation & isolation tests lulus |
| **15** | Dashboard | Ringkasan real data DB: motor aktif, km terakhir, oli, reminder terdekat, diagnosis terakhir, servis terbaru, pengeluaran, quick actions | Dashboard data & empty-state tests lulus |
| **16** | UI/UX Polish | Soft Automotive Tech Light + Navy Sidebar, Plus Jakarta Sans, Lucide icons, selective semi-glass, mobile drawer, modals/toasts/skeletons, a11y | Responsive, interaction & build smoke tests lulus |
| **17** | Final Regression & Docs | Full PHPUnit + Pytest + live integration + security review + `README.md`, `INSTALLATION.md`, `TESTING.md`, `DEPLOYMENT.md`, `API_DOCS.md`, `DATABASE_DOCS.md` | Seluruh 20 acceptance criteria PASS |
