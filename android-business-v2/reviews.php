<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

$action = str_replace('-', '_', $_POST['action'] ?? $_POST['type'] ?? '');
$userId = $auth->XSS($_POST['user_id'] ?? '');
$helpers = new MerchantHelpers($auth);

function verifyBusinessOwner($auth, $helpers, $userId, $businessId)
{
    $biz = $auth->getData(false, 'tbl_business', ['business' => $businessId, 'user' => $userId]);
    if ($biz !== false) {
        return $biz;
    }
    foreach ($helpers->businessIdsForUser($userId) as $id) {
        if ($id === $businessId) {
            return $auth->getData(false, 'tbl_business', ['business' => $businessId]);
        }
    }
    return false;
}

function verifyReviewRowOwner($auth, $helpers, $userId, array $row)
{
    $targetId = $row['review_id'] ?? '';
    if ($targetId === '') {
        return false;
    }
    $type = strtolower(trim((string) ($row['type'] ?? '')));
    if ($type === 'product') {
        return verifyProductOwner($auth, $helpers, $userId, $targetId) !== false;
    }
    if ($type === 'business') {
        return verifyBusinessOwner($auth, $helpers, $userId, $targetId) !== false;
    }
    if (verifyBusinessOwner($auth, $helpers, $userId, $targetId) !== false) {
        return true;
    }
    return verifyProductOwner($auth, $helpers, $userId, $targetId) !== false;
}

function verifyProductOwner($auth, $helpers, $userId, $productId)
{
    $row = $auth->getData(false, 'tbl_product', ['product' => $productId, 'user' => $userId]);
    if ($row !== false) {
        return $row;
    }
    $bizIds = $helpers->businessIdsForUser($userId);
    if (count($bizIds) === 0) {
        return false;
    }
    $conn = $auth->connect();
    $pid = $conn->real_escape_string($productId);
    $quoted = array_map(fn ($id) => '"' . $conn->real_escape_string($id) . '"', $bizIds);
    $res = $conn->query('SELECT * FROM tbl_product WHERE product="' . $pid . '" AND business IN (' . implode(',', $quoted) . ') LIMIT 1');
    if ($res && $res->num_rows > 0) {
        return $res->fetch_assoc();
    }
    return false;
}

if ($action === 'business' || $action === 'business_reviews') {
    $businessId = $auth->XSS($_POST['business_id'] ?? $_POST['business'] ?? '');
    $biz = verifyBusinessOwner($auth, $helpers, $userId, $businessId);
    if ($biz === false) {
        echo json_encode(['error' => true, 'message' => 'Business not found']);
        exit;
    }
    $rows = $helpers->reviewsForBusiness($businessId);
    $summary = $helpers->reviewSummaryFromRows($rows);
    $items = $helpers->reviewPayloadList($rows, $biz['name'] ?? 'Your shop', 'business');
    echo json_encode(['error' => false, 'summary' => $summary, 'reviews' => $items]);
    exit;
}

if ($action === 'product' || $action === 'product_reviews') {
    $productId = $auth->XSS($_POST['product'] ?? $_POST['product_id'] ?? '');
    $product = verifyProductOwner($auth, $helpers, $userId, $productId);
    if ($product === false) {
        echo json_encode(['error' => true, 'message' => 'Product not found']);
        exit;
    }
    $rows = $helpers->reviewsForProduct($productId);
    $summary = $helpers->reviewSummaryFromRows($rows);
    $items = $helpers->reviewPayloadList($rows, $product['name'] ?? 'Product', 'product');
    echo json_encode(['error' => false, 'summary' => $summary, 'reviews' => $items, 'product_name' => $product['name'] ?? '']);
    exit;
}

if ($action === 'feed' || $action === 'list_all' || $action === 'list') {
    try {
        if ($userId === '') {
            echo json_encode(['error' => true, 'message' => 'User id required']);
            exit;
        }
        $bizIds = $helpers->businessIdsForUser($userId);
        $productIds = [];
        $productNames = [];
        $conn = $auth->connect();
        if ($conn instanceof mysqli) {
            $userEsc = $conn->real_escape_string($userId);
            $bizClause = '';
            if (count($bizIds) > 0) {
                $quoted = array_map(fn ($id) => '"' . $conn->real_escape_string($id) . '"', $bizIds);
                $bizClause = ' OR business IN (' . implode(',', $quoted) . ')';
            }
            $pres = $conn->query("SELECT product, name FROM tbl_product WHERE user=\"$userEsc\"$bizClause AND status<>3");
            if ($pres) {
                while ($p = $pres->fetch_assoc()) {
                    $productIds[] = $p['product'];
                    $productNames[$p['product']] = $p['name'];
                }
            }
        }
        $allRows = [];
        foreach ($bizIds as $bid) {
            foreach ($helpers->reviewsForBusiness($bid) as $row) {
                $biz = $auth->getData(false, 'tbl_business', ['business' => $bid]);
                $row['_target_name'] = is_array($biz) ? ($biz['name'] ?? 'Shop') : 'Shop';
                $row['_type'] = 'business';
                $allRows[] = $row;
            }
        }
        foreach ($productIds as $pid) {
            foreach ($helpers->reviewsForProduct($pid) as $row) {
                $row['_target_name'] = $productNames[$pid] ?? 'Product';
                $row['_type'] = 'product';
                $allRows[] = $row;
            }
        }
        usort($allRows, fn ($a, $b) => (int) ($b['date_created'] ?? 0) <=> (int) ($a['date_created'] ?? 0));
        $primary = $helpers->primaryBusinessForUser($userId);
        $businessId = '';
        if (is_array($primary) && !empty($primary['business'])) {
            $businessId = (string) $primary['business'];
        } elseif (count($bizIds) > 0) {
            $businessId = (string) $bizIds[0];
        }
        $bizRows = $businessId !== '' ? $helpers->reviewsForBusiness($businessId) : [];
        $businessSummary = $helpers->reviewSummaryFromRows($bizRows);
        $items = [];
        foreach ($allRows as $row) {
            $pl = $helpers->reviewPayloadList([$row], $row['_target_name'] ?? '', $row['_type'] ?? '');
            if (count($pl) > 0) {
                $items[] = $pl[0];
            }
        }
        echo json_encode([
            'error' => false,
            'business_summary' => $businessSummary,
            'business_id' => $businessId,
            'reviews' => $items,
            'total_count' => count($items),
        ]);
    } catch (Throwable $e) {
        error_log('reviews feed: ' . $e->getMessage());
        echo json_encode(['error' => true, 'message' => 'Could not load reviews']);
    }
    exit;
}

if ($action === 'reply' || $action === 'respond' || $action === 'seller_reply') {
    $rowId = $auth->XSS($_POST['id'] ?? $_POST['review_row_id'] ?? '');
    $reply = trim((string) ($_POST['reply'] ?? $_POST['seller_reply'] ?? ''));
    if ($rowId === '') {
        echo json_encode(['error' => true, 'message' => 'Review id required']);
        exit;
    }
    if ($reply === '') {
        echo json_encode(['error' => true, 'message' => 'Write a reply before submitting']);
        exit;
    }
    if (mb_strlen($reply) > 1000) {
        echo json_encode(['error' => true, 'message' => 'Reply must be 1000 characters or less']);
        exit;
    }
    if (!$helpers->tableHasColumn('tbl_reviews', 'seller_reply')) {
        echo json_encode(['error' => true, 'message' => 'Review replies are not available yet. Run database migration 011_review_seller_reply.sql']);
        exit;
    }
    $row = $auth->getData(false, 'tbl_reviews', ['id' => $rowId]);
    if ($row === false) {
        echo json_encode(['error' => true, 'message' => 'Review not found']);
        exit;
    }
    if (!verifyReviewRowOwner($auth, $helpers, $userId, $row)) {
        echo json_encode(['error' => true, 'message' => 'You cannot reply to this review']);
        exit;
    }
    $ok = $auth->sqlUpdate(
        'UPDATE tbl_reviews SET seller_reply=?, seller_reply_at=? WHERE id=?',
        'sss',
        $reply,
        (string) time(),
        $rowId
    );
    if ($ok === -1) {
        echo json_encode(['error' => true, 'message' => 'Failed to save reply']);
        exit;
    }
    $updated = $auth->getData(false, 'tbl_reviews', ['id' => $rowId]);
    $type = strtolower(trim((string) ($updated['type'] ?? $row['type'] ?? '')));
    $targetId = $updated['review_id'] ?? $row['review_id'] ?? '';
    $targetLabel = '';
    if ($type === 'product') {
        $product = $auth->getData(false, 'tbl_product', ['product' => $targetId]);
        $targetLabel = $product['name'] ?? 'Product';
        $items = $helpers->reviewPayloadList([$updated], $targetLabel, 'product');
    } else {
        $biz = $auth->getData(false, 'tbl_business', ['business' => $targetId]);
        $targetLabel = $biz['name'] ?? 'Your shop';
        $items = $helpers->reviewPayloadList([$updated], $targetLabel, 'business');
    }
    echo json_encode([
        'error' => false,
        'success' => true,
        'message' => 'Reply published',
        'review' => $items[0] ?? null,
    ]);
    exit;
}

echo json_encode(['error' => true, 'message' => 'Unknown action']);
