<?php
/**
 * Marketer categories API — flat list + grouped optgroups (Seller / biz/product.php style).
 * Action: get-categories (used by MubbiMarketer CreateProductActivity).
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
    echo json_encode(['error' => true, 'message' => 'Auth not found', 'categories' => [], 'groups' => []]);
    exit;
}
require_once $authFile;
$auth = new Auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed', 'categories' => [], 'groups' => []]);
    exit;
}

$action = $_POST['action'] ?? $_POST['type'] ?? '';
if (!in_array($action, ['get-categories', 'load-categories'], true)) {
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
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $categories[] = [
                'id' => $id,
                'name' => str_replace('&amp;', '&', (string) ($row['name'] ?? '')),
                'parent' => $hasParent ? (int) $parentRaw : null,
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
    error_log('android-marketer/category.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Could not load categories',
        'categories' => [],
        'groups' => [],
    ]);
}
