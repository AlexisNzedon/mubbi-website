<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/lib/review_helpers.php';

/**
 * Buyer reviews API.
 * POST type: myReviews — list reviews submitted by user (products + businesses)
 *   user_id (required)
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['error' => true, 'msg' => 'Invalid request method']);
	exit();
}

if (($_POST['type'] ?? '') !== 'myReviews') {
	echo json_encode(['error' => true, 'msg' => 'Unknown request type']);
	exit();
}

$user_id = $auth->XSS($_POST['user_id'] ?? '');
if ($user_id === '') {
	echo json_encode(['error' => true, 'msg' => 'user_id required']);
	exit();
}

$list = [];
$rows = $auth->sqlSelect(
	'SELECT * FROM tbl_reviews WHERE user=? ORDER BY date_created DESC',
	's',
	$user_id
);

if ($rows && $rows->num_rows > 0) {
	while ($rev = $rows->fetch_assoc()) {
		$type = strtolower(trim((string)($rev['type'] ?? '')));
		$targetId = $rev['review_id'];
		$targetName = 'Unavailable';
		$targetSlug = '';
		$businessSlug = '';
		$targetImage = '';

		if ($type === 'product') {
			$pageProduct = $auth->getData(false, 'tbl_product', ['product' => $targetId]);
			if ($pageProduct) {
				$targetName = $pageProduct['name'];
				$fullProdSlug = $pageProduct['slug'] ?? '';
				$pimgRow = $auth->sqlSelect(
					'SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=? LIMIT 1',
					'ss',
					$targetId,
					'0'
				);
				if ($pimgRow && $pimgRow->num_rows > 0) {
					$pimg = $pimgRow->fetch_assoc()['input_value'];
					if ($pimg) {
						$targetImage = $setting->generate_url('asset/img/product/' . $pimg);
					}
				}
				$_biz_id = $auth->getData('business', 'tbl_product_shop', ['product' => $targetId]);
				if ($_biz_id) {
					$businessSlug = $auth->getData('slug', 'tbl_business', ['business' => $_biz_id]) ?: '';
				}
				$targetSlug = $fullProdSlug;
				if (strpos($fullProdSlug, '/') !== false) {
					$slugParts = array_values(array_filter(explode('/', $fullProdSlug)));
					if (count($slugParts) >= 2 && $businessSlug !== '' && $slugParts[0] === $businessSlug) {
						$targetSlug = implode('/', array_slice($slugParts, 1));
					} elseif (!empty($slugParts)) {
						$targetSlug = end($slugParts);
					}
				}
			}
		} elseif ($type === 'business') {
			$biz = $auth->getData(false, 'tbl_business', ['business' => $targetId, 'status' => 1]);
			if (!$biz) {
				$biz = $auth->getData(false, 'tbl_business', ['business' => $targetId]);
			}
			if ($biz) {
				$targetName = $biz['name'];
				$targetSlug = $biz['slug'] ?? '';
				if (!empty($biz['logo'])) {
					$targetImage = $setting->generate_url('/asset/img/business/' . $biz['logo']);
				}
			}
		} else {
			continue;
		}

		$date = $auth->getDate($rev['date_created'], 'unix') . ' ' . $auth->getTime($rev['date_created'], 'unix');

		$list[] = array_merge([
			'type' => $type,
			'review_id' => $targetId,
			'target_name' => $targetName,
			'target_slug' => $targetSlug,
			'business_slug' => $businessSlug,
			'target_image' => $targetImage,
			'title' => $rev['title'],
			'rating' => (int)$rev['rating'],
			'review' => $rev['review'],
			'review_date' => $date,
		], reviewSellerReplyFields($auth, $rev));
	}
}

echo json_encode(['error' => false, 'reviews' => $list]);
exit();
