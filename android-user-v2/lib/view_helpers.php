<?php
/**
 * Product / business view counters (tbl_product.views + optional tbl_business.views).
 */

function mubbi_product_views(array $row)
{
    return max(0, (int) ($row['views'] ?? 0));
}

function mubbi_tbl_has_column($conn, $table, $column)
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $t = $conn->real_escape_string($table);
    $c = $conn->real_escape_string($column);
    $r = $conn->query("SHOW COLUMNS FROM `$t` LIKE '$c'");
    $cache[$key] = $r && $r->num_rows > 0;

    return $cache[$key];
}

function mubbi_sum_product_views_for_business($auth, $businessId)
{
    $businessId = trim((string) $businessId);
    if ($businessId === '') {
        return 0;
    }
    $conn = $auth->connect();
    $esc = $conn->real_escape_string($businessId);
    $total = 0;
    $chk = $conn->query("SHOW COLUMNS FROM tbl_product LIKE 'business'");
    if ($chk && $chk->num_rows > 0) {
        $r = $conn->query(
            "SELECT COALESCE(SUM(views), 0) AS total FROM tbl_product WHERE business=\"$esc\" AND status=1"
        );
        if ($r) {
            $row = $r->fetch_assoc();
            $total = (int) ($row['total'] ?? 0);
        }
    } else {
        $r = $conn->query(
            "SELECT COALESCE(SUM(p.views), 0) AS total FROM tbl_product p
             INNER JOIN tbl_product_shop ps ON ps.product = p.product
             WHERE ps.business=\"$esc\" AND p.status=1"
        );
        if ($r) {
            $row = $r->fetch_assoc();
            $total = (int) ($row['total'] ?? 0);
        }
    }

    return max(0, $total);
}

function mubbi_business_views($auth, $businessId, $bizRow = null)
{
    $businessId = trim((string) $businessId);
    if ($businessId === '') {
        return 0;
    }
    $conn = $auth->connect();
    if ($bizRow === null) {
        $bizRow = $auth->getData(false, 'tbl_business', ['business' => $businessId]);
    }
    if (is_array($bizRow) && mubbi_tbl_has_column($conn, 'tbl_business', 'views')) {
        return max(0, (int) ($bizRow['views'] ?? 0));
    }

    return mubbi_sum_product_views_for_business($auth, $businessId);
}

function mubbi_increment_product_view($auth, $productId)
{
    $productId = trim((string) $productId);
    if ($productId === '') {
        return false;
    }
    $row = $auth->getData(false, 'tbl_product', ['product' => $productId, 'status' => 1]);
    if (!$row || !is_array($row)) {
        return false;
    }
    $auth->sqlUpdate('UPDATE tbl_product SET views = views + 1 WHERE product = ?', 's', $productId);

    return true;
}

function mubbi_increment_business_view($auth, $businessId)
{
    $businessId = trim((string) $businessId);
    if ($businessId === '') {
        return false;
    }
    $biz = $auth->getData(false, 'tbl_business', ['business' => $businessId, 'status' => 1]);
    if (!$biz || !is_array($biz)) {
        return false;
    }
    $conn = $auth->connect();
    if (!mubbi_tbl_has_column($conn, 'tbl_business', 'views')) {
        return false;
    }
    $auth->sqlUpdate('UPDATE tbl_business SET views = views + 1 WHERE business = ?', 's', $businessId);

    return true;
}
