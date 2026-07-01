<?php
require_once __DIR__ . '/api_bootstrap.php';

if (!function_exists('mubbi_bv_ensure_schema')) {
	echo json_encode(['error' => true, 'message' => 'Verification module not available on server']);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['error' => true, 'message' => 'Method not allowed']);
	exit;
}

try {

$type = $_POST['type'] ?? '';
$userId = $auth->XSS($_POST['user_id'] ?? $_POST['userId'] ?? '');
$businessId = $auth->XSS($_POST['business_id'] ?? $_POST['business'] ?? '');

$helpers = new MerchantHelpers($auth, $setting);

function mubbi_bv_assert_business_owner($auth, $helpers, string $userId, string $businessId): bool
{
	if ($userId === '' || $businessId === '') {
		return false;
	}
	$biz = $auth->getData(false, 'tbl_business', ['business' => $businessId, 'user' => $userId]);
	return $biz !== false;
}

function mubbi_bv_api_sync_file_names($auth, int $requestId): void
{
	if (function_exists('mubbi_bv_sync_request_file_names')) {
		mubbi_bv_sync_request_file_names($auth, $requestId);
	}
}

function mubbi_bv_api_upload_filename($auth, int $requestId, int $fieldId, string $ext): string
{
	if (function_exists('mubbi_bv_build_upload_filename')) {
		return mubbi_bv_build_upload_filename($auth, $requestId, $fieldId, $ext);
	}
	return 'f' . $fieldId . '_' . time() . '.' . strtolower($ext);
}

if ($type === 'config') {
	mubbi_bv_ensure_schema($auth);
	$config = mubbi_bv_get_config($auth);
	$fields = mubbi_bv_field_schema_for_api(mubbi_bv_active_fields($auth));
	echo json_encode([
		'error' => false,
		'enabled' => (int) ($config['is_enabled'] ?? 0) === 1,
		'priceNgn' => mubbi_bv_price_ngn($config),
		'currency' => $config['currency'] ?? 'NGN',
		'autoApproveMode' => $config['auto_approve_mode'] ?? 'manual',
		'fields' => $fields,
	]);
	exit;
}

if ($type === 'status') {
	if (!mubbi_bv_assert_business_owner($auth, $helpers, $userId, $businessId)) {
		echo json_encode(['error' => true, 'message' => 'Business not found']);
		exit;
	}
	$payload = mubbi_bv_status_payload($auth, $businessId);
	$payload['fields'] = mubbi_bv_field_schema_for_api(mubbi_bv_active_fields($auth));
	echo json_encode(array_merge(['error' => false], $payload));
	exit;
}

if ($type === 'start-new') {
	if (!mubbi_bv_assert_business_owner($auth, $helpers, $userId, $businessId)) {
		echo json_encode(['error' => true, 'message' => 'Business not found']);
		exit;
	}
	$config = mubbi_bv_get_config($auth);
	if (!(int) ($config['is_enabled'] ?? 0)) {
		echo json_encode(['error' => true, 'message' => 'Verification is not enabled']);
		exit;
	}
	$req = mubbi_bv_get_or_create_request($auth, $businessId, $userId);
	if ($req === null) {
		echo json_encode(['error' => true, 'message' => 'Could not start a new application']);
		exit;
	}
	echo json_encode([
		'error' => false,
		'message' => 'New application started',
		'requestId' => (int) $req['id'],
		'status' => $req['status'] ?? 'draft',
	]);
	exit;
}

if ($type === 'save-answers') {
	if (!mubbi_bv_assert_business_owner($auth, $helpers, $userId, $businessId)) {
		echo json_encode(['error' => true, 'message' => 'Business not found']);
		exit;
	}
	$config = mubbi_bv_get_config($auth);
	if (!(int) ($config['is_enabled'] ?? 0)) {
		echo json_encode(['error' => true, 'message' => 'Verification is not enabled']);
		exit;
	}
	$req = mubbi_bv_get_or_create_request($auth, $businessId, $userId);
	if ($req === null) {
		echo json_encode(['error' => true, 'message' => 'Could not create request']);
		exit;
	}
	$requestId = (int) $req['id'];
	$answersRaw = $_POST['answers'] ?? '{}';
	if (is_string($answersRaw)) {
		$answers = json_decode($answersRaw, true);
	} else {
		$answers = $answersRaw;
	}
	if (!is_array($answers)) {
		$answers = [];
	}
	foreach ($answers as $fieldId => $value) {
		$fid = (int) $fieldId;
		if ($fid <= 0) {
			continue;
		}
		$val = is_string($value) ? $value : json_encode($value);
		$existing = $auth->sqlSelect(
			'SELECT id FROM tbl_business_verification_answer WHERE request_id=? AND field_id=?',
			'ii',
			$requestId,
			$fid
		);
		if ($existing && $existing->num_rows > 0) {
			$auth->sqlUpdate(
				'UPDATE tbl_business_verification_answer SET value_text=? WHERE request_id=? AND field_id=?',
				'sii',
				$val,
				$requestId,
				$fid
			);
		} else {
			$auth->sqlInsert(
				'INSERT INTO tbl_business_verification_answer (request_id, field_id, value_text) VALUES (?,?,?)',
				'iis',
				$requestId,
				$fid,
				$val
			);
		}
	}
	mubbi_bv_api_sync_file_names($auth, $requestId);
	$auth->sqlUpdate(
		'UPDATE tbl_business_verification_request SET updated_at=? WHERE id=?',
		'ii',
		time(),
		$requestId
	);
	echo json_encode(['error' => false, 'message' => 'Saved', 'requestId' => $requestId]);
	exit;
}

if ($type === 'upload-document') {
	if (!mubbi_bv_assert_business_owner($auth, $helpers, $userId, $businessId)) {
		echo json_encode(['error' => true, 'message' => 'Business not found']);
		exit;
	}
	$requestId = (int) ($_POST['request_id'] ?? 0);
	$fieldId = (int) ($_POST['field_id'] ?? 0);
	$req = $auth->getData(false, 'tbl_business_verification_request', ['id' => $requestId, 'business' => $businessId]);
	if ($req === false || $fieldId <= 0) {
		echo json_encode(['error' => true, 'message' => 'Invalid request or field']);
		exit;
	}
	if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
		echo json_encode(['error' => true, 'message' => 'No file uploaded']);
		exit;
	}
	$ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
	if (!in_array($ext, ['png', 'jpg', 'jpeg', 'pdf'], true)) {
		echo json_encode(['error' => true, 'message' => 'Invalid file type']);
		exit;
	}
	$dir = mubbi_bv_upload_dir() . $requestId . '/';
	if (!is_dir($dir)) {
		mkdir($dir, 0755, true);
	}
	$fname = mubbi_bv_api_upload_filename($auth, $requestId, $fieldId, $ext);
	$path = $dir . $fname;
	if (!move_uploaded_file($_FILES['file']['tmp_name'], $path)) {
		echo json_encode(['error' => true, 'message' => 'Upload failed']);
		exit;
	}
	$rel = $requestId . '/' . $fname;
	$existing = $auth->sqlSelect(
		'SELECT id FROM tbl_business_verification_answer WHERE request_id=? AND field_id=?',
		'ii',
		$requestId,
		$fieldId
	);
	if ($existing && $existing->num_rows > 0) {
		$auth->sqlUpdate(
			'UPDATE tbl_business_verification_answer SET file_path=? WHERE request_id=? AND field_id=?',
			'sii',
			$rel,
			$requestId,
			$fieldId
		);
	} else {
		$auth->sqlInsert(
			'INSERT INTO tbl_business_verification_answer (request_id, field_id, file_path) VALUES (?,?,?)',
			'iis',
			$requestId,
			$fieldId,
			$rel
		);
	}
	echo json_encode(['error' => false, 'filePath' => $rel]);
	exit;
}

if ($type === 'submit') {
	if (!mubbi_bv_assert_business_owner($auth, $helpers, $userId, $businessId)) {
		echo json_encode(['error' => true, 'message' => 'Business not found']);
		exit;
	}
	$config = mubbi_bv_get_config($auth);
	if (!(int) ($config['is_enabled'] ?? 0)) {
		echo json_encode(['error' => true, 'message' => 'Verification is not enabled']);
		exit;
	}
	$req = mubbi_bv_get_or_create_request($auth, $businessId, $userId);
	if ($req === null) {
		echo json_encode(['error' => true, 'message' => 'Could not create request']);
		exit;
	}
	$requestId = (int) $req['id'];
	mubbi_bv_api_sync_file_names($auth, $requestId);
	if (!mubbi_bv_documents_complete($auth, $requestId)) {
		echo json_encode(['error' => true, 'message' => 'Please complete all required fields']);
		exit;
	}
	$newStatus = mubbi_bv_after_submit_status($config);
	$now = time();
	$auth->sqlUpdate(
		'UPDATE tbl_business_verification_request SET status=?, submitted_at=?, updated_at=? WHERE id=?',
		'siii',
		$newStatus,
		$now,
		$now,
		$requestId
	);
	$req = $auth->getData(false, 'tbl_business_verification_request', ['id' => $requestId]);
	if ($newStatus !== 'pending_payment') {
		mubbi_bv_try_auto_approve($auth, $requestId);
	}
	echo json_encode([
		'error' => false,
		'status' => $req['status'] ?? $newStatus,
		'requestId' => $requestId,
	]);
	exit;
}

if ($type === 'initialize-payment') {
	require_once dirname(__DIR__) . '/android-user-v2/lib/PaystackKeys.php';
	if (!mubbi_bv_assert_business_owner($auth, $helpers, $userId, $businessId)) {
		echo json_encode(['error' => true, 'message' => 'Business not found']);
		exit;
	}
	$config = mubbi_bv_get_config($auth);
	$amount = mubbi_bv_paystack_kobo($config);
	if ($amount < 100) {
		echo json_encode(['error' => true, 'message' => 'No payment required']);
		exit;
	}
	$requestId = (int) ($_POST['request_id'] ?? 0);
	$req = $auth->getData(false, 'tbl_business_verification_request', ['id' => $requestId, 'business' => $businessId]);
	if ($req === false) {
		echo json_encode(['error' => true, 'message' => 'Invalid verification request']);
		exit;
	}
	$user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
	$email = $user['email'] ?? 'merchant@mubbi.com.ng';
	$paystackKeys = new PaystackKeys();
	$secretKeyResult = $paystackKeys->getSecretKey();
	$secret_key = $secretKeyResult['secret_key'];
	$reference = 'MUB_BV_' . $requestId . '_' . time();
	$postdata = [
		'email' => $email,
		'amount' => $amount,
		'reference' => $reference,
		'metadata' => [
			'purpose' => 'business_verification',
			'request_id' => $requestId,
			'business_id' => $businessId,
		],
	];
	$curl = curl_init();
	curl_setopt_array($curl, [
		CURLOPT_URL => 'https://api.paystack.co/transaction/initialize',
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CUSTOMREQUEST => 'POST',
		CURLOPT_POSTFIELDS => json_encode($postdata),
		CURLOPT_HTTPHEADER => [
			'Authorization: Bearer ' . $secret_key,
			'Content-Type: application/json',
		],
	]);
	$response = curl_exec($curl);
	curl_close($curl);
	$result = json_decode($response, true);
	if (!empty($result['status']) && !empty($result['data']['authorization_url'])) {
		$auth->sqlUpdate(
			'UPDATE tbl_business_verification_request SET payment_reference=?, payment_status=\'initialized\', updated_at=? WHERE id=?',
			'sii',
			$reference,
			time(),
			$requestId
		);
		echo json_encode([
			'error' => false,
			'authorizationUrl' => $result['data']['authorization_url'],
			'reference' => $reference,
		]);
		exit;
	}
	echo json_encode(['error' => true, 'message' => 'Paystack initialize failed']);
	exit;
}

if ($type === 'verify-payment') {
	require_once dirname(__DIR__) . '/android-user-v2/lib/PaystackKeys.php';
	$reference = $auth->XSS($_POST['reference'] ?? '');
	$requestId = (int) ($_POST['request_id'] ?? 0);
	if ($reference === '' || $requestId <= 0) {
		echo json_encode(['error' => true, 'message' => 'Reference and request_id required']);
		exit;
	}
	$req = $auth->getData(false, 'tbl_business_verification_request', ['id' => $requestId]);
	if ($req === false || !mubbi_bv_assert_business_owner($auth, $helpers, $userId, $req['business'])) {
		echo json_encode(['error' => true, 'message' => 'Invalid request']);
		exit;
	}
	$paystackKeys = new PaystackKeys();
	$secret_key = $paystackKeys->getSecretKey()['secret_key'];
	$curl = curl_init();
	curl_setopt_array($curl, [
		CURLOPT_URL => 'https://api.paystack.co/transaction/verify/' . rawurlencode($reference),
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secret_key],
	]);
	$response = curl_exec($curl);
	curl_close($curl);
	$result = json_decode($response, true);
	if (empty($result['status']) || ($result['data']['status'] ?? '') !== 'success') {
		echo json_encode(['error' => true, 'message' => 'Payment not successful']);
		exit;
	}
	$meta = $result['data']['metadata'] ?? [];
	if (is_array($meta) && isset($meta['purpose']) && $meta['purpose'] !== 'business_verification') {
		echo json_encode(['error' => true, 'message' => 'Invalid payment purpose']);
		exit;
	}
	$now = time();
	$auth->sqlUpdate(
		'UPDATE tbl_business_verification_request SET payment_status=\'success\', status=\'pending_review\', updated_at=? WHERE id=?',
		'ii',
		$now,
		$requestId
	);
	mubbi_bv_try_auto_approve($auth, $requestId);
	$req = $auth->getData(false, 'tbl_business_verification_request', ['id' => $requestId]);
	echo json_encode([
		'error' => false,
		'message' => 'Payment verified',
		'status' => $req['status'] ?? 'pending_review',
	]);
	exit;
}

echo json_encode(['error' => true, 'message' => 'Unknown type']);

} catch (Throwable $e) {
	error_log('business-verification.php: ' . $e->getMessage());
	echo json_encode(['error' => true, 'message' => 'Server error: ' . $e->getMessage()]);
}
