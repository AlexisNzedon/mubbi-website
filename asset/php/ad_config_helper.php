<?php
/**
 * Shared AdMob configuration & dynamic placement helper for Mubbi Market and Mubbi Merchant.
 */

if (!defined('MUBBI_TEST_BANNER_ANDROID')) {
    define('MUBBI_TEST_BANNER_ANDROID', 'ca-app-pub-3940256099942544/6300978111');
    define('MUBBI_TEST_BANNER_IOS', 'ca-app-pub-3940256099942544/2934735716');
    define('MUBBI_TEST_INTERSTITIAL_ANDROID', 'ca-app-pub-3940256099942544/1033173712');
    define('MUBBI_TEST_INTERSTITIAL_IOS', 'ca-app-pub-3940256099942544/4411468910');
}

function mubbi_ad_normalize_app(?string $appKey): string
{
    $v = strtolower(trim((string) $appKey));
    if ($v === 'market' || $v === 'user' || $v === 'mubbi-user') {
        return 'market';
    }
    return 'merchant';
}

function mubbi_ad_supported_screens(string $appKey): array
{
    $app = mubbi_ad_normalize_app($appKey);
    if ($app === 'market') {
        return [
            'me' => [
                'label' => 'Me (Account Tab)',
                'icon' => 'fa-user',
                'positions' => ['bottom', 'top'],
                'default_enabled' => '1',
            ],
            'settings' => [
                'label' => 'App Preferences (Settings)',
                'icon' => 'fa-cog',
                'positions' => ['bottom'],
                'default_enabled' => '1',
            ],
            'home' => [
                'label' => 'Home Feed',
                'icon' => 'fa-home',
                'positions' => ['top', 'inline', 'bottom'],
                'default_enabled' => '1',
            ],
            'search' => [
                'label' => 'Search',
                'icon' => 'fa-search',
                'positions' => ['top', 'bottom'],
                'default_enabled' => '0',
            ],
            'wishlist' => [
                'label' => 'Saved / Wishlist',
                'icon' => 'fa-heart',
                'positions' => ['bottom'],
                'default_enabled' => '0',
            ],
            'cart' => [
                'label' => 'Cart',
                'icon' => 'fa-shopping-bag',
                'positions' => ['bottom'],
                'default_enabled' => '0',
            ],
            'products' => [
                'label' => 'Products Listing',
                'icon' => 'fa-th-large',
                'positions' => ['top', 'inline', 'bottom'],
                'default_enabled' => '0',
            ],
            'product' => [
                'label' => 'Product Detail',
                'icon' => 'fa-tag',
                'positions' => ['bottom'],
                'default_enabled' => '0',
            ],
            'businesses' => [
                'label' => 'Shops Listing',
                'icon' => 'fa-store',
                'positions' => ['bottom'],
                'default_enabled' => '0',
            ],
            'business' => [
                'label' => 'Shop Detail',
                'icon' => 'fa-building',
                'positions' => ['bottom'],
                'default_enabled' => '0',
            ],
            'checkout' => [
                'label' => 'Checkout',
                'icon' => 'fa-credit-card',
                'positions' => ['bottom'],
                'default_enabled' => '0',
            ],
            'global' => [
                'label' => 'Global Navigation (Sticky)',
                'icon' => 'fa-window-maximize',
                'positions' => ['sticky'],
                'default_enabled' => '0',
            ],
        ];
    }

    return [
        'business' => [
            'label' => 'Business Tab (Bottom Nav)',
            'icon' => 'fa-building',
            'positions' => ['bottom', 'top'],
            'default_enabled' => '1',
        ],
        'settings' => [
            'label' => 'App Preferences (Settings)',
            'icon' => 'fa-cog',
            'positions' => ['bottom'],
            'default_enabled' => '1',
        ],
        'home' => [
            'label' => 'Home (Dashboard)',
            'icon' => 'fa-home',
            'positions' => ['top', 'inline', 'bottom'],
            'default_enabled' => '1',
        ],
        'products' => [
            'label' => 'Products',
            'icon' => 'fa-cube',
            'positions' => ['top', 'inline', 'bottom'],
            'default_enabled' => '1',
        ],
        'orders' => [
            'label' => 'Orders',
            'icon' => 'fa-shopping-cart',
            'positions' => ['top', 'inline', 'bottom'],
            'default_enabled' => '1',
        ],
        'messages' => [
            'label' => 'Inbox / Messages',
            'icon' => 'fa-comments',
            'positions' => ['bottom'],
            'default_enabled' => '0',
        ],
        'order_detail' => [
            'label' => 'Order Detail',
            'icon' => 'fa-file-text-o',
            'positions' => ['bottom'],
            'default_enabled' => '0',
        ],
        'global' => [
            'label' => 'Global Navigation (Sticky)',
            'icon' => 'fa-window-maximize',
            'positions' => ['sticky'],
            'default_enabled' => '0',
        ],
    ];
}

function mubbi_ad_default_settings(string $appKey): array
{
    $app = mubbi_ad_normalize_app($appKey);
    $base = [
        'ads_enabled' => '1',
        'test_mode' => '1',
        'placement' => 'end_of_screen',
        'banner_android_id' => MUBBI_TEST_BANNER_ANDROID,
        'banner_ios_id' => MUBBI_TEST_BANNER_IOS,
        'interstitial_enabled' => '0',
        'interstitial_android_id' => MUBBI_TEST_INTERSTITIAL_ANDROID,
        'interstitial_ios_id' => MUBBI_TEST_INTERSTITIAL_IOS,
    ];
    foreach (mubbi_ad_supported_screens($app) as $screenKey => $meta) {
        $base['screen_' . $screenKey] = $meta['default_enabled'];
    }
    return $base;
}

function mubbi_ad_ensure_schema(mysqli $db): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $db->query("CREATE TABLE IF NOT EXISTS `tbl_ad_settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `app_key` VARCHAR(32) NOT NULL DEFAULT 'merchant',
        `setting_key` VARCHAR(50) NOT NULL,
        `setting_value` TEXT NOT NULL,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uniq_app_setting` (`app_key`, `setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $colRes = $db->query("SHOW COLUMNS FROM `tbl_ad_settings` LIKE 'app_key'");
    if ($colRes && $colRes->num_rows === 0) {
        $db->query("ALTER TABLE `tbl_ad_settings` ADD COLUMN `app_key` VARCHAR(32) NOT NULL DEFAULT 'merchant' AFTER `id`");
    }

    // Drop any legacy single-column unique index on setting_key so (app_key, setting_key) can be unique
    $idxRes = $db->query("SHOW INDEX FROM `tbl_ad_settings`");
    $hasCompoundUnique = false;
    $singleKeyIndexes = [];
    if ($idxRes) {
        $indexes = [];
        while ($row = $idxRes->fetch_assoc()) {
            $name = $row['Key_name'];
            if ($name === 'PRIMARY') continue;
            $indexes[$name][] = $row['Column_name'];
        }
        foreach ($indexes as $name => $cols) {
            if ($cols === ['app_key', 'setting_key']) {
                $hasCompoundUnique = true;
            } elseif ($cols === ['setting_key']) {
                $singleKeyIndexes[] = $name;
            }
        }
    }
    foreach ($singleKeyIndexes as $idxName) {
        $safeIdx = preg_replace('/[^a-zA-Z0-9_]/', '', $idxName);
        if ($safeIdx !== '') {
            $db->query("ALTER TABLE `tbl_ad_settings` DROP INDEX `{$safeIdx}`");
        }
    }
    if (!$hasCompoundUnique) {
        $db->query("ALTER TABLE `tbl_ad_settings` ADD UNIQUE KEY `uniq_app_setting` (`app_key`, `setting_key`)");
    }

    $db->query("CREATE TABLE IF NOT EXISTS `tbl_ad_placements` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `app_key` VARCHAR(32) NOT NULL,
        `screen_key` VARCHAR(50) NOT NULL,
        `position` VARCHAR(32) NOT NULL DEFAULT 'bottom',
        `format` VARCHAR(32) NOT NULL DEFAULT 'banner',
        `label` VARCHAR(100) NOT NULL DEFAULT '',
        `android_unit_id` VARCHAR(120) NOT NULL DEFAULT '',
        `ios_unit_id` VARCHAR(120) NOT NULL DEFAULT '',
        `repeat_every` INT NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `sort_order` INT NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY `idx_app_screen` (`app_key`, `screen_key`, `is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Seed defaults for both apps without overwriting existing rows
    foreach (['merchant', 'market'] as $app) {
        $defaults = mubbi_ad_default_settings($app);
        $stmt = $db->prepare("INSERT IGNORE INTO `tbl_ad_settings` (`app_key`, `setting_key`, `setting_value`) VALUES (?, ?, ?)");
        if ($stmt) {
            foreach ($defaults as $k => $v) {
                $stmt->bind_param('sss', $app, $k, $v);
                $stmt->execute();
            }
            $stmt->close();
        }

        // Seed initial placements once per app
        $seededCheck = $db->prepare("SELECT setting_value FROM `tbl_ad_settings` WHERE `app_key` = ? AND `setting_key` = 'placements_seeded' LIMIT 1");
        $alreadySeeded = false;
        if ($seededCheck) {
            $seededCheck->bind_param('s', $app);
            $seededCheck->execute();
            $seededRes = $seededCheck->get_result();
            if ($seededRes && ($sRow = $seededRes->fetch_assoc())) {
                $alreadySeeded = ($sRow['setting_value'] === '1');
            }
            $seededCheck->close();
        }

        if (!$alreadySeeded) {
            $countRes = $db->query("SELECT COUNT(*) AS c FROM `tbl_ad_placements` WHERE `app_key` = '" . $db->real_escape_string($app) . "'");
            $existingCount = $countRes ? (int) ($countRes->fetch_assoc()['c'] ?? 0) : 0;
            if ($existingCount === 0) {
                $seedPlacements = $app === 'market'
                    ? [
                        ['me', 'bottom', 'banner', 'Me Tab Bottom Banner', 1],
                        ['settings', 'bottom', 'banner', 'App Preferences Bottom Banner', 1],
                    ]
                    : [
                        ['business', 'bottom', 'banner', 'Business Tab Bottom Banner', 1],
                        ['settings', 'bottom', 'banner', 'App Preferences Bottom Banner', 1],
                        ['home', 'bottom', 'banner', 'Dashboard Bottom Banner', 1],
                        ['products', 'bottom', 'banner', 'Products Bottom Banner', 1],
                        ['orders', 'bottom', 'banner', 'Orders Bottom Banner', 1],
                    ];
                $pStmt = $db->prepare("INSERT INTO `tbl_ad_placements` (`app_key`, `screen_key`, `position`, `format`, `label`, `is_active`, `sort_order`) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($pStmt) {
                    foreach ($seedPlacements as $idx => $p) {
                        $sort = ($idx + 1) * 10;
                        $pStmt->bind_param('sssssii', $app, $p[0], $p[1], $p[2], $p[3], $p[4], $sort);
                        $pStmt->execute();
                    }
                    $pStmt->close();
                }
            }
            $markStmt = $db->prepare("INSERT INTO `tbl_ad_settings` (`app_key`, `setting_key`, `setting_value`) VALUES (?, 'placements_seeded', '1') ON DUPLICATE KEY UPDATE `setting_value` = '1'");
            if ($markStmt) {
                $markStmt->bind_param('s', $app);
                $markStmt->execute();
                $markStmt->close();
            }
        }
    }

    $done = true;
}

function mubbi_ad_load_settings_map(mysqli $db, string $appKey): array
{
    $app = mubbi_ad_normalize_app($appKey);
    $settings = mubbi_ad_default_settings($app);
    $stmt = $db->prepare("SELECT `setting_key`, `setting_value` FROM `tbl_ad_settings` WHERE `app_key` = ?");
    if ($stmt) {
        $stmt->bind_param('s', $app);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
        $stmt->close();
    }
    return $settings;
}

function mubbi_ad_load_placements(mysqli $db, string $appKey): array
{
    $app = mubbi_ad_normalize_app($appKey);
    $rows = [];
    $stmt = $db->prepare("SELECT `id`, `app_key`, `screen_key`, `position`, `format`, `label`, `android_unit_id`, `ios_unit_id`, `repeat_every`, `is_active`, `sort_order` FROM `tbl_ad_placements` WHERE `app_key` = ? ORDER BY `sort_order` ASC, `id` ASC");
    if ($stmt) {
        $stmt->bind_param('s', $app);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $row['id'] = (int) $row['id'];
                $row['repeat_every'] = (int) $row['repeat_every'];
                $row['is_active'] = (int) $row['is_active'];
                $row['sort_order'] = (int) $row['sort_order'];
                $rows[] = $row;
            }
        }
        $stmt->close();
    }
    return $rows;
}

function mubbi_ad_get_admin_state(mysqli $db, string $appKey): array
{
    $app = mubbi_ad_normalize_app($appKey);
    mubbi_ad_ensure_schema($db);
    return [
        'app_key' => $app,
        'settings' => mubbi_ad_load_settings_map($db, $app),
        'placements' => mubbi_ad_load_placements($db, $app),
        'supported_screens' => mubbi_ad_supported_screens($app),
    ];
}

function mubbi_ad_build_client_config(mysqli $db, string $appKey): array
{
    $app = mubbi_ad_normalize_app($appKey);
    mubbi_ad_ensure_schema($db);
    $rows = mubbi_ad_load_settings_map($db, $app);
    $rawPlacements = mubbi_ad_load_placements($db, $app);

    $enabled = ($rows['ads_enabled'] ?? '1') === '1';
    $testMode = ($rows['test_mode'] ?? '1') === '1';
    $interstitialEnabled = ($rows['interstitial_enabled'] ?? '0') === '1';

    $bannerAndroid = $testMode ? MUBBI_TEST_BANNER_ANDROID : (trim($rows['banner_android_id'] ?? '') ?: MUBBI_TEST_BANNER_ANDROID);
    $bannerIos = $testMode ? MUBBI_TEST_BANNER_IOS : (trim($rows['banner_ios_id'] ?? '') ?: MUBBI_TEST_BANNER_IOS);
    $interstitialAndroid = $testMode ? MUBBI_TEST_INTERSTITIAL_ANDROID : (trim($rows['interstitial_android_id'] ?? '') ?: MUBBI_TEST_INTERSTITIAL_ANDROID);
    $interstitialIos = $testMode ? MUBBI_TEST_INTERSTITIAL_IOS : (trim($rows['interstitial_ios_id'] ?? '') ?: MUBBI_TEST_INTERSTITIAL_IOS);

    $screens = [];
    foreach (mubbi_ad_supported_screens($app) as $screenKey => $meta) {
        $screens[$screenKey] = ($rows['screen_' . $screenKey] ?? $meta['default_enabled']) === '1';
    }

    $placements = [];
    foreach ($rawPlacements as $p) {
        $format = ($p['format'] === 'interstitial') ? 'interstitial' : 'banner';
        $defaultAndroid = $format === 'interstitial' ? $interstitialAndroid : $bannerAndroid;
        $defaultIos = $format === 'interstitial' ? $interstitialIos : $bannerIos;

        $androidId = $testMode
            ? $defaultAndroid
            : (trim($p['android_unit_id']) !== '' ? trim($p['android_unit_id']) : $defaultAndroid);
        $iosId = $testMode
            ? $defaultIos
            : (trim($p['ios_unit_id']) !== '' ? trim($p['ios_unit_id']) : $defaultIos);

        $placements[] = [
            'id' => (int) $p['id'],
            'screen' => $p['screen_key'],
            'position' => $p['position'],
            'format' => $format,
            'label' => $p['label'],
            'enabled' => ((int) $p['is_active']) === 1,
            'android_id' => $androidId,
            'ios_id' => $iosId,
            'repeat_every' => (int) $p['repeat_every'],
        ];
    }

    return [
        'app_key' => $app,
        'enabled' => $enabled,
        'test_mode' => $testMode,
        'placement' => $rows['placement'] ?? 'end_of_screen',
        'banner' => [
            'enabled' => $enabled,
            'android_id' => $bannerAndroid,
            'ios_id' => $bannerIos,
        ],
        'interstitial' => [
            'enabled' => $enabled && $interstitialEnabled,
            'android_id' => $interstitialAndroid,
            'ios_id' => $interstitialIos,
        ],
        'screens' => $screens,
        'placements' => $placements,
    ];
}
