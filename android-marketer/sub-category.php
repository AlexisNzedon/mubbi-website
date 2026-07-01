<?php
/**
 * Subcategories for a parent category (marketer app fallback).
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$authFile = dirname(__DIR__) . '/asset/php/Auth.php';
if (!is_file($authFile)) {
    echo json_encode(['error' => true, 'message' => 'Auth not found', 'subcategories' => []]);
    exit;
}
require_once $authFile;
$auth = new Auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed', 'subcategories' => []]);
    exit;
}

$action = $_POST['action'] ?? '';
if ($action !== 'load-subcategories') {
    echo json_encode(['error' => true, 'message' => 'Invalid request', 'subcategories' => []]);
    exit;
}

$categoryId = trim((string) ($_POST['category_id'] ?? ''));
if ($categoryId === '') {
    echo json_encode(['error' => true, 'message' => 'Category ID is required', 'subcategories' => []]);
    exit;
}

try {
    $parentId = (int) $categoryId;
    if ($parentId <= 0) {
        echo json_encode(['error' => true, 'message' => 'Category ID is required', 'subcategories' => []]);
        exit;
    }

    $subs = $auth->getData('table', 'tbl_category WHERE parent=' . $parentId . ' AND status=1 ORDER BY name ASC');
    $formatted = [];
    if ($subs !== false && is_array($subs)) {
        foreach ($subs as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = str_replace('&amp;', '&', (string) ($row['name'] ?? ''));
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $formatted[] = [
                'id' => $id,
                'name' => $name,
                'subcategory_name' => $name,
                'category_name' => $name,
                'inputs' => (string) ($row['inputs'] ?? ''),
            ];
        }
    }

    echo json_encode([
        'error' => false,
        'subcategories' => $formatted,
        'message' => count($formatted) > 0 ? '' : 'No subcategories found for this category',
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('android-marketer/sub-category.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Could not load subcategories',
        'subcategories' => [],
    ]);
}
