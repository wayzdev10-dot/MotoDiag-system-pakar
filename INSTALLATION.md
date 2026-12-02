# Panduan Instalasi Lokal — MotorDiag

## Prasyarat Sistem
- **PHP** >= 8.4 (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `curl`, `zip`, `bcmath`, `intl`)
- **Composer** >= 2.x
- **Node.js** >= 20.x & **npm**
- **MySQL 8.x** atau **MariaDB 10.4+** (XAMPP didukung penuh)
- **Python 3.12+** (atau `uv` package manager)

---

## 1. Setup Database MySQL / MariaDB
Pastikan layanan MySQL/MariaDB aktif pada port `3306`, lalu buat dua database terpisah (development dan automated testing):

```sql
CREATE DATABASE IF NOT EXISTS motordiag CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS motordiag_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

---

## 2. Setup Aplikasi Laravel (Backend & Frontend)

```powershell
# 1. Instal dependensi PHP
composer install

# 2. Salin konfigurasi environment
Copy-Item .env.example .env

# 3. Generate APP_KEY
php artisan key:generate
```

Sesuaikan `.env` (minimal kredensial DB dan token internal Python):
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=motordiag
DB_USERNAME=root
DB_PASSWORD=

EXPERT_SYSTEM_URL=http://127.0.0.1:8001
EXPERT_SYSTEM_TOKEN=motordiag-local-internal-token-change-in-prod
EXPERT_SYSTEM_TIMEOUT=8
```

Jalankan migrasi & seeder data pengembangan/simulasi:
```powershell
php artisan migrate --seed
```

Kompilasi asset frontend (Tailwind CSS v4 + Plus Jakarta Sans + Lucide Icons):
```powershell
npm install
npm run build
```

---

## 3. Setup Python Expert System Service (`expert-system/`)

```powershell
cd expert-system
Copy-Item .env.example .env
```

Pastikan `SERVICE_TOKEN` pada `expert-system/.env` **sama persis** dengan `EXPERT_SYSTEM_TOKEN` pada `.env` Laravel.

Instal virtualenv & dependensi (menggunakan `uv` atau `venv` standar):
```powershell
# Opsi A: Menggunakan uv
uv venv .venv --python 3.12
uv pip install --python .\.venv\Scripts\python.exe -r requirements.txt

# Opsi B: Menggunakan Python standar
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
```

---

## 4. Menjalankan Aplikasi Secara Lokal

Jalankan pada dua terminal terpisah:

**Terminal 1 — Python FastAPI Expert System (Port 8001):**
```powershell
cd expert-system
.\.venv\Scripts\uvicorn.exe app.main:app --host 127.0.0.1 --port 8001 --reload
```

**Terminal 2 — Laravel Application (Port 8000):**
```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

**Opsional — Menjalankan Pemeriksaan Reminder Manual / Scheduler:**
```powershell
php artisan reminders:check
php artisan schedule:work
```

---

## 5. Akun Demo Development (Hanya Lokal — Ganti Sebelum Produksi!)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@motordiag.local` | `Admin123!` |
| Pakar (`expert`) | `pakar@motordiag.local` | `Pakar123!` |
| User | `user@motordiag.local` | `User123!` |
