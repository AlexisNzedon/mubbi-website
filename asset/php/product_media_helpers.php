<?php
/** Resolve a product's primary image across modern and legacy product storage. */
function mubbi_product_cover_filename($auth, $productId, $productRow = null) {
    $cover = is_array($productRow) ? trim((string) ($productRow['cover_image'] ?? '')) : '';
    $usable = static function ($value) {
        $value = trim((string) $value);
        return $value !== '' && !in_array(strtolower(basename($value)), ['mubbi.jpg', 'logo.jpg', 'logo.webp', 'banner.jpg', 'banner.webp'], true);
    };
    $filename = static function ($value) {
        $value = trim((string) $value);
        if (preg_match('~^https?://~i', $value)) {
            return $value;
        }
        $value = ltrim($value, '/');
        return strpos($value, 'asset/img/product/') === 0 ? substr($value, strlen('asset/img/product/')) : $value;
    };

    try {
        $image = $auth->sqlSelect(
            'SELECT file_name FROM tbl_product_image WHERE product=? ORDER BY sort_order ASC LIMIT 1',
            's',
            (string) $productId
        );
        if ($image && ($row = $image->fetch_assoc()) && $usable($row['file_name'] ?? '')) {
            return $filename($row['file_name']);
        }
    } catch (Throwable $e) {
        // Older installations may not have the modern product image table.
    }

    try {
        $image = $auth->sqlSelect(
            'SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=? ORDER BY id ASC LIMIT 1',
            'ss',
            (string) $productId,
            '0'
        );
        if ($image && ($row = $image->fetch_assoc()) && $usable($row['input_value'] ?? '')) {
            return $filename($row['input_value']);
        }
    } catch (Throwable $e) {
        // Return the normal placeholder below if the legacy table is unavailable.
    }

    return $usable($cover) ? $filename($cover) : 'Mubbi.jpg';
}
