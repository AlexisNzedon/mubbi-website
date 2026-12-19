<?php
ob_start();

error_reporting(0);
ini_set('display_errors', '0');

header('Content-Type: application/json');

require_once __DIR__ . '/../assets/php/config.php';
require_once __DIR__ . '/../assets/php/Templates.php';
require_once __DIR__ . '/../assets/php/Setting.php';
require_once __DIR__ . '/../assets/php/Connection.php';
require_once __DIR__ . '/../../asset/php/ad_config_helper.php';

ob_end_clean();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conn = new Connection();
$db = $conn->connect();
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

mubbi_ad_ensure_schema($db);

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$appKey = mubbi_ad_normalize_app($_POST['app_key'] ?? $_GET['app_key'] ?? 'merchant');

if ($action === 'get_ad_settings') {
    if ($ok && $isActive === 1) {
        $screenSettingKey = 'screen_' . $screenKey;
        $one = '1';
        $sStmt = $db->prepare(
            "INSERT INTO `tbl_ad_settings` (`app_key`, `setting_key`, `setting_value`) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)"
        );
        if ($sStmt) {
            $sStmt->bind_param('sss', $appKey, $screenSettingKey, $one);
            $sStmt->execute();
            $sStmt->close();
        }
    }

    $state = mubbi_ad_get_admin_state($db, $appKey);
    echo json_encode(['success' => true] + $state);
    exit;
}

if ($action === 'save_ad_settings') {
    $keys = [
        'ads_enabled',
        'test_mode',
        'placement',
        'banner_android_id',
        'banner_ios_id',
        'interstitial_enabled',
        'interstitial_android_id',
        'interstitial_ios_id',
    ];
    foreach (mubbi_ad_supported_screens($appKey) as $screenKey => $_meta) {
        $keys[] = 'screen_' . $screenKey;
    }

    $success = true;
    $stmt = $db->prepare(
        "INSERT INTO `tbl_ad_settings` (`app_key`, `setting_key`, `setting_value`) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)"
    );
    if ($stmt) {
        foreach ($keys as $key) {
            if (!isset($_POST[$key])) {
                continue;
            }
            $val = trim((string) $_POST[$key]);
            $stmt->bind_param('sss', $appKey, $key, $val);
            if (!$stmt->execute()) {
                $success = false;
            }
        }
        $stmt->close();
    } else {
        $success = false;
    }

    if ($ok && $isActive === 1) {
        $screenSettingKey = 'screen_' . $screenKey;
        $one = '1';
        $sStmt = $db->prepare(
            "INSERT INTO `tbl_ad_settings` (`app_key`, `setting_key`, `setting_value`) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)"
        );
        if ($sStmt) {
            $sStmt->bind_param('sss', $appKey, $screenSettingKey, $one);
            $sStmt->execute();
            $sStmt->close();
        }
    }

    $state = mubbi_ad_get_admin_state($db, $appKey);
    echo json_encode([
        'success' => $success,
        'message' => $success ? 'Settings saved' : 'Failed to save some settings',
    ] + $state);
    exit;
}

if ($action === 'save_placement') {
    $id = (int) ($_POST['id'] ?? 0);
    $screenKey = trim((string) ($_POST['screen_key'] ?? ''));
    $position = trim((string) ($_POST['position'] ?? 'bottom'));
    $format = trim((string) ($_POST['format'] ?? 'banner'));
    $label = trim((string) ($_POST['label'] ?? ''));
    $androidUnitId = trim((string) ($_POST['android_unit_id'] ?? ''));
    $iosUnitId = trim((string) ($_POST['ios_unit_id'] ?? ''));
    $repeatEvery = max(0, (int) ($_POST['repeat_every'] ?? 0));
    $isActive = ((string) ($_POST['is_active'] ?? '1') === '1') ? 1 : 0;
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);

    $supportedScreens = mubbi_ad_supported_screens($appKey);
    if (!isset($supportedScreens[$screenKey])) {
        echo json_encode(['success' => false, 'message' => 'Invalid screen selected for this app']);
        exit;
    }

    $allowedPositions = ['top', 'inline', 'bottom', 'sticky'];
    if (!in_array($position, $allowedPositions, true)) {
        $position = 'bottom';
    }
    if (!in_array($format, ['banner', 'interstitial'], true)) {
        $format = 'banner';
    }
    if ($label === '') {
        $label = $supportedScreens[$screenKey]['label'] . ' (' . ucfirst($position) . ')';
    }

    $ok = false;
    if ($id > 0) {
        $stmt = $db->prepare(
            "UPDATE `tbl_ad_placements`
             SET `screen_key` = ?, `position` = ?, `format` = ?, `label` = ?,
                 `android_unit_id` = ?, `ios_unit_id` = ?, `repeat_every` = ?, `is_active` = ?, `sort_order` = ?
             WHERE `id` = ? AND `app_key` = ?"
        );
        if ($stmt) {
            $stmt->bind_param(
                'ssssssiiiis',
                $screenKey,
                $position,
                $format,
                $label,
                $androidUnitId,
                $iosUnitId,
                $repeatEvery,
                $isActive,
                $sortOrder,
                $id,
                $appKey
            );
            $ok = $stmt->execute();
            $stmt->close();
        }
    } else {
        $stmt = $db->prepare(
            "INSERT INTO `tbl_ad_placements`
             (`app_key`, `screen_key`, `position`, `format`, `label`, `android_unit_id`, `ios_unit_id`, `repeat_every`, `is_active`, `sort_order`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        if ($stmt) {
            $stmt->bind_param(
                'sssssssiii',
                $appKey,
                $screenKey,
                $position,
                $format,
                $label,
                $androidUnitId,
                $iosUnitId,
                $repeatEvery,
                $isActive,
                $sortOrder
            );
            $ok = $stmt->execute();
            $stmt->close();
        }
    }

    if ($ok && $isActive === 1) {
        $screenSettingKey = 'screen_' . $screenKey;
        $one = '1';
        $sStmt = $db->prepare(
            "INSERT INTO `tbl_ad_settings` (`app_key`, `setting_key`, `setting_value`) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)"
        );
        if ($sStmt) {
            $sStmt->bind_param('sss', $appKey, $screenSettingKey, $one);
            $sStmt->execute();
            $sStmt->close();
        }
    }

    $state = mubbi_ad_get_admin_state($db, $appKey);
    echo json_encode([
        'success' => $ok,
        'message' => $ok ? ($id > 0 ? 'Placement updated' : 'Placement created') : 'Failed to save placement',
    ] + $state);
    exit;
}

if ($action === 'toggle_placement') {
    $id = (int) ($_POST['id'] ?? 0);
    $isActive = ((string) ($_POST['is_active'] ?? '0') === '1') ? 1 : 0;
    $ok = false;
    if ($id > 0) {
        $stmt = $db->prepare("UPDATE `tbl_ad_placements` SET `is_active` = ? WHERE `id` = ? AND `app_key` = ?");
        if ($stmt) {
            $stmt->bind_param('iis', $isActive, $id, $appKey);
            $ok = $stmt->execute();
            $stmt->close();
        }
    }
    if ($ok && $isActive === 1) {
        $screenSettingKey = 'screen_' . $screenKey;
        $one = '1';
        $sStmt = $db->prepare(
            "INSERT INTO `tbl_ad_settings` (`app_key`, `setting_key`, `setting_value`) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)"
        );
        if ($sStmt) {
            $sStmt->bind_param('sss', $appKey, $screenSettingKey, $one);
            $sStmt->execute();
            $sStmt->close();
        }
    }

    $state = mubbi_ad_get_admin_state($db, $appKey);
    echo json_encode([
        'success' => $ok,
        'message' => $ok ? 'Placement status updated' : 'Failed to update placement',
    ] + $state);
    exit;
}

if ($action === 'delete_placement') {
    $id = (int) ($_POST['id'] ?? 0);
    $ok = false;
    if ($id > 0) {
        $stmt = $db->prepare("DELETE FROM `tbl_ad_placements` WHERE `id` = ? AND `app_key` = ?");
        if ($stmt) {
            $stmt->bind_param('is', $id, $appKey);
            $ok = $stmt->execute();
            $stmt->close();
        }
    }
    if ($ok && $isActive === 1) {
        $screenSettingKey = 'screen_' . $screenKey;
        $one = '1';
        $sStmt = $db->prepare(
            "INSERT INTO `tbl_ad_settings` (`app_key`, `setting_key`, `setting_value`) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)"
        );
        if ($sStmt) {
            $sStmt->bind_param('sss', $appKey, $screenSettingKey, $one);
            $sStmt->execute();
            $sStmt->close();
        }
    }

    $state = mubbi_ad_get_admin_state($db, $appKey);
    echo json_encode([
        'success' => $ok,
        'message' => $ok ? 'Placement deleted' : 'Failed to delete placement',
    ] + $state);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
