<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

$type = $_POST['type'] ?? $_POST['action'] ?? '';
if ($type !== 'load-home') {
    echo json_encode(['error' => true, 'message' => 'Invalid type']);
    exit;
}

try {
    $userId = $auth->XSS($_POST['user_id'] ?? '');
    if ($userId === '') {
        echo json_encode(['error' => true, 'message' => 'user_id required']);
        exit;
    }

    $helpers = new MerchantHelpers($auth, $setting);
    $scope = $helpers->orderScopeSql($userId);
    $orderWhere = $helpers->merchantOrderWhereSql($userId);
    $userData = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);

    $totalSales = $penSales = 0;
    $conn = $auth->connect();

    $sqlSales = $conn->query("SELECT amt, fees FROM tbl_order o WHERE $orderWhere AND status=3");
    if ($sqlSales) {
        while ($row = $sqlSales->fetch_assoc()) {
            $totalSales += (float) $row['amt'] + (float) ($row['fees'] ?? 0);
        }
    }
    $sqlPen = $conn->query("SELECT amt, fees FROM tbl_order o WHERE $orderWhere AND status NOT IN (3,5)");
    if ($sqlPen) {
        while ($row = $sqlPen->fetch_assoc()) {
            $penSales += (float) $row['amt'] + (float) ($row['fees'] ?? 0);
        }
    }

    $countOrders = 0;
    $r = $conn->query("SELECT COUNT(*) c FROM tbl_order o WHERE $orderWhere AND status NOT IN (4,5)");
    if ($r) {
        $countOrders = (int) $r->fetch_assoc()['c'];
    }
    $newOrders = 0;
    $r = $conn->query("SELECT COUNT(*) c FROM tbl_order o WHERE $orderWhere AND status=0");
    if ($r) {
        $newOrders = (int) $r->fetch_assoc()['c'];
    }

    $newMsgs = 0;
    $bizIn = $scope['business_in'];
    $r = $conn->query("SELECT COUNT(*) c FROM tbl_chat WHERE business IN ($bizIn) AND b_read<>0 AND status=1");
    if ($r) {
        $newMsgs = (int) $r->fetch_assoc()['c'];
    }

    $countProds = $helpers->productCountForUser($userId);
    $tstock = $helpers->productStockForUser($userId);

    $setup = $helpers->setupStatus($userId);
    $activity = [];
    if ($setup['complete']) {
        $activity[] = ['kind' => 'achieved', 'text' => 'Your merchant profile setup is complete.'];
    } else {
        foreach ($setup['missing'] as $m) {
            $labels = [
                'business' => 'Create your business profile',
                'logo' => 'Upload your business logo',
                'location' => 'Add at least one business location',
                'payment' => 'Add a payout bank account',
                'product' => 'List your first product',
                'profile' => 'Complete your profile details',
            ];
            $activity[] = ['kind' => 'pending', 'text' => $labels[$m] ?? $m];
        }
    }

    $recentOrders = [];
    $sqlRecent = $conn->query(
        "SELECT o.order_id, o.amt, o.fees, o.status, o.paid, o.updated, u.first_name, u.last_name 
         FROM tbl_order o 
         LEFT JOIN tbl_user u ON o.user = u.unique_id
         WHERE $orderWhere AND status NOT IN (5)
         ORDER BY o.updated DESC LIMIT 8"
    );
    if ($sqlRecent) {
        while ($o = $sqlRecent->fetch_assoc()) {
            $oid = $o['order_id'];
            $recentOrders[] = [
                'order_id' => $oid,
                'amount' => $auth->naira((float) $o['amt'] + (float) ($o['fees'] ?? 0)),
                'status' => (int) $o['status'],
                'paid' => (int) ($o['paid'] ?? 0),
                'buyer_name' => trim(($o['first_name'] ?? '') . ' ' . ($o['last_name'] ?? '')),
                'updated' => (int) $o['updated'],
                'product_name' => $helpers->orderProductNames($oid),
                'item_count' => 0,
            ];
        }
    }

    $recentChats = [];
    $sqlChat = $conn->query(
        "SELECT c.chat, c.business, c.user, c.b_read, c.updated, u.first_name, u.last_name
         FROM tbl_chat c
         LEFT JOIN tbl_user u ON c.user = u.unique_id
         WHERE c.business IN ($bizIn) AND c.status=1
         ORDER BY c.updated DESC LIMIT 8"
    );
    if ($sqlChat) {
        while ($c = $sqlChat->fetch_assoc()) {
            $peerName = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
            $recentChats[] = [
                'chat_id' => $c['chat'],
                'business' => $c['business'],
                'user' => $c['user'],
                'unread' => (int) ($c['b_read'] ?? 0) > 0,
                'peer_name' => $peerName,
                'updated' => (int) $c['updated'],
            ];
        }
    }

    $bizPayload = $setup['primary_business'] ?? null;
    if ($bizPayload === null) {
        $primary = $helpers->primaryBusinessForUser($userId);
        if ($primary !== null) {
            $bizPayload = $helpers->businessToPayload($primary);
        }
    }

    $reviewStats = ['count' => 0, 'rating' => 0, 'review_no' => '0 reviews'];
    $primaryBizId = is_array($bizPayload) ? ($bizPayload['business'] ?? '') : '';
    if ($primaryBizId !== '') {
        $bizReviewRows = $helpers->reviewsForBusiness($primaryBizId);
        $reviewStats = $helpers->reviewSummaryFromRows($bizReviewRows);
    }

    $shopViews = $primaryBizId !== '' ? mubbi_business_views($auth, $primaryBizId) : 0;
    $productViewsTotal = 0;
    $bizIds = $helpers->businessIdsForUser($userId);
    if (count($bizIds) > 0) {
        foreach ($bizIds as $bid) {
            $productViewsTotal += mubbi_sum_product_views_for_business($auth, $bid);
        }
    } else {
        $userEsc = $conn->real_escape_string($userId);
        $rViews = $conn->query("SELECT COALESCE(SUM(views), 0) AS total FROM tbl_product WHERE user=\"$userEsc\" AND status=1");
        if ($rViews) {
            $productViewsTotal = (int) ($rViews->fetch_assoc()['total'] ?? 0);
        }
    }
    if (is_array($bizPayload)) {
        $bizPayload['views'] = $shopViews;
    }

    echo json_encode([
        'error' => false,
        'stats' => [
            'total_sales' => $auth->naira($totalSales),
            'pen_sales' => $auth->naira($penSales),
            'count_orders' => $countOrders,
            'new_orders' => $newOrders,
            'new_messages' => $newMsgs,
            'products' => $countProds,
            'stock' => $tstock,
            'shop_views' => $shopViews,
            'product_views' => $productViewsTotal,
        ],
        'business' => $bizPayload,
        'setup' => $setup,
        'activity' => $activity,
        'recent_orders' => $recentOrders,
        'recent_chats' => $recentChats,
        'reviews' => $reviewStats,
        'user_firstname' => is_array($userData) ? ($userData['first_name'] ?? '') : '',
    ]);
} catch (Throwable $e) {
    error_log('home.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => true, 'message' => 'Could not load dashboard']);
}
