<?php
/**
 * Shop policies (tbl_business_policy) and product trust flags for buyer API.
 */

function mubbi_table_exists($auth, $tableName) {
    $tableName = preg_replace('/[^a-z0-9_]/i', '', (string) $tableName);
    if ($tableName === '') {
        return false;
    }
    $res = $auth->connect()->query("SHOW TABLES LIKE '" . $tableName . "'");
    return $res && $res->num_rows > 0;
}

/**
 * Active policy lines for a business, ordered for display.
 *
 * @return string[]
 */
function mubbi_business_policies_list($auth, $businessId) {
    $businessId = trim((string) $businessId);
    if ($businessId === '' || !mubbi_table_exists($auth, 'tbl_business_policy')) {
        return [];
    }
    $list = [];
    $res = $auth->sqlSelect(
        'SELECT policy_text FROM tbl_business_policy WHERE business=? AND is_active=1 ORDER BY sort_order ASC, id ASC',
        's',
        $businessId
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $text = trim($auth->repairQuotedText($row['policy_text'] ?? ''));
            if ($text !== '') {
                $list[] = $text;
            }
        }
    }
    return $list;
}

/**
 * Product trust badge flags from tbl_product row (defaults false if columns missing).
 *
 * @return array{flagFastDelivery: bool, flagAuthentic: bool, flagVerified: bool}
 */
function mubbi_product_trust_flags_from_row($auth, $productRow) {
    $out = [
        'flagFastDelivery' => false,
        'flagAuthentic' => false,
        'flagVerified' => false,
    ];
    if (!is_array($productRow)) {
        return $out;
    }
    $chk = $auth->connect()->query("SHOW COLUMNS FROM tbl_product LIKE 'flag_fast_delivery'");
    if (!$chk || $chk->num_rows === 0) {
        return $out;
    }
    $out['flagFastDelivery'] = !empty($productRow['flag_fast_delivery']);
    $out['flagAuthentic'] = !empty($productRow['flag_authentic']);
    $out['flagVerified'] = !empty($productRow['flag_verified']);
    return $out;
}
