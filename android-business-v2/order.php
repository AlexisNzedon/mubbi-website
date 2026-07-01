<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

try {
    $action = $_POST['action'] ?? $_POST['type'] ?? '';
    $userId = $auth->XSS($_POST['user_id'] ?? '');
    $helpers = new MerchantHelpers($auth);
    $conn = $auth->connect();
    $orderWhere = $helpers->merchantOrderWhereSql($userId);

    if ($action === 'load-order' || $action === 'list') {
        $list = [];
        $sql = "SELECT o.*, u.first_name, u.last_name FROM tbl_order o 
                LEFT JOIN tbl_user u ON o.user=u.unique_id
                WHERE $orderWhere AND o.status<>5 ORDER BY o.updated DESC LIMIT 100";
        $res = $conn->query($sql);
        if ($res) {
            while ($o = $res->fetch_assoc()) {
                $oid = $o['order_id'];
                $list[] = [
                    'order_id' => $oid,
                    'status' => (int) $o['status'],
                    'paid' => (int) ($o['paid'] ?? 0),
                    'amt' => $auth->naira((float) $o['amt'] + (float) ($o['fees'] ?? 0)),
                    'buyer_name' => trim(($o['first_name'] ?? '') . ' ' . ($o['last_name'] ?? '')),
                    'buyer_user_id' => $o['user'] ?? '',
                    'updated' => (int) $o['updated'],
                    'product_name' => $helpers->orderProductNames($oid),
                ];
            }
        }
        echo json_encode(['error' => false, 'orders' => $list]);
        exit;
    }

    if ($action === 'order-detail' || $action === 'detail') {
        $oid = $auth->XSS($_POST['order_id'] ?? '');
        if ($oid === '') {
            echo json_encode(['error' => true, 'message' => 'order_id required']);
            exit;
        }
        $sql = "SELECT o.*, u.first_name, u.last_name, u.phone AS buyer_phone FROM tbl_order o 
                LEFT JOIN tbl_user u ON o.user=u.unique_id
                WHERE o.order_id=? AND ($orderWhere) LIMIT 1";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            echo json_encode(['error' => true, 'message' => 'Could not load order']);
            exit;
        }
        $stmt->bind_param('s', $oid);
        $stmt->execute();
        $res = $stmt->get_result();
        if (!$res || $res->num_rows === 0) {
            echo json_encode(['error' => true, 'message' => 'Order not found']);
            exit;
        }
        $o = $res->fetch_assoc();
        $oid = $o['order_id'];
        $items = $helpers->orderLineItems($oid);
        $feesRaw = (float) ($o['fees'] ?? 0);
        $address = $o['address'] ?? $o['info'] ?? '';
        $pop = trim((string) ($o['pop'] ?? ''));
        $popUrl = $pop !== '' ? $auth->generate_url('asset/img/pop/' . $pop) : '';
        echo json_encode([
            'error' => false,
            'order' => [
                'order_id' => $oid,
                'status' => (int) $o['status'],
                'paid' => (int) ($o['paid'] ?? 0),
                'amt' => $auth->naira((float) $o['amt']),
                'fees' => $auth->naira($feesRaw),
                'fees_raw' => $feesRaw,
                'buyer_name' => trim(($o['first_name'] ?? '') . ' ' . ($o['last_name'] ?? '')),
                'buyer_user_id' => $o['user'] ?? '',
                'buyer_phone' => $o['buyer_phone'] ?? '',
                'address' => $address,
                'updated' => (int) $o['updated'],
                'product_name' => $helpers->orderProductNames($oid),
                'items' => $items,
                'pay_on_delivery' => (int) ($o['pay_on_delivery'] ?? 0),
                'pop' => $pop,
                'pop_url' => $popUrl,
            ],
        ]);
        exit;
    }

    $fetchMerchantOrder = static function (string $orderId) use ($conn, $helpers, $userId, $orderWhere): ?array {
        if ($orderId === '') {
            return null;
        }
        $sql = "SELECT o.* FROM tbl_order o WHERE o.order_id=? AND ($orderWhere) LIMIT 1";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            return null;
        }
        $stmt->bind_param('s', $orderId);
        $stmt->execute();
        $res = $stmt->get_result();
        if (!$res || $res->num_rows === 0) {
            return null;
        }
        return $res->fetch_assoc();
    };

    if (in_array($action, ['reject-order', 'cancel-order', 'mark-shipped', 'delete-order', 'accept-order'], true)) {
        $oid = $auth->XSS($_POST['order_id'] ?? '');
        $order = $fetchMerchantOrder($oid);
        if ($order === null) {
            echo json_encode(['error' => true, 'message' => 'Order not found']);
            exit;
        }

        if ($action === 'reject-order' || $action === 'cancel-order') {
            $paid = (int) ($order['paid'] ?? 0);
            $status = (int) ($order['status'] ?? 0);
            if ($status === 5) {
                echo json_encode(['error' => true, 'message' => 'Order is already cancelled']);
                exit;
            }
            if ($paid !== 0) {
                echo json_encode([
                    'error' => true,
                    'message' => 'Cannot cancel — the buyer has already paid or submitted payment proof.',
                ]);
                exit;
            }
            if ($status > 1) {
                echo json_encode(['error' => true, 'message' => 'This order can no longer be cancelled']);
                exit;
            }
            $ok = $auth->sqlUpdate('UPDATE tbl_order SET status=?,updated=? WHERE order_id=?', 'iis', 5, time(), $oid);
            if ($ok === false) {
                echo json_encode(['error' => true, 'message' => 'Failed to cancel order']);
                exit;
            }
            echo json_encode(['error' => false, 'message' => 'Order cancelled', 'status' => 5]);
            exit;
        }

        if ($action === 'mark-shipped') {
            $paid = (int) ($order['paid'] ?? 0);
            $cod = (int) ($order['pay_on_delivery'] ?? 0) === 1;
            if ($paid !== 1 && !$cod) {
                echo json_encode([
                    'error' => true,
                    'message' => 'Confirm payment before marking this order as shipped.',
                ]);
                exit;
            }
            if ((int) ($order['status'] ?? 0) !== 1) {
                echo json_encode(['error' => true, 'message' => 'Only accepted orders can be marked as shipped']);
                exit;
            }
        }

        $statusMap = [
            'accept-order' => 1,
            'mark-shipped' => 2,
            'delete-order' => 4,
        ];
        $newStatus = $statusMap[$action];
        $ok = $auth->sqlUpdate('UPDATE tbl_order SET status=?,updated=? WHERE order_id=?', 'iis', $newStatus, time(), $oid);
        if ($ok === false) {
            echo json_encode(['error' => true, 'message' => 'Failed']);
            exit;
        }
        echo json_encode(['error' => false, 'message' => 'Updated', 'status' => $newStatus]);
        exit;
    }

    if ($action === 'add-shipping-fee') {
        $oid = $auth->XSS($_POST['order_id'] ?? '');
        $order = $fetchMerchantOrder($oid);
        if ($order === null) {
            echo json_encode(['error' => true, 'message' => 'Order not found']);
            exit;
        }
        $fee = (float) ($_POST['fee'] ?? $_POST['shipping_fee'] ?? 0);
        $ok = $auth->sqlUpdate('UPDATE tbl_order SET fees=?,updated=? WHERE order_id=?', 'dis', $fee, time(), $oid);
        if ($ok === false) {
            echo json_encode(['error' => true, 'message' => 'Failed']);
            exit;
        }
        echo json_encode(['error' => false, 'message' => 'Shipping fee added']);
        exit;
    }

    if ($action === 'confirm-payment') {
        $oid = $auth->XSS($_POST['order_id'] ?? '');
        $order = $fetchMerchantOrder($oid);
        if ($order === null) {
            echo json_encode(['error' => true, 'message' => 'Order not found']);
            exit;
        }
        $paid = (int) ($order['paid'] ?? 0);
        $pop = trim((string) ($order['pop'] ?? ''));
        if ($paid !== 2 || $pop === '') {
            echo json_encode(['error' => true, 'message' => 'No payment proof to confirm']);
            exit;
        }
        $ok = $auth->sqlUpdate('UPDATE tbl_order SET paid=?, updated=? WHERE order_id=?', 'iis', 1, time(), $oid);
        if ($ok === false) {
            echo json_encode(['error' => true, 'message' => 'Failed to confirm payment']);
            exit;
        }
        echo json_encode(['error' => false, 'message' => 'Payment confirmed', 'paid' => 1]);
        exit;
    }

    echo json_encode(['error' => true, 'message' => 'Unknown action']);
} catch (Throwable $e) {
    error_log('order.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => true, 'message' => 'Server error']);
}
