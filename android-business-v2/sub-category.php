<?php
/**
 * Subcategories for a parent category (v2) — same as android-business/sub-category.php.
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
$userAuth = dirname(__DIR__) . '/android-user-v2/lib/Auth.php';
if (is_file($authFile)) {
    require_once $authFile;
} elseif (is_file($userAuth)) {
    require_once dirname(__DIR__) . '/android-user-v2/lib/config.php';
    require_once dirname(__DIR__) . '/android-user-v2/lib/Connection.php';
    require_once $userAuth;
} else {
    echo json_encode(['error' => true, 'message' => 'Auth not found', 'subcategories' => []]);
    exit;
}

$auth = new Auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed', 'subcategories' => []]);
    exit;
}

$action = $_POST['action'] ?? $_POST['type'] ?? '';
if ($action !== 'load-subcategories') {
    echo json_encode(['error' => true, 'message' => 'Invalid request', 'subcategories' => []]);
    exit;
}

$categoryId = trim((string) ($_POST['category_id'] ?? $_POST['catID'] ?? ''));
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
            $formatted[] = [
                'id' => $row['id'] ?? '',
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
    error_log('sub-category.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Could not load subcategories',
        'subcategories' => [],
    ]);
}
