<?php
/**
 * Merchant categories (v2) — same response as android-business/category.php + groups.
 * Self-contained (no category_helpers.php required on server).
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
    echo json_encode(['error' => true, 'message' => 'Auth not found', 'categories' => [], 'groups' => []]);
    exit;
}

$auth = new Auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed', 'categories' => [], 'groups' => []]);
    exit;
}

$action = $_POST['action'] ?? $_POST['type'] ?? '';
if ($action !== 'load-categories') {
    echo json_encode(['error' => true, 'message' => 'Invalid request', 'categories' => [], 'groups' => []]);
    exit;
}

try {
    $rows = $auth->getData('table', 'tbl_category WHERE status=1 ORDER BY parent ASC, name ASC');
    $categories = [];
    $groups = [];
    $selectable = [];

    if ($rows !== false && is_array($rows)) {
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $parentRaw = $row['parent'] ?? '';
            $hasParent = $parentRaw !== '' && $parentRaw !== null && (int) $parentRaw > 0;
            $categories[] = [
                'id' => $row['id'] ?? '',
                'name' => str_replace('&amp;', '&', (string) ($row['name'] ?? '')),
                'parent_id' => $hasParent ? (int) $parentRaw : null,
                'inputs' => (string) ($row['inputs'] ?? ''),
            ];
        }

        foreach ($categories as $main) {
            if ($main['parent_id'] !== null) {
                continue;
            }
            $mainId = (int) $main['id'];
            $mainName = $main['name'];
            if ($mainId <= 0 || $mainName === '') {
                continue;
            }
            $children = [];
            foreach ($categories as $sub) {
                if ($sub['parent_id'] === null) {
                    continue;
                }
                if ((int) $sub['parent_id'] !== $mainId) {
                    continue;
                }
                $children[] = [
                    'id' => (int) $sub['id'],
                    'name' => $sub['name'],
                    'parent_id' => $mainId,
                    'inputs' => $sub['inputs'],
                ];
            }
            if (count($children) === 0) {
                continue;
            }
            usort($children, function ($a, $b) {
                return strcasecmp($a['name'], $b['name']);
            });
            $groups[] = [
                'parent_id' => $mainId,
                'parent_name' => $mainName,
                'children' => $children,
            ];
            foreach ($children as $child) {
                $selectable[] = $child;
            }
        }
        usort($groups, function ($a, $b) {
            return strcasecmp($a['parent_name'], $b['parent_name']);
        });
    }

    echo json_encode([
        'error' => false,
        'categories' => $categories,
        'groups' => $groups,
        'selectable_count' => count($selectable),
        'message' => count($categories) > 0 ? '' : 'No categories found',
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('category.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Could not load categories',
        'categories' => [],
        'groups' => [],
    ]);
}
