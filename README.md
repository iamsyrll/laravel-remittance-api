# Remittance API

API remittance sederhana berbasis Laravel untuk mengelola autentikasi pengguna, profil, daftar penerima, transaksi transfer, voucher, serta integrasi pembayaran melalui Midtrans.

## Gambaran Umum

Project ini adalah backend API untuk sistem remittance yang memungkinkan pengguna:

- mendaftar dan login
- mengisi profil KYC
- menambahkan penerima transfer berdasarkan negara tujuan
- membuat transaksi transfer uang
- membayar transaksi melalui Midtrans
- menerima notifikasi email saat transaksi berhasil
- menggunakan voucher untuk mengurangi nominal transfer
- mengakses API secara aman menggunakan JWT

## Fitur Utama

- Registrasi dan login pengguna dengan JWT
- Pengelolaan profil pengguna dan data KYC
- Pengelolaan daftar penerima transfer
- Transfer uang hanya bisa dilakukan setelah profil pengguna disetujui oleh admin
- Transfer uang dengan nominal dalam IDR dan perhitungan nilai tukar ke mata uang asing
- Biaya admin yang berbeda-beda tergantung negara tujuan
- Validasi informasi tambahan yang wajib diisi sesuai negara tertentu
- Penyimpanan dokumen KYC di storage private dan akses melalui signed URL
- Proses transfer berjalan secara asynchronous melalui queue job
- Pengecekan berkala terhadap transaksi yang gagal, expired, atau stuck
- Transaksi yang gagal akan dipindah ke status `ADMIN_REVIEW`
- Pengiriman email saat transaksi selesai

## Alur Transfer Uang

1. Pengguna mendaftar dan mengisi profil KYC.
2. Setelah profil disetujui admin, pengguna baru bisa melakukan transfer.
3. Pengguna membuat transaksi transfer melalui endpoint transaksi.
4. Sistem menghitung:
    - nominal transfer awal
    - potongan voucher jika ada
    - biaya admin berdasarkan negara penerima
    - jumlah akhir yang harus dibayar
    - poin reward yang didapat pengguna
5. Transaksi dibuat dengan status `PENDING_PAYMENT`.
6. Sistem membuat payment link / snap token melalui Midtrans.
7. Setelah pembayaran berhasil, webhook Midtrans diproses.
8. Jika pembayaran terverifikasi, job transfer dijalankan secara asynchronous.
9. Setelah proses transfer selesai, status transaksi menjadi `COMPLETED` dan email notifikasi dikirim.
10. Jika transaksi gagal atau menemui masalah, status akan diarahkan ke `ADMIN_REVIEW` untuk ditindaklanjuti.

## Biaya Admin per Negara

Biaya admin diambil dari data negara yang dipilih pada saat membuat recipient. Setiap negara dapat memiliki nilai admin fee yang berbeda.

Contoh logika yang diterapkan:

- nominal transfer dasar
- dikurangi voucher jika ada
- ditambah biaya admin negara
- hasilnya menjadi total yang dibayar pengguna

## Informasi Tambahan per Negara

Saat menambahkan recipient, sistem dapat meminta field tambahan sesuai negara tujuan. Informasi ini disimpan dalam `extra_details` dan divalidasi berdasarkan aturan tiap negara.

Contoh kebutuhan tambahan bisa mencakup:

- alamat domisili
- nomor rekening penerima
- informasi bank tertentu
- field lain yang ditentukan oleh kebijakan negara

Jika field yang diwajibkan tidak diisi, pembuatan recipient akan ditolak.

## KYC dan Penyimpanan File

Data KYC pengguna seperti KTP dan selfie disimpan di storage private. Akses file dilakukan melalui signed URL (temporary signed route) agar file tidak bisa diakses sembarangan.

Fitur ini membantu menjaga dokumen sensitif tetap aman dan hanya bisa diakses dengan URL yang masih valid.

## Proses Background Job dan Pemeriksaan Berkala

Proses transfer dijalankan menggunakan queue job agar tidak menghambat request utama.

### Job yang digunakan

- `ProcessTransfer`
    - menjalankan proses transfer secara async
    - melakukan retry beberapa kali jika gagal
    - mencatat log transfer
    - mengirim email saat berhasil

### Pemeriksaan berkala

Aplikasi juga memiliki command scheduler yang memeriksa transaksi secara berkala:

- transaksi yang sudah lewat batas waktu pembayaran akan diubah menjadi `FAILED`
- transaksi yang stuck di status `PROCESSING` lebih dari batas tertentu akan dipindah ke `ADMIN_REVIEW`

Scheduler dijalankan setiap menit.

## Notifikasi Email

Ketika transaksi berhasil diproses, sistem mengirim email ke pengguna melalui queue mail.

## Arsitektur (Layered Architecture)

Project ini menggunakan pendekatan layered architecture agar bisnis logic dipisahkan dari HTTP layer dan akses data.

### Layer utama

- Controller
  - menerima request dari client
  - memvalidasi input dasar
  - memanggil service sesuai kebutuhan

- Service
  - berisi logika bisnis utama
  - menangani proses transfer, profil, recipient, transaksi, voucher, dan auth

- Repository
  - bertanggung jawab atas akses data ke database
  - memisahkan query dan manipulasi data dari service

- Model
  - merepresentasikan entitas utama seperti User, Transaction, Recipient, Country, dan Voucher

- Job / Queue
  - menangani proses async seperti transfer dan pengiriman email

### Kelebihan pendekatan ini

- kode lebih rapi dan mudah dipelihara
- logika bisnis lebih mudah diuji
- perubahan pada satu layer tidak terlalu memengaruhi layer lain
- cocok untuk API yang berkembang secara bertahap

### Komponen tambahan yang ikut mendukung arsitektur

- Mail
  - digunakan untuk mengirim email notifikasi transaksi
  - contoh implementasinya ada pada kelas mail terkait transaksi selesai

- Trait
  - dipakai untuk menyertakan behavior reusable seperti response standar API
  - membantu menjaga konsistensi output dari controller

- Console / Command
  - digunakan untuk menjalankan tugas berkala seperti expired transaction dan pemeriksaan transaksi stuck
  - memudahkan maintenance lewat perintah artisan

## Teknologi yang Digunakan

- PHP 8.1
- Laravel 10
- MySQL
- JWT Auth
- Midtrans
- Queue / Job System
- Mail

## Prasyarat

Pastikan perangkat Anda sudah menginstal:

- PHP 8.1+
- Composer
- MySQL
- Laravel CLI (opsional)

## Instalasi

1. Clone repository ini
2. Masuk ke folder project
3. Install dependency

```bash
composer install
```

4. Salin file environment

```bash
cp .env.example .env
```

5. Atur konfigurasi database, JWT, Midtrans, email, dan storage di file `.env`

6. Jalankan migrasi database

```bash
php artisan migrate
```

7. Jalankan queue worker

```bash
php artisan queue:work
```

8. Jalankan aplikasi

```bash
php artisan serve
```

Aplikasi akan berjalan di:

```bash
http://localhost:8000
```

## Endpoint Utama

> Semua endpoint yang membutuhkan akses pengguna harus menggunakan token JWT pada header Authorization.
>
> Contoh header:
>
> ```http
> Authorization: Bearer <jwt_token>
> ```
>
> Untuk daftar endpoint lengkap beserta contoh request, Anda bisa melihat file [insomnia_remittance_api.yaml](insomnia_remittance_api.yaml).

## Testing

Jalankan test dengan perintah:

```bash
php artisan test
```

## Catatan

Project ini masih bisa dikembangkan lebih lanjut, misalnya dengan integrasi gateway transfer asli, monitoring transaksi yang lebih detail, dan penyimpanan file yang dipindah ke cloud storage seperti S3.
