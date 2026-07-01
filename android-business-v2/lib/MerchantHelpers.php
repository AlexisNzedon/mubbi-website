<?php

class MerchantHelpers
{
    /** @var Auth */
    private $auth;

    /** @var Setting */
    private $setting;

    public function __construct(Auth $auth, ?Setting $setting = null)
    {
        $this->auth = $auth;
        $this->setting = $setting ?? new Setting();
    }

    /**
     * Business IDs owned by user.
     * @return string[]
     */
    public function businessIdsForUser(string $userId): array
    {
        $bizs = $this->auth->getData(true, 'tbl_business', ['user' => $userId]);
        if ($bizs === false || !is_array($bizs)) {
            return [];
        }
        $out = [];
        foreach ($bizs as $b) {
            if (!empty($b['business'])) {
                $out[] = $b['business'];
            }
        }
        return $out;
    }

    /**
     * Location public IDs for user's businesses (v2).
     * @return string[]
     */
    public function locationIdsForUser(string $userId): array
    {
        $bizIds = $this->businessIdsForUser($userId);
        if (count($bizIds) === 0) {
            return [];
        }
        $out = [];
        if ($this->tableExists('tbl_business_location')) {
            $conn = $this->auth->connect();
            $quoted = array_map(function ($id) use ($conn) {
                return '"' . $conn->real_escape_string($id) . '"';
            }, $bizIds);
            $sql = 'SELECT location FROM tbl_business_location WHERE business IN (' . implode(',', $quoted) . ')';
            $res = $conn->query($sql);
            if ($res && $res->num_rows > 0) {
                while ($row = $res->fetch_assoc()) {
                    $out[] = $row['location'];
                }
            }
        }
        // Fallback: legacy shops until migration
        if (count($out) === 0) {
            $shops = $this->auth->getData(true, 'tbl_shop', ['user' => $userId]);
            if ($shops !== false) {
                foreach ($shops as $s) {
                    if (!empty($s['shop'])) {
                        $out[] = $s['shop'];
                    }
                }
            }
        }
        return $out;
    }

    /**
     * SQL IN clause for order scope (business or location or shop).
     */
    public function orderScopeSql(string $userId): array
    {
        $locIds = $this->locationIdsForUser($userId);
        $bizIds = $this->businessIdsForUser($userId);
        return [
            'locations' => $locIds,
            'businesses' => $bizIds,
            'location_in' => count($locIds) > 0 ? implode(',', array_map(fn ($x) => '"' . $x . '"', $locIds)) : '"0"',
            'business_in' => count($bizIds) > 0 ? implode(',', array_map(fn ($x) => '"' . $x . '"', $bizIds)) : '"0"',
        ];
    }

    /** @var array<string, bool> */
    private static $columnCache = [];

    public function tableExists(string $table): bool
    {
        $key = 'table:' . $table;
        if (isset(self::$columnCache[$key])) {
            return self::$columnCache[$key];
        }
        $conn = $this->auth->connect();
        $t = $conn->real_escape_string($table);
        $res = $conn->query("SHOW TABLES LIKE '$t'");
        self::$columnCache[$key] = $res && $res->num_rows > 0;
        return self::$columnCache[$key];
    }

    public function tableHasColumn(string $table, string $column): bool
    {
        if (!$this->tableExists($table)) {
            return false;
        }
        $key = $table . '.' . $column;
        if (isset(self::$columnCache[$key])) {
            return self::$columnCache[$key];
        }
        $conn = $this->auth->connect();
        if ($conn === false) {
            return false;
        }
        $t = $conn->real_escape_string($table);
        $c = $conn->real_escape_string($column);
        $res = $conn->query("SHOW COLUMNS FROM `$t` LIKE '$c'");
        self::$columnCache[$key] = $res && $res->num_rows > 0;
        return self::$columnCache[$key];
    }

    /**
     * SQL fragment: orders visible to merchant (legacy shop + optional v2 business/location).
     */
    public function merchantOrderWhereSql(string $userId): string
    {
        $conn = $this->auth->connect();
        $shopIn = '"0"';
        $shopIdSet = [];
        $userShops = $this->auth->getData(true, 'tbl_shop', ['user' => $userId]);
        if ($userShops !== false) {
            foreach ($userShops as $s) {
                if (!empty($s['shop'])) {
                    $shopIdSet[$s['shop']] = true;
                }
            }
        }
        $bizIds = $this->businessIdsForUser($userId);
        if (count($bizIds) > 0) {
            $quotedBiz = array_map(fn ($id) => '"' . $conn->real_escape_string($id) . '"', $bizIds);
            $bizShopSql = 'SELECT shop FROM tbl_shop WHERE business IN (' . implode(',', $quotedBiz) . ')';
            $bizShopRes = $conn->query($bizShopSql);
            if ($bizShopRes) {
                while ($row = $bizShopRes->fetch_assoc()) {
                    if (!empty($row['shop'])) {
                        $shopIdSet[$row['shop']] = true;
                    }
                }
            }
        }
        if (count($shopIdSet) > 0) {
            $shopIds = [];
            foreach (array_keys($shopIdSet) as $sid) {
                $shopIds[] = '"' . $conn->real_escape_string($sid) . '"';
            }
            $shopIn = implode(',', $shopIds);
        }
        $clause = 'o.shop IN (' . $shopIn . ')';
        $scope = $this->orderScopeSql($userId);
        if ($scope['business_in'] !== '"0"' && $this->tableHasColumn('tbl_order', 'business')) {
            $clause = '(' . $clause . ' OR o.business IN (' . $scope['business_in'] . '))';
        }
        if ($scope['location_in'] !== '"0"' && $this->tableHasColumn('tbl_order', 'location')) {
            $clause = '(' . $clause . ' OR o.location IN (' . $scope['location_in'] . '))';
        }
        return $clause;
    }

    /**
     * All businesses for a merchant (legacy accounts may have more than one).
     * @return array<int, array<string, mixed>>
     */
    public function businessesForUser(string $userId): array
    {
        $bizs = $this->auth->getData(true, 'tbl_business', ['user' => $userId]);
        if ($bizs === false || !is_array($bizs)) {
            return [];
        }
        return $bizs;
    }

    /**
     * Prefer active business with primary_location, else first active, else first row.
     */
    public function primaryBusinessForUser(string $userId): ?array
    {
        $bizs = $this->businessesForUser($userId);
        if (count($bizs) === 0) {
            return null;
        }
        foreach ($bizs as $b) {
            if ((int) ($b['status'] ?? 0) === 1 && !empty($b['primary_location'])) {
                return $b;
            }
        }
        foreach ($bizs as $b) {
            if ((int) ($b['status'] ?? 0) === 1) {
                return $b;
            }
        }
        return $bizs[0];
    }

    public function productStockForUser(string $userId): int
    {
        $conn = $this->auth->connect();
        $userEsc = $conn->real_escape_string($userId);
        $bizIds = $this->businessIdsForUser($userId);
        $sql = "SELECT quantity FROM tbl_product WHERE user=\"$userEsc\" AND status=1";
        if (count($bizIds) > 0) {
            $quoted = array_map(fn ($id) => '"' . $conn->real_escape_string($id) . '"', $bizIds);
            $bizClause = '';
            if ($this->tableHasColumn('tbl_product', 'business')) {
                $bizClause = ' OR business IN (' . implode(',', $quoted) . ')';
            }
            $sql = "SELECT quantity FROM tbl_product WHERE (user=\"$userEsc\"$bizClause) AND status=1";
        }
        $res = $conn->query($sql);
        $tstock = 0;
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $tstock += (int) ($row['quantity'] ?? 0);
            }
        }
        return $tstock;
    }

    public function productCountForUser(string $userId): int
    {
        $bizIds = $this->businessIdsForUser($userId);
        $conn = $this->auth->connect();
        $userEsc = $conn->real_escape_string($userId);
        if (count($bizIds) > 0) {
            $quoted = array_map(fn ($id) => '"' . $conn->real_escape_string($id) . '"', $bizIds);
            $bizClause = '';
            $chk = $conn->query("SHOW COLUMNS FROM tbl_product LIKE 'business'");
            if ($chk && $chk->num_rows > 0) {
                $bizClause = ' OR business IN (' . implode(',', $quoted) . ')';
            }
            $sql = "SELECT COUNT(*) AS c FROM tbl_product WHERE (user=\"$userEsc\"$bizClause) AND status<>3";
            $res = $conn->query($sql);
        } else {
            $res = $this->auth->sqlSelect(
                'SELECT COUNT(*) AS c FROM tbl_product WHERE user=? AND status<>3',
                's',
                $userId
            );
        }
        if ($res && ($row = $res->fetch_assoc())) {
            return (int) $row['c'];
        }
        return 0;
    }

    public function businessToPayload(array $biz): array
    {
        $logo = $biz['logo'] ?? 'logo.jpg';
        return [
            'business' => $biz['business'],
            'name' => $biz['name'],
            'phone' => $biz['phone'] ?? '',
            'email' => $biz['email'] ?? '',
            'desc' => $this->auth->repairQuotedText($biz['description'] ?? $biz['desc'] ?? ''),
            'slug' => $biz['slug'] ?? '',
            'logo_url' => function_exists('mubbi_business_logo_url')
                ? mubbi_business_logo_url($this->setting, $logo)
                : '',
            'banner_product' => $biz['banner_product'] ?? '',
            'status' => (int) ($biz['status'] ?? 0),
            'pay_on_delivery' => (int) ($biz['pay_on_delivery'] ?? 0),
            'free_shipping' => (int) ($biz['free_shipping'] ?? 0),
            'primary_location' => $biz['primary_location'] ?? '',
            'follower_count' => function_exists('follow_count_for_business')
                ? follow_count_for_business($this->auth, $biz['business'] ?? '')
                : 0,
            'views' => function_exists('mubbi_business_views')
                ? mubbi_business_views($this->auth, $biz['business'] ?? '', $biz)
                : 0,
            'bizVerified' => function_exists('mubbi_biz_verified_from_row')
                ? mubbi_biz_verified_from_row($biz)
                : false,
        ];
    }

    /**
     * Setup checklist for merchant onboarding.
     * Existing merchants with businesses can use the app; missing items are soft warnings only.
     */
    public function setupStatus(string $userId): array
    {
        $user = $this->auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
        $missing = [];
        $bizs = $this->businessesForUser($userId);
        $hasBusiness = count($bizs) > 0;
        $biz = $this->primaryBusinessForUser($userId);

        if (!$hasBusiness) {
            $missing[] = 'business';
        } elseif ($biz !== null) {
            $logo = $biz['logo'] ?? '';
            if ($logo === '' || $logo === 'logo.jpg' || $logo === 'logo.webp') {
                $missing[] = 'logo';
            }
        }

        $hasLocation = false;
        if ($hasBusiness) {
            if ($this->tableExists('tbl_business_location')) {
                foreach ($bizs as $b) {
                    if (empty($b['business'])) {
                        continue;
                    }
                    $loc = $this->auth->getData(false, 'tbl_business_location', [
                        'business' => $b['business'],
                        'status' => 1,
                    ]);
                    if ($loc !== false) {
                        $hasLocation = true;
                        break;
                    }
                }
            }
            if (!$hasLocation) {
                foreach ($bizs as $b) {
                    if (empty($b['business'])) {
                        continue;
                    }
                    $shop = $this->auth->getData(false, 'tbl_shop', ['business' => $b['business']]);
                    if ($shop !== false && (int) ($shop['status'] ?? 0) !== 3) {
                        $hasLocation = true;
                        break;
                    }
                }
            }
            if (!$hasLocation) {
                $shops = $this->auth->getData(true, 'tbl_shop', ['user' => $userId]);
                if ($shops !== false) {
                    foreach ($shops as $s) {
                        if (!empty($s['shop']) && (int) ($s['status'] ?? 0) !== 3) {
                            $hasLocation = true;
                            break;
                        }
                    }
                }
            }
        }
        if (!$hasLocation && $hasBusiness) {
            $missing[] = 'location';
        }

        $pay = $this->auth->getData(false, 'tbl_payment_methods', ['user' => $userId, 'status' => 1]);
        if ($pay === false) {
            $missing[] = 'payment';
        }

        $prodCount = $this->productCountForUser($userId);
        if ($prodCount === 0) {
            $missing[] = 'product';
        }

        $fname = is_array($user) ? trim((string) ($user['first_name'] ?? '')) : '';
        if ($fname === '') {
            $missing[] = 'profile';
        }

        // Legacy sellers with at least one business may enter the app; banner shows remaining steps.
        $canUseApp = $hasBusiness;

        return [
            'complete' => count($missing) === 0,
            'can_use_app' => $canUseApp,
            'has_business' => $hasBusiness,
            'business_count' => count($bizs),
            'product_count' => $prodCount,
            'missing' => $missing,
            'primary_business' => $biz !== null ? $this->businessToPayload($biz) : null,
        ];
    }

    /**
     * Line items for an order (detail screens).
     *
     * @return list<array{name: string, qty: int, unit_price: float}>
     */
    public function orderLineItems(string $orderId): array
    {
        $conn = $this->auth->connect();
        $oid = $conn->real_escape_string($orderId);
        $items = [];
        $priceCol = $this->tableHasColumn('tbl_cart', 'price') ? 'c.price' : 'p.price';
        $sql = "SELECT p.name, c.quantity, $priceCol AS unit_price
                FROM tbl_order_cart_item oci
                INNER JOIN tbl_cart c ON c.id = oci.cart
                INNER JOIN tbl_product p ON p.product = c.product
                WHERE oci.order_id = \"$oid\"";
        $res = $conn->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $items[] = [
                    'name' => $row['name'] ?? 'Item',
                    'qty' => (int) ($row['quantity'] ?? 1),
                    'unit_price' => (float) ($row['unit_price'] ?? 0),
                ];
            }
        }
        return $items;
    }

    public function orderProductNames(string $orderId): string
    {
        $conn = $this->auth->connect();
        $oid = $conn->real_escape_string($orderId);
        $names = [];
        $sql = "SELECT p.name, c.quantity
                FROM tbl_order_cart_item oci
                INNER JOIN tbl_cart c ON c.id = oci.cart
                INNER JOIN tbl_product p ON p.product = c.product
                WHERE oci.order_id = \"$oid\"
                LIMIT 8";
        $res = $conn->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $qty = (int) ($row['quantity'] ?? 1);
                $label = $row['name'] ?? 'Item';
                $names[] = $qty > 1 ? "$label ×$qty" : $label;
            }
        }
        return implode(', ', $names);
    }

    /**
     * @param list<array<string,mixed>> $rows tbl_reviews rows
     * @return array{rating: float, count: int, review_no: string, progress1: int, progress2: int, progress3: int, progress4: int, progress5: int}
     */
    public function reviewSummaryFromRows(array $rows): array
    {
        $cnt = count($rows);
        if ($cnt === 0) {
            return [
                'rating' => 0,
                'count' => 0,
                'review_no' => '0 reviews',
                'progress1' => 0,
                'progress2' => 0,
                'progress3' => 0,
                'progress4' => 0,
                'progress5' => 0,
            ];
        }
        $total = 0;
        $one = $two = $three = $four = $five = 0;
        foreach ($rows as $rev) {
            $r = (int) ($rev['rating'] ?? 0);
            $total += $r;
            if ($r === 5) {
                $five++;
            } elseif ($r === 4) {
                $four++;
            } elseif ($r === 3) {
                $three++;
            } elseif ($r === 2) {
                $two++;
            } else {
                $one++;
            }
        }
        $den = $cnt ?: 1;
        return [
            'rating' => round($total / $den, 2),
            'count' => $cnt,
            'review_no' => $cnt === 1 ? '1 review' : "$cnt reviews",
            'progress1' => (int) round(($one / $den) * 100),
            'progress2' => (int) round(($two / $den) * 100),
            'progress3' => (int) round(($three / $den) * 100),
            'progress4' => (int) round(($four / $den) * 100),
            'progress5' => (int) round(($five / $den) * 100),
        ];
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function reviewPayloadList(array $rows, ?string $targetLabel = null, ?string $targetType = null): array
    {
        $list = [];
        foreach ($rows as $rev) {
            $user = $this->auth->getData(false, 'tbl_user', ['unique_id' => $rev['user'] ?? '']);
            $name = 'Buyer';
            $photo = 'avatar.webp';
            if ($user !== false) {
                $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                if ($name === '') {
                    $name = 'Buyer';
                }
                $photo = !empty($user['photo']) ? $user['photo'] : 'avatar.webp';
            }
            $ts = (int) ($rev['date_created'] ?? 0);
            $sellerReply = '';
            $sellerReplyDate = '';
            $sellerReplyTs = 0;
            if ($this->tableHasColumn('tbl_reviews', 'seller_reply')) {
                $sellerReply = trim((string) ($rev['seller_reply'] ?? ''));
                $sellerReplyTs = (int) ($rev['seller_reply_at'] ?? 0);
                if ($sellerReplyTs > 0) {
                    $sellerReplyDate = date('M j, Y', $sellerReplyTs);
                }
            }
            $list[] = [
                'id' => $rev['id'] ?? '',
                'type' => $rev['type'] ?? $targetType ?? '',
                'review_id' => $rev['review_id'] ?? '',
                'target_name' => $targetLabel ?? '',
                'rating' => (int) ($rev['rating'] ?? 0),
                'title' => $this->auth->repairQuotedText($rev['title'] ?? ''),
                'review' => $this->auth->repairQuotedText($rev['review'] ?? ''),
                'reviewer' => $name,
                'review_date' => $ts > 0 ? date('M j, Y', $ts) : '',
                'review_ts' => $ts,
                'user_profile' => $this->auth->generate_url('asset/img/user/' . $photo),
                'seller_reply' => $this->auth->repairQuotedText($sellerReply),
                'seller_reply_date' => $sellerReplyDate,
                'seller_reply_ts' => $sellerReplyTs,
            ];
        }
        usort($list, fn ($a, $b) => ($b['review_ts'] ?? 0) <=> ($a['review_ts'] ?? 0));
        return $list;
    }

    public function reviewsForBusiness(string $businessId): array
    {
        $rows = [];
        $res = $this->auth->sqlSelect(
            'SELECT * FROM tbl_reviews WHERE review_id=? AND (type IS NULL OR type="" OR type="business") ORDER BY date_created DESC',
            's',
            $businessId
        );
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        return $rows;
    }

    public function reviewsForProduct(string $productId): array
    {
        $rows = [];
        $res = $this->auth->sqlSelect(
            'SELECT * FROM tbl_reviews WHERE review_id=? AND (type IS NULL OR type="" OR type="product") ORDER BY date_created DESC',
            's',
            $productId
        );
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        return $rows;
    }

    public function userSessionPayload(array $user, string $accType = 'business'): array
    {
        $photo = !empty($user['photo']) ? $user['photo'] : 'avatar.webp';
        $photoUrl = $this->auth->generate_url('asset/img/user/' . $photo);
        return [
            'error' => false,
            'type' => $accType,
            'user_email' => $user['email'],
            'user_firstname' => $user['first_name'],
            'user_lastname' => $user['last_name'],
            'user_phone' => $user['phone'] ?? '',
            'user_id' => $user['unique_id'],
            'photo_url' => $photoUrl,
            'acc_status' => $user['account_status'],
            'msg' => 'Login Successful!',
        ];
    }
}
