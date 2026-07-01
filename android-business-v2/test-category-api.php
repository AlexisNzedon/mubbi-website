<?php
/**
 * HTTP smoke test — open or POST:
 *   /android-business-v2/test-category-api.php
 * Remove or protect on production after verifying.
 */
header('Content-Type: application/json; charset=utf-8');

$base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$root = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

function http_post_json($url, $fields) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return ['code' => $code, 'body' => $body === false ? '' : $body, 'curl_error' => $err];
}

$v2Cat = $base . $root . '/category.php';
$v2Sub = $base . $root . '/sub-category.php';
$legacyCat = $base . dirname($root) . '/android-business/category.php';

$catResp = http_post_json($v2Cat, ['action' => 'load-categories']);
$subResp = http_post_json($v2Sub, ['action' => 'load-subcategories', 'category_id' => '1']);
$legacyResp = http_post_json($legacyCat, ['action' => 'load-categories']);

function parse_cat_result($label, $resp) {
    $out = [
        'label' => $label,
        'http_code' => $resp['code'],
        'body_length' => strlen($resp['body']),
        'curl_error' => $resp['curl_error'] ?: null,
        'ok' => false,
    ];
    if ($resp['body'] === '') {
        $out['error'] = 'empty response body';
        return $out;
    }
    $json = json_decode($resp['body'], true);
    if (!is_array($json)) {
        $out['error'] = 'invalid JSON';
        $out['preview'] = substr($resp['body'], 0, 200);
        return $out;
    }
    $out['api_error'] = $json['error'] ?? null;
    $out['message'] = $json['message'] ?? '';
    $out['category_count'] = isset($json['categories']) && is_array($json['categories']) ? count($json['categories']) : 0;
    $out['group_count'] = isset($json['groups']) && is_array($json['groups']) ? count($json['groups']) : 0;
    $out['sub_count'] = isset($json['subcategories']) && is_array($json['subcategories']) ? count($json['subcategories']) : 0;
    $mains = 0;
    if (!empty($json['categories'])) {
        foreach ($json['categories'] as $c) {
            $p = $c['parent_id'] ?? null;
            if ($p === null || $p === '' || $p === 0 || $p === '0') {
                $mains++;
            }
        }
    }
    $out['main_category_count'] = $mains;
    if (!empty($json['groups'][0])) {
        $out['sample_group'] = [
            'parent_name' => $json['groups'][0]['parent_name'] ?? '',
            'children' => count($json['groups'][0]['children'] ?? []),
        ];
    }
    $out['ok'] = $resp['code'] === 200
        && ($json['error'] ?? true) === false
        && ($out['category_count'] > 0 || $out['sub_count'] > 0);
    return $out;
}

$cli = null;
if (PHP_SAPI === 'cli') {
    try {
        require_once __DIR__ . '/lib/category_bootstrap.php';
        $payload = mubbi_merchant_category_payload($auth);
        $mains = 0;
        foreach ($payload['categories'] as $c) {
            if (($c['parent_id'] ?? null) === null) {
                $mains++;
            }
        }
        $cli = [
            'ok' => count($payload['categories']) > 0,
            'category_count' => count($payload['categories']),
            'main_count' => $mains,
            'group_count' => count($payload['groups']),
        ];
    } catch (Throwable $e) {
        $cli = ['ok' => false, 'error' => $e->getMessage()];
    }
}

echo json_encode([
    'timestamp' => date('c'),
    'cli_db' => $cli,
    'v2_category' => parse_cat_result('android-business-v2/category.php', $catResp),
    'v2_subcategory_electronics' => parse_cat_result('android-business-v2/sub-category.php parent=1', $subResp),
    'legacy_category' => parse_cat_result('android-business/category.php', $legacyResp),
    'all_pass' => ($cli['ok'] ?? false)
        && parse_cat_result('', $catResp)['ok']
        && parse_cat_result('', $subResp)['ok'],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
