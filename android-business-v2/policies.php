<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

$type = $_POST['type'] ?? $_POST['action'] ?? '';
$userId = $auth->XSS($_POST['user_id'] ?? '');
$helpers = new MerchantHelpers($auth);
$primary = $helpers->primaryBusinessForUser($userId);
if ($primary === null) {
    echo json_encode(['error' => false, 'policies' => []]);
    exit;
}
$businessId = $primary['business'];

if ($type === 'list') {
    $list = [];
    if ($helpers->tableExists('tbl_business_policy')) {
        $res = $auth->sqlSelect(
            'SELECT id,policy_text,sort_order,is_active FROM tbl_business_policy WHERE business=? ORDER BY sort_order,id',
            's',
            $businessId
        );
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $row['policy_text'] = $auth->repairQuotedText($row['policy_text'] ?? '');
                $list[] = $row;
            }
        }
    }
    echo json_encode(['error' => false, 'policies' => $list]);
    exit;
}

if ($type === 'save') {
    $text = $auth->XSS($_POST['policy_text'] ?? '');
    $sort = (int) ($_POST['sort_order'] ?? 0);
    $id = (int) ($_POST['id'] ?? 0);
    $now = time();
    if ($id > 0) {
        $ok = $auth->sqlUpdate(
            'UPDATE tbl_business_policy SET policy_text=?,sort_order=?,updated=? WHERE id=? AND business=?',
            'siiss',
            $text,
            $sort,
            $now,
            $id,
            $businessId
        );
    } else {
        $ok = $auth->sqlInsert(
            'INSERT INTO tbl_business_policy(business,policy_text,sort_order,is_active,created,updated) VALUES (?,?,?,1,?,?)',
            'ssiii',
            $businessId,
            $text,
            $sort,
            $now,
            $now
        );
    }
    echo json_encode(['error' => $ok === -1]);
    exit;
}

if ($type === 'delete' || $type === 'deactivate') {
    $id = (int) ($_POST['id'] ?? 0);
    $ok = $auth->sqlUpdate(
        'UPDATE tbl_business_policy SET is_active=0,updated=? WHERE id=? AND business=?',
        'iis',
        time(),
        $id,
        $businessId
    );
    echo json_encode(['error' => $ok === -1]);
    exit;
}

echo json_encode(['error' => true, 'message' => 'Unknown type']);
