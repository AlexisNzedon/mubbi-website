<?php
/**
 * CLI smoke test for merchant categories (run: php test-category-cli.php)
 */
require_once __DIR__ . '/lib/category_bootstrap.php';

$payload = mubbi_merchant_category_payload($auth);

$mains = 0;
foreach ($payload['categories'] as $c) {
    if ($c['parent_id'] === null) {
        $mains++;
    }
}

echo json_encode([
    'ok' => count($payload['categories']) > 0,
    'category_count' => count($payload['categories']),
    'main_count' => $mains,
    'group_count' => count($payload['groups']),
    'selectable_count' => count($payload['selectable']),
    'sample_group' => $payload['groups'][0] ?? null,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;

if (count($payload['groups']) > 0) {
    $first = $payload['groups'][0];
    $parentId = (int) $first['parent_id'];
    $res = $auth->sqlSelect(
        'SELECT id, name FROM tbl_category WHERE parent=? AND status=1 ORDER BY name ASC LIMIT 3',
        'i',
        $parentId
    );
    $subs = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $subs[] = $row;
        }
    }
    echo "sub_query_for_parent_{$parentId}: " . json_encode($subs) . PHP_EOL;
}
