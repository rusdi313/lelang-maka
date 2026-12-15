# PRODUCT REQUIREMENTS DOCUMENT (PRD) — UI/UX & MOCKUP DESIGN
**Platform:** MAKA Internal Auction Portal (`lelang.maka.id`)  
**Versi Dokumen:** 1.0  
**Referensi Visual:** Identitas Logo MAKA, Editorial Hero Layout, & Tokopedia Marketplace Structure  

---

## 1. Filosofi Desain & Arah Visual
Desain antarmuka `lelang.maka.id` menggabungkan **kehangatan arsitektural dan kesan premium** dari identitas visual MAKA dengan **kecepatan navigasi dan kepadatan informasi yang terstruktur** ala Tokopedia.

* **Bagian Atas (Header & Hero):** Menggunakan pendekatan *editorial luxury* dengan ruang visual yang lega, tipografi tegas, dan latar fotografi beresolusi tinggi yang dapat diganti oleh Admin melalui CMS.
* **Bagian Katalog & Bidding:** Menggunakan pendekatan *functional e-commerce* agar karyawan dapat menyaring kategori barang (elektronik, furnitur, dll.), melihat harga awal, kelipatan *bid*, batas waktu, dan nama *top bidder* dalam sekali pandang.

---

## 2. Design System & Panduan Gaya

### 2.1. Palet Warna (Diekstrak dari Logo MAKA)
| Peran Warna | Nama Token | Kode Hex | Penggunaan Utama |
| :--- | :--- | :--- | :--- |
| **Primary Brand** | `MAKA Terracotta` | `#9E5B2B` | Logo utama, tombol aksi utama (*Primary CTA*), border aktif, dan indikator *Top Bidder* |
| **Primary Hover** | `Dark Copper` | `#7D451E` | Status *hover* tombol utama dan aksen fokus |
| **Background Canvas** | `MAKA Warm Cream` | `#EDE8D8` | Latar belakang utama halaman agar menyatu mulus dengan logo MAKA |
| **Surface / Card** | `Warm Off-White` | `#FAF8F2` / `#FFFFFF` | Latar belakang *card* produk, panel filter, dan kotak *bidding* |
| **Text Primary** | `Charcoal Espresso` | `#1F1D1A` | Judul barang, nominal harga utama, dan teks navigasi |
| **Text Secondary** | `Warm Stone Gray` | `#6E685F` | Deskripsi singkat, label *Open Bid*, dan metadata waktu |
| **Status Active** | `Emerald Leaf` | `#2E7D32` | Badge status "Lelang Aktif" |
| **Status Urgent** | `Crimson Clay` | `#C62828` | Badge hitung mundur ketika sisa waktu lelang kurang dari 1 jam |

### 2.2. Tipografi
* **Display / Hero Heading:** *Playfair Display* atau *Plus Jakarta Sans Bold* (memberikan nuansa elegan pada bagian pembuka *homepage*).
* **UI & Body Text:** *Plus Jakarta Sans* (Regular 400, Medium 500, SemiBold 600, Bold 700) untuk keterbacaan optimal pada katalog dan tabel riwayat penawaran.
* **Angka & Timer:** Wajib menggunakan properti CSS `font-variant-numeric: tabular-nums;` agar lebar angka seragam dan tidak bergetar saat detik hitung mundur berjalan.

---

## 3. Struktur & Wireframe Halaman Utama

### 3.1. Halaman Login (`lelang.maka.id/login`)
* **Tata Letak:** *Split-screen* 2 kolom di layar desktop (50% kiri visual atmosfer aset MAKA; 50% kanan area form di atas latar `#EDE8D8`).
* **Elemen Antarmuka:**
  * Logo **MAKA** di bagian tengah atas area form.
  * Judul: *"Portal Lelang Internal Karyawan"*.
  * Input 1: **Nomor Induk Pegawai (NIP)**.
  * Input 2: **PIN Verifikasi** (6 digit).
  * Tombol Utama (`#9E5B2B`): **"Masuk dengan NIP"**.
  * Teks bantuan di bawah tombol: *"Profil karyawan Anda akan dimuat secara otomatis setelah login."*

### 3.2. Homepage (`lelang.maka.id/`)
1. **Top Navigation Bar (Sticky):**
   * **Kiri:** Tautan navigasi (`TOP LELANG`, `KATALOG ASET`, `PANDUAN`).
   * **Tengah:** Logo ikonik **MAKA** (lingkaran geometris + teks MAKA).
   * **Kanan:** Ikon pencarian cepat, kartu profil ringkas karyawan yang login (contoh: *"Raka Pratama — Product Design"*), dan tombol *Logout*.
2. **Hero Section (Gaya Editorial Full-Bleed):**
   * Latar foto penuh lebar layar (`height: 72vh`) dengan *gradient overlay* gelap lembut di sisi bawah agar teks putih terbaca tajam (gambar & teks dikelola sepenuhnya dari Admin CMS).
   * **Pojok Kiri Bawah Hero:**
     * *Eyebrow Tag:* `MAKA INTERNAL AUCTION / PERIODE DESEMBER 2026`
     * *Headline Utama:* `"Penawaran Transparan untuk Aset Terbaik Perusahaan."`
     * *Tombol CTA:* `"Lihat Katalog Lelang ↓"` (menggulir halus ke bagian katalog).
3. **Section "Top Lelang" (Highlight Lelang Terpopuler):**
   * Menampilkan 4 *card* barang yang sedang aktif dengan jumlah peserta *bidding* terbanyak dalam tata letak 1 baris sejajar (4 kolom).
4. **Section Katalog Lelang (Struktur Fungsional Tokopedia):**
   * **Bar Pencarian & Pengurutan:** Input pencarian lebar di kiri + Dropdown *Urutkan* (Segera Berakhir, Harga Terendah, Harga Tertinggi, Terpopuler) di kanan.
   * **Layout 2 Kolom (Desktop):**
     * **Sidebar Filter (22% lebar):** Filter Kategori (Semua, Elektronik, Furnitur, Perangkat Kerja, Lainnya), Filter Status Lelang, dan Filter Rentang Harga (Min – Max).
     * **Grid Katalog Produk (78% lebar):** Grid 4 kolom pada desktop, 2 kolom pada tablet, dan 2 kolom padat pada *mobile*.

---

## 4. Spesifikasi Detail Komponen UI

### 4.1. Komponen "Card Barang Lelang" (Homepage & Katalog)
Setiap *card* memiliki sudut membulat (`rounded-xl`), latar `#FFFFFF`, border tipis `#E2DDD0`, serta efek *hover* elevasi lembut. Seluruh *card* dapat diklik untuk langsung masuk ke **Dashboard Lelang**.

```text
+-------------------------------------------------------+
| [FOTO BARANG — RASIO 1:1]                             |
| [Badge: Elektronik]             [⏳ Sisa: 02j 14m]    |
+-------------------------------------------------------+
| MacBook Pro 14" M1 Pro (16GB / 512GB) — Space Gray    |
| Kondisi mulus 95%, lengkap dengan charger original... |
|-------------------------------------------------------|
| Open Bid: Rp 8.000.000                                |
| Penawaran Tertinggi:                                  |
| Rp 9.200.000   [Kelipatan +Rp 100rb]                  |
|-------------------------------------------------------|
| 🏆 Top Bidder: Dimas Saputra (Engineering)            |
| 📅 Tutup: 15 Des 2026, 15:00 WIB                      |
|-------------------------------------------------------|
| [          Masuk Dashboard Lelang  →          ]       |
+-------------------------------------------------------+
```

### 4.2. Halaman Dashboard Lelang (`lelang.maka.id/lelang/{id}`)
Ketika user mengklik salah satu barang dari *homepage*, halaman langsung menampilkan **Dashboard Lelang** dengan tata letak 2 kolom utama:

* **Kolom Kiri (45% — Visual & Informasi Detail Aset):**
  * **Galeri Foto Interaktif:** 1 foto utama berukuran besar dengan pilihan *thumbnail* di bagian bawah (maksimal 5 foto).
  * **Kartu Deskripsi & Spesifikasi:** Menampilkan nama lengkap barang, kode inventaris, kategori, serta deskripsi kondisi barang secara menyeluruh.
* **Kolom Kanan (55% — Live Bidding Cockpit):**
  * **Header Aset:** Judul barang, badge kategori, dan indikator status real-time (`● LELANG SEDANG BERLANGSUNG`).
  * **Panel Status & Waktu Lelang:**
    * **Countdown Timer Besar:** `01 Hari : 04 Jam : 22 Menit : 10 Detik`.
    * **Jadwal Eksplisit:** *"Dibuka: 11 Des 2026, 09:00 WIB | Ditutup: 15 Des 2026, 15:00 WIB"*.
  * **Panel Harga & Top Bidder (Highlight Border `#9E5B2B`):**
    * **Open Bid:** `Rp 8.000.000`
    * **Harga Tertinggi Saat Ini:** `Rp 9.200.000` (Ukuran font 32px Bold).
    * **Kartu Pemimpin Lelang:** Menampilkan ikon piala, inisial avatar, dan teks **"Top Bidder Saat Ini: Dimas Saputra — Divisi Engineering"**.
  * **Panel Kontrol Penawaran (Action Box):**
    * Keterangan aturan: *"Kelipatan penawaran untuk barang ini adalah **Rp 100.000**."*
    * **Tombol Quick Bid:** Tombol utama berwarna `#9E5B2B` bertuliskan **`Bid Cepat Rp 9.300.000`**.
    * **Input Penawaran Kelipatan Custom:** Tombol `-` dan `+` (otomatis menambah/mengurangi kelipatan Rp 100.000) disertai tombol **`Ajukan Penawaran`**.
    * **Modal Konfirmasi:** Pop-up pengaman sebelum *bid* dikirim ke server untuk mencegah salah klik.
  * **Tabel Riwayat Penawaran (Live Bid History):**
    * Daftar penawaran terbaru di bagian bawah panel kanan yang memuat Nama Penawar, Divisi, Nominal Tawaran, dan Waktu Penawaran.

### 4.3. Halaman Admin Panel & No-Code CMS (`lelang.maka.id/admin`)
Dirancang dengan antarmuka bersih agar staf non-teknis dapat mengelola konten website secara mandiri:
1. **Menu Kustomisasi Tampilan (Visual CMS):**
   * Form unggah gambar *Hero Banner* beserta pratinjau langsung (*live preview*).
   * Input teks untuk mengubah *Headline*, *Sub-headline*, dan pengumuman di halaman depan.
   * Input pengaturan **Kelipatan Bid Default** (misal: `100000`).
2. **Menu Manajemen Barang Lelang:**
   * Formulir terstruktur untuk menambah/mengedit barang, mengunggah foto, menentukan *Open Bid*, kelipatan *bid* spesifik barang, serta pemilih tanggal & jam (*DateTime Picker*) untuk waktu buka dan tutup lelang.
3. **Menu Monitoring & Export Laporan:**
   * Tabel pantauan seluruh lelang aktif beserta tombol **Export ke Excel/CSV** untuk dokumentasi pemenang.

---

## 5. Spesifikasi Responsivitas (Desktop, Tablet, & Mobile)
* **Desktop (`≥ 1024px`):** Katalog tampil dalam 4 kolom dengan sidebar filter permanen di sisi kiri; Dashboard Lelang tampil berdampingan 2 kolom.
* **Tablet (`768px – 1023px`):** Katalog tampil dalam 2–3 kolom; filter dipindahkan ke laci geser (*filter drawer*).
* **Mobile (`≤ 767px`):**
  * Filter kategori dan pengurutan ditampilkan sebagai tombol gulir horizontal (*horizontal scrollable chips*) di bawah kolom pencarian.
  * Katalog produk menggunakan grid 2 kolom agar tetap ringkas saat digulir.
  * Pada halaman **Dashboard Lelang**, kotak tombol **Bid Cepat** dibuat menempel di bagian bawah layar (*sticky bottom bar*) sehingga user dapat melakukan penawaran dengan satu ibu jari sambil memantau pergerakan harga.