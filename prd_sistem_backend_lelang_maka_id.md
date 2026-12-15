# PRODUCT REQUIREMENTS DOCUMENT (PRD) — SISTEM & BACKEND
**Platform:** MAKA Internal Auction Portal (`lelang.maka.id`)  
**Versi Dokumen:** 1.0  
**Status:** Ready for Development  

---

## 1. Ringkasan Eksekutif & Tujuan Produk
`lelang.maka.id` adalah platform lelang aset internal perusahaan (elektronik, furnitur, perangkat kerja, dan inventaris lainnya) yang dirancang untuk seluruh karyawan MAKA. Sistem ini mengutamakan transparansi penawaran secara *real-time*, kemudahan akses berbasis data karyawan yang sudah ada, serta pengelolaan penuh oleh Admin melalui *Content Management System* (CMS) tanpa perlu menyentuh kode pemrograman.

### Catatan Arsitektur & Mitigasi Risiko Awal
1. **Keamanan Login Berbasis NIP:** Login hanya menggunakan Nomor Induk Pegawai (NIP) tanpa verifikasi berisiko memicu penawaran fiktif oleh pihak yang mengetahui NIP rekan kerjanya. Sistem menerapkan kombinasi **NIP + PIN Verifikasi (6 digit default tanggal lahir/NIK)** yang tetap terhubung otomatis ke database karyawan tanpa proses registrasi manual.
2. **Struktur Database Relasional:** Di dalam phpMyAdmin, sistem menggunakan **1 database utama** dengan **4 tabel relasional** (`users`, `assets`, `biddings`, dan `site_settings`) agar seluruh pengaturan tampilan antarmuka dan kelipatan *bid* dapat diubah dari panel Admin.
3. **Real-Time Bidding di cPanel:** Menggunakan mekanisme **AJAX Short-Polling (interval 2–3 detik)** yang dipadukan dengan transaksi database **InnoDB Row Locking** untuk mencegah bentrok data (*race condition*) saat dua karyawan melakukan *bid* di detik yang bersamaan.

---

## 2. Arsitektur Teknologi & Infrastruktur
* **Hosting Environment:** cPanel Shared / Cloud Hosting (Apache / LiteSpeed Web Server).
* **Backend Stack:** PHP 8.2+ (Rekomendasi: Laravel 11 atau Native PHP MVC terstruktur).
* **Frontend Stack:** HTML5, Tailwind CSS, Alpine.js / Vanilla JavaScript.
* **Database:** MySQL 8.0 / MariaDB (Storage Engine wajib **InnoDB**), dikelola melalui phpMyAdmin.

---

## 3. Manajemen Role & Hak Akses (RBAC)

| Modul / Fitur | User (Karyawan) | Admin (Pengelola Aset) |
| :--- | :--- | :--- |
| **Autentikasi** | Login menggunakan NIP + PIN Verifikasi | Login menggunakan Username/Email + Password (Bcrypt) |
| **Profil Pengguna** | Otomatis dimuat dari DB Karyawan (*Read-only*) | Import CSV karyawan, CRUD data user, & reset PIN |
| **Homepage & Katalog** | Melihat Hero, Top Lelang, Filter, & Cari Barang | Mengubah gambar Hero, teks banner, & tampilan via CMS |
| **Dashboard Lelang** | Memantau harga tertinggi, *top bidder*, & pasang *bid* | Memantau *live bid*, membatalkan *bid* tidak sah, & menutup lelang |
| **Manajemen Aset** | Tidak memiliki akses | Tambah, edit, hapus barang lelang & upload multi-foto |
| **Pengaturan Global** | Tidak memiliki akses | Mengatur nominal kelipatan *bid* (default Rp 100.000) & jadwal |

---

## 4. Spesifikasi Fitur Fungsional

### 4.1. Modul Autentikasi & Sinkronisasi Profil Karyawan
* **Form Login Karyawan:** User memasukkan **NIP** dan **PIN Verifikasi**.
* **Auto-Profile Binding:** Setelah NIP tervalidasi pada tabel `users`, sistem otomatis memuat **Nama Lengkap, Divisi/Departemen, Jabatan, Email, dan Nomor WhatsApp** ke dalam sesi aktif. Karyawan tidak perlu mengisi formulir pendaftaran ulang.
* **Keamanan Admin:** Halaman login terpisah (`/admin/login`) dilengkapi proteksi *CSRF Token* dan *rate-limiting* (maksimal 5 kali percobaan gagal dalam 15 menit).

### 4.2. Modul Homepage & Katalog Produk (Model Tokopedia)
* **Section Top Lelang:** Menampilkan 4–8 barang dengan status `active` yang memiliki jumlah penawar unik (*unique bidders*) dan frekuensi penawaran tertinggi.
* **Pencarian & Filter Dinamis:**
  * *Search Bar:* Pencarian berdasarkan nama barang atau kode aset.
  * *Filter Kategori:* Elektronik, Furnitur, Kendaraan, Aksesoris, dll.
  * *Filter Status:* Sedang Berlangsung, Akan Datang (*Upcoming*), Selesai (*Closed*).
  * *Filter Rentang Harga:* Input batas harga minimum dan maksimum.
  * *Urutkan (Sorting):* Segera Berakhir, Harga Terendah, Harga Tertinggi, Paling Banyak Peminat.

### 4.3. Modul Dashboard Lelang (Halaman Detail & Live Bidding)
Ketika user mengklik salah satu *card* barang di *homepage*, sistem langsung membuka halaman **Dashboard Lelang** (`/lelang/{id-atau-slug}`) yang berisi:
1. **Informasi & Galeri Aset:** Foto barang resolusi tinggi, kondisi fisik, kode aset, dan deskripsi lengkap.
2. **Panel Status Lelang Live:**
   * **Open Bid:** Harga awal pembukaan lelang.
   * **Current Highest Bid:** Harga penawaran tertinggi saat ini (diperbarui otomatis via AJAX tanpa *reload* halaman).
   * **Top Bidder Display:** Menampilkan **Nama Lengkap & Divisi** pemegang tawaran tertinggi saat ini secara transparan.
   * **Jadwal & Countdown Timer:** Tanggal dan jam pembukaan (`start_time`), tanggal dan jam penutupan (`end_time`), serta hitung mundur waktu nyata berbasis waktu server (*server-side timestamp*).
3. **Panel Kontrol Penawaran (Bidding):**
   * Menampilkan nominal kelipatan *bid* yang berlaku (contoh: `+ Rp 100.000`).
   * Tombol **Quick Bid** untuk langsung menawar sebesar `Harga Tertinggi + Kelipatan`.
   * Input **Custom Bid** dengan tombol penambah/pengurang kelipatan bagi user yang ingin menawar lebih tinggi secara langsung.
   * **Riwayat Penawaran (Live Bid History):** Daftar kronologis seluruh penawaran yang masuk pada barang tersebut.

### 4.4. Modul Admin Panel & No-Code CMS
Admin dapat mengelola seluruh operasional lelang dan tampilan website tanpa membuka kode:
* **No-Code Visual CMS:**
  * Mengganti gambar latar *Hero Section* di *homepage*.
  * Mengubah teks *headline*, *sub-headline*, dan informasi jadwal periode lelang.
  * Mengatur nominal **Kelipatan Bid Default** (misal: Rp 100.000) yang berlaku secara global.
* **Manajemen Aset Lelang:**
  * Menambah, mengubah, atau menghapus barang lelang beserta hingga 5 foto per barang.
  * Menentukan harga **Open Bid**, **Kelipatan Bid Khusus** (jika berbeda dari default), serta **Tanggal & Jam Buka/Tutup**.
* **Kontrol & Laporan Pemenang:**
  * Fitur pembatalan (*void*) penawaran jika terjadi kesalahan input fatal oleh user (sistem otomatis mengembalikan status *top bidder* ke penawar tertinggi sebelumnya).
  * Ekspor laporan hasil lelang dan daftar pemenang ke format **CSV / Excel (.xlsx)**.

---

## 5. Skema Database Relasional (MySQL / phpMyAdmin)

### Tabel 1: `users` (Database User / Karyawan)
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | ID internal sistem |
| `nip` | `VARCHAR(30)` | `UNIQUE, NOT NULL` | Nomor Induk Pegawai (Kunci login) |
| `pin_hash` | `VARCHAR(255)` | `NOT NULL` | Hash PIN verifikasi user |
| `full_name` | `VARCHAR(100)` | `NOT NULL` | Nama lengkap karyawan |
| `department` | `VARCHAR(100)` | `NOT NULL` | Divisi / Departemen |
| `email` | `VARCHAR(100)` | `NULL` | Email internal karyawan |
| `phone` | `VARCHAR(20)` | `NULL` | Nomor WhatsApp konfirmasi |
| `role` | `ENUM('user','admin')` | `DEFAULT 'user'` | Hak akses pengguna |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Waktu pembuatan record |

### Tabel 2: `assets` (Database Aset yang Dilelang)
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | ID barang lelang |
| `asset_code` | `VARCHAR(50)` | `UNIQUE, NOT NULL` | Kode inventaris perusahaan |
| `title` | `VARCHAR(150)` | `NOT NULL` | Nama barang yang dilelang |
| `category` | `VARCHAR(50)` | `NOT NULL` | Kategori (Elektronik, Furnitur, dll.) |
| `description` | `TEXT` | `NOT NULL` | Deskripsi & kondisi detail barang |
| `images` | `JSON` | `NOT NULL` | Daftar path file foto barang |
| `open_bid` | `DECIMAL(15,2)` | `NOT NULL` | Harga pembukaan lelang |
| `bid_increment` | `DECIMAL(15,2)` | `DEFAULT 100000.00` | Kelipatan bid per barang |
| `start_time` | `DATETIME` | `NOT NULL` | Tanggal & jam lelang dibuka |
| `end_time` | `DATETIME` | `NOT NULL` | Tanggal & jam lelang ditutup |
| `status` | `ENUM('draft','active','closed')` | `DEFAULT 'draft'` | Status publikasi aset |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Waktu input aset |

### Tabel 3: `biddings` (Database Aset yang Sedang di-Bidding & Riwayat)
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | ID transaksi penawaran |
| `asset_id` | `INT` | `FOREIGN KEY -> assets.id` | ID aset yang ditawar |
| `user_id` | `INT` | `FOREIGN KEY -> users.id` | ID karyawan penawar |
| `bid_amount` | `DECIMAL(15,2)` | `NOT NULL` | Nominal harga penawaran |
| `is_highest` | `TINYINT(1)` | `DEFAULT 0` | `1` = Top Bidder aktif, `0` = Terkalahkan |
| `bid_time` | `TIMESTAMP(3)` | `DEFAULT CURRENT_TIMESTAMP(3)` | Waktu penawaran presisi milidetik |

### Tabel 4: `site_settings` (Database CMS Tampilan & Konfigurasi)
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `setting_key` | `VARCHAR(100)` | `PRIMARY KEY` | Kunci konfigurasi (misal: `hero_image`, `hero_title`, `default_increment`) |
| `setting_value` | `TEXT` | `NOT NULL` | Nilai konfigurasi atau path gambar |
| `updated_at` | `TIMESTAMP` | `ON UPDATE CURRENT_TIMESTAMP` | Waktu pembaruan terakhir |

---

## 6. Aturan Bisnis & Validasi Sistem
1. **Validasi Kelipatan Bid:** Penawaran baru dinyatakan sah hanya jika memenuhi syarat:
   * Jika belum ada penawar: `input_bid >= open_bid` dan `(input_bid - open_bid) % bid_increment == 0`.
   * Jika sudah ada penawar: `input_bid >= (current_highest_bid + bid_increment)` dan `(input_bid - open_bid) % bid_increment == 0`.
2. **Penguncian Transaksi (Concurrency Control):** Setiap proses pengiriman *bid* wajib dibungkus dalam transaksi SQL (`START TRANSACTION` -> `SELECT ... FOR UPDATE` -> `UPDATE is_highest = 0` -> `INSERT new bid is_highest = 1` -> `COMMIT`).
3. **Penutupan Otomatis:** Jika waktu server telah melewati `end_time`, endpoint API *bidding* otomatis menolak seluruh permintaan baru dan mengunci pemenang terakhir (`is_highest = 1`).