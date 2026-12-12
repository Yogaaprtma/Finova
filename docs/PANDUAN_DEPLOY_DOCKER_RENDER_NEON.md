# Panduan Deploy Gratis Finova (Docker + Render + Neon PostgreSQL)

Panduan ringkas langkah demi langkah untuk men-deploy **Finova** secara **100% gratis (tanpa kartu kredit)** agar langsung mendapatkan:
- URL **HTTPS permanen** (siap **Install PWA** di HP Android & iPhone untuk pemakaian pribadi/keluarga 24/7),
- **Link Live Demo Portofolio** yang bisa dibagikan ke HRD/calon klien, dan
- **Konfigurasi Docker siap produksi** yang kelak tinggal dipindah ke VPS klien (`docker compose up -d`).

---

## Arsitektur Deploy Gratis (Rp 0)

| Komponen | Layanan Gratis | Peran |
| :--- | :--- | :--- |
| **Aplikasi Web (Laravel + Vue)** | **Render** (Free Web Service · Docker · Region Singapore) | Menjalankan image [Dockerfile](../Dockerfile) (FrankenPHP + PHP 8.4 + aset Vite) |
| **Database PostgreSQL** | **Neon** (Free Tier permanen, 0.5 GB — tidak hangus 30 hari) | Menyimpan seluruh data transaksi, aset, utang, anggaran, & sesi |
| **AI & Scan Struk *(Opsional)*** | **Google AI Studio** (`gemini-3.5-flash-lite` Free Tier) | Catat Cepat AI & Scan Foto Struk dari kamera HP |
| **Email Verifikasi *(Opsional)*** | **SMTP Gmail** (App Password gratis) | Mengirim email verifikasi asli saat daftar akun baru |

---

## Langkah 1 — Buat Database PostgreSQL Gratis di Neon (±2 Menit)

1. Buka [https://neon.tech](https://neon.tech) → daftar / login gratis menggunakan akun **GitHub** atau **Google**.
2. Klik **Create a project**:
   - **Project name**: `finova-db`
   - **Postgres version**: `16`
   - **Cloud & Region**: pilih **AWS — Asia Pacific (Singapore)** *(paling cepat untuk Indonesia!)*.
3. Setelah proyek selesai dibuat, salin **Connection String** (pilih tab **Pooled connection** atau **Direct connection** — keduanya bisa, formatnya seperti ini):
   ```text
   postgresql://neondb_owner:PASSWORD@ep-xxxx-xxxx.ap-southeast-1.aws.neon.tech/neondb?sslmode=require
   ```
   Simpan baik-baik untuk dimasukkan ke Render di Langkah 3.

---

## Langkah 2 — Siapkan `APP_KEY` & Push Kode ke GitHub (±2 Menit)

1. Di terminal MacBook (folder proyek Finova), buat 1 `APP_KEY` produksi baru (jangan pakai key lokal):
   ```bash
   php artisan key:generate --show
   ```
   Salin hasilnya (harus diawali `base64:...`, contoh: `base64:AbCdEf...=`).
2. Pastikan file `.env` **tidak ikut ter-commit** (sudah aman di `.gitignore`), lalu commit & push seluruh kode terbaru ke repositori **GitHub** Anda (boleh **Private** maupun **Public**):
   ```bash
   git status
   git add .
   git commit -m "feat: add production Docker, FrankenPHP, and Render Blueprint config"
   git push origin main
   ```

---

## Langkah 3 — Deploy Otomatis ke Render (±5 Menit)

1. Buka [https://render.com](https://render.com) → login menggunakan akun **GitHub**.
2. Klik **New +** → pilih **Blueprint** (paling praktis karena file [render.yaml](../render.yaml) sudah disiapkan!) **ATAU** pilih **Web Service**:
   - Hubungkan repositori GitHub Finova Anda.
   - Jika memilih **Blueprint**, Render otomatis membaca `render.yaml` dan meminta Anda mengisi variabel rahasia (`sync: false`):
     - **`APP_KEY`**: tempel hasil `php artisan key:generate --show` (diawali `base64:...`).
     - **`APP_URL`**: isi URL layanan Render Anda (mis. `https://finova-finance.onrender.com` — jika URL-nya ternyata mendapat akhiran acak setelah dibuat, tinggal ubah di tab **Environment** lalu klik *Save Changes*).
     - **`DB_URL`**: tempel **Connection String Neon** dari Langkah 1.
     - **`GEMINI_API_KEY`**: *(opsional)* tempel API Key Google AI Studio Anda untuk Scan Struk & Catat Cepat AI.
     - **SMTP Gmail** *(opsional, untuk verifikasi email asli)*:
       - Aktifkan *2-Step Verification* di akun Google Anda → buka *Google Account → Security → App Passwords* → buat password khusus bernama `Finova` (dapat 16 huruf).
       - Isi `MAIL_USERNAME` = email Gmail Anda, `MAIL_PASSWORD` = 16 huruf App Password tanpa spasi, `MAIL_FROM_ADDRESS` = email Gmail Anda.
       - *(Jika belum ingin setup email sekarang, ubah `MAIL_MAILER` menjadi `log` — link verifikasi akan tercetak di tab **Logs** Render.)*
3. Klik **Apply / Create Web Service** dan tunggu proses Docker build selesai (±3–5 menit di build pertama).
4. Saat status berubah menjadi **Live** (hijau), script [docker/entrypoint.sh](../docker/entrypoint.sh) sudah otomatis menjalankan `php artisan migrate --force` dan cache produksi!

---

## Langkah 4 — Registrasi & Install PWA di HP Kamu & Keluarga

1. Buka URL `https://finova-finance.onrender.com` di HP:
   - **Android (Chrome)**: klik menu `⋮` → **Install app** / **Tambahkan ke Layar Utama**.
   - **iPhone (Safari)**: klik tombol **Share (`↑`)** → **Add to Home Screen**.
2. **Catatan Penting Password Produksi**:
   - Di mode `APP_ENV=production`, Finova memberlakukan standar keamanan tinggi: kata sandi minimal **12 karakter** dengan kombinasi **huruf besar, huruf kecil, angka, dan simbol** (contoh: `FinovaKeluarga@2026!`).
3. **Verifikasi Email**:
   - Setelah daftar akun, klik link verifikasi dari inbox Gmail Anda (atau dari tab **Logs** Render jika memakai `MAIL_MAILER=log`).

---

## Catatan Penggunaan Free Tier Render

- **Sleep / Cold Start**: Pada paket gratis, Render menidurkan container setelah 15 menit tidak ada pengunjung. Saat pertama kali dibuka dari HP setelah idle, butuh jeda bangun **~25–45 detik** (setelah terbuka, navigasi langsung cepat).
- **Sinkronisasi Harga Saham/Kripto**: Tetap bisa dipicu kapan saja lewat tombol **Sync Harga** di halaman **Aset & Investasi**.
- **Data Aman & Terisolasi**: Setiap anggota keluarga cukup membuat akun masing-masing — seluruh rekening, transaksi, anggaran, dan aset 100% terpisah per akun.

---

## Bonus: Deploy ke VPS Berbayar / Docker Lokal (Suatu Hari Nanti)

Jika suatu hari Anda mendapat klien atau ingin pindah ke VPS sendiri (Hostinger VPS / Biznet Gio / DigitalOcean / Oracle Cloud):

```bash
# 1. Clone repo di VPS & siapkan .env (isi APP_KEY, DB_PASSWORD, APP_URL)
cp .env.example .env

# 2. Jalankan Finova + PostgreSQL 16 dalam 1 perintah
docker compose up -d --build
```

Aplikasi langsung berjalan di port `8080` (`http://IP_VPS:8080`) dan tinggal dipasangi reverse proxy SSL (Caddy / Nginx + Certbot / Cloudflare) untuk domain klien Anda.
