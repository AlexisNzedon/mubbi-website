<?php
ob_start();

error_reporting(0);
ini_set('display_errors', '0');

header('Content-Type: application/json');

require_once __DIR__ . '/../assets/php/config.php';
require_once __DIR__ . '/../assets/php/Templates.php';
require_once __DIR__ . '/../assets/php/Setting.php';
require_once __DIR__ . '/../assets/php/Connection.php';

ob_end_clean();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conn = new Connection();
$db = $conn->connect();
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'save_ad_settings') {
    $keys = [
        'ads_enabled', 'placement', 'banner_android_id', 'banner_ios_id',
        'interstitial_enabled', 'interstitial_android_id', 'interstitial_ios_id',
        'screen_home', 'screen_products', 'screen_orders', 'screen_business'
    ];

    $success = true;
    foreach ($keys as $key) {
        if (!isset($_POST[$key])) continue;
        $val = trim($_POST[$key]);
        $stmt = $db->prepare("INSERT INTO tbl_ad_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        if ($stmt) {
            $stmt->bind_param('sss', $key, $val, $val);
            if (!$stmt->execute()) $success = false;
            $stmt->close();
        } else {
            $success = false;
        }
    }

    echo json_encode(['success' => $success, 'message' => $success ? 'Settings saved' : 'Failed to save some settings']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
