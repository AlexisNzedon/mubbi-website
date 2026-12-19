<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$configFile = __DIR__ . '/../asset/php/config.php';
if (file_exists($configFile)) {
    require_once $configFile;
}
require_once __DIR__ . '/../asset/php/ad_config_helper.php';

$defaults = [
    'app_key' => 'market',
    'enabled' => true,
    'test_mode' => true,
    'placement' => 'end_of_screen',
    'banner' => [
        'enabled' => true,
        'android_id' => MUBBI_TEST_BANNER_ANDROID,
        'ios_id' => MUBBI_TEST_BANNER_IOS,
    ],
    'interstitial' => [
        'enabled' => false,
        'android_id' => MUBBI_TEST_INTERSTITIAL_ANDROID,
        'ios_id' => MUBBI_TEST_INTERSTITIAL_IOS,
    ],
    'screens' => [
        'me' => true,
        'settings' => true,
        'home' => true,
        'search' => false,
        'wishlist' => false,
        'cart' => false,
        'products' => false,
        'product' => false,
        'businesses' => false,
        'business' => false,
        'checkout' => false,
        'global' => false,
    ],
    'placements' => [],
];

try {
    $db = @new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
    if (!$db->connect_error) {
        $db->set_charset('utf8mb4');
        $config = mubbi_ad_build_client_config($db, 'market');
        echo json_encode($config);
        $db->close();
        exit;
    }
} catch (Throwable $e) {
    // Fall through to defaults
}

echo json_encode($defaults);
