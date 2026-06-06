<?php
/**
 * Kontak resmi klub — satu sumber untuk footer, slip gaji, cetak raport, dll.
 */
if (!function_exists('getClubContact')) {
    function getClubContact(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $defaults = [
            'club_name' => 'SSJ SILAT CLUB',
            'club_subtitle' => 'Silat Sport Jakarta',
            'address' => 'Gg. H. Toha, Tugu, Kec. Cimanggis, Kota Depok, Jawa Barat 16451',
            'email' => 'ssjakarta.club@gmail.com',
            'website' => 'silatsportjakarta.site.je',
            'phones' => ['+62 838-7979-5778', '+62 896-7365-1810'],
        ];

        try {
            if (!function_exists('getDB')) {
                require_once __DIR__ . '/../config/database.php';
            }
            $db = getDB();
            $settings = $db->query("SELECT setting_key, setting_value FROM ssj_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
            $cached = [
                'club_name' => $settings['club_name'] ?? $defaults['club_name'],
                'club_subtitle' => $settings['club_subtitle'] ?? $defaults['club_subtitle'],
                'address' => $settings['contact_address'] ?? $defaults['address'],
                'email' => $settings['contact_email'] ?? $defaults['email'],
                'website' => $settings['contact_website'] ?? $defaults['website'],
                'phones' => !empty($settings['contact_phones'])
                    ? array_filter(array_map('trim', explode("\n", $settings['contact_phones'])))
                    : $defaults['phones'],
            ];
        } catch (Throwable $e) {
            $cached = $defaults;
        }

        return $cached;
    }
}

/**
 * Bulan periode gaji default: gaji bulan lalu (cetak Juni = periode Mei).
 */
if (!function_exists('getDefaultPayrollPeriod')) {
    function getDefaultPayrollPeriod(): array
    {
        $ts = strtotime('first day of last month');
        return [
            'month' => (int)date('n', $ts),
            'year' => (int)date('Y', $ts),
        ];
    }
}
