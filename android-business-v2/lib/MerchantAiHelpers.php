<?php

/**
 * AI assistant helpers for android-business-v2 (quota, account context).
 */
class MerchantAiHelpers
{
    public const DAILY_LIMIT = 5;

    /**
     * Get daily quota limit from tbl_ai_settings, falling back to DAILY_LIMIT constant.
     */
    private function getDailyLimitFromDb(): int
    {
        try {
            $conn = $this->auth->connect();
            if (!$conn) return self::DAILY_LIMIT;
            $res = $conn->query("SELECT setting_value FROM tbl_ai_settings WHERE setting_key='daily_quota' LIMIT 1");
            if ($res && $row = $res->fetch_assoc()) {
                $val = (int) ($row['setting_value'] ?? 0);
                if ($val > 0) return $val;
            }
        } catch (\Throwable $e) {
            // Table may not exist yet — fall back to constant
        }
        return self::DAILY_LIMIT;
    }

    /** @var Auth */
    private $auth;

    /** @var MerchantHelpers */
    private $helpers;

    /** @var Setting|null */
    private $setting;

    public function __construct($auth, MerchantHelpers $helpers, $setting = null)
    {
        $this->auth = $auth;
        $this->helpers = $helpers;
        $this->setting = $setting;
    }

    public function usageTimezone(): DateTimeZone
    {
        return new DateTimeZone('Africa/Lagos');
    }

    public function todayDateString(): string
    {
        return (new DateTimeImmutable('now', $this->usageTimezone()))->format('Y-m-d');
    }

    public function ensureUsageTable(): void
    {
        $conn = $this->auth->connect();
        $conn->query(
            'CREATE TABLE IF NOT EXISTS `tbl_ai_daily_usage` (
              `user_id` varchar(64) NOT NULL,
              `usage_date` date NOT NULL,
              `question_count` int(11) NOT NULL DEFAULT 0,
              PRIMARY KEY (`user_id`, `usage_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
        );
    }

    /**
     * @return array{limit:int,used:int,remaining:int,resets_at:string,resets_at_label:string}
     */
    public function getQuota(string $userId): array
    {
        $this->ensureUsageTable();
        $limit = $this->getDailyLimitFromDb();
        $date = $this->todayDateString();
        $used = 0;
        $row = $this->auth->getData(false, 'tbl_ai_daily_usage', [
            'user_id' => $userId,
            'usage_date' => $date,
        ]);
        if (is_array($row)) {
            $used = (int) ($row['question_count'] ?? 0);
        }
        $remaining = max(0, $limit - $used);
        $resetsAt = $this->nextMidnightIso();
        return [
            'limit' => $limit,
            'used' => $used,
            'remaining' => $remaining,
            'resets_at' => $resetsAt,
            'resets_at_label' => $this->resetsAtLabel(),
        ];
    }

    /**
     * Check remaining quota without incrementing (use before calling the LLM).
     *
     * @return array{ok:bool,quota:array,code?:string,message?:string}
     */
    public function checkQuotaAvailable(string $userId): array
    {
        $quota = $this->getQuota($userId);
        if ($quota['remaining'] <= 0) {
            return [
                'ok' => false,
                'quota' => $quota,
                'code' => 'DAILY_LIMIT_REACHED',
                'message' => 'You have used all ' . $this->getDailyLimitFromDb() . ' AI questions for today. Try again ' . $quota['resets_at_label'] . '.',
            ];
        }
        return ['ok' => true, 'quota' => $quota];
    }

    /**
     * @return array{ok:bool,quota:array,code?:string,message?:string}
     */
    public function consumeQuota(string $userId): array
    {
        $check = $this->checkQuotaAvailable($userId);
        if (!$check['ok']) {
            return $check;
        }
        $this->ensureUsageTable();
        $date = $this->todayDateString();
        $conn = $this->auth->connect();
        $uid = $conn->real_escape_string($userId);
        $conn->query(
            "INSERT INTO tbl_ai_daily_usage (user_id, usage_date, question_count) VALUES ('$uid', '$date', 1)
             ON DUPLICATE KEY UPDATE question_count = question_count + 1"
        );
        return ['ok' => true, 'quota' => $this->getQuota($userId)];
    }

    private function getListingDailyLimit(): int
    {
        $conn = $this->auth->connect();
        if (!$conn) return 15;
        $res = $conn->query("SELECT setting_value FROM tbl_ai_settings WHERE setting_key='listing_daily_quota' LIMIT 1");
        if ($res && ($row = $res->fetch_assoc())) return max(1, min(100, (int) $row['setting_value']));
        return 15;
    }

    public function getListingQuota(string $userId): array
    {
        $conn = $this->auth->connect();
        if (!$conn) throw new RuntimeException('Database unavailable');
        $conn->query('CREATE TABLE IF NOT EXISTS `tbl_ai_listing_daily_usage` (
          `user_id` varchar(64) NOT NULL, `usage_date` date NOT NULL,
          `generation_count` int(11) NOT NULL DEFAULT 0,
          PRIMARY KEY (`user_id`, `usage_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        $uid = $conn->real_escape_string($userId);
        $date = $this->todayDateString();
        $res = $conn->query("SELECT generation_count FROM tbl_ai_listing_daily_usage WHERE user_id='$uid' AND usage_date='$date' LIMIT 1");
        $row = $res ? $res->fetch_assoc() : null;
        $limit = $this->getListingDailyLimit();
        return [
            'limit' => $limit,
            'used' => (int) ($row['generation_count'] ?? 0),
            'remaining' => max(0, $limit - (int) ($row['generation_count'] ?? 0)),
            'resets_at' => $this->nextMidnightIso(),
            'resets_at_label' => $this->resetsAtLabel(),
        ];
    }

    public function consumeListingQuota(string $userId): array
    {
        $conn = $this->auth->connect();
        if (!$conn) throw new RuntimeException('Database unavailable');
        $conn->query('CREATE TABLE IF NOT EXISTS `tbl_ai_listing_daily_usage` (
          `user_id` varchar(64) NOT NULL, `usage_date` date NOT NULL,
          `generation_count` int(11) NOT NULL DEFAULT 0,
          PRIMARY KEY (`user_id`, `usage_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        $uid = $conn->real_escape_string($userId);
        $date = $this->todayDateString();
        $limit = $this->getListingDailyLimit();
        $conn->begin_transaction();
        try {
            $conn->query("INSERT IGNORE INTO tbl_ai_listing_daily_usage (user_id, usage_date, generation_count) VALUES ('$uid', '$date', 0)");
            $res = $conn->query("SELECT generation_count FROM tbl_ai_listing_daily_usage WHERE user_id='$uid' AND usage_date='$date' FOR UPDATE");
            $row = $res ? $res->fetch_assoc() : null;
            $used = (int) ($row['generation_count'] ?? 0);
            if ($used >= $limit) {
                $conn->commit();
                $quota = $this->getListingQuota($userId);
                return ['ok' => false, 'quota' => $quota, 'code' => 'DAILY_LIMIT_REACHED', 'message' => 'Daily AI product generation limit reached. Try again ' . $quota['resets_at_label'] . '.'];
            }
            $conn->query("UPDATE tbl_ai_listing_daily_usage SET generation_count = generation_count + 1 WHERE user_id='$uid' AND usage_date='$date'");
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            throw $e;
        }
        return ['ok' => true, 'quota' => $this->getListingQuota($userId)];
    }

    private function nextMidnightIso(): string
    {
        $tz = $this->usageTimezone();
        $now = new DateTimeImmutable('now', $tz);
        $midnight = $now->modify('tomorrow')->setTime(0, 0, 0);
        return $midnight->format(DateTimeInterface::ATOM);
    }

    private function resetsAtLabel(): string
    {
        $tz = $this->usageTimezone();
        $now = new DateTimeImmutable('now', $tz);
        $midnight = $now->modify('tomorrow')->setTime(0, 0, 0);
        if ($now->format('Y-m-d') === $midnight->modify('-1 day')->format('Y-m-d')) {
            return 'at midnight tonight';
        }
        return 'at ' . $midnight->format('g:i A') . ' tomorrow';
    }

    public function resolveBusinessId(string $userId, string $businessId): string
    {
        $businessId = trim($businessId);
        if ($businessId !== '') {
            $biz = $this->auth->getData(false, 'tbl_business', ['business' => $businessId, 'user' => $userId]);
            if ($biz !== false) {
                return $businessId;
            }
            foreach ($this->helpers->businessIdsForUser($userId) as $id) {
                if ($id === $businessId) {
                    return $businessId;
                }
            }
        }
        $primary = $this->helpers->primaryBusinessForUser($userId);
        if (is_array($primary) && !empty($primary['business'])) {
            return (string) $primary['business'];
        }
        $ids = $this->helpers->businessIdsForUser($userId);
        return count($ids) > 0 ? $ids[0] : '';
    }

    /**
     * Build plain-text account context for AI system prompt.
     */
    public function buildAccountContext(string $userId, string $businessId): string
    {
        $businessId = $this->resolveBusinessId($userId, $businessId);
        $lines = [];
        $user = $this->auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
        if (is_array($user)) {
            $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            $lines[] = 'Merchant: ' . ($name !== '' ? $name : 'Seller');
            $lines[] = 'Email: ' . ($user['email'] ?? '');
            $lines[] = 'Phone: ' . ($user['phone'] ?? '');
        }

        $bizIds = $this->helpers->businessIdsForUser($userId);
        if (count($bizIds) > 0) {
            $names = [];
            foreach ($bizIds as $bid) {
                $b = $this->auth->getData(false, 'tbl_business', ['business' => $bid]);
                $names[] = $bid . ' (' . (is_array($b) ? ($b['name'] ?? 'Shop') : 'Shop') . ')';
            }
            $lines[] = 'Businesses owned: ' . implode('; ', $names);
        } else {
            $lines[] = 'Businesses owned: none yet';
        }

        if ($businessId === '') {
            $lines[] = 'Primary business: not set';
            return implode("\n", $lines);
        }

        $biz = $this->auth->getData(false, 'tbl_business', ['business' => $businessId]);
        $bizName = is_array($biz) ? ($biz['name'] ?? 'Shop') : 'Shop';
        $lines[] = 'Primary business for this chat: ' . $businessId . ' (' . $bizName . ')';

        $setup = $this->helpers->setupStatus($userId);
        $lines[] = 'Setup complete: ' . ($setup['complete'] ? 'yes' : 'no');
        if (!$setup['complete'] && !empty($setup['missing'])) {
            $lines[] = 'Setup missing: ' . implode(', ', $setup['missing']);
        }

        $conn = $this->auth->connect();
        $bidEsc = $conn->real_escape_string($businessId);
        $locLines = $this->locationLinesForBusiness($userId, $businessId);
        if (count($locLines) > 0) {
            $lines[] = 'Locations for primary business (use location_id for update/delete):';
            foreach ($locLines as $locLine) {
                $lines[] = ' - ' . $locLine;
            }
        } else {
            $lines[] = 'Locations: none yet — user should add state + LGA locations.';
        }

        $orderWhere = $this->helpers->merchantOrderWhereSql($userId);
        $totalSales = 0;
        $openOrders = 0;
        $sqlSales = $conn->query("SELECT amt, fees FROM tbl_order o WHERE $orderWhere AND status=3");
        if ($sqlSales) {
            while ($row = $sqlSales->fetch_assoc()) {
                $totalSales += (float) $row['amt'] + (float) ($row['fees'] ?? 0);
            }
        }
        $rOpen = $conn->query("SELECT COUNT(*) c FROM tbl_order o WHERE $orderWhere AND status NOT IN (4,5)");
        if ($rOpen) {
            $openOrders = (int) ($rOpen->fetch_assoc()['c'] ?? 0);
        }
        $lines[] = 'Total completed sales (all businesses): ' . $this->auth->naira($totalSales);
        $lines[] = 'Open orders count: ' . $openOrders;

        $shopViews = 0;
        $productViews = 0;
        if (function_exists('mubbi_business_views')) {
            $shopViews = mubbi_business_views($this->auth, $businessId);
        }
        if (function_exists('mubbi_sum_product_views_for_business')) {
            $productViews = mubbi_sum_product_views_for_business($this->auth, $businessId);
        }
        $lines[] = 'Shop views (primary business): ' . $shopViews;
        $lines[] = 'Product views (primary business): ' . $productViews;

        $prodCount = $this->helpers->productCountForUser($userId);
        $lines[] = 'Total products (account): ' . $prodCount;

        require_once __DIR__ . '/category_helpers.php';
        $catPayload = mubbi_merchant_category_payload($this->auth);
        $selectable = $catPayload['selectable'] ?? [];
        if (count($selectable) > 0) {
            $lines[] = 'Product categories (use category_id from this list for create-product — subcategory ids only):';
            foreach (array_slice($selectable, 0, 40) as $cat) {
                $lines[] = ' - ' . ($cat['id'] ?? '') . ' | ' . ($cat['name'] ?? '');
            }
        } else {
            $lines[] = 'Product categories: none loaded — ask seller to pick category on the confirm card.';
        }

        $products = $this->topProductsForBusiness($businessId, 10);
        if (count($products) > 0) {
            $lines[] = 'Top products (primary business):';
            foreach ($products as $p) {
                $lines[] = ' - ' . ($p['product_id'] ?? '') . ' | ' . $p['name'] . ' | price ' . $p['price'] . ' | stock ' . $p['quantity'];
            }
        }

        $reviewRows = $this->helpers->reviewsForBusiness($businessId);
        $summary = $this->helpers->reviewSummaryFromRows($reviewRows);
        $lines[] = 'Reviews summary: ' . ($summary['review_no'] ?? '0 reviews') . ', avg ' . ($summary['rating'] ?? 0);
        $negative = array_filter($reviewRows, function ($row) {
            return (int) ($row['rating'] ?? 5) <= 3;
        });
        $negative = array_slice(array_values($negative), 0, 3);
        foreach ($negative as $rev) {
            $snippet = mb_substr(trim((string) ($rev['review'] ?? '')), 0, 120);
            $lines[] = 'Recent lower review (' . ($rev['rating'] ?? '?') . '★): ' . $snippet;
        }

        $lines[] = 'Answer only about this merchant account and their Mubbi seller data. Do not invent order IDs or sales figures.';
        return implode("\n", $lines);
    }

    /**
     * @return list<array{name:string,price:string,quantity:int,views:int}>
     */
    private function topProductsForBusiness(string $businessId, int $limit): array
    {
        $conn = $this->auth->connect();
        $bid = $conn->real_escape_string($businessId);
        $out = [];
        $sql = "SELECT p.product, p.name, p.price, p.quantity, COALESCE(p.views,0) views
                FROM tbl_product p
                INNER JOIN tbl_product_shop ps ON p.product = ps.product
                WHERE ps.business=\"$bid\" AND ps.status IN (1,2) AND p.status IN (1,2)
                ORDER BY p.views DESC, p.created DESC LIMIT " . (int) $limit;
        $res = @$conn->query($sql);
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $out[] = [
                    'product_id' => (string) ($row['product'] ?? ''),
                    'name' => (string) ($row['name'] ?? ''),
                    'price' => $this->auth->naira((float) ($row['price'] ?? 0)),
                    'quantity' => (int) ($row['quantity'] ?? 0),
                    'views' => (int) ($row['views'] ?? 0),
                ];
            }
            return $out;
        }
        $res2 = @$conn->query(
            "SELECT product, name, price, quantity, COALESCE(views,0) views FROM tbl_product
             WHERE business=\"$bid\" AND status IN (1,2)
             ORDER BY views DESC, created DESC LIMIT " . (int) $limit
        );
        if ($res2 && $res2->num_rows > 0) {
            while ($row = $res2->fetch_assoc()) {
                $out[] = [
                    'product_id' => (string) ($row['product'] ?? ''),
                    'name' => (string) ($row['name'] ?? ''),
                    'price' => $this->auth->naira((float) ($row['price'] ?? 0)),
                    'quantity' => (int) ($row['quantity'] ?? 0),
                    'views' => (int) ($row['views'] ?? 0),
                ];
            }
        }
        return $out;
    }

    /**
     * @return list<string>
     */
    private function locationLinesForBusiness(string $userId, string $businessId): array
    {
        if ($businessId === '') {
            return [];
        }
        $lines = [];
        $seen = [];
        if ($this->helpers->tableExists('tbl_business_location')) {
            $res = $this->auth->sqlSelect(
                'SELECT location, state, lga, town, address, status FROM tbl_business_location WHERE business=? AND status IN (0,1,2) ORDER BY location ASC',
                's',
                $businessId
            );
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $id = (string) ($row['location'] ?? '');
                    if ($id === '' || isset($seen[$id])) {
                        continue;
                    }
                    $seen[$id] = true;
                    $label = trim(($row['state'] ?? '') . ', ' . ($row['lga'] ?? ''));
                    if (!empty($row['town'])) {
                        $label .= ', ' . $row['town'];
                    }
                    $lines[] = $id . ' | ' . $label . (empty($row['address']) ? '' : ' | ' . $row['address']);
                }
            }
        }
        if (count($lines) === 0) {
            $shops = $this->auth->getData(true, 'tbl_shop', ['business' => $businessId, 'user' => $userId]);
            if (is_array($shops)) {
                foreach ($shops as $s) {
                    $id = (string) ($s['shop'] ?? '');
                    if ($id === '' || isset($seen[$id])) {
                        continue;
                    }
                    if ((int) ($s['status'] ?? 1) === 0) {
                        continue;
                    }
                    $seen[$id] = true;
                    $label = trim(($s['state'] ?? '') . ', ' . ($s['lga'] ?? ''));
                    $lines[] = $id . ' | ' . $label;
                }
            }
        }
        return $lines;
    }

    public function conversationContextPayload(string $businessId, array $history = []): array
    {
        return [
            'app' => 'mubbi-seller-v2',
            'business_id' => $businessId,
            'history' => $history,
        ];
    }
}
