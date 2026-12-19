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

if ($action === 'save_ai_settings') {
    $db->query("CREATE TABLE IF NOT EXISTS `tbl_ai_settings` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `setting_key` varchar(64) NOT NULL,
        `setting_value` text NOT NULL,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_setting_key` (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $keys = [
        'provider', 'model', 'base_url',
        'show_floating_button', 'daily_quota',
        'listing_enabled', 'listing_daily_quota', 'listing_provider', 'listing_model', 'listing_high_accuracy_model', 'listing_base_url',
    ];
    if (isset($_POST['listing_api_key']) && trim((string) $_POST['listing_api_key']) !== '') {
        $keys[] = 'listing_api_key';
    }

    if (isset($_POST['api_key']) && trim((string) $_POST['api_key']) !== '') {
        $keys[] = 'api_key';
    }

    if (isset($_POST['provider'])) {
        $chatProvider = strtolower(trim((string) $_POST['provider']));
        if (!in_array($chatProvider, ['gemini', 'openai', 'anthropic'], true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid AI chat provider']);
            exit;
        }
        $providerRes = $db->query("SELECT setting_value FROM tbl_ai_settings WHERE setting_key='provider' LIMIT 1");
        $storedProvider = $providerRes ? (string) (($providerRes->fetch_assoc()['setting_value'] ?? '')) : '';
        if ($storedProvider !== '' && $storedProvider !== $chatProvider
            && (!isset($_POST['api_key']) || trim((string) $_POST['api_key']) === '')) {
            echo json_encode(['success' => false, 'message' => 'Enter the API key for the new provider before switching.']);
            exit;
        }
    }

    if (isset($_POST['listing_provider']) && !in_array($_POST['listing_provider'], ['gemini', 'openai', 'anthropic'], true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid product generation provider']);
        exit;
    }
    if (isset($_POST['listing_daily_quota'])) {
        $limit = filter_var($_POST['listing_daily_quota'], FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $limit > 100) {
            echo json_encode(['success' => false, 'message' => 'Daily product generation limit must be between 1 and 100']);
            exit;
        }
    }
    if (isset($_POST['listing_enabled']) && !in_array((string) $_POST['listing_enabled'], ['0', '1'], true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid product generation enabled value']);
        exit;
    }

    $success = true;
    foreach ($keys as $key) {
        if (!isset($_POST[$key])) continue;
        $val = trim($_POST[$key]);
        $stmt = $db->prepare("INSERT INTO tbl_ai_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        if ($stmt) {
            $stmt->bind_param('sss', $key, $val, $val);
            if (!$stmt->execute()) $success = false;
            $stmt->close();
        } else {
            $success = false;
        }
    }

    echo json_encode(['success' => $success, 'message' => $success ? 'AI settings saved' : 'Failed to save some settings']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
