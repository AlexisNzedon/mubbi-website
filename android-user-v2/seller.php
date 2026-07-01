<?php
require_once __DIR__ . '/api_bootstrap.php';

/**
 * Seller onboarding info for the buyer app.
 * POST type: seller-status — user_id (required)
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['error' => true, 'message' => 'Invalid request method']);
	exit();
}

if (($_POST['type'] ?? '') !== 'seller-status') {
	echo json_encode(['error' => true, 'message' => 'Unknown request type']);
	exit();
}

$user_id = $auth->XSS($_POST['user_id'] ?? '');
if ($user_id === '') {
	echo json_encode(['error' => true, 'message' => 'user_id required']);
	exit();
}

$user = $auth->getData(false, 'tbl_user', ['unique_id' => $user_id]);
if (!$user) {
	echo json_encode(['error' => true, 'message' => 'User not found']);
	exit();
}

$businesses = [];
$rows = $auth->getData(true, 'tbl_business', ['user' => $user_id]);
if ($rows !== false) {
	foreach ($rows as $biz) {
		if (isset($biz['status']) && (int)$biz['status'] !== 1) {
			continue;
		}
		$businesses[] = [
			'business_id' => $biz['business'],
			'name' => $biz['name'],
			'slug' => $biz['slug'] ?? '',
		];
	}
}

echo json_encode([
	'error' => false,
	'acc_type' => $user['acc_type'] ?? 'user',
	'has_business' => count($businesses) > 0,
	'businesses' => $businesses,
]);
exit();
