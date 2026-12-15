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
