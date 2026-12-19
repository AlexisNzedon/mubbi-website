<?php
/**
 * Business logo/banner URLs for buyer APIs.
 * Banner: custom banner → logo → chosen product (banner_product) → first product cover.
 */

function mubbi_is_default_business_image($filename) {
    $f = strtolower(trim((string) $filename));
    return $f === ''
        || $f === 'logo.jpg'
        || $f === 'logo.webp'
        || $f === 'banner.jpg'
        || $f === 'banner.webp';
}

function mubbi_table_has_column($auth, $table, $column) {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $conn = $auth->connect();
    if (!$conn) {
        $cache[$key] = false;
        return false;
    }
    $t = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $c = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    $res = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    $cache[$key] = $res && $res->num_rows > 0;
    $conn->close();
    return $cache[$key];
}

function mubbi_product_cover_image_url($auth, $setting, $productId) {
    $pid = $auth->XSS(trim((string) $productId));
    if ($pid === '') {
        return '';
    }
    $product = $auth->getData(false, 'tbl_product', ['product' => $pid, 'status' => 1]);
    if ($product === false) {
        return '';
    }
    $cover = trim((string) ($product['cover_image'] ?? ''));
    $isUsableImage = static function ($value) {
        $value = strtolower(trim((string) $value));
        return $value !== '' && !in_array(basename($value), ['mubbi.jpg', 'logo.jpg', 'logo.webp', 'banner.jpg', 'banner.webp'], true);
    };
    $toUrl = static function ($value) use ($setting) {
        $value = trim((string) $value);
        if (preg_match('~^https?://~i', $value)) {
            return $value;
        }
        $value = ltrim($value, '/');
        if (strpos($value, 'asset/img/product/') === 0) {
            return $setting->generate_url($value);
        }
        return $setting->generate_url('asset/img/product/' . $value);
    };

    // Prefer the normalized image row. cover_image can still contain the
    // default Mubbi icon on products whose real photos were uploaded later.
    if (mubbi_table_has_column($auth, 'tbl_product_image', 'file_name')) {
        $res = $auth->sqlSelect(
            'SELECT file_name FROM tbl_product_image WHERE product=? ORDER BY sort_order ASC LIMIT 1',
            's',
            $pid
        );
        if ($res && ($row = $res->fetch_assoc()) && $isUsableImage($row['file_name'] ?? '')) {
            return $toUrl($row['file_name']);
        }
    }
    $pimg = $auth->sqlSelect(
        'SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=? LIMIT 1',
        'ss',
        $pid,
        '0'
    );
    if ($pimg && ($row = $pimg->fetch_assoc()) && $isUsableImage($row['input_value'] ?? '')) {
        return $toUrl($row['input_value']);
    }
    return $isUsableImage($cover) ? $toUrl($cover) : '';
}

function mubbi_first_product_cover_for_business($auth, $setting, $businessId) {
    $bid = $auth->XSS(trim((string) $businessId));
    if ($bid === '') {
        return '';
    }
    if (mubbi_table_has_column($auth, 'tbl_product', 'business')) {
        $res = $auth->sqlSelect(
            'SELECT product FROM tbl_product WHERE status=1 AND business=? ORDER BY created DESC LIMIT 1',
            's',
            $bid
        );
    } else {
        $res = $auth->sqlSelect(
            'SELECT p.product FROM tbl_product p
             INNER JOIN tbl_product_shop ps ON ps.product = p.product
             WHERE p.status=1 AND ps.business=? ORDER BY p.created DESC LIMIT 1',
            's',
            $bid
        );
    }
    if (!$res || !($row = $res->fetch_assoc())) {
        return '';
    }
    return mubbi_product_cover_image_url($auth, $setting, $row['product'] ?? '');
}

function mubbi_business_banner_url($auth, $setting, array $biz) {
    $banner = $biz['banner'] ?? '';
    if (!mubbi_is_default_business_image($banner)) {
        return $setting->generate_url('/asset/img/business/' . $banner);
    }
    $logo = $biz['logo'] ?? '';
    if (!mubbi_is_default_business_image($logo)) {
        return $setting->generate_url('/asset/img/business/' . $logo);
    }
    $preferred = '';
    if (mubbi_table_has_column($auth, 'tbl_business', 'banner_product')) {
        $preferred = trim((string) ($biz['banner_product'] ?? ''));
    }
    if ($preferred !== '') {
        $url = mubbi_product_cover_image_url($auth, $setting, $preferred);
        if ($url !== '') {
            return $url;
        }
    }
    return mubbi_first_product_cover_for_business($auth, $setting, $biz['business'] ?? '');
}

function mubbi_business_logo_url($setting, $logo) {
    if (mubbi_is_default_business_image($logo)) {
        return '';
    }
    return $setting->generate_url('/asset/img/business/' . $logo);
}
