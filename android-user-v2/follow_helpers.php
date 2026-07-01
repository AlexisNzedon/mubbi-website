<?php

function follow_table_exists($auth) {
	$res = $auth->sqlSelect("SHOW TABLES LIKE 'tbl_business_follow'");
	return $res && $res->num_rows > 0;
}

function follow_resolve_business_id($auth, $raw) {
	$raw = trim((string)$raw);
	if ($raw === '') {
		return false;
	}
	if (stripos($raw, 'BUS-') === 0) {
		$biz = $auth->getData(false, 'tbl_business', ['business' => $auth->XSS($raw), 'status' => 1]);
		return $biz ? $biz['business'] : false;
	}
	$biz = $auth->getData(false, 'tbl_business', ['slug' => $auth->XSS($raw), 'status' => 1]);
	return $biz ? $biz['business'] : false;
}

function follow_count_for_business($auth, $businessId) {
	if (!follow_table_exists($auth)) {
		return 0;
	}
	$bid = $auth->XSS($businessId);
	if ($bid === '') {
		return 0;
	}
	$res = $auth->sqlSelect(
		'SELECT COUNT(*) AS c FROM tbl_business_follow WHERE business=?',
		's',
		$bid
	);
	if ($res && ($row = $res->fetch_assoc())) {
		return (int)($row['c'] ?? 0);
	}
	return 0;
}

function follow_user_follows($auth, $userId, $businessId) {
	if (!follow_table_exists($auth)) {
		return false;
	}
	$uid = $auth->XSS($userId);
	$bid = $auth->XSS($businessId);
	if ($uid === '' || $bid === '') {
		return false;
	}
	$res = $auth->sqlSelect(
		'SELECT 1 FROM tbl_business_follow WHERE user=? AND business=? LIMIT 1',
		'ss',
		$uid,
		$bid
	);
	return $res && $res->num_rows > 0;
}

/**
 * User IDs following a business (buyers only).
 *
 * @return string[]
 */
function follow_follower_user_ids($auth, $businessId) {
	if (!follow_table_exists($auth)) {
		return [];
	}
	$bid = $auth->XSS($businessId);
	if ($bid === '') {
		return [];
	}
	$res = $auth->sqlSelect(
		'SELECT f.user FROM tbl_business_follow f
		 INNER JOIN tbl_user u ON u.unique_id = f.user
		 WHERE f.business=? AND u.account_status != 2',
		's',
		$bid
	);
	if (!$res) {
		return [];
	}
	$ids = [];
	while ($row = $res->fetch_assoc()) {
		$uid = trim((string) ($row['user'] ?? ''));
		if ($uid !== '') {
			$ids[] = $uid;
		}
	}
	return array_values(array_unique($ids));
}

/**
 * Whether the user opted in to emails for shops they follow (tbl_preference.offer).
 */
function follow_user_wants_shop_offer_email($auth, $userId) {
	$prefs = $auth->getData(false, 'tbl_preference', ['user' => $userId]);
	if ($prefs === false) {
		return true;
	}
	return (int) ($prefs['offer'] ?? 1) === 1;
}
