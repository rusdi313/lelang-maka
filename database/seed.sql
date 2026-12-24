-- Seed Data for lelang.maka.id
USE `lelang_maka`;

-- 0. Companies (6 Perusahaan Pemilik Aset & Rekening Tujuan)
INSERT INTO `companies` (`id`, `name`, `bank_name`, `account_number`, `account_holder`) VALUES
(1, 'PT Makna Angan Karya Andanu', 'BCA', '5410-1122-001', 'PT Makna Angan Karya Andanu'),
(2, 'PT Berangan Ragam Rasa', 'BCA', '5410-1122-002', 'PT Berangan Ragam Rasa'),
(3, 'PT Ryouri Karya Futago', 'Mandiri', '1240-0088-003', 'PT Ryouri Karya Futago'),
(4, 'PT Karya Tetangga Tuku', 'BCA', '5410-1122-004', 'PT Karya Tetangga Tuku'),
(5, 'PT Sajian Untaian Karya Alam', 'Mandiri', '1240-0088-005', 'PT Sajian Untaian Karya Alam'),
(6, 'PT Selaras Karya Angan Langkah', 'BCA', '5410-1122-006', 'PT Selaras Karya Angan Langkah')
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`);

-- 1. Users (Karyawan + 3 Role Admin)
-- Karyawan login hanya menggunakan NIP (pin_hash = NULL)
-- Admin login menggunakan NIP/Email + Password (hash bcrypt di kolom pin_hash, default: AdminMaka2026!)
INSERT INTO `users` (`nip`, `pin_hash`, `full_name`, `department`, `email`, `phone`, `role`) VALUES
('20240819', NULL, 'Budi Santoso', 'Engineering', 'budi.santoso@maka.id', '081234567801', 'user'),
('20240102', NULL, 'Andi Pratama', 'Finance', 'andi.pratama@maka.id', '081234567802', 'user'),
('20240103', NULL, 'Raka Pratama', 'Product Design', 'raka.pratama@maka.id', '081234567803', 'user'),
('20240104', NULL, 'Dimas Saputra', 'Engineering', 'dimas.saputra@maka.id', '081234567804', 'user'),
('20240105', NULL, 'Siti Rahma', 'Product', 'siti.rahma@maka.id', '081234567805', 'user'),
('20240106', NULL, 'Nadia Putri', 'Marketing', 'nadia.putri@maka.id', '081234567806', 'user'),
('20240107', NULL, 'Fajar Nugroho', 'Operations', 'fajar.nugroho@maka.id', '081234567807', 'user'),
('20240108', NULL, 'Larasati Dewi', 'People', 'larasati.dewi@maka.id', '081234567808', 'user'),
('ADMIN001', '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC', 'Super Admin', 'General Affairs', 'admin@maka.id', '081200000001', 'super_admin'),
('ASET001', '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC', 'Sahril', 'General Affairs', 'sahril@maka.id', '081200000011', 'admin_aset'),
('ASET002', '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC', 'Niar', 'General Affairs', 'niar@maka.id', '081200000012', 'admin_aset'),
('ASET003', '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC', 'Rini', 'General Affairs', 'rini@maka.id', '081200000013', 'admin_aset'),
('ASET004', '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC', 'Marcel', 'General Affairs', 'marcel@maka.id', '081200000014', 'admin_aset'),
('FIN001', '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC', 'Rinto', 'Finance', 'rinto@maka.id', '081200000021', 'admin_finance'),
('FIN002', '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC', 'Rayi', 'Finance', 'rayi@maka.id', '081200000022', 'admin_finance'),
('FIN003', '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC', 'Retha', 'Finance', 'retha@maka.id', '081200000023', 'admin_finance'),
('FIN004', '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC', 'Bayu', 'Finance', 'bayu@maka.id', '081200000024', 'admin_finance')
ON DUPLICATE KEY UPDATE
  `full_name` = VALUES(`full_name`),
  `department` = VALUES(`department`),
  `email` = VALUES(`email`),
  `phone` = VALUES(`phone`),
  `role` = VALUES(`role`);

-- 2. Site Settings (Visual CMS & Aturan Global)
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('hero_image', 'uploads/cms/hero_maka_studio.jpg'),
('login_image', 'uploads/cms/login_maka_lounge.jpg'),
('hero_eyebrow', 'PORTAL LELANG INTERNAL / MAKA ASSET AUCTION'),
('hero_title', 'Miliki Aset Terbaik Perusahaan dengan Penawaran Transparan.'),
('hero_announcement', 'Periode Lelang Internal MAKA — Penawaran terbuka bagi seluruh karyawan aktif.'),
('show_top_lelang', '1'),
('default_increment', '100000')
ON DUPLICATE KEY UPDATE
  `setting_value` = VALUES(`setting_value`);

-- 3. Assets (8 Aset Lelang dengan Company Pemilik)
INSERT INTO `assets` (`company_id`, `asset_code`, `title`, `category`, `description`, `images`, `open_bid`, `bid_increment`, `start_time`, `end_time`, `status`) VALUES
(
  1,
  'AST-2026-089',
  'MacBook Pro M1 14-inch 16GB/512GB — Space Gray',
  'Elektronik',
  'Unit eks perangkat kerja tim Engineering MAKA yang telah melalui proses penghapusan data (factory reset) dan verifikasi kelayakan oleh tim GA. Bodi aluminium Space Gray terjaga mulus 95% tanpa penyok.\n\nLayar Liquid Retina XDR 14,2 inci bersih tanpa dead pixel maupun bekas keyboard. Disertakan lengkap dengan adaptor daya MagSafe 3 67W dan kabel braided original beserta dus resmi kantor.\n\nSpesifikasi: Apple M1 Pro (8-core CPU, 14-core GPU) | 16GB Unified Memory / 512GB SSD | Battery Health 92% (Cycle Count: 148) | Grade A.',
  JSON_ARRAY(
    'uploads/assets/item_macbook_pro.jpg',
    'uploads/assets/macbook_gallery_keyboard.jpg',
    'uploads/assets/macbook_gallery_ports.jpg'
  ),
  1500000.00,
  100000.00,
  DATE_SUB(NOW(), INTERVAL 1 DAY),
  DATE_ADD(NOW(), INTERVAL 28 HOUR),
  'active'
),
(
  2,
  'AST-2026-092',
  'Kursi Ergonomis Aeron Mesh Pro',
  'Furnitur',
  'Sandaran jaring breathable utuh, hidrolik dan lumbar support berfungsi sempurna. Eks area studio desain lantai 3, sudah dibersihkan menyeluruh.\n\nSpesifikasi: Size B Medium | Adjustable Armrest 4D | Tilt Limiter & Forward Tilt | Kondisi Grade A (95%).',
  JSON_ARRAY('uploads/assets/item_herman_miller.jpg'),
  3000000.00,
  200000.00,
  DATE_SUB(NOW(), INTERVAL 2 DAY),
  DATE_ADD(NOW(), INTERVAL 42 MINUTE),
  'active'
),
(
  3,
  'AST-2026-094',
  'Dell UltraSharp 27" 4K USB-C Hub',
  'Perangkat Kerja',
  'Layar IPS bebas dead pixel, warna akurat sRGB 99%, termasuk kabel USB-C 90W dan stand original ergonomis.\n\nSpesifikasi: 27-inch 3840x2160 4K IPS | USB-C 90W Power Delivery + RJ45 Ethernet | DisplayPort & HDMI.',
  JSON_ARRAY('uploads/assets/item_dell_ultrasharp.jpg'),
  2200000.00,
  100000.00,
  DATE_SUB(NOW(), INTERVAL 1 DAY),
  DATE_ADD(NOW(), INTERVAL 5 HOUR),
  'active'
),
(
  4,
  'AST-2026-097',
  'Keychron Q1 Pro Mechanical Gasket',
  'Aksesoris',
  'Body aluminium CNC warna warm cream, switch linear halus, koneksi wireless tri-mode (Bluetooth, 2.4GHz, USB-C).\n\nSpesifikasi: Layout 75% | Hot-swappable PCB | Keycaps PBT Double-shot | Lengkap dengan coiled cable.',
  JSON_ARRAY('uploads/assets/item_keychron_q1.jpg'),
  750000.00,
  50000.00,
  DATE_SUB(NOW(), INTERVAL 1 DAY),
  DATE_ADD(NOW(), INTERVAL 110 MINUTE),
  'active'
),
(
  5,
  'AST-2026-101',
  'iPad Pro 12.9" M2 256GB + Pencil',
  'Elektronik',
  'Layar Liquid Retina XDR mulus tanpa goresan, lengkap Apple Pencil Gen 2 dan Smart Folio case original.\n\nSpesifikasi: Chip Apple M2 | 256GB Wi-Fi | Battery Health 96% | Termasuk dus dan adaptor USB-C 20W.',
  JSON_ARRAY('uploads/assets/item_ipad_pro.jpg'),
  6500000.00,
  250000.00,
  DATE_SUB(NOW(), INTERVAL 12 HOUR),
  DATE_ADD(NOW(), INTERVAL 8 HOUR),
  'active'
),
(
  6,
  'AST-2026-104',
  'Meja Kerja Electric Standing Oak 140cm',
  'Furnitur',
  'Top table kayu oak solid ketebalan 2.5cm, dual motor hening dengan 4 preset memori ketinggian digital.\n\nSpesifikasi: Dimensi 140x70cm | Tinggi 65–125cm | Beban maksimal 120kg | Kondisi 97%.',
  JSON_ARRAY('uploads/assets/item_standing_desk.jpg'),
  1800000.00,
  150000.00,
  DATE_SUB(NOW(), INTERVAL 10 HOUR),
  DATE_ADD(NOW(), INTERVAL 12 HOUR),
  'active'
),
(
  1,
  'AST-2026-108',
  'Sony WH-1000XM5 Wireless ANC',
  'Aksesoris',
  'Bantalan telinga bersih terawat, hardcase original tersedia, daya tahan baterai hingga 30 jam dengan ANC aktif.\n\nSpesifikasi: Bluetooth 5.2 Multipoint | Active Noise Cancelling | Kabel audio 3.5mm & USB-C included.',
  JSON_ARRAY('uploads/assets/item_sony_wh1000xm5.jpg'),
  1200000.00,
  50000.00,
  DATE_SUB(NOW(), INTERVAL 6 HOUR),
  DATE_ADD(NOW(), INTERVAL 4 HOUR),
  'active'
),
(
  4,
  'AST-2026-112',
  'Kamera Mirrorless Alpha A7C + 35mm',
  'Perangkat Kerja',
  'Shutter count rendah 4.200, unit eks dokumentasi studio internal, lensa FE 35mm f/1.8 bersih tanpa jamur.\n\nSpesifikasi: Full-frame 24.2MP | 5-Axis IBIS | Termasuk 2 baterai NP-FZ100 & strap original.',
  JSON_ARRAY('uploads/assets/item_sony_alpha.jpg'),
  11000000.00,
  500000.00,
  DATE_ADD(NOW(), INTERVAL 2 DAY),
  DATE_ADD(NOW(), INTERVAL 6 DAY),
  'active'
)
ON DUPLICATE KEY UPDATE
  `title` = VALUES(`title`),
  `company_id` = COALESCE(`company_id`, VALUES(`company_id`));

-- 4. Biddings (Riwayat Penawaran Awal)
INSERT INTO `biddings` (`asset_id`, `user_id`, `bid_amount`, `is_highest`, `bid_time`)
SELECT a.id, u.id, v.bid_amount, v.is_highest, v.bid_time
FROM (
  SELECT 'AST-2026-089' AS asset_code, '20240105' AS nip, 1800000.00 AS bid_amount, 0 AS is_highest, DATE_SUB(NOW(), INTERVAL 8 HOUR) AS bid_time
  UNION ALL SELECT 'AST-2026-089', '20240104', 2100000.00, 0, DATE_SUB(NOW(), INTERVAL 5 HOUR)
  UNION ALL SELECT 'AST-2026-089', '20240103', 2300000.00, 0, DATE_SUB(NOW(), INTERVAL 3 HOUR)
  UNION ALL SELECT 'AST-2026-089', '20240102', 2400000.00, 1, DATE_SUB(NOW(), INTERVAL 1 HOUR)

  UNION ALL SELECT 'AST-2026-092', '20240104', 3600000.00, 0, DATE_SUB(NOW(), INTERVAL 7 HOUR)
  UNION ALL SELECT 'AST-2026-092', '20240106', 4200000.00, 0, DATE_SUB(NOW(), INTERVAL 4 HOUR)
  UNION ALL SELECT 'AST-2026-092', '20240105', 4600000.00, 1, DATE_SUB(NOW(), INTERVAL 35 MINUTE)

  UNION ALL SELECT 'AST-2026-094', '20240102', 2600000.00, 0, DATE_SUB(NOW(), INTERVAL 6 HOUR)
  UNION ALL SELECT 'AST-2026-094', '20240104', 3100000.00, 1, DATE_SUB(NOW(), INTERVAL 50 MINUTE)

  UNION ALL SELECT 'AST-2026-097', '20240108', 950000.00, 0, DATE_SUB(NOW(), INTERVAL 5 HOUR)
  UNION ALL SELECT 'AST-2026-097', '20240103', 1250000.00, 1, DATE_SUB(NOW(), INTERVAL 40 MINUTE)

  UNION ALL SELECT 'AST-2026-101', '20240107', 7250000.00, 0, DATE_SUB(NOW(), INTERVAL 4 HOUR)
  UNION ALL SELECT 'AST-2026-101', '20240106', 7750000.00, 1, DATE_SUB(NOW(), INTERVAL 2 HOUR)

  UNION ALL SELECT 'AST-2026-104', '20240108', 2250000.00, 0, DATE_SUB(NOW(), INTERVAL 3 HOUR)
  UNION ALL SELECT 'AST-2026-104', '20240107', 2550000.00, 1, DATE_SUB(NOW(), INTERVAL 90 MINUTE)

  UNION ALL SELECT 'AST-2026-108', '20240103', 1650000.00, 0, DATE_SUB(NOW(), INTERVAL 3 HOUR)
  UNION ALL SELECT 'AST-2026-108', '20240108', 1850000.00, 1, DATE_SUB(NOW(), INTERVAL 70 MINUTE)
) v
JOIN `assets` a ON a.asset_code = v.asset_code
JOIN `users` u ON u.nip = v.nip
WHERE NOT EXISTS (SELECT 1 FROM `biddings` LIMIT 1);
