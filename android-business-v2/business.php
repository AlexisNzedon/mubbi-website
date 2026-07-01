<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

$type = $_POST['type'] ?? $_POST['action'] ?? '';
$userId = $auth->XSS($_POST['user_id'] ?? $_POST['userId'] ?? '');

if ($type === 'list') {
    $helpers = new MerchantHelpers($auth);
    $list = [];
    foreach ($helpers->businessesForUser($userId) as $biz) {
        $list[] = $helpers->businessToPayload($biz);
    }
    echo json_encode(['error' => false, 'businesses' => $list]);
    exit;
}

if ($type === 'create') {
    $businessId = '';
    try {
        $helpers = new MerchantHelpers($auth);
        $name = trim($auth->XSS($_POST['name'] ?? ''));
        $phoneRaw = $auth->XSS($_POST['phone'] ?? '');
        $phone = preg_replace('/\D+/', '', $phoneRaw);
        $phone2Raw = $auth->XSS($_POST['phone2'] ?? '');
        $phone2 = $phone2Raw !== '' ? preg_replace('/\D+/', '', $phone2Raw) : '';
        if (strlen($name) < 3) {
            echo json_encode(['error' => true, 'message' => 'Business name must be at least 3 characters']);
            exit;
        }
        if (strlen($phone) < 10) {
            echo json_encode(['error' => true, 'message' => 'Phone must be at least 10 digits']);
            exit;
        }
        $existing = $helpers->businessesForUser($userId);
        if (count($existing) > 0) {
            $primary = $helpers->primaryBusinessForUser($userId);
            $row = $primary ?? $existing[0];
            echo json_encode([
                'error' => false,
                'message' => 'Business profile already exists',
                'business' => $row['business'] ?? '',
                'already_exists' => true,
            ]);
            exit;
        }
        $businessId = 'BUS-' . rand(11111111111, 99999999999);
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $name));
        if ($slug === '') {
            $slug = 'business';
        }
        $email = $auth->XSS($_POST['email'] ?? '');
        $desc = $auth->XSS($_POST['desc'] ?? $_POST['description'] ?? '');
        $logo = $auth->XSS($_POST['logo'] ?? $_POST['temp_logo_key'] ?? 'logo.jpg');
        $payOnDelivery = (int) ($_POST['pay_on_delivery'] ?? 0);
        $freeShipping = (int) ($_POST['free_shipping'] ?? 0);
        $now = time();
        $address = $auth->XSS($_POST['address'] ?? '');
        if ($address === '') {
            $address = '—';
        }

        $hasAddress = $helpers->tableHasColumn('tbl_business', 'address');
        $hasLogo = $helpers->tableHasColumn('tbl_business', 'logo');

        if ($hasAddress && $hasLogo) {
            $ok = $auth->sqlInsert(
                'INSERT INTO tbl_business(business,user,name,phone,phone2,email,slug,description,address,logo,cart,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,1,?,?)',
                'ssssssssssiii',
                $businessId,
                $userId,
                $name,
                $phone,
                $phone2,
                $email,
                $slug,
                $desc,
                $address,
                $logo,
                0,
                $now,
                $now
            );
        } elseif ($hasLogo) {
            $ok = $auth->sqlInsert(
                'INSERT INTO tbl_business(business,user,name,phone,phone2,email,slug,description,logo,cart,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,1,?,?)',
                'sssssssssiii',
                $businessId,
                $userId,
                $name,
                $phone,
                $phone2,
                $email,
                $slug,
                $desc,
                $logo,
                0,
                $now,
                $now
            );
        } else {
            $ok = $auth->sqlInsert(
                'INSERT INTO tbl_business(business,user,name,phone,phone2,email,slug,description,cart,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                'ssssssssiiii',
                $businessId,
                $userId,
                $name,
                $phone,
                $phone2,
                $email,
                $slug,
                $desc,
                0,
                1,
                $now,
                $now
            );
        }
        if ($ok === -1) {
            error_log('business.php create insert failed for user ' . $userId);
            echo json_encode(['error' => true, 'message' => 'Failed to create business']);
            exit;
        }
        if ($helpers->tableHasColumn('tbl_business', 'pay_on_delivery')) {
            $auth->sqlUpdate(
                'UPDATE tbl_business SET pay_on_delivery=?, free_shipping=? WHERE business=? AND user=?',
                'iiss',
                $payOnDelivery,
                $freeShipping,
                $businessId,
                $userId
            );
        }
        echo json_encode(['error' => false, 'business' => $businessId, 'message' => 'Business created']);
    } catch (Throwable $e) {
        error_log('business.php create: ' . $e->getMessage());
        if ($businessId !== '') {
            $row = $auth->getData(false, 'tbl_business', ['business' => $businessId, 'user' => $userId]);
            if (is_array($row)) {
                echo json_encode(['error' => false, 'business' => $businessId, 'message' => 'Business created']);
                exit;
            }
        }
        http_response_code(500);
        echo json_encode(['error' => true, 'message' => 'Could not create business']);
    }
    exit;
}

if ($type === 'update') {
    try {
        $helpers = new MerchantHelpers($auth);
        $businessId = $auth->XSS($_POST['business'] ?? $_POST['business_id'] ?? '');
        $biz = $auth->getData(false, 'tbl_business', ['business' => $businessId]);
        if ($biz === false) {
            echo json_encode(['error' => true, 'message' => 'Business not found']);
            exit;
        }
        $bizIds = $helpers->businessIdsForUser($userId);
        $ownerUser = ($biz['user'] ?? '') === $userId;
        $ownerBiz = in_array($businessId, $bizIds, true);
        if (!$ownerUser && !$ownerBiz) {
            echo json_encode(['error' => true, 'message' => 'Business not found']);
            exit;
        }

        $name = $auth->XSS($_POST['name'] ?? $biz['name']);
        $phoneRaw = $auth->XSS($_POST['phone'] ?? $biz['phone']);
        $phone = preg_replace('/\D+/', '', $phoneRaw);
        if ($phone === '' && !empty($biz['phone'])) {
            $phone = preg_replace('/\D+/', '', (string) $biz['phone']);
        }
        if (strlen($phone) < 10) {
            echo json_encode(['error' => true, 'message' => 'Phone must be at least 10 digits']);
            exit;
        }
        $email = $auth->XSS($_POST['email'] ?? $biz['email']);
        $desc = $auth->sanitizeText($_POST['desc'] ?? $biz['description'] ?? $biz['desc'] ?? '');
        $logo = $auth->XSS($_POST['logo'] ?? $biz['logo']);
        $status = isset($_POST['status']) ? (int) $_POST['status'] : (int) ($biz['status'] ?? 1);
        $now = time();

        $conn = $auth->connect();
        $hasPayFlags = ($chk = $conn->query("SHOW COLUMNS FROM tbl_business LIKE 'pay_on_delivery'")) && $chk->num_rows > 0;
        $hasPrimaryLoc = ($chk = $conn->query("SHOW COLUMNS FROM tbl_business LIKE 'primary_location'")) && $chk->num_rows > 0;

        if ($hasPayFlags && $hasPrimaryLoc) {
            $payOnDelivery = isset($_POST['pay_on_delivery']) ? (int) $_POST['pay_on_delivery'] : (int) ($biz['pay_on_delivery'] ?? 0);
            $freeShipping = isset($_POST['free_shipping']) ? (int) $_POST['free_shipping'] : (int) ($biz['free_shipping'] ?? 0);
            $primaryLocation = $auth->XSS($_POST['primary_location'] ?? $biz['primary_location'] ?? '');
            $stmt = $conn->prepare(
                'UPDATE tbl_business SET name=?,phone=?,email=?,description=?,logo=?,status=?,pay_on_delivery=?,free_shipping=?,primary_location=?,updated=? WHERE business=?'
            );
            if ($stmt) {
                $stmt->bind_param(
                    'sssssiiisis',
                    $name,
                    $phone,
                    $email,
                    $desc,
                    $logo,
                    $status,
                    $payOnDelivery,
                    $freeShipping,
                    $primaryLocation,
                    $now,
                    $businessId
                );
                $ok = $stmt->execute();
                $stmt->close();
            } else {
                $ok = false;
            }
        } elseif ($hasPayFlags) {
            $payOnDelivery = isset($_POST['pay_on_delivery']) ? (int) $_POST['pay_on_delivery'] : (int) ($biz['pay_on_delivery'] ?? 0);
            $freeShipping = isset($_POST['free_shipping']) ? (int) $_POST['free_shipping'] : (int) ($biz['free_shipping'] ?? 0);
            $stmt = $conn->prepare(
                'UPDATE tbl_business SET name=?,phone=?,email=?,description=?,logo=?,status=?,pay_on_delivery=?,free_shipping=?,updated=? WHERE business=?'
            );
            if ($stmt) {
                $stmt->bind_param(
                    'sssssiiiis',
                    $name,
                    $phone,
                    $email,
                    $desc,
                    $logo,
                    $status,
                    $payOnDelivery,
                    $freeShipping,
                    $now,
                    $businessId
                );
                $ok = $stmt->execute();
                $stmt->close();
            } else {
                $ok = false;
            }
        } else {
            $stmt = $conn->prepare(
                'UPDATE tbl_business SET name=?,phone=?,email=?,description=?,logo=?,status=?,updated=? WHERE business=?'
            );
            if ($stmt) {
                $stmt->bind_param(
                    'sssssiis',
                    $name,
                    $phone,
                    $email,
                    $desc,
                    $logo,
                    $status,
                    $now,
                    $businessId
                );
                $ok = $stmt->execute();
                $stmt->close();
            } else {
                $ok = false;
            }
        }

        if ($ok !== true) {
            echo json_encode(['error' => true, 'message' => 'Update failed']);
            exit;
        }
        if (mubbi_table_has_column($auth, 'tbl_business', 'banner_product') && array_key_exists('banner_product', $_POST)) {
            $bannerProduct = $auth->XSS($_POST['banner_product'] ?? '');
            $auth->sqlUpdate(
                'UPDATE tbl_business SET banner_product=?, updated=? WHERE business=?',
                'sis',
                $bannerProduct,
                $now,
                $businessId
            );
        }
        echo json_encode(['error' => false, 'message' => 'Business updated', 'business' => $businessId]);
    } catch (Throwable $e) {
        error_log('business.php update: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => true, 'message' => 'Could not update business']);
    }
    exit;
}

echo json_encode(['error' => true, 'message' => 'Unknown type']);
