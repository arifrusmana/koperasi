# Aplikasi Koperasi (Enterprise Mobile Collection System)

Aplikasi berbasis web untuk manajemen operasi Koperasi, meliputi manajemen kas, simpanan, pinjaman, pelaporan (buku besar, SHU, neraca), dan API Sandbox interaktif untuk pengujian mobile frontend.

## 🚀 Persyaratan Sistem

Sebelum menjalankan aplikasi ini, pastikan sistem Anda telah terinstal:
- **Docker**
- **Docker Compose**

Aplikasi ini berjalan secara terisolasi menggunakan kontainer Docker, sehingga Anda tidak perlu menginstal PHP, Apache, atau MySQL secara manual di sistem utama Anda.

## 🛠️ Cara Menjalankan Aplikasi

1. Buka terminal (Command Prompt / Bash).
2. Arahkan *working directory* ke folder tempat repositori/proyek ini berada.
3. Jalankan perintah berikut untuk mengunduh dan membangun kontainer:
   ```bash
   docker compose up -d
   ```
   *(Tunggu beberapa saat hingga proses pull image MySQL, PHP, Apache, dan Swagger UI selesai).*

4. Setelah semua kontainer berstatus `Up` atau berjalan, Anda bisa mengakses layanannya melalui browser.

## 🌐 Akses Layanan (URL)

Aplikasi ini menyediakan dua layanan utama yang diekspos melalui *port* berbeda:

### 1. Web Application (UI Utama)
Berisi antarmuka admin dan operator untuk mengelola data koperasi (CodeIgniter 4).
- **URL:** [http://localhost:8080](http://localhost:8080)
- **Login Default:** 
  - Gunakan kredensial operator/admin yang sudah ada di dalam database, atau coba login dengan kredensial *default* (tergantung dari data di `db_koperasi.sql`).

### 2. Swagger API Sandbox
Berisi dokumentasi dan antarmuka pengujian (testing) untuk REST API yang akan dikonsumsi oleh aplikasi mobile.
- **URL:** [http://localhost:8081](http://localhost:8081)
- **Cara Menggunakan Sandbox:**
  1. Untuk dapat mengakses data atau melakukan aksi `POST`, Anda **Wajib Login** terlebih dahulu.
  2. Pada Swagger UI, temukan endpoint **`POST /api/login`**.
  3. Masukkan `username` dan `password` koperasi Anda, lalu klik **Execute**.
  4. Jika berhasil, *Session Cookie* akan tersimpan secara otomatis di browser Anda.
  5. Setelah itu, Anda bisa mencoba endpoint lain (misalnya Kas, Simpanan, Pinjaman, dan Laporan).

## 🗄️ Database & Environment

Jika Anda perlu mengakses database secara langsung, berikut adalah kredensial yang digunakan oleh *environment* Docker:
- **Host:** `localhost`
- **Port:** `3307` (diekspos ke host lokal)
- **Database:** `db_koperasi`
- **User:** `koperasi_user`
- **Password:** `koperasi_pass`

> **Catatan:** Data awal database (*seed/dump*) secara otomatis dimuat dari file `db_koperasi.sql` saat kontainer dijalankan untuk pertama kalinya.

## 🛑 Cara Mematikan Aplikasi

Untuk menghentikan semua layanan tanpa menghapus data database:
```bash
docker compose stop
```

Untuk menghentikan dan menghapus kontainer (data database akan tetap aman di volume `db_data`):
```bash
docker compose down
```
