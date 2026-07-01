<?php
require_once __DIR__ . '/api_bootstrap.php';

function paystackKeysPath(): string
{
    return __DIR__ . '/../android-user-v2/lib/PaystackKeys.php';
}

function onlineStatusForUser($auth, $userId)
{
    $helpers = new MerchantHelpers($auth);
    $biz = $helpers->primaryBusinessForUser($userId);
    if ($biz === null) {
        return ['enabled' => false, 'message' => 'Create your business profile first.'];
    }
    $businessId = $biz['business'] ?? '';
    $sub = $auth->getData(false, 'tbl_sub_accounts', ['user' => $userId, 'business' => $businessId]);
    if ($sub === false) {
        return [
            'enabled' => false,
            'business_id' => $businessId,
            'business_name' => $biz['name'] ?? '',
            'message' => 'Online card payments are not set up. Link a bank account below, then enable Paystack.',
        ];
    }
    $pm = $auth->getData(false, 'tbl_payment_methods', ['method' => $sub['payment_method'] ?? '']);
    $bankLabel = '';
    if ($pm !== false) {
        $bankLabel = trim(($pm['bank'] ?? '') . ' · ' . ($pm['account_number'] ?? ''));
    }
    return [
        'enabled' => true,
        'business_id' => $businessId,
        'business_name' => $biz['name'] ?? '',
        'subaccount_code' => $sub['sub_acc_id'] ?? '',
        'payment_method' => $sub['payment_method'] ?? '',
        'bank_label' => $bankLabel,
        'message' => 'Buyers can pay you online via card and bank transfer.',
    ];
}

function paystackSecretKey($auth): ?string
{
    $paystackFile = paystackKeysPath();
    if (!is_readable($paystackFile)) {
        return null;
    }
    require_once $paystackFile;
    $paystackKeys = new PaystackKeys();
    $secretKeyResult = $paystackKeys->getSecretKey();
    if (empty($secretKeyResult['success']) || empty($secretKeyResult['secret_key'])) {
        return null;
    }
    return $secretKeyResult['secret_key'];
}

/**
 * @return array{ok: bool, message: string, subaccount_code?: string}
 */
function paystackCreateSubaccount(string $secretKey, array $business, array $paymentMethod): array
{
    $fields = http_build_query([
        'business_name' => $business['name'],
        'settlement_bank' => $paymentMethod['bank_code'],
        'account_number' => $paymentMethod['account_number'],
        'percentage_charge' => 0,
    ]);
    $ch = curl_init('https://api.paystack.co/subaccount');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $fields,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secretKey,
            'Cache-Control: no-cache',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $curlResponse = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) {
        return ['ok' => false, 'message' => 'Could not reach payment gateway.'];
    }
    $result = json_decode($curlResponse, true);
    if (!is_array($result) || empty($result['status']) || empty($result['data']['subaccount_code'])) {
        $msg = is_array($result) ? ($result['message'] ?? 'Gateway error') : 'Invalid gateway response';
        return ['ok' => false, 'message' => $msg];
    }
    return ['ok' => true, 'message' => 'Created', 'subaccount_code' => $result['data']['subaccount_code']];
}

/**
 * @return array{ok: bool, message: string}
 */
function isPaystackSubaccountNotFound(string $message): bool
{
    $m = strtolower(trim($message));
    return str_contains($m, 'subaccount') && (str_contains($m, 'not found') || str_contains($m, 'does not exist'));
}

function paystackUpdateSubaccount(string $secretKey, string $subaccountCode, array $paymentMethod): array
{
    $fields = http_build_query([
        'settlement_bank' => $paymentMethod['bank_code'],
        'account_number' => $paymentMethod['account_number'],
    ]);
    $url = 'https://api.paystack.co/subaccount/' . rawurlencode($subaccountCode);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_POSTFIELDS => $fields,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secretKey,
            'Cache-Control: no-cache',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $curlResponse = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) {
        return ['ok' => false, 'message' => 'Could not reach payment gateway.'];
    }
    $result = json_decode($curlResponse, true);
    if (!is_array($result) || empty($result['status'])) {
        $msg = is_array($result) ? ($result['message'] ?? 'Gateway error') : 'Invalid gateway response';
        return ['ok' => false, 'message' => $msg];
    }
    return ['ok' => true, 'message' => 'Updated'];
}

/**
 * Switch Paystack settlement to another saved bank account (recreates subaccount if Paystack lost it).
 *
 * @return array{success: bool, message: string, online?: array}
 */
function applyOnlineSettlementChange($auth, string $userId, string $businessId, string $methodId): array
{
    $helpers = new MerchantHelpers($auth);
    if ($businessId === '') {
        $biz = $helpers->primaryBusinessForUser($userId);
        $businessId = $biz['business'] ?? '';
    }
    $sub = $auth->getData(false, 'tbl_sub_accounts', ['user' => $userId, 'business' => $businessId]);
    if ($sub === false) {
        return ['success' => false, 'message' => 'Online payments are not enabled for this business.'];
    }
    if ($methodId === '' || $methodId === ($sub['payment_method'] ?? '')) {
        return ['success' => false, 'message' => 'Choose a different bank account.'];
    }
    $paymentMethod = $auth->getData(false, 'tbl_payment_methods', ['method' => $methodId, 'user' => $userId]);
    if ($paymentMethod === false) {
        return ['success' => false, 'message' => 'Bank account not found.'];
    }
    $bankCode = trim((string) ($paymentMethod['bank_code'] ?? ''));
    if ($bankCode === '' && !empty($paymentMethod['bank'])) {
        $b = $auth->getData(false, 'tbl_banks', ['bank_name' => $paymentMethod['bank']]);
        if ($b !== false) {
            $bankCode = $b['bank_code'];
            $paymentMethod['bank_code'] = $bankCode;
        }
    }
    if ($bankCode === '' || trim((string) ($paymentMethod['account_number'] ?? '')) === '') {
        return ['success' => false, 'message' => 'This bank account is missing bank code or account number. Re-add the account and try again.'];
    }
    $business = $auth->getData(false, 'tbl_business', ['business' => $businessId, 'user' => $userId]);
    if ($business === false) {
        foreach ($helpers->businessIdsForUser($userId) as $bid) {
            if ($bid === $businessId) {
                $business = $auth->getData(false, 'tbl_business', ['business' => $businessId]);
                break;
            }
        }
    }
    if ($business === false) {
        return ['success' => false, 'message' => 'Business not found.'];
    }
    $secretKey = paystackSecretKey($auth);
    if ($secretKey === null) {
        return ['success' => false, 'message' => 'Payment gateway unavailable.'];
    }
    $subAccId = trim((string) ($sub['sub_acc_id'] ?? ''));
    $recreated = $subAccId === '';
    if (!$recreated) {
        $gw = paystackUpdateSubaccount($secretKey, $subAccId, $paymentMethod);
        if ($gw['ok']) {
            $recreated = false;
        } elseif (isPaystackSubaccountNotFound($gw['message'])) {
            $recreated = true;
        } else {
            return ['success' => false, 'message' => $gw['message']];
        }
    }
    if ($recreated) {
        $gw = paystackCreateSubaccount($secretKey, $business, $paymentMethod);
        if (!$gw['ok']) {
            return ['success' => false, 'message' => $gw['message']];
        }
        $subAccId = $gw['subaccount_code'];
        $ok = $auth->sqlUpdate(
            'UPDATE tbl_sub_accounts SET payment_method=?, sub_acc_id=? WHERE user=? AND business=?',
            'ssss',
            $methodId,
            $subAccId,
            $userId,
            $businessId
        );
        if ($ok === false) {
            return ['success' => false, 'message' => 'Failed to save settlement account.'];
        }
        $msg = 'Settlement bank linked. Your Paystack subaccount was refreshed.';
    } else {
        $ok = $auth->sqlUpdate(
            'UPDATE tbl_sub_accounts SET payment_method=? WHERE user=? AND business=?',
            'sss',
            $methodId,
            $userId,
            $businessId
        );
        if ($ok === false) {
            return ['success' => false, 'message' => 'Failed to save settlement account.'];
        }
        $msg = 'Settlement bank updated. New payouts go to this account.';
    }
    $auth->sqlUpdate('UPDATE tbl_payment_methods SET status=0 WHERE user=? AND status=1', 's', $userId);
    $auth->sqlUpdate('UPDATE tbl_payment_methods SET status=1 WHERE method=? AND user=?', 'ss', $methodId, $userId);
    return [
        'success' => true,
        'message' => $msg,
        'online' => onlineStatusForUser($auth, $userId),
    ];
}

try {
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['action']) && $_GET['action'] === 'get_banks') {
        $banks = [];
        $res = $auth->sqlSelect('SELECT bank_name, bank_code FROM tbl_banks ORDER BY bank_name ASC', '', '');
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $banks[] = ['name' => $row['bank_name'], 'code' => $row['bank_code']];
            }
        }
        echo json_encode(['success' => true, 'data' => $banks]);
        exit;
    }
    if (isset($_GET['user_id'])) {
        $userId = $auth->XSS($_GET['user_id']);
        $methods = [];
        $res = $auth->sqlSelect(
            'SELECT * FROM tbl_payment_methods WHERE user=? AND (status IS NULL OR status != 2) ORDER BY created DESC',
            's',
            $userId
        );
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $methods[] = $row;
            }
        }
        echo json_encode([
            'success' => true,
            'data' => $methods,
            'online' => onlineStatusForUser($auth, $userId),
        ]);
        exit;
    }
    echo json_encode(['success' => false, 'message' => 'user_id or action required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$body = $_POST;
if (empty($body['action']) && !empty(file_get_contents('php://input'))) {
    $decoded = json_decode(file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $body = $decoded;
    }
}

$action = strtolower(trim($body['action'] ?? $body['type'] ?? ''));
$userId = $auth->XSS($body['user_id'] ?? '');

if ($action === 'add') {
    $methodId = 'PM-' . rand(11111111111, 99999999999);
    $bank = $auth->XSS($body['bank'] ?? '');
    $bankCode = $auth->XSS($body['bank_code'] ?? '');
    if ($bankCode === '' && $bank !== '') {
        $b = $auth->getData(false, 'tbl_banks', ['bank_name' => $bank]);
        if ($b !== false) {
            $bankCode = $b['bank_code'];
        }
    }
    $now = time();
    $ok = $auth->sqlInsert(
        'INSERT INTO tbl_payment_methods(method,type,user,account_name,bank,bank_code,account_number,status,created,updated) VALUES (?,?,?,?,?,?,?,1,?,?)',
        'sssssssii',
        $methodId,
        $auth->XSS($body['type'] ?? 'bank'),
        $userId,
        $auth->XSS($body['account_name'] ?? ''),
        $bank,
        $bankCode,
        $auth->XSS($body['account_number'] ?? ''),
        $now,
        $now
    );
    echo json_encode(['success' => $ok !== -1, 'message' => $ok !== -1 ? 'Added' : 'Failed', 'method' => $methodId]);
    exit;
}

if ($action === 'set_primary' || $action === 'set-primary') {
    $methodId = $auth->XSS($body['method'] ?? $body['method_id'] ?? '');
    $auth->sqlUpdate('UPDATE tbl_payment_methods SET status=0 WHERE user=? AND status=1', 's', $userId);
    $ok = $auth->sqlUpdate('UPDATE tbl_payment_methods SET status=1 WHERE method=? AND user=?', 'ss', $methodId, $userId);
    echo json_encode(['success' => $ok !== -1]);
    exit;
}

if ($action === 'delete') {
    $methodId = $auth->XSS($body['method'] ?? $body['method_id'] ?? '');
    $linked = $auth->getData(false, 'tbl_sub_accounts', ['user' => $userId, 'payment_method' => $methodId]);
    if ($linked !== false) {
        echo json_encode([
            'success' => false,
            'message' => 'This account is used for online payments. Change settlement or disable online payments first.',
        ]);
        exit;
    }
    $ok = $auth->sqlUpdate('UPDATE tbl_payment_methods SET status=2 WHERE method=? AND user=?', 'ss', $methodId, $userId);
    echo json_encode(['success' => $ok !== -1]);
    exit;
}

if ($action === 'online_status' || $action === 'get_online_status') {
    echo json_encode(['success' => true, 'online' => onlineStatusForUser($auth, $userId)]);
    exit;
}

if ($action === 'setup_online') {
    $methodId = $auth->XSS($body['method'] ?? $body['method_id'] ?? '');
    $businessId = $auth->XSS($body['business'] ?? $body['business_id'] ?? '');
    if ($businessId === '') {
        $helpers = new MerchantHelpers($auth);
        $biz = $helpers->primaryBusinessForUser($userId);
        $businessId = $biz['business'] ?? '';
    }
    if ($methodId === '' || $businessId === '') {
        echo json_encode(['success' => false, 'message' => 'Add a bank account and business profile first.']);
        exit;
    }
    $paymentMethod = $auth->getData(false, 'tbl_payment_methods', ['method' => $methodId, 'user' => $userId]);
    if ($paymentMethod === false) {
        echo json_encode(['success' => false, 'message' => 'Bank account not found.']);
        exit;
    }
    $bankCode = trim((string) ($paymentMethod['bank_code'] ?? ''));
    if ($bankCode === '' && !empty($paymentMethod['bank'])) {
        $b = $auth->getData(false, 'tbl_banks', ['bank_name' => $paymentMethod['bank']]);
        if ($b !== false) {
            $bankCode = $b['bank_code'];
            $paymentMethod['bank_code'] = $bankCode;
        }
    }
    if ($bankCode === '' || trim((string) ($paymentMethod['account_number'] ?? '')) === '') {
        echo json_encode(['success' => false, 'message' => 'This bank account is missing bank code or account number. Re-add the account and try again.']);
        exit;
    }
    $business = $auth->getData(false, 'tbl_business', ['business' => $businessId, 'user' => $userId]);
    if ($business === false) {
        echo json_encode(['success' => false, 'message' => 'Business not found.']);
        exit;
    }
    $existingRow = $auth->getData(false, 'tbl_sub_accounts', ['user' => $userId, 'business' => $businessId]);
    if ($existingRow !== false) {
        $linkedMethod = $existingRow['payment_method'] ?? '';
        if ($linkedMethod === $methodId) {
            echo json_encode(['success' => true, 'message' => 'Online payments are already enabled.', 'online' => onlineStatusForUser($auth, $userId)]);
            exit;
        }
        echo json_encode(applyOnlineSettlementChange($auth, $userId, $businessId, $methodId));
        exit;
    }
    $secretKey = paystackSecretKey($auth);
    if ($secretKey === null) {
        echo json_encode(['success' => false, 'message' => 'Payment gateway unavailable.']);
        exit;
    }
    $gw = paystackCreateSubaccount($secretKey, $business, $paymentMethod);
    if (!$gw['ok']) {
        echo json_encode(['success' => false, 'message' => $gw['message']]);
        exit;
    }
    $subId = $gw['subaccount_code'];
    $ok = $auth->sqlInsert(
        'INSERT INTO tbl_sub_accounts(user, business, payment_method, sub_acc_id, created_at) VALUES (?, ?, ?, ?, ?)',
        'sssss',
        $userId,
        $businessId,
        $methodId,
        $subId,
        (string) time()
    );
    if ($ok === -1) {
        echo json_encode(['success' => false, 'message' => 'Failed to save online payment setup.']);
        exit;
    }
    echo json_encode([
        'success' => true,
        'message' => 'Online payments enabled. Buyers can pay by card and transfer.',
        'online' => onlineStatusForUser($auth, $userId),
    ]);
    exit;
}

if ($action === 'change_settlement' || $action === 'update_online_settlement') {
    $methodId = $auth->XSS($body['method'] ?? $body['method_id'] ?? '');
    $businessId = $auth->XSS($body['business'] ?? $body['business_id'] ?? '');
    echo json_encode(applyOnlineSettlementChange($auth, $userId, $businessId, $methodId));
    exit;
}

if ($action === 'disable_online' || $action === 'delete_subaccount') {
    $businessId = $auth->XSS($body['business'] ?? $body['business_id'] ?? '');
    if ($businessId === '') {
        $helpers = new MerchantHelpers($auth);
        $biz = $helpers->primaryBusinessForUser($userId);
        $businessId = $biz['business'] ?? '';
    }
    $sub = $auth->getData(false, 'tbl_sub_accounts', ['user' => $userId, 'business' => $businessId]);
    if ($sub === false) {
        echo json_encode(['success' => true, 'message' => 'Online payments are already disabled.', 'online' => onlineStatusForUser($auth, $userId)]);
        exit;
    }
    $ok = $auth->sqlUpdate('DELETE FROM tbl_sub_accounts WHERE user=? AND business=?', 'ss', $userId, $businessId);
    if ($ok === -1) {
        echo json_encode(['success' => false, 'message' => 'Failed to disable online payments.']);
        exit;
    }
    echo json_encode([
        'success' => true,
        'message' => 'Online payments disabled. Buyers can no longer pay by card for this business.',
        'online' => onlineStatusForUser($auth, $userId),
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
} catch (Throwable $e) {
    error_log('payment-methods.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
