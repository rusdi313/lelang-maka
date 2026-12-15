<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class SettingModel
{
    public static function all(): array
    {
        $pdo = Database::getConnection();
        $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return array_merge([
            'hero_image' => '',
            'login_image' => '',
            'hero_eyebrow' => 'PORTAL LELANG INTERNAL / MAKA ASSET AUCTION',
            'hero_title' => 'Miliki Aset Terbaik Perusahaan dengan Penawaran Transparan.',
            'hero_announcement' => 'Periode Lelang Internal MAKA — Penawaran terbuka bagi seluruh karyawan aktif.',
            'show_top_lelang' => '1',
            'default_increment' => '100000',
        ], $settings);
    }

    public static function setMany(array $pairs): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value)
             VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($pairs as $key => $value) {
            $stmt->execute([
                ':k' => (string) $key,
                ':v' => (string) $value,
            ]);
        }
    }
}
