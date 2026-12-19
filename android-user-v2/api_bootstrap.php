<?php
/**
 * Shared bootstrap for android-user-v2 API endpoints.
 */
require_once __DIR__ . '/lib/config.php';

// config.php starts the session, so do that before emitting response headers.
// Sending headers first causes session warnings that can corrupt JSON output
// on hosts where display_errors is enabled.
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/lib/Templates.php';
require_once __DIR__ . '/lib/Setting.php';
require_once __DIR__ . '/lib/Connection.php';
require_once __DIR__ . '/lib/Auth.php';
require_once __DIR__ . '/lib/business_media_helpers.php';
require_once __DIR__ . '/lib/business_verification_helpers.php';

$auth = new Auth();
$setting = new Setting();
if (function_exists('mubbi_bv_ensure_schema')) {
	mubbi_bv_ensure_schema($auth);
}
