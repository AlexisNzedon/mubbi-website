<?php
require_once '../asset/php/Auth.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Get request data
    $action = $_POST['action'] ?? '';
    $currentVersion = $_POST['current_version'] ?? '1.0.0';
    $currentVersionCode = intval($_POST['current_version_code'] ?? 1);
    $appType = 'marketer'; // This endpoint is for marketer app
    
    
    if ($action !== 'check-version') {
        throw new Exception('Invalid action');
    }
    
    // Get latest version from database
    $result = $auth->sqlSelect("
        SELECT version_name, version_code, level, message, update_url, force_update 
        FROM tbl_app_versions 
        WHERE app_type = ? AND is_active = 1 
        ORDER BY version_code DESC, created_at DESC 
        LIMIT 1
    ", "s", $appType);
    
    if ($result === false) {
        throw new Exception('Database query failed');
    }
    
    if ($result->num_rows === 0) {
        // No version found in database, use defaults
        $latestVersion = '1.0.0';
        $latestVersionCode = 1;
        $level = 'warning';
        $message = 'A new version of Mubbi Marketer App is available with bug fixes and improvements.';
        $updateUrl = 'https://play.google.com/store/apps/details?id=com.wajuc.mubbi.marketer';
        $forceUpdate = false;
    } else {
        $versionData = $result->fetch_assoc();
        $latestVersion = $versionData['version_name'];
        $latestVersionCode = $versionData['version_code'];
        $level = $versionData['level'];
        $message = $versionData['message'];
        $updateUrl = $versionData['update_url'] ?: 'https://play.google.com/store/apps/details?id=com.wajuc.mubbi.marketer';
        $forceUpdate = (bool)$versionData['force_update'];
    }
    
    // Check if update is available - prioritize version code over version name
    $hasUpdate = false;
    if ($currentVersionCode < $latestVersionCode) {
        $hasUpdate = true;
    } elseif ($currentVersionCode == $latestVersionCode && $currentVersion !== $latestVersion) {
        $hasUpdate = true;
    }
    
    // Prepare response
    $response = [
        'error' => false,
        'has_update' => $hasUpdate,
        'current_version' => $currentVersion,
        'latest_version' => $latestVersion,
        'version_code' => (string)$latestVersionCode,
        'level' => $level,
        'message' => $message,
        'update_url' => $updateUrl,
        'force_update' => $forceUpdate
    ];
    
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'error' => true,
        'message' => 'An error occurred while checking for updates: ' . $e->getMessage()
    ];
    
    http_response_code(500);
    echo json_encode($response);
}
?>

