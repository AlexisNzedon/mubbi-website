<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

try {
    $action = $_POST['action'] ?? $_POST['type'] ?? '';
    if ($action !== 'check-version') {
        throw new Exception('Invalid action');
    }
    $currentVersion = $_POST['current_version'] ?? '1.0.0';
    $currentVersionCode = (int) ($_POST['current_version_code'] ?? 1);
    $appType = 'merchant';

    $result = $auth->sqlSelect(
        "SELECT version_name, version_code, level, message, update_url, force_update 
         FROM tbl_app_versions 
         WHERE app_type = ? AND is_active = 1 
         ORDER BY version_code DESC, created_at DESC 
         LIMIT 1",
        's',
        $appType
    );

    if ($result === false || $result->num_rows === 0) {
        $latestVersion = '1.0.0';
        $latestVersionCode = 1;
        $level = 'warning';
        $message = 'A new version of Mubbi Merchant is available.';
        $updateUrl = 'https://play.google.com/store/apps/details?id=com.wajuc.mubbi_merchant';
        $forceUpdate = false;
    } else {
        $versionData = $result->fetch_assoc();
        $latestVersion = $versionData['version_name'];
        $latestVersionCode = (int) $versionData['version_code'];
        $level = $versionData['level'];
        $message = $versionData['message'];
        $updateUrl = $versionData['update_url'] ?: 'https://play.google.com/store/apps/details?id=com.wajuc.mubbi_merchant';
        $forceUpdate = (bool) $versionData['force_update'];
    }

    $hasUpdate = $currentVersionCode < $latestVersionCode;
    if (!$hasUpdate) {
        $level = 'warning';
        $forceUpdate = false;
    }

    echo json_encode([
        'error' => false,
        'has_update' => $hasUpdate,
        'current_version' => $currentVersion,
        'latest_version' => $latestVersion,
        'version_code' => (string) $latestVersionCode,
        'level' => $level,
        'message' => $message,
        'update_url' => $updateUrl,
        'force_update' => $forceUpdate,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => true, 'message' => $e->getMessage()]);
}
