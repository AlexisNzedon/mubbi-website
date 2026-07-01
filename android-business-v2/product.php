<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

$type = $_POST['type'] ?? $_POST['action'] ?? '';
$userId = $auth->XSS($_POST['user_id'] ?? '');
$helpers = new MerchantHelpers($auth);
$primaryBiz = $helpers->primaryBusinessForUser($userId);
$businessId = is_array($primaryBiz) ? ($primaryBiz['business'] ?? '') : '';

function productCategoryFields($auth, array $row, array &$nameCache = [])
{
    $catRaw = $row['category_id'] ?? $row['sub_cat'] ?? 0;
    $catId = is_numeric($catRaw) ? (int) $catRaw : (int) preg_replace('/\D+/', '', (string) $catRaw);
    if ($catId <= 0) {
        return ['category_id' => 0, 'category_name' => ''];
    }
    if (!array_key_exists($catId, $nameCache)) {
        $cat = $auth->getData(false, 'tbl_category', ['id' => $catId]);
        $nameCache[$catId] = $cat !== false ? (string) ($cat['name'] ?? '') : '';
    }

    return ['category_id' => $catId, 'category_name' => $nameCache[$catId]];
}

function productRowToJson($auth, $row, array &$nameCache = [])
{
    $pid = $row['product'];
    $cover = $row['cover_image'] ?? '';
    if ($cover === '') {
        $img = $auth->getData(false, 'tbl_product_image', ['product' => $pid, 'sort_order' => 0]);
        if ($img !== false) {
            $cover = $img['file_name'];
        }
    }
    $coverUrl = $cover !== '' ? $auth->generate_url('asset/img/product/' . $cover) : '';

    return array_merge([
        'product' => $pid,
        'name' => $row['name'],
        'price' => (float) $row['price'],
        'quantity' => (int) $row['quantity'],
        'status' => (int) $row['status'],
        'business' => $row['business'] ?? '',
        'cover_url' => $coverUrl,
        'flag_fast_delivery' => (int) ($row['flag_fast_delivery'] ?? 0),
        'flag_authentic' => (int) ($row['flag_authentic'] ?? 0),
        'flag_verified' => (int) ($row['flag_verified'] ?? 0),
        'description' => $auth->repairQuotedText($row['description'] ?? $row['desc'] ?? ''),
        'slug' => $row['slug'] ?? '',
        'views' => mubbi_product_views($row),
    ], productCategoryFields($auth, $row, $nameCache));
}

if ($type === 'list') {
    $list = [];
    $bizIds = $helpers->businessIdsForUser($userId);
    $conn = $auth->connect();
    if (count($bizIds) > 0) {
        $quoted = array_map(fn ($id) => '"' . $conn->real_escape_string($id) . '"', $bizIds);
        $userEsc = $conn->real_escape_string($userId);
        $bizClause = '';
        $chk = $conn->query("SHOW COLUMNS FROM tbl_product LIKE 'business'");
        if ($chk && $chk->num_rows > 0) {
            $bizClause = ' OR business IN (' . implode(',', $quoted) . ')';
        }
        $sql = "SELECT * FROM tbl_product WHERE (user=\"$userEsc\"$bizClause) AND status<>3 ORDER BY updated DESC";
        $res = $conn->query($sql);
        if ($res === false) {
            $res = null;
        }
    } else {
        $res = $auth->sqlSelect(
            'SELECT * FROM tbl_product WHERE user=? AND status<>3 ORDER BY updated DESC',
            's',
            $userId
        );
    }
    if ($res && $res->num_rows > 0) {
        $catNames = [];
        while ($row = $res->fetch_assoc()) {
            $list[] = productRowToJson($auth, $row, $catNames);
        }
    }
    echo json_encode(['error' => false, 'products' => $list]);
    exit;
}

if ($type === 'detail') {
    $pid = $auth->XSS($_POST['product'] ?? $_POST['product_id'] ?? '');
    $row = $auth->getData(false, 'tbl_product', ['product' => $pid, 'user' => $userId]);
    if ($row === false) {
        echo json_encode(['error' => true, 'message' => 'Product not found']);
        exit;
    }
    $payload = productRowToJson($auth, $row);
    $specs = [];
    $sres = $auth->sqlSelect('SELECT spec_label,spec_value,sort_order FROM tbl_product_spec WHERE product=? ORDER BY sort_order', 's', $pid);
    if ($sres) {
        while ($s = $sres->fetch_assoc()) {
            $specs[] = ['label' => $s['spec_label'], 'value' => $s['spec_value']];
        }
    }
    $images = [];
    $ires = $auth->sqlSelect('SELECT file_name,sort_order FROM tbl_product_image WHERE product=? ORDER BY sort_order', 's', $pid);
    if ($ires) {
        while ($im = $ires->fetch_assoc()) {
            $images[] = [
                'file' => $im['file_name'],
                'url' => $auth->generate_url('asset/img/product/' . $im['file_name']),
                'sort_order' => (int) $im['sort_order'],
            ];
        }
    }
    $payload['specs'] = $specs;
    $payload['images'] = $images;
    $payload['desc'] = $auth->repairQuotedText($row['description'] ?? $row['desc'] ?? '');
    $payload = array_merge($payload, productCategoryFields($auth, $row));
    echo json_encode(['error' => false, 'product' => $payload]);
    exit;
}

if ($type === 'save') {
    try {
        $pid = $auth->XSS($_POST['product'] ?? '');
        $isNew = $pid === '';
        if ($isNew) {
            $pid = 'PID-' . rand(11111111111, 99999999999);
        }
        $name = $auth->XSS($_POST['name'] ?? '');
        if ($name === '') {
            echo json_encode(['error' => true, 'message' => 'Product name is required']);
            exit;
        }
        $price = (float) ($_POST['price'] ?? 0);
        $qty = (int) ($_POST['quantity'] ?? 0);
        $desc = $auth->XSS($_POST['desc'] ?? '');
        $catRaw = trim((string) ($_POST['category_id'] ?? $_POST['sub_cat'] ?? ''));
        $catId = $catRaw !== '' && ctype_digit($catRaw) ? (int) $catRaw : 0;
        $subCat = $catId > 0 ? (string) $catId : '0';
        if ($isNew && $catId <= 0) {
            echo json_encode(['error' => true, 'message' => 'Select a product category']);
            exit;
        }
        $ffd = (int) ($_POST['flag_fast_delivery'] ?? 0);
        $fa = (int) ($_POST['flag_authentic'] ?? 0);
        $fv = (int) ($_POST['flag_verified'] ?? 0);
        $now = time();
        $slugBase = strtolower(preg_replace('/[^a-z0-9]+/', '-', $name));
        $bizSlug = is_array($primaryBiz) ? ($primaryBiz['slug'] ?? '') : '';
        $fullSlug = $bizSlug !== '' ? $bizSlug . '/' . trim($slugBase, '-') : trim($slugBase, '-');
        $status = isset($_POST['status']) ? (int) $_POST['status'] : 1;

        $hasBusinessCol = $helpers->tableExists('tbl_product')
            && ($chk = $auth->connect()->query("SHOW COLUMNS FROM tbl_product LIKE 'business'"))
            && $chk->num_rows > 0;
        $hasTrustFlags = ($chk = $auth->connect()->query("SHOW COLUMNS FROM tbl_product LIKE 'flag_fast_delivery'"))
            && $chk->num_rows > 0;
        $hasCategoryId = ($chk = $auth->connect()->query("SHOW COLUMNS FROM tbl_product LIKE 'category_id'"))
            && $chk->num_rows > 0;

        if ($isNew) {
            if ($hasBusinessCol && $hasTrustFlags && $hasCategoryId) {
                $ok = $auth->sqlInsert(
                    'INSERT INTO tbl_product(product,user,business,name,price,quantity,description,slug,sub_cat,category_id,status,flag_fast_delivery,flag_authentic,flag_verified,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    'ssssdisssiiiiiii',
                    $pid,
                    $userId,
                    $businessId,
                    $name,
                    $price,
                    $qty,
                    $desc,
                    $fullSlug,
                    $subCat,
                    $catId,
                    $status,
                    $ffd,
                    $fa,
                    $fv,
                    $now,
                    $now
                );
            } else {
                $ok = $auth->sqlInsert(
                    'INSERT INTO tbl_product(product,user,name,price,quantity,description,slug,sub_cat,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                    'sssdissiii',
                    $pid,
                    $userId,
                    $name,
                    $price,
                    $qty,
                    $desc,
                    $fullSlug,
                    $subCat,
                    $status,
                    $now,
                    $now
                );
            }
        } else {
            $existing = $auth->getData(false, 'tbl_product', ['product' => $pid]);
            if ($existing === false) {
                echo json_encode(['error' => true, 'message' => 'Product not found']);
                exit;
            }
            $bizIds = $helpers->businessIdsForUser($userId);
            $ownerUser = ($existing['user'] ?? '') === $userId;
            $ownerBiz = !empty($existing['business']) && in_array($existing['business'], $bizIds, true);
            if (!$ownerUser && !$ownerBiz) {
                echo json_encode(['error' => true, 'message' => 'Product not found']);
                exit;
            }

            $conn = $auth->connect();
            if ($hasTrustFlags && $hasCategoryId) {
                $stmt = $conn->prepare(
                    'UPDATE tbl_product SET name=?,price=?,quantity=?,description=?,category_id=?,sub_cat=?,status=?,flag_fast_delivery=?,flag_authentic=?,flag_verified=?,updated=? WHERE product=?'
                );
                if ($stmt) {
                    $stmt->bind_param(
                        'sdisisiiiiis',
                        $name,
                        $price,
                        $qty,
                        $desc,
                        $catId,
                        $subCat,
                        $status,
                        $ffd,
                        $fa,
                        $fv,
                        $now,
                        $pid
                    );
                    $ok = $stmt->execute();
                    $stmt->close();
                } else {
                    $ok = false;
                }
            } else {
                $stmt = $conn->prepare(
                    'UPDATE tbl_product SET name=?,price=?,quantity=?,description=?,sub_cat=?,status=?,updated=? WHERE product=?'
                );
                if ($stmt) {
                    $stmt->bind_param(
                        'sdissiis',
                        $name,
                        $price,
                        $qty,
                        $desc,
                        $subCat,
                        $status,
                        $now,
                        $pid
                    );
                    $ok = $stmt->execute();
                    $stmt->close();
                } else {
                    $ok = false;
                }
            }
            if ($ok !== true) {
                echo json_encode(['error' => true, 'message' => 'Save failed']);
                exit;
            }
        }

        if ($ok === -1 || $ok === false) {
            echo json_encode(['error' => true, 'message' => 'Save failed']);
            exit;
        }

        if ($isNew && $businessId !== '' && $helpers->tableExists('tbl_product_shop')) {
            $shopId = '';
            $shopRow = $auth->getData(false, 'tbl_shop', ['business' => $businessId, 'user' => $userId]);
            if ($shopRow !== false && !empty($shopRow['shop'])) {
                $shopId = (string) $shopRow['shop'];
            } else {
                $shops = $auth->getData(true, 'tbl_shop', ['business' => $businessId]);
                if (is_array($shops)) {
                    foreach ($shops as $s) {
                        if (!empty($s['shop']) && (int) ($s['status'] ?? 1) !== 0) {
                            $shopId = (string) $s['shop'];
                            break;
                        }
                    }
                }
            }
            if ($shopId !== '') {
                $linked = $auth->getData(false, 'tbl_product_shop', ['product' => $pid, 'business' => $businessId]);
                if ($linked === false) {
                    $conn = $auth->connect();
                    $hasPsStatus = ($chkPs = $conn->query("SHOW COLUMNS FROM tbl_product_shop LIKE 'status'"))
                        && $chkPs->num_rows > 0;
                    if ($hasPsStatus) {
                        $auth->sqlInsert(
                            'INSERT INTO tbl_product_shop(product,shop,business,status,created,updated) VALUES (?,?,?,?,?,?)',
                            'sssiii',
                            $pid,
                            $shopId,
                            $businessId,
                            $status,
                            $now,
                            $now
                        );
                    } else {
                        $auth->sqlInsert(
                            'INSERT INTO tbl_product_shop(product,shop,business) VALUES (?,?,?)',
                            'sss',
                            $pid,
                            $shopId,
                            $businessId
                        );
                    }
                }
            }
        }

        if (!empty($_POST['specs_json']) && $helpers->tableExists('tbl_product_spec')) {
            $specs = json_decode($_POST['specs_json'], true);
            if (is_array($specs)) {
                $conn = $auth->connect();
                $pidEsc = $conn->real_escape_string($pid);
                $conn->query('DELETE FROM tbl_product_spec WHERE product="' . $pidEsc . '"');
                $i = 0;
                foreach ($specs as $sp) {
                    if (empty($sp['label']) || empty($sp['value'])) {
                        continue;
                    }
                    $auth->sqlInsert(
                        'INSERT INTO tbl_product_spec(product,spec_label,spec_value,sort_order,created,updated) VALUES (?,?,?,?,?,?)',
                        'sssiii',
                        $pid,
                        $auth->XSS($sp['label']),
                        $auth->XSS($sp['value']),
                        $i,
                        $now,
                        $now
                    );
                    $i++;
                }
            }
        }

        if ($isNew && $status === 1) {
            $notifyBizId = $businessId;
            if ($notifyBizId === '' && is_array($primaryBiz)) {
                $notifyBizId = (string) ($primaryBiz['business'] ?? '');
            }
            if ($notifyBizId !== '') {
                require_once dirname(__DIR__) . '/android-user-v2/lib/product_follower_notify.php';
                try {
                    $priceDisplay = method_exists($auth, 'naira')
                        ? $auth->naira($price)
                        : '₦' . number_format($price, 2);
                    mubbi_notify_followers_new_product($auth, [
                        'business_id' => $notifyBizId,
                        'product_id' => $pid,
                        'product_name' => $name,
                        'product_slug' => $fullSlug,
                        'business_slug' => $bizSlug,
                        'price_display' => $priceDisplay,
                        'seller_user_id' => $userId,
                    ]);
                } catch (Throwable $notifyEx) {
                    error_log('product.php follower notify: ' . $notifyEx->getMessage());
                }
            }
        }

        echo json_encode(['error' => false, 'product' => $pid]);
    } catch (Throwable $e) {
        error_log('product.php save: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => true, 'message' => 'Could not save product']);
    }
    exit;
}

if ($type === 'set-status') {
    $pid = $auth->XSS($_POST['product'] ?? '');
    $status = (int) ($_POST['status'] ?? 2);
    $ok = $auth->sqlUpdate('UPDATE tbl_product SET status=?,updated=? WHERE product=? AND user=?', 'iiss', $status, time(), $pid, $userId);
    echo json_encode(['error' => $ok === -1, 'message' => $ok === -1 ? 'Failed' : 'Updated']);
    exit;
}

echo json_encode(['error' => true, 'message' => 'Unknown type']);
