# Dokumentasi Database — MotorDiag (13 Tabel ERD)

Database utama dikelola eksklusif oleh **Laravel Eloquent & Migrations** pada MySQL/MariaDB (`utf8mb4_unicode_ci`). Layanan Python tidak memiliki koneksi database langsung (`ADR-002`).

---

## Daftar 13 Tabel Utama

| No | Tabel | Kelompok | Relasi Utama | Constraint & Indeks Penting |
|---|---|---|---|---|
| 1 | `users` | User | `1:N` ke `motorcycles`, `diagnoses` | `UNIQUE(email)`, `ENUM role(user,admin,expert)` |
| 2 | `motorcycles` | User & Motor | `N:1` ke `users`; `1:N` ke `diagnoses`, `service_records`, `odometer_logs`, `oil_changes`, `reminders` | `INDEX(user_id, is_active)`, `softDeletes()` |
| 3 | `symptoms` | Knowledge Base | `1:N` ke `rule_details`, `diagnosis_details` | `UNIQUE(code)`, `is_simulation` marker |
| 4 | `damages` | Knowledge Base | `1:N` ke `rules`, `diagnosis_results`, `service_records` | `UNIQUE(code)`, `ENUM severity(low,medium,high,critical)`, `safety_warning` |
| 5 | `rules` | Knowledge Base | `N:1` ke `damages`; `1:N` ke `rule_details`, `diagnosis_results` | `UNIQUE(code)`, `ENUM approval_status(draft,review,approved,rejected)`, `INDEX(approval_status, is_active, priority)` |
| 6 | `rule_details` | Knowledge Base | `N:1` ke `rules`, `symptoms` | `UNIQUE(rule_id, symptom_id)`, `ENUM expected_answer(yes,no)` |
| 7 | `diagnoses` | Diagnosis | `N:1` ke `motorcycles`, `users`; `1:N` ke `diagnosis_details`, `diagnosis_results`, `service_records` | `INDEX(motorcycle_id, diagnosis_date)`, `ENUM status(draft,submitted,completed,no_match,referred,failed)` |
| 8 | `diagnosis_details` | Diagnosis | `N:1` ke `diagnoses`, `symptoms` | `UNIQUE(diagnosis_id, symptom_id)`, `ENUM answer(yes,no,unknown)` |
| 9 | `diagnosis_results` | Diagnosis | `N:1` ke `diagnoses`, `damages`, `rules` | `JSON evidence_summary`, `ENUM result_status(possible,refer_to_mechanic)` |
| 10 | `service_records` | Maintenance | `N:1` ke `motorcycles`, `diagnoses (null)`, `damages (null)` | `INDEX(motorcycle_id, service_date)`, `ENUM status(planned,in_progress,completed,cancelled)`, `ENUM verification_status(unverified,mechanic_confirmed)` |
| 11 | `odometer_logs` | Maintenance | `N:1` ke `motorcycles`; `1:N` ke `oil_changes` | `INDEX(motorcycle_id, recorded_at)`, `ENUM input_source(manual,photo_confirmed)`, `is_correction` |
| 12 | `oil_changes` | Maintenance | `N:1` ke `motorcycles`, `odometer_logs (null)`; `1:N` ke `reminders` | `INDEX(motorcycle_id, change_date)`, menyimpan snapshot `odometer_km` |
| 13 | `reminders` | Maintenance | `N:1` ke `motorcycles`, `oil_changes (null)`, `service_records (null)` | `INDEX(motorcycle_id, status, target_date)`, `ENUM reminder_type(date,kilometer,both)`, `ENUM status(active,upcoming,due,overdue,completed,dismissed)` |

---

## Kebijakan Integritas Data
1. **Referential Integrity:** Foreign key aktif penuh dengan `restrictOnDelete()` pada data master knowledge base dan riwayat kendaraan agar tidak terjadi cascade delete yang tidak disengaja.
2. **Isolasi Multi-Motor:** Seluruh tabel transaksi (`diagnoses`, `service_records`, `odometer_logs`, `oil_changes`, `reminders`) terikat langsung ke `motorcycle_id`.
3. **Snapshot Odometer:** `oil_changes.odometer_km` dan `service_records.odometer_km` menyimpan snapshot kilometer saat transaksi berlangsung agar koreksi log odometer di kemudian hari tidak merusak riwayat transaksi historis.
4. **Penanda Data Simulasi:** Seluruh data uji dari `SimulationKnowledgeBaseSeeder` memiliki flag `is_simulation = true`.
