# MotorDiag (Motor Diagnostic)

Aplikasi web **Sistem Pakar Diagnosis Awal & Monitoring Perawatan Sepeda Motor** yang dibangun dengan arsitektur **Modular Monolith (Laravel + MySQL/MariaDB)** dan **Dedicated Python Expert System Service (FastAPI — Forward Chaining)**.

> **Disclaimer Keselamatan:** MotorDiag merupakan alat bantu diagnosis awal berbasis aturan pakar dan pencatatan perawatan. Aplikasi ini **bukan pengganti mekanik** dan **tidak menjamin kepastian kerusakan**. Untuk keluhan berisiko keselamatan (rem/ABS, kemudi, ban, kebocoran bahan bakar, overheating), hentikan penggunaan kendaraan dan lakukan pemeriksaan langsung oleh mekanik kompeten.

---

## Fitur Utama

### A. Domain Sistem Pakar (Forward Chaining)
- **Dedicated Python FastAPI Service (`expert-system/`):** Evaluasi deterministik aturan `IF-THEN` (operator `AND` dalam satu rule, `OR` via beberapa rule) dengan nilai fakta `yes` / `no` / `unknown` (`unknown` tidak pernah dianggap `no`).
- **Manajemen Knowledge Base (Admin & Pakar):** CRUD Gejala, Kerusakan, dan Rule dengan alur persetujuan pakar (`draft -> review -> approved / rejected`). Sesuai `BR-002`, hanya rule berstatus `approved` dan `is_active = true` yang dikirim ke mesin inferensi.
- **Wizard Diagnosis Bertahap:** Pemilihan motor, keluhan utama, pertanyaan gejala dengan navigasi langkah & tinjauan akhir, hasil transparan (gejala cocok, rule terpenuhi, penyebab, saran aman, peringatan keselamatan khusus, tanpa persentase confidence palsu).
- **History-Based Diagnosis (`HistoryService`):** Menelusuri riwayat kerusakan dan perbaikan pada motor yang sama (`motorcycle_id`) setelah inferensi selesai sebagai konteks tambahan — dibedakan jelas antara *kemungkinan diagnosis terdahulu* vs *perbaikan tercatat / dikonfirmasi mekanik*, tanpa memengaruhi rule matching.

### B. Domain Perawatan & Monitoring Motor
- **Manajemen Multi-Motor:** Profil motor lengkap, pemilihan motor aktif, foto motor pada storage privat.
- **Odometer Tracking:** Pencatatan kilometer manual & foto odometer sebagai bukti dokumentasi (tanpa GPS/OCR), validasi penurunan angka odometer dengan konfirmasi koreksi + alasan wajib tanpa menghapus histori, serta dukungan catatan backdated.
- **Manajemen Penggantian Oli:** Pencatatan merek, tipe, viskositas, volume, harga, foto botol oli/odometer/nota, target km/tanggal berikutnya, perhitungan real jarak pemakaian & sisa kilometer, dan pembuatan reminder otomatis.
- **Riwayat Servis & Perbaikan:** Pencatatan servis rutin atau perbaikan tertaut diagnosis/kerusakan, status pengerjaan, status verifikasi mekanik, biaya, dan foto bukti privat.
- **Reminder Perawatan + Laravel Scheduler:** Pengingat berbasis tanggal, kilometer, atau kombinasi keduanya (`both` — memicu saat salah satu ambang tercapai lebih dahulu sesuai `BR-011`), status `active/upcoming/due/overdue/completed/dismissed`, dan pemeriksaan terjadwal anti-duplikasi (`php artisan reminders:check`).
- **Ringkasan Pengeluaran & Dashboard Real-Time:** Agregasi biaya bulanan, tahunan, dan total dari transaksi oli & servis nyata (non-cancelled), serta dashboard berbasis data aktual database.

---

## Arsitektur Sistem

- **Backend Utama & Web UI:** Laravel 13, PHP 8.4, Blade, Livewire 4, Alpine.js, Tailwind CSS v4, Vite 8, Lucide Icons, Plus Jakarta Sans.
- **REST API Publik:** `/api/v1/*` dengan Laravel Sanctum Bearer token.
- **Expert System Service:** Python 3.12, FastAPI, Pydantic v2, Uvicorn (`127.0.0.1:8001`, dilindungi internal Bearer token).
- **Database:** MySQL / MariaDB (13 tabel ERD sesuai `MD-DATA-05`).
- **Storage Privat:** Seluruh unggahan foto disimpan di `storage/app/private/uploads/` dan hanya diakses melalui `GET /files/{type}/{id}/{field?}` yang memeriksa autentikasi dan kepemilikan motor.

---

## Panduan Dokumen

- [INSTALLATION.md](INSTALLATION.md) — Panduan instalasi & konfigurasi lokal.
- [TESTING.md](TESTING.md) — Panduan menjalankan PHPUnit, Pytest, dan ringkasan cakupan uji.
- [DEPLOYMENT.md](DEPLOYMENT.md) — Panduan deployment produksi (Nginx, PHP-FPM, Uvicorn, Scheduler, Backup).
- [API_DOCUMENTATION.md](API_DOCUMENTATION.md) — Spesifikasi REST API Laravel `/api/v1/*` & Python internal `/infer`.
- [DATABASE_DOCUMENTATION.md](DATABASE_DOCUMENTATION.md) — Dokumentasi 13 tabel ERD, relasi, indeks, dan constraint.
- [DEVELOPMENT_PLAN.md](DEVELOPMENT_PLAN.md), [DECISIONS.md](DECISIONS.md), [IMPLEMENTATION_LOG.md](IMPLEMENTATION_LOG.md) — Catatan arsitektur & jejak eksekusi bertahap.

---

## Known Limitations (Batasan MVP)
1. **Data Seeder Awal Bersifat Simulasi:** Seluruh gejala, kerusakan, dan aturan awal dari `SimulationKnowledgeBaseSeeder` ditandai `is_simulation = true` dan ` `. Wajib diganti/divalidasi oleh mekanik atau pakar sebelum digunakan untuk pengguna publik.
2. **Tanpa AI Generatif, OCR, GPS, atau IoT/OBD:** Sesuai `ADR-005` dan `ADR-006`, foto odometer hanya bukti dokumentasi dan angka kilometer dikonfirmasi manual oleh pengguna.
3. **Kanal Notifikasi MVP:** Pengingat ditampilkan langsung di dalam aplikasi (Dashboard, badge header, dan halaman Reminder). Integrasi email/WhatsApp/push notification dapat ditambahkan pada iterasi berikutnya melalui Queue.
