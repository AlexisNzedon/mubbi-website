<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$configFile = __DIR__ . '/../asset/php/config.php';
if (file_exists($configFile)) {
    require_once $configFile;
}

$defaults = [
    'enabled' => true,
    'placement' => 'end_of_screen',
    'banner' => ['enabled' => true, 'android_id' => 'ca-app-pub-3940256099942544/6300978111', 'ios_id' => 'ca-app-pub-3940256099942544/2934735716'],
    'interstitial' => ['enabled' => false, 'android_id' => 'ca-app-pub-3940256099942544/1033173712', 'ios_id' => 'ca-app-pub-3940256099942544/4411468910'],
    'screens' => ['home' => true, 'products' => true, 'orders' => true, 'business' => true],
];

try {
    $db = @new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
    if (!$db->connect_error) {
        $db->set_charset('utf8mb4');
        $res = $db->query("SELECT setting_key, setting_value FROM tbl_ad_settings");
        if ($res) {
            $rows = [];
            while ($row = $res->fetch_assoc()) {
                $rows[$row['setting_key']] = $row['setting_value'];
            }
            $config = [
                'enabled' => ($rows['ads_enabled'] ?? '1') === '1',
                'placement' => $rows['placement'] ?? $defaults['placement'],
                'banner' => [
                    'enabled' => ($rows['ads_enabled'] ?? '1') === '1',
                    'android_id' => $rows['banner_android_id'] ?? $defaults['banner']['android_id'],
                    'ios_id' => $rows['banner_ios_id'] ?? $defaults['banner']['ios_id'],
                ],
                'interstitial' => [
                    'enabled' => ($rows['interstitial_enabled'] ?? '0') === '1',
                    'android_id' => $rows['interstitial_android_id'] ?? $defaults['interstitial']['android_id'],
                    'ios_id' => $rows['interstitial_ios_id'] ?? $defaults['interstitial']['ios_id'],
                ],
                'screens' => [
                    'home' => ($rows['screen_home'] ?? '1') === '1',
                    'products' => ($rows['screen_products'] ?? '1') === '1',
                    'orders' => ($rows['screen_orders'] ?? '1') === '1',
                    'business' => ($rows['screen_business'] ?? '1') === '1',
                ],
            ];
            echo json_encode($config);
            $db->close();
            exit;
        }
        $db->close();
    }
} catch (Exception $e) {
    // Fall through to defaults
}

echo json_encode($defaults);
