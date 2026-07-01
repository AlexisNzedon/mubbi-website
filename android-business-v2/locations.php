<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

/**
 * @return array<int, array<string, mixed>>
 */
function merchant_locations_list(Auth $auth, MerchantHelpers $helpers, string $userId): array
{
    $list = [];
    $seen = [];
    $bizIds = $helpers->businessIdsForUser($userId);

    $hasIsPrimary = false;
    if ($helpers->tableExists('tbl_business_location')) {
        $conn = $auth->connect();
        if ($conn) {
            $colChk = $conn->query("SHOW COLUMNS FROM tbl_business_location LIKE 'is_primary'");
            $hasIsPrimary = $colChk && $colChk->num_rows > 0;
        }
    }

    if ($helpers->tableExists('tbl_business_location') && count($bizIds) > 0) {
        $selectSql = $hasIsPrimary
            ? 'SELECT location,state,lga,town,address,status,is_primary FROM tbl_business_location WHERE business=? ORDER BY status DESC, location ASC'
            : 'SELECT location,state,lga,town,address,status FROM tbl_business_location WHERE business=? ORDER BY status DESC, location ASC';
        foreach ($bizIds as $bid) {
            if ($bid === '') {
                continue;
            }
            $res = $auth->sqlSelect(
                $selectSql,
                's',
                $bid
            );
            if (!$res) {
                continue;
            }
            while ($row = $res->fetch_assoc()) {
                $locId = $row['location'] ?? '';
                if ($locId === '' || isset($seen[$locId])) {
                    continue;
                }
                $seen[$locId] = true;
                $list[] = [
                    'location' => $locId,
                    'state' => $row['state'] ?? '',
                    'lga' => $row['lga'] ?? '',
                    'town' => $row['town'] ?? '',
                    'address' => $row['address'] ?? '',
                    'status' => (int) ($row['status'] ?? 1),
                    'is_primary' => $hasIsPrimary ? (int) ($row['is_primary'] ?? 0) : 0,
                ];
            }
        }
    }

    if (count($list) > 0) {
        return $list;
    }

    foreach ($bizIds as $bid) {
        $shops = $auth->getData(true, 'tbl_shop', ['business' => $bid]);
        if ($shops === false) {
            continue;
        }
        foreach ($shops as $s) {
            $shopId = $s['shop'] ?? '';
            if ($shopId === '' || isset($seen[$shopId])) {
                continue;
            }
            $seen[$shopId] = true;
            $list[] = [
                'location' => $shopId,
                'state' => $s['state'] ?? '',
                'lga' => $s['lga'] ?? '',
                'town' => $s['town'] ?? '',
                'address' => $s['address'] ?? '',
                'status' => (int) ($s['status'] ?? 1),
                'is_primary' => count($list) === 0 ? 1 : 0,
                'legacy_shop' => true,
            ];
        }
    }

    if (count($list) === 0) {
        $shops = $auth->getData(true, 'tbl_shop', ['user' => $userId]);
        if ($shops !== false) {
            foreach ($shops as $s) {
                $shopId = $s['shop'] ?? '';
                if ($shopId === '' || isset($seen[$shopId])) {
                    continue;
                }
                $seen[$shopId] = true;
                $list[] = [
                    'location' => $shopId,
                    'state' => $s['state'] ?? '',
                    'lga' => $s['lga'] ?? '',
                    'town' => $s['town'] ?? '',
                    'address' => $s['address'] ?? '',
                    'status' => (int) ($s['status'] ?? 1),
                    'is_primary' => count($list) === 0 ? 1 : 0,
                    'legacy_shop' => true,
                ];
            }
        }
    }

    return $list;
}

function merchant_json_response(array $payload): void
{
    $flags = JSON_UNESCAPED_UNICODE;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    echo json_encode($payload, $flags);
}

function merchant_find_location_by_place(Auth $auth, string $businessId, string $state, string $lga, string $town): ?string
{
    if ($town === '') {
        $res = $auth->sqlSelect(
            'SELECT location FROM tbl_business_location WHERE business=? AND state=? AND lga=? AND (town IS NULL OR town="") LIMIT 1',
            'sss',
            $businessId,
            $state,
            $lga
        );
    } else {
        $res = $auth->sqlSelect(
            'SELECT location FROM tbl_business_location WHERE business=? AND state=? AND lga=? AND town=? LIMIT 1',
            'ssss',
            $businessId,
            $state,
            $lga,
            $town
        );
    }
    if ($res && ($row = $res->fetch_assoc())) {
        return $row['location'] ?? null;
    }
    return null;
}

function merchant_v2_insert_location(
    mysqli $conn,
    Auth $auth,
    string $locId,
    string $businessId,
    string $state,
    string $lga,
    string $town,
    string $address,
    int $now
): bool {
    if ($town === '') {
        $stmt = $conn->prepare(
            'INSERT INTO tbl_business_location(location,business,state,lga,town,address,status,created,updated) VALUES (?,?,?,?,NULL,?,1,?,?)'
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('sssssii', $locId, $businessId, $state, $lga, $address, $now, $now);
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO tbl_business_location(location,business,state,lga,town,address,status,created,updated) VALUES (?,?,?,?,?,?,1,?,?)'
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ssssssii', $locId, $businessId, $state, $lga, $town, $address, $now, $now);
    }
    $ok = $stmt->execute();
    if (!$ok) {
        error_log('tbl_business_location insert: ' . $stmt->error . ' (errno ' . $conn->errno . ')');
    }
    $stmt->close();
    return $ok;
}

function merchant_set_primary_location_if_needed(Auth $auth, $conn, ?array $biz, string $businessId, string $locId): void
{
    if (!$conn || !is_array($biz)) {
        return;
    }
    $chk = $conn->query("SHOW COLUMNS FROM tbl_business LIKE 'primary_location'");
    if (!$chk || $chk->num_rows === 0) {
        return;
    }
    if (!empty($biz['primary_location'])) {
        return;
    }
    $auth->sqlUpdate('UPDATE tbl_business SET primary_location=? WHERE business=?', 'ss', $locId, $businessId);
}

/**
 * Create a business location (v2 table, or legacy tbl_shop fallback).
 *
 * @return array{error:bool,message?:string,location?:string,legacy_shop?:bool}
 */
function merchant_create_location(
    Auth $auth,
    MerchantHelpers $helpers,
    string $userId,
    string $businessId,
    ?array $biz,
    string $state,
    string $lga,
    string $town,
    string $address
): array {
    $town = trim($town);
    $address = $address !== '' ? $address : '—';
    $now = time();
    $phone = is_array($biz) ? ($biz['phone'] ?? '') : '';
    $v2Error = '';

    if ($helpers->tableExists('tbl_business_location')) {
        $conn = $auth->connect();
        if ($conn) {
            $existing = merchant_find_location_by_place($auth, $businessId, $state, $lga, $town);
            if ($existing !== null && $existing !== '') {
                return ['error' => false, 'location' => $existing, 'already_exists' => true];
            }
            $locId = 'LOC-' . rand(11111111111, 99999999999);
            if (merchant_v2_insert_location($conn, $auth, $locId, $businessId, $state, $lga, $town, $address, $now)) {
                merchant_set_primary_location_if_needed($auth, $conn, $biz, $businessId, $locId);
                return ['error' => false, 'location' => $locId];
            }
            if ($conn->errno === 1062) {
                $dup = merchant_find_location_by_place($auth, $businessId, $state, $lga, $town);
                if ($dup !== null && $dup !== '') {
                    return ['error' => false, 'location' => $dup, 'already_exists' => true];
                }
            }
            $v2Error = $conn->error !== '' ? $conn->error : 'insert failed';
        } else {
            $v2Error = 'database connection failed';
        }
    } else {
        $v2Error = 'tbl_business_location not in API database (' . DB_DATABASE . ')';
    }

    $conn = $auth->connect();
    if (!$conn) {
        return ['error' => true, 'message' => 'Database connection failed'];
    }

    $shopId = 'SHP-' . rand(11111111111, 99999999999);
    $stmt = $conn->prepare(
        'INSERT INTO tbl_shop(shop,user,business,state,lga,town,address,phone,status,created,updated) VALUES (?,?,?,?,?,?,?,?,1,?,?)'
    );
    if (!$stmt) {
        return ['error' => true, 'message' => 'Could not prepare shop location: ' . $conn->error];
    }
    $stmt->bind_param('ssssssssii', $shopId, $userId, $businessId, $state, $lga, $town, $address, $phone, $now, $now);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        $msg = 'Could not save location';
        if ($v2Error !== '') {
            $msg .= ' (v2: ' . $v2Error . ')';
        }
        if ($err !== '') {
            $msg .= ' (shop: ' . $err . ')';
        }
        return ['error' => true, 'message' => $msg];
    }
    $stmt->close();

    return ['error' => false, 'location' => $shopId, 'legacy_shop' => true];
}

/**
 * @return array{error:bool,message?:string}
 */
function merchant_update_location_row(
    Auth $auth,
    MerchantHelpers $helpers,
    string $businessId,
    string $userId,
    string $locId,
    string $state,
    string $lga,
    string $town,
    string $address
): array {
    $town = $town !== '' ? $town : '';
    $address = $address !== '' ? $address : '—';
    $now = time();

    if (stripos($locId, 'SHP-') === 0) {
        $conn = $auth->connect();
        if (!$conn) {
            return ['error' => true, 'message' => 'Database connection failed'];
        }
        $stmt = $conn->prepare(
            'UPDATE tbl_shop SET state=?,lga=?,town=?,address=?,updated=? WHERE shop=? AND user=?'
        );
        if (!$stmt) {
            return ['error' => true, 'message' => 'Update failed'];
        }
        $stmt->bind_param('ssssiss', $state, $lga, $town, $address, $now, $locId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return ['error' => !$ok, 'message' => $ok ? 'Updated' : 'Update failed'];
    }

    if ($helpers->tableExists('tbl_business_location')) {
        $conn = $auth->connect();
        if ($conn) {
            if ($town === '') {
                $stmt = $conn->prepare(
                    'UPDATE tbl_business_location SET state=?,lga=?,town=NULL,address=?,updated=? WHERE location=? AND business=?'
                );
                if ($stmt) {
                    $stmt->bind_param('sssiss', $state, $lga, $address, $now, $locId, $businessId);
                }
            } else {
                $stmt = $conn->prepare(
                    'UPDATE tbl_business_location SET state=?,lga=?,town=?,address=?,updated=? WHERE location=? AND business=?'
                );
                if ($stmt) {
                    $stmt->bind_param('ssssiss', $state, $lga, $town, $address, $now, $locId, $businessId);
                }
            }
            if (isset($stmt) && $stmt) {
                $ok = $stmt->execute();
                $affected = $stmt->affected_rows;
                $stmt->close();
                if ($ok && $affected > 0) {
                    return ['error' => false];
                }
                if ($ok && $affected === 0) {
                    return ['error' => true, 'message' => 'Location not found in ' . DB_DATABASE];
                }
                return ['error' => true, 'message' => 'Update failed: ' . $conn->error];
            }
            return ['error' => true, 'message' => 'Update failed: ' . $conn->error];
        }
    }

    return ['error' => true, 'message' => 'Location table not available in ' . DB_DATABASE];
}

/**
 * @return array{error:bool,message?:string}
 */
function merchant_set_location_status(
    Auth $auth,
    MerchantHelpers $helpers,
    string $businessId,
    string $userId,
    string $locId,
    int $status
): array {
    $now = time();
    if (stripos($locId, 'SHP-') === 0) {
        $conn = $auth->connect();
        if (!$conn) {
            return ['error' => true, 'message' => 'Failed'];
        }
        $stmt = $conn->prepare('UPDATE tbl_shop SET status=?,updated=? WHERE shop=? AND user=?');
        if (!$stmt) {
            return ['error' => true, 'message' => 'Failed'];
        }
        $stmt->bind_param('iiss', $status, $now, $locId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return ['error' => !$ok, 'message' => $ok ? 'Status updated' : 'Failed'];
    }

    if ($helpers->tableExists('tbl_business_location')) {
        $ok = $auth->sqlUpdate(
            'UPDATE tbl_business_location SET status=?,updated=? WHERE location=? AND business=?',
            'iiss',
            $status,
            $now,
            $locId,
            $businessId
        );
        return ['error' => $ok === false, 'message' => $ok === false ? 'Failed' : 'Status updated'];
    }

    return ['error' => true, 'message' => 'Failed'];
}

$type = $_POST['type'] ?? $_POST['action'] ?? '';
$userId = $auth->XSS($_POST['user_id'] ?? '');
if ($userId === '') {
    merchant_json_response(['error' => true, 'message' => 'user_id required']);
    exit;
}

$helpers = new MerchantHelpers($auth);
$primary = $helpers->primaryBusinessForUser($userId);
$businessId = is_array($primary) ? ($primary['business'] ?? '') : '';
if ($businessId === '') {
    $biz = $auth->getData(false, 'tbl_business', ['user' => $userId]);
    $businessId = is_array($biz) ? ($biz['business'] ?? '') : '';
}

if ($type === 'list') {
    try {
        $list = merchant_locations_list($auth, $helpers, $userId);
        merchant_json_response(['error' => false, 'locations' => $list]);
    } catch (Throwable $e) {
        error_log('locations.php list: ' . $e->getMessage());
        merchant_json_response(['error' => false, 'locations' => []]);
    }
    exit;
}

if ($businessId === '') {
    merchant_json_response(['error' => true, 'message' => 'Create a business first']);
    exit;
}

$biz = $auth->getData(false, 'tbl_business', ['business' => $businessId]);

if ($type === 'create') {
    $state = $auth->XSS($_POST['state'] ?? '');
    $lga = $auth->XSS($_POST['lga'] ?? '');
    if ($state === '' || $lga === '') {
        merchant_json_response(['error' => true, 'message' => 'State and LGA are required']);
        exit;
    }
    $town = $auth->XSS($_POST['town'] ?? '');
    $address = $auth->XSS($_POST['address'] ?? '');
    $result = merchant_create_location($auth, $helpers, $userId, $businessId, is_array($biz) ? $biz : null, $state, $lga, $town, $address);
    merchant_json_response($result);
    exit;
}

if ($type === 'update') {
    $locId = $auth->XSS($_POST['location'] ?? '');
    $state = $auth->XSS($_POST['state'] ?? '');
    $lga = $auth->XSS($_POST['lga'] ?? '');
    $town = $auth->XSS($_POST['town'] ?? '');
    $address = $auth->XSS($_POST['address'] ?? '');
    if ($locId === '') {
        merchant_json_response(['error' => true, 'message' => 'Location id required']);
        exit;
    }
    $result = merchant_update_location_row($auth, $helpers, $businessId, $userId, $locId, $state, $lga, $town, $address);
    merchant_json_response($result);
    exit;
}

if ($type === 'set-status') {
    $locId = $auth->XSS($_POST['location'] ?? '');
    $status = (int) ($_POST['status'] ?? 0);
    $result = merchant_set_location_status($auth, $helpers, $businessId, $userId, $locId, $status);
    merchant_json_response($result);
    exit;
}

merchant_json_response(['error' => true, 'message' => 'Unknown type']);
