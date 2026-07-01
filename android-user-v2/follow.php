<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/follow_helpers.php';

/**
 * Buyer follow shops API.
 * POST type: follow | unfollow | following | status
 *   user_id (required)
 *   biz_id  — tbl_business.business (BUS-…) or slug
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['error' => true, 'msg' => 'Invalid request method']);
	exit();
}

function follow_business_payload($auth, $setting, $biz) {
	$businessId = $biz['business'];
	$first_shop = $auth->getData(false, 'tbl_shop', ['business' => $businessId]);
	$shop_locations = [];
	$all_shops = $auth->getData(true, 'tbl_shop', ['business' => $businessId, 'status' => 1]);
	if ($all_shops !== false) {
		foreach ($all_shops as $shop) {
			$location = $shop['lga'] . ', ' . $shop['state'];
			if (!in_array($location, $shop_locations, true)) {
				$shop_locations[] = $location;
			}
		}
	}
	$single_address = !empty($shop_locations) ? $shop_locations[0] : 'Address Not Found';
	if ($first_shop !== false && empty($shop_locations)) {
		$single_address = $first_shop['address'] . ', ' . $first_shop['lga'] . ', ' . $first_shop['state'];
	}

	$b_rating = 0;
	$rt_cnt = 0;
	$b_reviews = $auth->getData(true, 'tbl_reviews', ['review_id' => $businessId]);
	if ($b_reviews !== false) {
		$total = 0;
		$rt_cnt = count($b_reviews);
		foreach ($b_reviews as $rev) {
			$total += $rev['rating'];
		}
		if ($rt_cnt > 0) {
			$b_rating = round($total / $rt_cnt, 2);
		}
	}

	return [
		'bizID' => $businessId,
		'bizSlug' => $biz['slug'],
		'bizName' => $biz['name'],
		'bizAddress' => $single_address,
		'bizLocations' => $shop_locations,
		'bizEmail' => $biz['email'],
		'bizPhone' => $biz['phone'],
		'bizReview' => $rt_cnt . ' review(s)',
		'bizRating' => $b_rating,
		'bizLogo' => mubbi_business_logo_url($setting, $biz['logo']),
		'bizBanner' => mubbi_business_banner_url($auth, $setting, $biz),
		'bizDescription' => $biz['description'] ?? '',
		'bizCreated' => isset($biz['created']) ? (int)$biz['created'] : 0,
		'bizFollowers' => follow_count_for_business($auth, $businessId),
	];
}

$type = $_POST['type'] ?? '';
$user_id = $auth->XSS($_POST['user_id'] ?? '');

if ($user_id === '') {
	echo json_encode(['error' => true, 'msg' => 'Login required']);
	exit();
}

$user = $auth->getData(false, 'tbl_user', ['unique_id' => $user_id]);
if ($user === false) {
	echo json_encode(['error' => true, 'msg' => 'Invalid user']);
	exit();
}

if ($type === 'following') {
	$rows = $auth->getData('table', 'tbl_business_follow WHERE user="' . $user_id . '" ORDER BY created DESC');
	$list = [];
	if ($rows && is_array($rows)) {
		foreach ($rows as $row) {
			$biz = $auth->getData(false, 'tbl_business', ['business' => $row['business'], 'status' => 1]);
			if ($biz) {
				$list[] = follow_business_payload($auth, $setting, $biz);
			}
		}
	}
	echo json_encode(['error' => false, 'following' => $list, 'count' => count($list)]);
	exit();
}

$biz_raw = $_POST['biz_id'] ?? '';
$business_id = follow_resolve_business_id($auth, $biz_raw);
if ($business_id === false) {
	echo json_encode(['error' => true, 'msg' => 'Business not found']);
	exit();
}

if ($type === 'status') {
	echo json_encode([
		'error' => false,
		'isFollowing' => follow_user_follows($auth, $user_id, $business_id),
		'bizFollowers' => follow_count_for_business($auth, $business_id),
	]);
	exit();
}

if ($type === 'follow') {
	if (follow_user_follows($auth, $user_id, $business_id)) {
		echo json_encode([
			'error' => false,
			'msg' => 'Already following this shop',
			'isFollowing' => true,
			'bizFollowers' => follow_count_for_business($auth, $business_id),
		]);
		exit();
	}
	$sql = $auth->sqlInsert(
		'INSERT INTO tbl_business_follow (user, business, created) VALUES (?,?,?)',
		'ssi',
		$user_id,
		$business_id,
		time()
	);
	if ($sql === -1) {
		echo json_encode(['error' => true, 'msg' => 'Could not follow shop. Run migrations/001_tbl_business_follow.sql if the table is missing.']);
		exit();
	}
	echo json_encode([
		'error' => false,
		'msg' => 'You are now following this shop',
		'isFollowing' => true,
		'bizFollowers' => follow_count_for_business($auth, $business_id),
	]);
	exit();
}

if ($type === 'unfollow') {
	$auth->sqlUpdate(
		'DELETE FROM tbl_business_follow WHERE user=? AND business=?',
		'ss',
		$user_id,
		$business_id
	);
	echo json_encode([
		'error' => false,
		'msg' => 'Unfollowed shop',
		'isFollowing' => false,
		'bizFollowers' => follow_count_for_business($auth, $business_id),
	]);
	exit();
}

echo json_encode(['error' => true, 'msg' => 'Unknown request type']);
