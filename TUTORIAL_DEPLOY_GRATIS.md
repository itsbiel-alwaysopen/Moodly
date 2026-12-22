# Tutorial Step-by-Step: Deploy Laravel (`moodly-laravel`) ke Railway

Panduan ini disusun **urut dari Step 1 sampai selesai** untuk men-deploy aplikasi **Laravel 12 + Vite + Database + Google OAuth + Gemini API** ke **Railway**.

### Kenapa Pakai Railway?
- **Paling praktis untuk Laravel:** Railway (via builder **Railpack**) otomatis mendeteksi `composer.json` dan `package.json`, lalu langsung menjalankan `composer install`, `npm run build` (Vite), `php artisan migrate --force`, `storage:link`, dan `optimize` tanpa perlu bikin `Dockerfile`.
- **Semua ada di 1 tempat:** Server Laravel dan Database (PostgreSQL atau MySQL) dibuat di satu dashboard yang sama.
- **Bisa mulai gratis tanpa kartu kredit:** Daftar pakai akun GitHub langsung mendapat **Trial gratis 30 hari ($5 credit)** lalu masuk ke **Free plan** tanpa perlu memasukkan kartu debit/kredit.
- **Langsung dapat link HTTPS publik:** `https://...up.railway.app` yang bisa dibuka semua orang.

---

### Gambaran Alur (Cuma 6 Langkah)
1. Siapkan akun **GitHub** & **Railway**
2. Edit 2 file Laravel (`AppServiceProvider.php` & `bootstrap/app.php`) agar HTTPS aman
3. Salin `APP_KEY` dari file `.env` lokal
4. Upload manual project ke **GitHub** *(plus daftar file yang tidak boleh di-upload)*
5. Buat project, tambah **Database**, isi **Variables**, dan **Deploy** di **Railway**
6. *(Jika pakai Login Google)* Daftarkan link website ke **Google Cloud Console**

> **Catatan:** Jika sebelumnya kamu sempat membuat file `Dockerfile` atau `.dockerignore`, hapus saja — Railway otomatis men-deploy Laravel lebih rapi tanpa file tersebut.

---

## Step 1: Siapkan Akun GitHub & Railway (Tanpa Kartu Kredit)

1. **GitHub** ([github.com](https://github.com)) — untuk menyimpan kode project.
2. **Railway** ([railway.com](https://railway.com)) — klik **Login** lalu pilih **Login with GitHub** agar langsung terhubung dengan repository GitHub kamu.

---

## Step 2: Edit 2 File Laravel Supaya HTTPS & Login Google Aman

Railway otomatis memakai `https://`. Supaya CSS/JS Vite tidak terblokir dan redirect Login Google terbaca sebagai `https://`, edit 2 file ini di VS Code:

### Step 2.1: Edit `app/Providers/AppServiceProvider.php`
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

### Step 2.2: Edit `bootstrap/app.php`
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

## Step 3: Salin `APP_KEY` dari File `.env` Lokal

1. Buka file `.env` di folder project kamu.
2. Cari baris `APP_KEY=...`, contohnya:
   ```env
   APP_KEY=base64:AbCdEfGhIjKlMnOpQrStUvWxYz1234567890=
   ```
3. Copy bagian `base64:...` tersebut dan **simpan dulu di Notepad** (nanti dipakai di Step 5).  
   *(Jika masih kosong, jalankan `php artisan key:generate --show` di terminal VS Code).*

---

## Step 4: Upload Manual Project ke GitHub (Plus Daftar File yang Dilarang!)

Sebelum upload, pastikan kamu tahu **file & folder mana yang TIDAK BOLEH ikut masuk ke GitHub**.

### 4.1. Daftar File & Folder yang TIDAK BOLEH Di-upload ke GitHub
1. **File `.env`** *(SANGAT RAHASIA!)* — Berisi `APP_KEY`, `GEMINI_API_KEY`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan password database. *(Yang boleh di-upload hanya `.env.example`)*.
2. **Folder `vendor/`** — Berisi ribuan file library PHP (~67 MB). Nanti otomatis di-install oleh Railway lewat `composer install`.
3. **Folder `node_modules/`** *(jika ada)* — Berisi ribuan file library JS/Vite yang ukurannya besar. Nanti otomatis di-install oleh Railway lewat `npm install`.
4. **File `database/database.sqlite`** — Database lokal uji coba di laptop kamu. Di Railway kita akan pakai database PostgreSQL/MySQL asli.
5. **File `storage/logs/laravel.log`** dan isi sementara di `storage/framework/cache/`, `sessions/`, `views/`.
6. **Folder `public/build/`**, `public/hot`, `.git/`, `.vscode/`, `.idea/`.

### 4.2. Siapkan Folder Bersih untuk Upload Manual
1. Buat folder sementara di Desktop bernama **`moodly-upload`**.
2. Buka folder asli `c:\xampp\htdocs\moodly-laravel` di **Windows File Explorer**.
3. Di menu atas File Explorer, aktifkan **View -> Show -> Hidden items** *(supaya `.gitignore` dan `.env.example` ikut terlihat)*.
4. Copy semua isi folder `moodly-laravel` ke dalam folder `moodly-upload`.
5. Buka folder `moodly-upload` di Desktop, lalu **HAPUS** item-item terlarang ini *(hapusnya di `moodly-upload` saja ya, JANGAN di folder `xampp\htdocs`!)*:
   - `.env` *(biarkan `.env.example` tetap ada)*
   - folder `vendor`
   - folder `node_modules` *(jika ada)*
   - `database\database.sqlite`
   - `storage\logs\laravel.log`
   - folder `public\build` dan `public\hot` *(jika ada)*

### 4.3. Upload ke Website GitHub
1. Buka [github.com](https://github.com) dan login.
2. Klik ikon **`+`** di pojok kanan atas -> **New repository**.
3. Isi **Repository name:** `moodly-laravel`, pilih **Private** *(disarankan)* atau **Public**, lalu klik **Create repository**.
4. Di halaman kosong repository baru, klik tulisan biru **`uploading an existing file`**.
5. Buka folder `moodly-upload` di Desktop, tekan **`Ctrl + A`**, lalu **drag & drop** semua isinya ke kotak upload di GitHub.
6. Pastikan di daftar upload **tidak ada `.env` atau `vendor`**, ketik pesan commit bebas (misalnya `Upload moodly-laravel`), lalu klik **Commit changes**.
7. Setelah selesai, folder sementara `moodly-upload` di Desktop boleh dihapus.

---

## Step 5: Deploy Laravel & Database di Railway

### 5.1. Deploy Project dari GitHub
1. Buka [railway.com/dashboard](https://railway.com/dashboard) (sudah login pakai GitHub).
2. Klik **New Project** (atau **+ Create**).
3. Pilih **Deploy from GitHub repo**.
4. Jika diminta izin akses repository, klik **Configure GitHub App** lalu izinkan repository `moodly-laravel`.
5. Klik repository **`moodly-laravel`** -> **Deploy Now**.  
   *(Biarkan build berjalan dulu sambil kita menambahkan database dan membuat domain).*

### 5.2. Tambahkan Database Gratis di Project yang Sama
1. Di halaman kanvas project Railway kamu, klik tombol **`+ Create`** di pojok kanan atas.
2. Pilih **Database** -> **Add PostgreSQL**.
3. Tunggu beberapa detik sampai kotak **Postgres** muncul di sebelah kotak **moodly-laravel** dan statusnya hijau/aktif.

> *(Catatan: Jika ingin memakai **MySQL**, kamu bisa pilih **Add MySQL**, lalu di Step 5.4 nanti ganti `DB_CONNECTION=mysql`, `RAILPACK_PHP_EXTENSIONS=pdo_mysql,gd`, dan `DB_URL=${{MySQL.MYSQL_URL}}`).*

### 5.3. Buat Link Website Publik (Generate Domain)
1. Klik kotak service **`moodly-laravel`** (bukan kotak Postgres).
2. Buka tab **Settings**.
3. Scroll ke bagian **Networking** -> **Public Networking** -> klik tombol **Generate Domain**.
4. Railway akan memberi link seperti:
   ```text
   https://moodly-laravel-production.up.railway.app
   ```
   **Salin link ini** (nanti dimasukkan ke `APP_URL` dan `GOOGLE_REDIRECT_URI`).

### 5.4. Isi Variables (Pengaturan `.env` Online)
1. Masih di dalam kotak service **`moodly-laravel`**, pindah ke tab **Variables**.
2. Klik **+ New Variable** (atau klik **Raw Editor** supaya bisa paste sekaligus), lalu masukkan semua pasangan **Key** dan **Value** berikut:

   **Pengaturan Dasar Aplikasi:**
   - `APP_NAME` = `Moodly`
   - `APP_ENV` = `production`
   - `APP_DEBUG` = `false`
   - `APP_KEY` = *(tempel `base64:...` dari Notepad di Step 3)*
   - `APP_URL` = `https://moodly-laravel-production.up.railway.app` *(sesuaikan dengan domain dari Step 5.3)*
   - `LOG_CHANNEL` = `stderr`
   - `SESSION_DRIVER` = `database`
   - `CACHE_STORE` = `database`
   - `RAILPACK_PHP_EXTENSIONS` = `pdo_pgsql,gd`

   **Pengaturan Database (Otomatis nyambung ke Postgres Railway):**
   - `DB_CONNECTION` = `pgsql`
   - `DB_URL` = `${{Postgres.DATABASE_URL}}`

   **Pengaturan Login Google & Gemini API *(isi jika dipakai di project kamu)*:**
   - `GOOGLE_CLIENT_ID` = *(Client ID Google kamu)*
   - `GOOGLE_CLIENT_SECRET` = *(Client Secret Google kamu)*
   - `GOOGLE_REDIRECT_URI` = `https://moodly-laravel-production.up.railway.app/auth/google/callback` *(sesuaikan domain & route callback project kamu)*
   - `GEMINI_API_KEY` = *(API Key Gemini kamu)*

3. Jika muncul tombol **Apply** / **Deploy** di bagian atas setelah menambah variable, klik tombol tersebut agar Railway me-restart dan menjalankan ulang aplikasi dengan konfigurasi baru (sekaligus otomatis menjalankan `php artisan migrate --force`).

### 5.5. Cek Hasil Online
1. Buka tab **Deployments** di service `moodly-laravel` dan tunggu statusnya menjadi hijau (**Active / Online**).
2. Klik link `https://...up.railway.app` milikmu — **Selesai!** Website Laravel kamu sudah online dan bisa diakses semua orang.

---

## Step 6: Update Google Cloud Console (Khusus Jika Pakai Login Google)

1. Buka [console.cloud.google.com](https://console.cloud.google.com/) -> **APIs & Services** -> **Credentials**.
2. Klik **OAuth 2.0 Client ID** milikmu.
3. Di bagian **Authorized redirect URIs**, klik **+ ADD URI** dan masukkan URL callback Railway kamu:
   ```text
   https://moodly-laravel-production.up.railway.app/auth/google/callback
   ```
   *(Samakan persis dengan isi `GOOGLE_REDIRECT_URI` di Step 5.4).*
4. Klik **Save**.

---

## Catatan Penting & Troubleshooting

### 1. Tentang Kuota Trial / Free Railway
- Akun baru Railway mendapat **Trial gratis 30 hari ($5 credit)** tanpa kartu kredit, lalu setelah itu dapat lanjut di **Free plan** dengan kuota terbatas (service akan otomatis *sleep* jika tidak dipakai).
- Untuk menghemat kuota gratis, di **Settings -> Serverless** kamu bisa mengaktifkan **Serverless / App Sleeping** agar server hanya memakai resource saat ada pengunjung.

### 2. Cara Update Website Kalau Ada Perubahan Kode
- Upload file yang berubah ke repository GitHub kamu (lewat **Add file -> Upload files** di GitHub). Railway otomatis mendeteksi commit baru dan melakukan re-deploy!

### 3. Jika Muncul Error `500 | Server Error`
1. Klik service `moodly-laravel` -> tab **Deployments** -> klik deployment terbaru -> lihat **Deploy Logs / HTTP Logs** untuk mengetahui penyebab errornya.
2. Pastikan `APP_KEY` sudah benar (`base64:...`), `DB_URL` berisi `${{Postgres.DATABASE_URL}}`, dan `RAILPACK_PHP_EXTENSIONS` sudah berisi `pdo_pgsql,gd`.

### 4. Jika Tampilan CSS/JS Berantakan atau Error `Mixed Content`
- Pastikan Step 2 (`AppServiceProvider.php` dan `bootstrap/app.php`) sudah di-edit sebelum upload ke GitHub.

### 5. Jika Login Google Error `redirect_uri_mismatch`
- Pastikan `GOOGLE_REDIRECT_URI` di **Variables** Railway sama persis dengan yang didaftarkan di **Authorized redirect URIs** Google Cloud Console.
