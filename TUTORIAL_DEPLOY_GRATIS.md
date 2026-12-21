# Tutorial Step-by-Step: Deploy Laravel (`moodly-laravel`) Gratis ke Internet

Panduan ini dibuat **urut dari langkah 1 sampai selesai** supaya mudah diikuti.  
Setelah selesai, website Laravel kamu akan punya link publik (`https://...onrender.com`) yang bisa dibuka siapa saja di HP maupun laptop — **100% gratis tanpa kartu kredit**.

### Gambaran Alur (Cuma 8 Langkah)
1. Buat akun gratis (**GitHub**, **Neon**, **Render**)
2. Buat database gratis di **Neon** & salin link-nya
3. Buat 2 file Docker (`Dockerfile` & `.dockerignore`) di project
4. Edit 2 file Laravel (`AppServiceProvider.php` & `bootstrap/app.php`) agar HTTPS aman
5. Salin `APP_KEY` dari `.env` lokal
6. Upload kode project ke **GitHub**
7. Hubungkan ke **Render** dan klik **Deploy**
8. *(Jika pakai Login Google)* Daftarkan link website ke **Google Cloud Console**

---

## Step 1: Siapkan 3 Akun Gratis

Daftar di 3 website berikut (semuanya **gratis** dan **tidak perlu kartu kredit**):

1. **GitHub** ([github.com](https://github.com)) — tempat menyimpan kode project kamu.
2. **Neon** ([neon.tech](https://neon.tech)) — tempat menyimpan database PostgreSQL gratis selamanya. *(Tips: klik **Continue with GitHub** saat daftar).*
3. **Render** ([render.com](https://render.com)) — server gratis untuk menjalankan website Laravel kamu. *(Tips: klik **GitHub** saat daftar supaya langsung terhubung).*

---

## Step 2: Buat Database Gratis di Neon

Kita buat databasenya dulu supaya nanti tinggal tempel saat deploy.

1. Login ke [console.neon.tech](https://console.neon.tech).
2. Klik **New Project** (atau isi form pembuatan project baru):
   - **Project name:** ketik `moodly-db`
   - **Cloud / Region:** pilih **AWS Asia Pacific (Singapore)** biar cepat diakses dari Indonesia
   - Klik **Create Project**.
3. Setelah masuk ke dashboard project, klik tombol **Connect** di bagian atas.
4. Akan muncul link **Connection string** seperti contoh ini:
   ```text
   postgresql://neondb_owner:xxxxxx@ep-xxxx.ap-southeast-1.aws.neon.tech/neondb?sslmode=require
   ```
5. Klik tombol **Copy** dan **simpan dulu di Notepad** (nanti dipakai di Step 7).

---

## Step 3: Buat 2 File Baru di Folder Project (`moodly-laravel`)

Buka folder project `c:\xampp\htdocs\moodly-laravel` di VS Code.

### Step 3.1: Buat file bernama `Dockerfile`
> **Penting:** Namanya persis `Dockerfile` (huruf `D` besar, **tidak ada** `.txt` atau ekstensi apa pun), taruh di folder paling luar sejajar dengan `composer.json`.

Isi dengan kode berikut lalu **Save**:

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

USER www-data
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

ENV NGINX_HTTP_PORT=10000
EXPOSE 10000
```

### Step 3.2: Buat file bernama `.dockerignore`
> Taruh juga di folder paling luar sejajar dengan `Dockerfile` (diawali tanda titik `.`).

Isi dengan teks berikut lalu **Save**:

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

## Step 4: Edit 2 File Laravel Supaya HTTPS & Tampilan Tidak Error

Karena website online nanti memakai `https://`, Laravel perlu diberitahu agar selalu memakai HTTPS untuk CSS/JS dan login Google.

### Step 4.1: Buka dan edit `app/Providers/AppServiceProvider.php`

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

### Step 4.2: Buka dan edit `bootstrap/app.php`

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
2. Cari baris yang tulisannya `APP_KEY=...`, contohnya:
   ```env
   APP_KEY=base64:AbCdEfGhIjKlMnOpQrStUvWxYz1234567890=
   ```
3. Copy bagian `base64:...` tersebut dan **simpan di Notepad** (bersama link Neon dari Step 2).  
   *(Jika kosong, buka terminal di VS Code lalu jalankan `php artisan key:generate --show` dan copy hasilnya).*

---

## Step 6: Upload Manual Project ke GitHub (Plus Daftar File yang Dilarang!)

Sebelum meng-upload, kamu **WAJIB** tahu file dan folder mana yang **tidak boleh** ikut masuk ke GitHub.

### 6.1. Daftar File & Folder yang TIDAK BOLEH Di-upload ke GitHub

Jangan pernah meng-upload file/folder berikut ke GitHub (terutama jika repository bersifat Public):

1. **File `.env`** *(SANGAT RAHASIA!)*  
   Berisi `APP_KEY`, `GEMINI_API_KEY`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan password database. Jika ter-upload ke GitHub, siapa saja bisa mencuri API Key kamu.  
   *(Yang boleh di-upload hanya `.env.example`, karena isinya cuma template kosong tanpa rahasia).*
2. **Folder `vendor/`**  
   Berisi ribuan file library PHP/Laravel (ukurannya ~67 MB). Jika di-upload manual lewat web GitHub pasti gagal/berat. Nanti Render akan men-download sendiri secara otomatis lewat `Dockerfile`.
3. **Folder `node_modules/`** *(jika ada)*  
   Berisi ribuan file library JavaScript/Vite yang ukurannya sangat besar. Nanti otomatis di-install sendiri oleh Render.
4. **File `database/database.sqlite`**  
   Ini adalah database lokal di laptop kamu yang berisi data uji coba. Di server nanti kita memakai database cloud Neon, bukan file ini.
5. **File log & cache lokal di dalam `storage/`**  
   - `storage/logs/laravel.log` (catatan error lokal di laptop)
   - File sementara di `storage/framework/cache/`, `storage/framework/sessions/`, dan `storage/framework/views/`  
   *(Struktur foldernya boleh ikut, tapi isi log/cache-nya jangan).*
6. **File/folder hasil build & editor lokal**  
   - `public/build/` dan `public/hot` *(nanti di-build ulang otomatis oleh Render)*
   - Folder `.git/`, `.vscode/`, `.idea/` *(jika ada)*

---

### 6.2. Cara Upload Manual ke GitHub Lewat Browser (Tanpa Install Git)

Karena di luar `vendor/` project ini hanya berisi sekitar 60–70 file, kamu bisa langsung meng-uploadnya lewat browser GitHub (batas web GitHub adalah 100 file per upload).

#### Langkah Persiapan Folder Bersih (Biar Project Asli Aman)
1. Buat folder baru sementara di Desktop, misalnya beri nama `moodly-upload`.
2. Buka folder asli `c:\xampp\htdocs\moodly-laravel` di **Windows File Explorer**.
3. Di menu atas File Explorer, aktifkan **View -> Show -> Hidden items** *(supaya file yang diawali titik seperti `.dockerignore` dan `.gitignore` terlihat dan ikut ter-copy)*.
4. Copy **semua isi** folder `moodly-laravel` ke dalam folder `moodly-upload`.
5. Sekarang buka folder `moodly-upload` di Desktop, lalu **HAPUS** item-item terlarang di bawah ini *(hapusnya di folder `moodly-upload` saja ya, JANGAN di folder `xampp\htdocs`!)*:
   - Hapus file `.env` *(biarkan `.env.example` tetap ada)*
   - Hapus folder `vendor`
   - Hapus folder `node_modules` *(jika ada)*
   - Hapus file `database\database.sqlite`
   - Hapus file `storage\logs\laravel.log`
   - Hapus folder `public\build` atau `public\hot` *(jika ada)*

#### Langkah Upload ke Website GitHub
1. Buka [github.com](https://github.com) dan login.
2. Klik ikon **`+`** di pojok kanan atas -> pilih **New repository**.
3. Isi **Repository name:** `moodly-laravel`.
4. Pilih **Private** *(disarankan)* atau **Public**, lalu klik **Create repository**.
5. Di halaman kosong repository baru, cari dan klik tulisan biru **`uploading an existing file`**.
6. Buka folder `moodly-upload` di Desktop, tekan **`Ctrl + A`** (pilih semua isi di dalam foldernya), lalu **drag & drop** (tarik dan lepaskan) ke kotak upload di browser GitHub.
7. Tunggu sampai semua file selesai ter-upload di daftar bawah.
8. Pastikan di daftar upload **tidak ada** `.env` atau `vendor`, dan pastikan **`Dockerfile` serta `.dockerignore` ada**.
9. Di bagian **Commit changes**, ketik pesan bebas misalnya `Upload project moodly-laravel`, lalu klik tombol hijau **Commit changes**.
10. Setelah selesai, folder sementara `moodly-upload` di Desktop boleh kamu hapus.

> **Alternatif (Jika nanti sudah install Git / pakai VS Code):**  
> Kamu juga bisa upload lewat menu **Source Control** di VS Code (`Publish to GitHub`), karena file `.gitignore` otomatis menyembunyikan `.env`, `vendor/`, `node_modules/`, `database.sqlite`, dan `laravel.log`.

---

## Step 7: Deploy di Render

Sekarang kita gabungkan semuanya di Render!

### 7.1. Buat Web Service
1. Login ke [dashboard.render.com](https://dashboard.render.com/).
2. Klik tombol **New +** di pojok kanan atas -> pilih **Web Service**.
3. Di bagian **Git Provider**, pilih repository `moodly-laravel` milikmu, lalu klik **Connect**.
4. Isi pengaturan dasar persis seperti ini:
   - **Name:** `moodly-laravel` *(boleh ganti nama lain; nama ini akan jadi alamat website kamu: `https://nama-ini.onrender.com`)*
   - **Region:** pilih **Singapore (Southeast Asia)**
   - **Branch:** `main`
   - **Language:** pilih **Docker**
   - **Instance Type:** pilih **Free ($0 / month)**

### 7.2. Masukkan Environment Variables (Pengaturan `.env` Online)
Scroll ke bawah sampai menemukan bagian **Environment Variables**, lalu klik **Add Environment Variable** untuk memasukkan pasangan **Key** dan **Value** berikut satu per satu:

1. **Pengaturan Dasar Aplikasi**
   - Key: `APP_NAME` -> Value: `Moodly`
   - Key: `APP_ENV` -> Value: `production`
   - Key: `APP_DEBUG` -> Value: `false`
   - Key: `APP_KEY` -> Value: *(tempel `base64:...` dari Notepad di Step 5)*
   - Key: `APP_URL` -> Value: `https://moodly-laravel.onrender.com` *(ganti `moodly-laravel` sesuai **Name** yang kamu ketik di atas)*
   - Key: `AUTORUN_ENABLED` -> Value: `true` *(ini yang otomatis menjalankan `php artisan migrate --force` dan `storage:link`)*
   - Key: `LOG_CHANNEL` -> Value: `stderr`
   - Key: `SESSION_DRIVER` -> Value: `database`
   - Key: `CACHE_STORE` -> Value: `database`

2. **Pengaturan Database (Dari Neon di Step 2)**
   - Key: `DB_CONNECTION` -> Value: `pgsql`
   - Key: `DB_URL` -> Value: *(tempel link `postgresql://...` dari Notepad di Step 2)*
   - Key: `DB_SSLMODE` -> Value: `require`

3. **Pengaturan Login Google & Gemini API *(Isi jika fitur ini ada di aplikasimu)***
   - Key: `GOOGLE_CLIENT_ID` -> Value: *(Client ID Google kamu)*
   - Key: `GOOGLE_CLIENT_SECRET` -> Value: *(Client Secret Google kamu)*
   - Key: `GOOGLE_REDIRECT_URI` -> Value: `https://moodly-laravel.onrender.com/auth/google/callback` *(sesuaikan dengan URL Render kamu & route callback di project)*
   - Key: `GEMINI_API_KEY` -> Value: *(API Key Gemini kamu)*

### 7.3. Mulai Deploy
1. Scroll ke paling bawah, klik tombol **Deploy Web Service**.
2. Tunggu layar log berjalan sekitar **3–5 menit** (build pertama memang agak lama karena meng-install Vite dan Composer).
3. Jika sudah muncul tulisan hijau **Live** di bagian atas dan di log muncul `Server ready`, klik link `https://moodly-laravel.onrender.com` di pojok kiri atas.
4. **Selesai!** Website Laravel kamu sudah online dan bisa dibagikan ke siapa saja.

---

## Step 8: Update Google Cloud Console (Khusus Jika Pakai Login Google)

Jika website kamu memakai fitur **Login with Google**:
1. Buka [console.cloud.google.com](https://console.cloud.google.com/) -> **APIs & Services** -> **Credentials**.
2. Klik nama **OAuth 2.0 Client ID** yang kamu pakai.
3. Di bagian **Authorized redirect URIs**, klik **+ ADD URI** dan masukkan alamat callback production kamu:
   ```text
   https://moodly-laravel.onrender.com/auth/google/callback
   ```
   *(Sesuaikan domain dan path-nya dengan isi `GOOGLE_REDIRECT_URI` di Step 7).*
4. Klik **Save**.

---

## Catatan Penting Setelah Website Online

- **Website agak lama saat pertama dibuka setelah lama sepi?**  
  Itu normal di paket gratis Render. Jika tidak ada pengunjung selama **15 menit**, server otomatis tidur. Saat ada yang membuka lagi, server butuh **30–50 detik** untuk bangun, lalu setelahnya langsung cepat lagi.
- **Bagaimana cara update website kalau saya mengubah kode?**  
  Cukup edit kode di laptop seperti biasa -> Commit & Push ke GitHub. Render akan otomatis mendeteksi update dan mem-build ulang website kamu tanpa perlu setting ulang!
- **Catatan Upload Gambar/File:**  
  Data di database Neon tersimpan permanen. Namun jika ada fitur upload foto/file ke folder `storage/`, file tersebut akan hilang saat server restart. Untuk upload file permanen, disarankan memakai layanan gratis seperti **Cloudinary** atau **Supabase Storage**.

---

## Jika Terjadi Error (Troubleshooting)

1. **Muncul layar `500 | Server Error`:**
   - Buka dashboard Render -> klik tab **Logs** di menu sebelah kiri untuk melihat penyebab pastinya.
   - Pastikan `APP_KEY` sudah terisi benar dan `DB_URL` (bukan `DATABASE_URL`) sudah sesuai link Neon.
2. **Tampilan berantakan / CSS Tailwind tidak muncul:**
   - Pastikan Step 4 (`AppServiceProvider.php` dan `bootstrap/app.php`) sudah dilakukan dan sudah di-push ke GitHub.
3. **Login Google error `redirect_uri_mismatch`:**
   - Pastikan alamat di **Authorized redirect URIs** Google Cloud Console sama persis 100% dengan `GOOGLE_REDIRECT_URI` di Render.
