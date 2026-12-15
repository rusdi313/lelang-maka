# lelang-maka

Portal Lelang Aset Internal MAKA (`lelang.maka.id`) berbasis PHP 8.2+ Native MVC dan MySQL/MariaDB.

## Menjalankan Secara Lokal

1. Salin `.env.example` menjadi `.env` dan sesuaikan konfigurasi database jika diperlukan (atau set environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
2. Pastikan MySQL berjalan, lalu jalankan inisialisasi schema & seed:
   ```bash
   php database/setup.php
   ```
3. Jalankan server development PHP:
   ```bash
   php -S 127.0.0.1:8088 index.php
   ```
4. Buka `http://127.0.0.1:8088` di browser.

## Deploy ke cPanel (Shared Hosting)

1. Buat database MySQL dan user di menu **MySQL® Databases** cPanel, lalu beri **All Privileges**.
2. Buka **phpMyAdmin**, pilih database tersebut, lalu **Import** file `database/cpanel_import.sql`.
3. Clone repo via **Git™ Version Control** cPanel atau upload file project ke folder domain/subdomain (`public_html` atau folder subdomain).
4. Buat file `.env` di root project (berdasarkan `.env.example`) dan isi `DB_HOST=localhost`, `DB_NAME`, `DB_USER`, `DB_PASS`.
5. Pastikan versi PHP minimal **PHP 8.2** (menu **MultiPHP Manager**) serta folder `uploads/` dan `storage/` memiliki permission `755`.

