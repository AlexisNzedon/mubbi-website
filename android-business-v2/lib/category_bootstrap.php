<?php
/**
 * Minimal bootstrap for category.php (avoids MerchantHelpers / follow deps).
 */
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$userLib = dirname(__DIR__, 2) . '/android-user-v2/lib';
require_once $userLib . '/config.php';
require_once $userLib . '/Connection.php';
require_once $userLib . '/Auth.php';
require_once __DIR__ . '/category_helpers.php';

$auth = new Auth();
