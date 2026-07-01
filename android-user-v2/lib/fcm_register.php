<?php
/**
 * FCM token storage: at most one row per (user_id, device_type).
 * Same user_id may have android_user (Market) and android_merchant (Merchant) — max 2 rows total.
 *
 * @param Auth $auth
 */

function mubbi_fcm_canonical_device_types(): array {
    return ['android_user', 'android_merchant'];
}

/**
 * @return string android_user|android_merchant
 */
function mubbi_normalize_fcm_device_type(string $deviceType): string {
    $d = strtolower(trim($deviceType));
    if (in_array($d, ['android_merchant', 'merchant'], true)) {
        return 'android_merchant';
    }
    return 'android_user';
}

/**
 * @param Auth $auth
 */
function mubbi_dedupe_fcm_rows_for_user_and_type($auth, string $userId, string $deviceType): void {
    $res = $auth->sqlSelect(
        'SELECT id FROM tbl_fcm_tokens WHERE user_id=? AND device_type=? ORDER BY id DESC',
        'ss',
        $userId,
        $deviceType
    );
    $keepId = null;
    $duplicateIds = [];
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            if ($keepId === null) {
                $keepId = $id;
            } else {
                $duplicateIds[] = $id;
            }
        }
    }
    foreach ($duplicateIds as $dupId) {
        $auth->sqlUpdate('DELETE FROM tbl_fcm_tokens WHERE id=?', 'i', $dupId);
    }
}

/**
 * Keep max 2 rows per user: one per canonical device_type. Does not remove the other app row.
 *
 * @param Auth $auth
 */
function mubbi_enforce_fcm_tokens_for_user($auth, string $userId): void {
    $userId = trim($userId);
    if ($userId === '') {
        return;
    }

    $all = $auth->sqlSelect('SELECT id, device_type FROM tbl_fcm_tokens WHERE user_id=? ORDER BY id DESC', 's', $userId);
    if (!$all || $all->num_rows < 1) {
        return;
    }

    $rows = [];
    while ($row = $all->fetch_assoc()) {
        $rows[] = $row;
    }

    foreach ($rows as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }
        $raw = (string) ($row['device_type'] ?? '');
        $canonical = mubbi_normalize_fcm_device_type($raw);
        if ($raw !== $canonical) {
            $auth->sqlUpdate('UPDATE tbl_fcm_tokens SET device_type=? WHERE id=?', 'si', $canonical, $id);
        }
    }

    foreach (mubbi_fcm_canonical_device_types() as $type) {
        mubbi_dedupe_fcm_rows_for_user_and_type($auth, $userId, $type);
    }

    $unknown = $auth->sqlSelect(
        "SELECT id FROM tbl_fcm_tokens WHERE user_id=? AND device_type NOT IN ('android_user','android_merchant')",
        's',
        $userId
    );
    if ($unknown && $unknown->num_rows > 0) {
        while ($row = $unknown->fetch_assoc()) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $auth->sqlUpdate('DELETE FROM tbl_fcm_tokens WHERE id=?', 'i', $id);
            }
        }
    }
}

function mubbi_register_fcm_token($auth, string $userId, string $fcmToken, string $deviceType): bool {
    $userId = trim($userId);
    $fcmToken = trim($fcmToken);
    $deviceType = mubbi_normalize_fcm_device_type($deviceType);

    if ($userId === '' || $fcmToken === '') {
        return false;
    }

    $now = time();
    mubbi_dedupe_fcm_rows_for_user_and_type($auth, $userId, $deviceType);

    $res = $auth->sqlSelect(
        'SELECT id FROM tbl_fcm_tokens WHERE user_id=? AND device_type=? ORDER BY id DESC LIMIT 1',
        'ss',
        $userId,
        $deviceType
    );
    $keepId = null;
    if ($res && $res->num_rows > 0) {
        $keepId = (int) ($res->fetch_assoc()['id'] ?? 0);
    }

    $ok = false;
    if ($keepId > 0) {
        $ok = $auth->sqlUpdate(
            'UPDATE tbl_fcm_tokens SET fcm_token=?, updated=? WHERE id=?',
            'sii',
            $fcmToken,
            $now,
            $keepId
        ) === true;
    } else {
        $ok = $auth->sqlInsert(
            'INSERT INTO tbl_fcm_tokens (user_id, fcm_token, device_type, created, updated) VALUES (?,?,?,?,?)',
            'sssii',
            $userId,
            $fcmToken,
            $deviceType,
            $now,
            $now
        ) !== -1;
    }

    if ($ok) {
        mubbi_enforce_fcm_tokens_for_user($auth, $userId);
    }

    return $ok;
}

/**
 * @param Auth $auth
 */
function mubbi_dedupe_all_fcm_tokens($auth): int {
    $C = $auth->connect();
    if ($C === false) {
        return 0;
    }
    $users = $C->query('SELECT DISTINCT user_id FROM tbl_fcm_tokens');
    if ($users && $users->num_rows > 0) {
        while ($row = $users->fetch_assoc()) {
            $uid = trim((string) ($row['user_id'] ?? ''));
            if ($uid !== '') {
                mubbi_enforce_fcm_tokens_for_user($auth, $uid);
            }
        }
    }
    $sql = 'DELETE t1 FROM tbl_fcm_tokens t1
        INNER JOIN tbl_fcm_tokens t2
        ON t1.user_id = t2.user_id AND t1.device_type = t2.device_type AND t1.id < t2.id';
    $deleted = 0;
    if ($C->query($sql)) {
        $deleted = (int) $C->affected_rows;
    }
    return $deleted;
}
