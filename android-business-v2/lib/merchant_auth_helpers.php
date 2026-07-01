<?php
/**
 * Shared helpers for android-business-v2/auth.php
 *
 * @param Auth $auth
 */
function mubbi_find_user_by_email($auth, string $email): ?array {
    $email = strtolower(trim($email));
    if ($email === '') {
        return null;
    }
    $res = $auth->sqlSelect('SELECT * FROM tbl_user WHERE LOWER(email)=? LIMIT 1', 's', $email);
    if ($res && $res->num_rows === 1) {
        return $res->fetch_assoc();
    }
    $row = $auth->getData(false, 'tbl_user', ['email' => $email]);
    return is_array($row) ? $row : null;
}

function mubbi_email_from_id_token(string $idToken): string {
    $idToken = trim($idToken);
    if ($idToken === '') {
        return '';
    }
    $parts = explode('.', $idToken);
    if (count($parts) < 2) {
        return '';
    }
    $b64 = strtr($parts[1], '-_', '+/');
    $pad = strlen($b64) % 4;
    if ($pad > 0) {
        $b64 .= str_repeat('=', 4 - $pad);
    }
    $raw = base64_decode($b64, true);
    if ($raw === false) {
        return '';
    }
    $payload = json_decode($raw, true);
    if (!is_array($payload) || empty($payload['email'])) {
        return '';
    }
    return strtolower(trim((string) $payload['email']));
}
