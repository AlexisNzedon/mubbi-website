<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/lib/merchant_auth_helpers.php';

$helpers = new MerchantHelpers($auth);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

try {

$type = $_POST['type'] ?? $_POST['action'] ?? '';

if ($type === 'create-account') {
    $errors = [];
    if (!isset($_POST['firstname']) || !preg_match('/^[a-zA-Z ]+$/', $_POST['firstname'])) {
        $errors[] = 'Invalid first name.';
    }
    if (!isset($_POST['lastname']) || !preg_match('/^[a-zA-Z ]+$/', $_POST['lastname'])) {
        $errors[] = 'Invalid last name.';
    }
    if (!isset($_POST['email']) || !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email.';
    }
    if (!isset($_POST['phone']) || !preg_match('/^[0-9]{10,11}$/', preg_replace('/\D/', '', (string) $_POST['phone']))) {
        $errors[] = 'Invalid phone.';
    }
    if (!isset($_POST['pass']) || strlen($_POST['pass']) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if (($_POST['cpass'] ?? '') !== ($_POST['pass'] ?? '')) {
        $errors[] = 'Passwords do not match.';
    }
    if (count($errors) > 0) {
        echo json_encode(['error' => true, 'message' => $errors[0]]);
        exit;
    }
    $email = strtolower(trim($_POST['email']));
    $phone = preg_replace('/\D/', '', (string) ($_POST['phone'] ?? ''));
    if ($auth->getData('email', 'tbl_user', ['email' => $email]) !== false) {
        echo json_encode(['error' => true, 'message' => 'Account with email already exists']);
        exit;
    }
    if ($auth->getData('phone', 'tbl_user', ['phone' => $phone]) !== false) {
        echo json_encode(['error' => true, 'message' => 'Account with phone number already exists']);
        exit;
    }
    $hashed = password_hash($_POST['pass'], PASSWORD_DEFAULT);
    $token = (string) rand(111111, 999999);
    $uid = 'UID-' . rand(11111111111, 99999999999);
    $accType = 'business';
    $sql = $auth->sqlInsert(
        'INSERT INTO tbl_user(acc_type,unique_id,first_name,last_name,email,phone,token,password,account_status,date_created) VALUES (?,?,?,?,?,?,?,?,0,?)',
        'sssssssss',
        $accType,
        $uid,
        trim($_POST['firstname']),
        trim($_POST['lastname']),
        $email,
        $phone,
        $token,
        $hashed,
        time()
    );
    if ($sql === -1) {
        echo json_encode(['error' => true, 'message' => 'Failed to create account.']);
        exit;
    }
    $auth->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,1,1,1,1,NULL,NULL,NULL,NULL)', 's', $uid);
    if (!empty(trim($_POST['referral_code'] ?? ''))) {
        $referralCode = $auth->XSS(trim($_POST['referral_code']));
        try {
            $marketer = $auth->getData(false, 'tbl_marketer', ['referral_code' => $referralCode, 'status' => 1]);
            if ($marketer && !empty($marketer['marketer_id'])) {
                $auth->sqlInsert(
                    'INSERT INTO tbl_marketer_referrals(marketer_id,merchant_user_id,created_at) VALUES (?,?,?)',
                    'ssi',
                    $marketer['marketer_id'],
                    $uid,
                    time()
                );
            }
        } catch (Throwable $referralErr) {
            error_log('create-account referral link failed: ' . $referralErr->getMessage());
        }
    }
    try {
        $auth->_registration(['user_email' => $email, 'token' => $token, 'firstname' => trim($_POST['firstname'])]);
    } catch (Throwable $mailErr) {
        error_log('create-account verification email failed: ' . $mailErr->getMessage());
    }
    echo json_encode([
        'error' => false,
        'message' => 'Account created successfully.',
        'type' => $accType,
        'user_id' => $uid,
        'acc_status' => 0,
    ]);
    exit;
}

if ($type === 'login') {
    $email = strtolower(trim($auth->XSS($_POST['email'] ?? '')));
    $password = $_POST['password'] ?? $_POST['pass'] ?? '';
    $res = $auth->sqlSelect('SELECT * FROM tbl_user WHERE LOWER(email)=?', 's', $email);
    if (!$res || $res->num_rows !== 1) {
        echo json_encode(['error' => true, 'msg' => 'Account not found.']);
        exit;
    }
    $user = $res->fetch_assoc();
    if ((int) $user['account_status'] === 2) {
        echo json_encode(['error' => true, 'msg' => 'Account closed. Contact support.']);
        exit;
    }
    if (!password_verify($password, $user['password'])) {
        echo json_encode(['error' => true, 'msg' => 'Incorrect username or password.']);
        exit;
    }
    if ($user['acc_type'] === 'business') {
        echo json_encode($helpers->userSessionPayload($user, 'business'));
        exit;
    }
    echo json_encode([
        'error' => false,
        'message' => 'Personal account detected. Please upgrade to a business account.',
        'type' => 'personal',
        'user_id' => $user['unique_id'],
        'user_email' => $user['email'],
        'firstname' => $user['first_name'],
        'lastname' => $user['last_name'],
    ]);
    exit;
}

if ($type === 'convert') {
    $userId = $auth->XSS($_POST['user_id'] ?? '');
    $email = $auth->XSS($_POST['email'] ?? '');
    $ok = $auth->sqlUpdate('UPDATE tbl_user SET acc_type=? WHERE unique_id=? AND email=?', 'sss', 'business', $userId, $email);
    if ($ok === -1) {
        echo json_encode(['error' => true, 'message' => 'Failed to convert account.']);
        exit;
    }
    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
    echo json_encode($helpers->userSessionPayload($user, 'business'));
    exit;
}

if ($type === 'activate-account') {
    $userId = $auth->XSS($_POST['user_id'] ?? '');
    $code = $auth->XSS($_POST['code'] ?? $_POST['token'] ?? '');
    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
    if ($user === false || (string) $user['token'] !== $code) {
        echo json_encode(['error' => true, 'msg' => 'Invalid verification code.']);
        exit;
    }
    $auth->sqlUpdate('UPDATE tbl_user SET account_status=1 WHERE unique_id=?', 's', $userId);
    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
    echo json_encode($helpers->userSessionPayload($user, $user['acc_type'] === 'business' ? 'business' : 'personal'));
    exit;
}

if ($type === 'resend-code') {
    $userId = $auth->XSS($_POST['user_id'] ?? '');
    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
    if ($user === false) {
        echo json_encode(['error' => true, 'msg' => 'User not found.']);
        exit;
    }
    if ((int) ($user['account_status'] ?? 0) === 1) {
        echo json_encode(['error' => true, 'msg' => 'Account is already verified.']);
        exit;
    }
    $token = (string) rand(111111, 999999);
    $auth->sqlUpdate('UPDATE tbl_user SET token=? WHERE unique_id=?', 'ss', $token, $userId);
    $auth->_registration(['user_email' => $user['email'], 'token' => $token, 'firstname' => $user['first_name']]);
    echo json_encode(['error' => false, 'msg' => 'Verification code sent.']);
    exit;
}

if ($type === 'forgot-password') {
    $email = strtolower(trim($auth->XSS($_POST['email'] ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['error' => true, 'msg' => 'Invalid email.']);
        exit;
    }
    $res = $auth->sqlSelect('SELECT * FROM tbl_user WHERE LOWER(email)=?', 's', $email);
    if (!$res || $res->num_rows !== 1) {
        echo json_encode(['error' => true, 'msg' => 'No account associated with this email.']);
        exit;
    }
    $user = $res->fetch_assoc();
    $token = $auth->merchantSetPasswordResetToken($email);
    if ($token === false) {
        echo json_encode(['error' => true, 'msg' => 'Could not send reset code. Try again.']);
        exit;
    }
    $sent = $auth->_merchant_password_reset_code([
        'user_email' => $user['email'],
        'firstname' => $user['first_name'],
        'token' => $token,
    ]);
    if (!$sent) {
        echo json_encode(['error' => true, 'msg' => 'Could not send email. Try again later.']);
        exit;
    }
    echo json_encode(['error' => false, 'msg' => 'Reset code sent to your email.']);
    exit;
}

if ($type === 'reset-password') {
    $email = strtolower(trim($auth->XSS($_POST['email'] ?? '')));
    $code = trim($auth->XSS($_POST['code'] ?? ''));
    $newPass = $_POST['new_pass'] ?? '';
    if (strlen($newPass) < 6) {
        echo json_encode(['error' => true, 'msg' => 'Password must be at least 6 characters.']);
        exit;
    }
    $res = $auth->sqlSelect('SELECT * FROM tbl_user WHERE LOWER(email)=?', 's', $email);
    if (!$res || $res->num_rows !== 1) {
        echo json_encode(['error' => true, 'msg' => 'Invalid code.']);
        exit;
    }
    $user = $res->fetch_assoc();
    $stored = trim((string) ($user['token'] ?? ''));
    $codeNorm = preg_replace('/\D/', '', $code);
    if ($stored === '' || $codeNorm === '' || (string) (int) $stored !== $codeNorm) {
        echo json_encode(['error' => true, 'msg' => 'Invalid code.']);
        exit;
    }
    $hashed = password_hash($newPass, PASSWORD_DEFAULT);
    $uid = $user['unique_id'] ?? '';
    if ($uid !== '') {
        $auth->sqlUpdate('UPDATE tbl_user SET password=?, token=0 WHERE unique_id=?', 'ss', $hashed, $uid);
    } else {
        $auth->sqlUpdate('UPDATE tbl_user SET password=?, token=0 WHERE LOWER(email)=?', 'ss', $hashed, $email);
    }
    echo json_encode(['error' => false, 'msg' => 'Password updated.']);
    exit;
}

if ($type === 'google-sign-in' || $type === 'apple-sign-in') {
    $idToken = trim((string) ($_POST['id_token'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $firstName = $auth->XSS($_POST['firstname'] ?? 'Merchant');
    $lastName = $auth->XSS($_POST['lastname'] ?? 'User');
    if ($idToken === '' && $email === '') {
        echo json_encode(['error' => true, 'msg' => 'Missing sign-in credentials.']);
        exit;
    }
    if ($email === '' && $idToken !== '') {
        $email = mubbi_email_from_id_token($idToken);
    }
    if ($email === '') {
        echo json_encode(['error' => true, 'msg' => 'Could not resolve email from token.']);
        exit;
    }
    $user = mubbi_find_user_by_email($auth, $email);
    if ($user === null) {
        $uid = 'UID-' . rand(11111111111, 99999999999);
        $randomPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $inserted = $auth->sqlInsert(
            'INSERT INTO tbl_user(acc_type,unique_id,first_name,last_name,email,phone,token,password,account_status,date_created) VALUES (?,?,?,?,?,?,?,?,?,?)',
            'ssssssssii',
            'business',
            $uid,
            $firstName,
            $lastName,
            $email,
            (string) ($_POST['phone'] ?? ''),
            '0',
            $randomPass,
            1,
            time()
        );
        if ($inserted === -1) {
            echo json_encode(['error' => true, 'msg' => 'Could not create account. Email may already be registered.']);
            exit;
        }
        $auth->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,1,1,1,1,NULL,NULL,NULL,NULL)', 's', $uid);
        $user = mubbi_find_user_by_email($auth, $email);
        if ($user === null) {
            $user = $auth->getData(false, 'tbl_user', ['unique_id' => $uid]);
        }
    }
    if (!is_array($user)) {
        echo json_encode(['error' => true, 'msg' => 'Account lookup failed. Try again.']);
        exit;
    }
    if ((int) ($user['account_status'] ?? 0) === 2) {
        echo json_encode(['error' => true, 'msg' => 'Account closed.']);
        exit;
    }
    if (($user['acc_type'] ?? '') !== 'business') {
        echo json_encode([
            'error' => false,
            'type' => 'personal',
            'user_id' => $user['unique_id'],
            'user_email' => $user['email'],
            'firstname' => $user['first_name'],
            'lastname' => $user['last_name'],
        ]);
        exit;
    }
    echo json_encode($helpers->userSessionPayload($user, 'business'));
    exit;
}

echo json_encode(['error' => true, 'message' => 'Unknown request type.']);

} catch (Throwable $e) {
    error_log('android-business-v2/auth.php: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['error' => true, 'msg' => 'Server error. Please try again.']);
}
