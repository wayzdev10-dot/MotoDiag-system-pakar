# Panduan Deployment Produksi — MotorDiag

Mengacu pada `MD-ARC-04` §9 dan `MD-OPS-10` §9–§12.

---

## 1. Topologi Produksi

```
Internet (HTTPS / TLS 1.3)
        |
      Nginx (Reverse Proxy)
        |
  Laravel + PHP-FPM 8.4  <--- Internal Private Network Only --->  Python FastAPI (Uvicorn :8001)
        |
  MySQL / MariaDB + Private Storage (storage/app/private)
        |
  Laravel Scheduler (Cron) + Queue Worker (Supervisor/systemd)
```

**Aturan Keamanan Wajib:**
- **JANGAN** mengekspos port `8001` (Python FastAPI) ke publik/firewall eksternal. Bind ke `127.0.0.1:8001` atau jaringan kontainer privat.
- Gunakan `APP_ENV=production` dan `APP_DEBUG=false`.
- Gunakan token internal acak minimal 64 karakter untuk `EXPERT_SYSTEM_TOKEN` / `SERVICE_TOKEN`.
- Pastikan folder `storage/app/private` berada di luar `public/` (default Laravel sudah aman).
- Ganti/hapus akun demo development dan pastikan seluruh rule di database sudah ditinjau & disetujui pakar/mekanik (`is_simulation = false`, `approval_status = 'approved'`).

---

## 2. Langkah Build & Optimasi Laravel

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 3. Menjalankan Python Expert System via systemd

Contoh unit `/etc/systemd/system/motordiag-expert.service`:

```ini
[Unit]
Description=MotorDiag Python Expert System (FastAPI)
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/motordiag/expert-system
EnvironmentFile=/var/www/motordiag/expert-system/.env
ExecStart=/var/www/motordiag/expert-system/.venv/bin/uvicorn app.main:app --host 127.0.0.1 --port 8001 --workers 2
Restart=always
RestartSec=3

[Install]
WantedBy=multi-user.target
```

---

## 4. Scheduler & Queue Worker

Tambahkan cron untuk Laravel Scheduler (`crontab -e`):
```cron
* * * * * cd /var/www/motordiag && php artisan schedule:run >> /dev/null 2>&1
```

Jalankan Queue Worker (jika email/push ditambahkan di masa depan):
```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

---

## 5. Health Check & Backup

- **Laravel Health:** `GET /api/v1/health` (memeriksa status koneksi DB).
- **Python Health (Internal):** `GET http://127.0.0.1:8001/health`.
- **Backup Terjadwal:** Lakukan `mysqldump` harian untuk database `motordiag` bersamaan dengan sinkronisasi direktori `storage/app/private/uploads/`, dan lakukan uji restore berkala.
