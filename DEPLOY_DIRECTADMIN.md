# Panduan Deploy KANTORDONATTOUR ke DirectAdmin + Supabase (`kantor.donattour.com`)

Proyek ini sudah disiapkan khusus untuk **Shared Hosting DirectAdmin (PHP 8.2–8.5, tanpa Node.js di server)** dengan **Database PostgreSQL (Supabase)** dan schema terpisah `kantor` agar tidak bentrok dengan tabel aplikasi presensi di schema `public`.

## 1. Persiapan di Lokal Sebelum Upload
1. Pastikan aset frontend sudah ter-build:
   ```bash
   npm run build
   ```
   Pastikan folder `public/build/` beserta `public/build/manifest.json` ikut ter-upload.
2. Pastikan dependensi Composer mode produksi sudah rapi:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
3. Zip seluruh isi folder proyek (kecuali `node_modules/` dan `.git/`).

## 2. Pengaturan Subdomain & PHP di DirectAdmin
1. Masuk ke **DirectAdmin** -> **Subdomain Management** -> buat subdomain `kantor` untuk domain `donattour.com`.
2. Arahkan **Document Root** subdomain `kantor.donattour.com` ke folder `public/` milik Laravel:
   - Contoh path: `/home/USERNAME/domains/donattour.com/kantor_app/public`
3. Pilih versi **PHP 8.5** (atau 8.2+) di menu **Select PHP Version** dan pastikan ekstensi berikut aktif:
   - `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`, `gd`

## 3. Persiapan Schema `kantor` di Supabase (PostgreSQL)
1. Buka **Supabase Dashboard -> SQL Editor**, lalu jalankan:
   ```sql
   CREATE SCHEMA IF NOT EXISTS kantor;
   ```
   *(Atau jalankan `php artisan kantor:init-schema` dari server).*
2. Semua tabel Web Kantor (`admins`, `pos_*`, `cms_*`, `office_*`, `sessions`, `cache`, `migrations`) akan otomatis dibuat di dalam schema `kantor`, sedangkan login Admin akan langsung membaca tabel `public."User"` di Supabase (hanya `role = 'admin'` yang diizinkan masuk).

## 4. Konfigurasi `.env` & Migrasi Database
1. Ekstrak file zip proyek di server, lalu salin `.env.example` menjadi `.env`.
2. Sesuaikan isi `.env` dengan kredensial **Connection Pooler / Direct Connection Supabase**:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://kantor.donattour.com

   DB_CONNECTION=pgsql
   DB_HOST=db.xxxxxxxxxxxx.supabase.co
   DB_PORT=5432
   DB_DATABASE=postgres
   DB_USERNAME=postgres
   DB_PASSWORD=password_supabase_anda
   DB_SCHEMA=kantor
   DB_SSLMODE=require

   SUPABASE_DIRECT_LOGIN=true
   PRESENSI_API_URL=https://presensidonattour.vercel.app
   DEFAULT_ADMIN_NAME=ence
   DEFAULT_ADMIN_DOB=1995-01-01
   ```
3. Jalankan perintah berikut via **SSH / Terminal DirectAdmin**:
   ```bash
   php artisan key:generate
   php artisan kantor:init-schema
   php artisan migrate --seed --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. Pastikan permission folder `storage/` dan `bootstrap/cache/` bernilai `775`. Semua dokumen kantor tersimpan aman di `storage/app/kantor_files/`.

## 5. Verifikasi Pasca-Deploy
- Buka `https://kantor.donattour.com` -> login dengan **Nama Lengkap** dan **Tanggal Lahir** akun `role = 'admin'` dari tabel `public."User"` Supabase.
- Uji endpoint API publik untuk website utama `donattour.com`: `https://kantor.donattour.com/api/public/overview`.
