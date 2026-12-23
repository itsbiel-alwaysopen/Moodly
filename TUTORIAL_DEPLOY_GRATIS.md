# Tutorial Step-by-Step: Deploy Laravel (`moodly-laravel`) ke Render + Neon

Panduan ini disusun **urut dari Step 1 sampai selesai** supaya mudah diikuti untuk men-deploy aplikasi **Laravel 12 + Vite + Google OAuth + Gemini API** ke **Render** (server) dan **Neon** (database PostgreSQL gratis selamanya).

Setelah selesai, website kamu akan punya link publik **`https://nama-app-kamu.onrender.com`** yang bisa dibuka siapa saja!

---

### Gambaran Alur (Cuma 8 Langkah)
1. Siapkan 3 akun (**GitHub**, **Neon**, **Render**)
2. Buat database gratis selamanya di **Neon** & salin link-nya
3. Buat 2 file Docker (`Dockerfile` & `.dockerignore`) di project
4. Edit 2 file Laravel (`AppServiceProvider.php` & `bootstrap/app.php`) agar HTTPS aman
5. Salin `APP_KEY` dari file `.env` lokal
6. Upload manual project ke **GitHub** *(plus daftar file yang tidak boleh di-upload)*
7. Isi **Environment Variables** dan **Deploy** di **Render**
8. *(Jika pakai Login Google)* Daftarkan link website ke **Google Cloud Console**

> **Catatan tentang Render:** Paket web service **Free (`$0 / month`)** tetap gratis, namun pada sebagian akun baru, sistem anti-spam Render kadang meminta verifikasi kartu debit/kredit (pengecekan sementara \$1 yang otomatis dikembalikan dan tidak ditagih selama memilih paket `Free`).

---

## Step 1: Siapkan 3 Akun

1. **GitHub** ([github.com](https://github.com)) — untuk menyimpan kode project.
2. **Neon** ([neon.tech](https://neon.tech)) — untuk database PostgreSQL gratis selamanya. *(Bisa login pakai GitHub/Google).*
3. **Render** ([render.com](https://render.com)) — untuk menjalankan server website Laravel. *(Disarankan login pakai GitHub agar langsung terhubung dengan repository kamu).*

---

## Step 2: Buat Database Gratis di Neon

1. Login ke [console.neon.tech](https://console.neon.tech).
2. Klik **New Project**:
   - **Project name:** ketik `moodly-db`
   - **Cloud / Region:** pilih **AWS Asia Pacific (Singapore)** biar cepat diakses dari Indonesia
   - Klik **Create Project**.
3. Di halaman dashboard project Neon, klik tombol **Connect** di bagian atas.
4. Salin **Connection string** PostgreSQL-nya, contohnya:
   ```text
   postgresql://neondb_owner:xxxxxx@ep-xxxx.ap-southeast-1.aws.neon.tech/neondb?sslmode=require
   ```
5. **Simpan dulu link ini di Notepad** (nanti dipakai di Step 7).

---

## Step 3: Buat 2 File Baru di Folder Project (`moodly-laravel`)

Buka folder project `c:\xampp\htdocs\moodly-laravel` di VS Code.

### Step 3.1: Buat file `Dockerfile`
Buat file baru bernama **`Dockerfile`** (huruf `D` besar, **tanpa** `.txt` atau ekstensi apa pun) di folder paling luar sejajar dengan `composer.json`, lalu isi dengan kode berikut dan **Save**:

```dockerfile
# Tahap 1: Build tampilan CSS & JS (Vite + Tailwind)
FROM node:20-alpine AS frontend-builder
WORKDIR /app
COPY package*.json vite.config.js ./
COPY resources/ resources/
COPY public/ public/
RUN npm install && npm run build

# Tahap 2: Siapkan server PHP 8.3 + Nginx + Composer
FROM serversideup/php:8.3-fpm-nginx AS base

USER root
RUN install-php-extensions pdo_pgsql pdo_mysql bcmath gd zip

WORKDIR /var/www/html

# Tahap 3: Masukkan kode project & install library PHP
FROM base AS app
COPY --chown=www-data:www-data . /var/www/html
COPY --chown=www-data:www-data --from=frontend-builder /app/public/build /var/www/html/public/build

# Pastikan folder storage & cache ada dan bisa ditulisi
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

USER www-data
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Render memakai port 10000 secara default
ENV NGINX_HTTP_PORT=10000
EXPOSE 10000
```

### Step 3.2: Buat file `.dockerignore`
Buat file baru bernama **`.dockerignore`** di folder paling luar sejajar dengan `Dockerfile`, lalu isi dan **Save**:

```text
/vendor
/node_modules
/public/hot
/public/storage
/storage/*.key
.env
.git
.gitignore
tests/
```

---

## Step 4: Edit 2 File Laravel Supaya HTTPS & Login Google Aman

Karena Render memakai `https://`, Laravel perlu diberitahu agar CSS/JS Vite dan redirect Login Google selalu memakai HTTPS.

### Step 4.1: Edit `app/Providers/AppServiceProvider.php`
Ganti seluruh isi file `app/Providers/AppServiceProvider.php` menjadi seperti ini lalu **Save**:

```php
<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
```

### Step 4.2: Edit `bootstrap/app.php`
Ganti seluruh isi file `bootstrap/app.php` menjadi seperti ini lalu **Save**:

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
```

---

## Step 5: Salin `APP_KEY` dari File `.env` Lokal

1. Buka file `.env` di folder project kamu.
2. Cari baris `APP_KEY=...`, contohnya:
   ```env
   APP_KEY=base64:AbCdEfGhIjKlMnOpQrStUvWxYz1234567890=
   ```
3. Copy bagian `base64:...` tersebut dan **simpan di Notepad** (bersama link Neon dari Step 2).  
   *(Jika kosong, jalankan `php artisan key:generate --show` di terminal VS Code).*

---

## Step 6: Upload Manual Project ke GitHub (Plus Daftar File yang Dilarang!)

Sebelum meng-upload, pastikan file rahasia dan folder berat **tidak ikut** masuk ke GitHub.

### 6.1. Daftar File & Folder yang TIDAK BOLEH Di-upload ke GitHub
1. **File `.env`** *(SANGAT RAHASIA!)* — Berisi `APP_KEY`, `GEMINI_API_KEY`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan password database. *(Yang boleh ikut hanya `.env.example`)*.
2. **Folder `vendor/`** — Berisi ribuan file library PHP (~67 MB). Otomatis di-install oleh Render lewat `Dockerfile`.
3. **Folder `node_modules/`** *(jika ada)* — Library JS/Vite yang besar. Otomatis di-install oleh Render lewat `Dockerfile`.
4. **File `database/database.sqlite`** — Database lokal uji coba di laptop kamu. Di server kita memakai Neon PostgreSQL.
5. **File `storage/logs/laravel.log`** dan isi sementara di `storage/framework/cache/`, `sessions/`, `views/`.
6. **Folder `public/build/`**, `public/hot`, `.git/`, `.vscode/`, `.idea/`.

### 6.2. Siapkan Folder Bersih untuk Upload Manual
1. Buat folder sementara di Desktop bernama **`moodly-upload`**.
2. Buka folder asli `c:\xampp\htdocs\moodly-laravel` di **Windows File Explorer**.
3. Di menu atas File Explorer, aktifkan **View -> Show -> Hidden items** *(supaya `.dockerignore` dan `.gitignore` ikut terlihat dan ter-copy)*.
4. Copy semua isi folder `moodly-laravel` ke dalam folder `moodly-upload`.
5. Buka folder `moodly-upload` di Desktop, lalu **HAPUS** item-item terlarang ini *(hapus di `moodly-upload` saja ya, JANGAN di folder `xampp\htdocs`!)*:
   - `.env` *(biarkan `.env.example` tetap ada)*
   - folder `vendor`
   - folder `node_modules` *(jika ada)*
   - `database\database.sqlite`
   - `storage\logs\laravel.log`
   - folder `public\build` dan `public\hot` *(jika ada)*

### 6.3. Upload ke Website GitHub
1. Buka [github.com](https://github.com) dan login.
2. Klik ikon **`+`** di pojok kanan atas -> **New repository**.
3. Isi **Repository name:** `moodly-laravel`, pilih **Private** *(disarankan)* atau **Public**, lalu klik **Create repository**.
4. Di halaman kosong repository baru, klik tulisan biru **`uploading an existing file`**.
5. Buka folder `moodly-upload` di Desktop, tekan **`Ctrl + A`**, lalu **drag & drop** semua isinya ke kotak upload di GitHub.
6. Pastikan di daftar upload **tidak ada `.env` atau `vendor`**, dan pastikan **`Dockerfile` serta `.dockerignore` ada**.
7. Ketik pesan commit bebas (misalnya `Upload moodly-laravel`), lalu klik **Commit changes**.
8. Setelah selesai, folder sementara `moodly-upload` di Desktop boleh dihapus.

---

## Step 7: Deploy di Render

### 7.1. Buat Web Service
1. Buka [dashboard.render.com](https://dashboard.render.com/).
2. Klik **New +** -> **Web Service**.
3. Hubungkan akun GitHub kamu dan pilih repository `moodly-laravel`.
4. Isi pengaturan dasar:
   - **Name:** `moodly-laravel` *(nanti menjadi URL website: `https://moodly-laravel.onrender.com`)*
   - **Region:** pilih **Singapore**
   - **Branch:** `main`
   - **Language / Runtime:** pilih **Docker**
   - **Compute / Instance Type:** pilih **`Free` (`$0 / month · 0.1 CPU · 512 MB RAM`)**

### 7.2. Isi Environment Variables (PENTING: Isi Sebelum Klik Deploy!)
Scroll ke bawah sampai menemukan bagian **Environment Variables**, lalu klik **Add Environment Variable** dan masukkan pasangan **Key** dan **Value** berikut satu per satu:

1. **Pengaturan Dasar Aplikasi**
   - `APP_NAME` = `Moodly`
   - `APP_ENV` = `production`
   - `APP_DEBUG` = `false`
   - `APP_KEY` = *(tempel `base64:...` dari Notepad di Step 5)*
   - `APP_URL` = `https://moodly-laravel.onrender.com` *(sesuaikan dengan **Name** yang kamu ketik di atas)*
   - `AUTORUN_ENABLED` = `true` *(otomatis menjalankan `php artisan migrate --force`, `storage:link`, & `optimize`)*
   - `LOG_CHANNEL` = `stderr`
   - `SESSION_DRIVER` = `database`
   - `CACHE_STORE` = `database`

2. **Pengaturan Database (Dari Neon di Step 2)**
   - `DB_CONNECTION` = `pgsql`
   - `DB_URL` = *(tempel link `postgresql://...` Neon dari Notepad di Step 2)*
   - `DB_SSLMODE` = `require`

3. **Pengaturan Login Google & Gemini API *(isi jika dipakai di aplikasimu)***
   - `GOOGLE_CLIENT_ID` = *(Client ID Google kamu)*
   - `GOOGLE_CLIENT_SECRET` = *(Client Secret Google kamu)*
   - `GOOGLE_REDIRECT_URI` = `https://moodly-laravel.onrender.com/auth/google/callback` *(sesuaikan domain Render & route callback project kamu)*
   - `GEMINI_API_KEY` = *(API Key Gemini kamu)*

### 7.3. Klik Deploy
1. Pastikan seluruh Environment Variables sudah masuk, lalu klik tombol **`Deploy web service`** di pojok kiri bawah.
2. Tunggu proses build Docker selesai (build pertama sekitar 3–5 menit).
3. Jika status di atas sudah hijau (**Live**), buka link `https://moodly-laravel.onrender.com` di pojok kiri atas — **Selesai!** Website kamu sudah online dan bisa diakses semua orang.

---

## Step 8: Update Google Cloud Console (Khusus Jika Pakai Login Google)

1. Buka [console.cloud.google.com](https://console.cloud.google.com/) -> **APIs & Services** -> **Credentials**.
2. Klik **OAuth 2.0 Client ID** milikmu.
3. Di bagian **Authorized redirect URIs**, klik **+ ADD URI** dan masukkan alamat callback Render kamu:
   ```text
   https://moodly-laravel.onrender.com/auth/google/callback
   ```
   *(Samakan persis dengan isi `GOOGLE_REDIRECT_URI` di Step 7.2).*
4. Klik **Save**.

---

## Catatan Penting & Troubleshooting

- **Loading pertama agak lama setelah lama sepi?**  
  Normal di paket gratis Render. Setelah **15 menit** tanpa pengunjung, server otomatis tidur (*spin down*). Ketika dibuka lagi, butuh **30–50 detik** untuk bangun, lalu akses berikutnya langsung cepat.
- **Cara update website jika ada editan kode:**  
  Upload file yang berubah ke repository GitHub kamu, dan Render otomatis mem-build ulang website kamu.
- **Catatan upload file/gambar:**  
  Data di database Neon tersimpan permanen. Namun file yang di-upload ke `storage/` lokal akan terhapus saat container restart/redeploy, jadi gunakan object storage seperti **Cloudinary** atau **Supabase Storage** untuk upload file permanen.
- **Jika muncul `500 | Server Error`:**  
  Buka tab **Logs** di Render untuk melihat error Laravel aslinya, dan pastikan `APP_KEY` serta `DB_URL` (bukan `DATABASE_URL`) sudah diisi benar.
- **Jika tampilan CSS/JS tidak muncul:**  
  Pastikan Step 4 (`AppServiceProvider.php` dan `bootstrap/app.php`) sudah dilakukan sebelum upload ke GitHub.
- **Jika Login Google error `redirect_uri_mismatch`:**  
  Pastikan `GOOGLE_REDIRECT_URI` di Render sama persis dengan **Authorized redirect URIs** di Google Cloud Console.
