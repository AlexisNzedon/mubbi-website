<?php

/**
 * Business verification helpers (bundled for admin; android-user-v2 has a copy for APIs).
 */
if (!function_exists('mubbi_tbl_has_column')) {
	require_once __DIR__ . '/mubbi_schema_helpers.php';
}

/** Admin Setting::getData($data, $table, $column, $id) — 4 arguments. */
function mubbi_bv_admin_row($auth, $table, $column, $value)
{
	return $auth->getData(false, $table, $column, $value);
}

function mubbi_bv_admin_table($auth, $tableSql)
{
	$rows = $auth->getData('table', $tableSql, false, false);
	return $rows !== false ? $rows : array();
}

function mubbi_bv_price_ngn(array $config): int
{
	if (isset($config['price_ngn'])) {
		return max(0, (int) $config['price_ngn']);
	}
	if (isset($config['price_kobo'])) {
		$legacy = (int) $config['price_kobo'];
		return $legacy >= 100 ? (int) floor($legacy / 100) : max(0, $legacy);
	}
	return 0;
}

function mubbi_bv_paystack_kobo(array $config): int
{
	return mubbi_bv_price_ngn($config) * 100;
}

function mubbi_bv_migrate_price_column($conn): void
{
	if (mubbi_tbl_has_column($conn, 'tbl_business_verification_config', 'price_kobo')
		&& !mubbi_tbl_has_column($conn, 'tbl_business_verification_config', 'price_ngn')) {
		$conn->query('ALTER TABLE `tbl_business_verification_config` CHANGE COLUMN `price_kobo` `price_ngn` INT UNSIGNED NOT NULL DEFAULT 0');
		$conn->query('UPDATE `tbl_business_verification_config` SET `price_ngn` = FLOOR(`price_ngn` / 100) WHERE `price_ngn` >= 100');
	}
}

function mubbi_bv_ensure_schema($auth): void
{
	$conn = $auth->connect();
	if (!$conn) {
		return;
	}
	$conn->query("CREATE TABLE IF NOT EXISTS `tbl_business_verification_config` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`is_enabled` TINYINT(1) NOT NULL DEFAULT 0,
		`price_ngn` INT UNSIGNED NOT NULL DEFAULT 0,
		`currency` VARCHAR(8) NOT NULL DEFAULT 'NGN',
		`auto_approve_mode` ENUM('manual','on_documents','on_payment','on_documents_and_payment') NOT NULL DEFAULT 'manual',
		`updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
		PRIMARY KEY (`id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
	$conn->query("INSERT IGNORE INTO `tbl_business_verification_config` (`id`, `is_enabled`, `price_ngn`, `currency`, `auto_approve_mode`, `updated_at`)
		VALUES (1, 0, 0, 'NGN', 'manual', UNIX_TIMESTAMP())");

	$conn->query("CREATE TABLE IF NOT EXISTS `tbl_business_verification_field` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`label` VARCHAR(255) NOT NULL,
		`field_key` VARCHAR(64) NOT NULL,
		`field_type` ENUM('text','textarea','number','date','select','file') NOT NULL DEFAULT 'text',
		`options_json` TEXT NULL,
		`is_required` TINYINT(1) NOT NULL DEFAULT 1,
		`sort_order` INT NOT NULL DEFAULT 0,
		`is_active` TINYINT(1) NOT NULL DEFAULT 1,
		`created_at` INT UNSIGNED NOT NULL DEFAULT 0,
		PRIMARY KEY (`id`),
		UNIQUE KEY `field_key` (`field_key`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$conn->query("CREATE TABLE IF NOT EXISTS `tbl_business_verification_request` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`business` VARCHAR(32) NOT NULL,
		`user_id` VARCHAR(32) NOT NULL,
		`status` ENUM('draft','pending_payment','pending_review','approved','rejected') NOT NULL DEFAULT 'draft',
		`payment_reference` VARCHAR(128) NULL,
		`payment_status` VARCHAR(32) NULL,
		`submitted_at` INT UNSIGNED NULL,
		`reviewed_at` INT UNSIGNED NULL,
		`reviewed_by` VARCHAR(32) NULL,
		`admin_notes` TEXT NULL,
		`auto_approved` TINYINT(1) NOT NULL DEFAULT 0,
		`created_at` INT UNSIGNED NOT NULL DEFAULT 0,
		`updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
		PRIMARY KEY (`id`),
		KEY `business` (`business`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$conn->query("CREATE TABLE IF NOT EXISTS `tbl_business_verification_answer` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`request_id` INT NOT NULL,
		`field_id` INT NOT NULL,
		`value_text` TEXT NULL,
		`file_path` VARCHAR(512) NULL,
		PRIMARY KEY (`id`),
		UNIQUE KEY `request_field` (`request_id`,`field_id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	if (!mubbi_tbl_has_column($conn, 'tbl_business', 'biz_verified')) {
		$conn->query('ALTER TABLE `tbl_business` ADD COLUMN `biz_verified` TINYINT(1) NOT NULL DEFAULT 0');
	}
	if (!mubbi_tbl_has_column($conn, 'tbl_business', 'verified_at')) {
		$conn->query('ALTER TABLE `tbl_business` ADD COLUMN `verified_at` INT UNSIGNED NULL DEFAULT NULL');
	}
	mubbi_bv_migrate_price_column($conn);
}

function mubbi_bv_get_config($auth): array
{
	mubbi_bv_ensure_schema($auth);
	$row = mubbi_bv_admin_row($auth, 'tbl_business_verification_config', 'id', 1);
	if ($row === false) {
		return array(
			'is_enabled' => 0,
			'price_ngn' => 0,
			'currency' => 'NGN',
			'auto_approve_mode' => 'manual',
		);
	}
	return $row;
}

function mubbi_bv_active_fields($auth): array
{
	mubbi_bv_ensure_schema($auth);
	return mubbi_bv_admin_table($auth, 'tbl_business_verification_field WHERE is_active=1 ORDER BY sort_order ASC, id ASC');
}

function mubbi_biz_verified_from_row(array $biz): bool
{
	return isset($biz['biz_verified']) && (int) $biz['biz_verified'] === 1;
}

function mubbi_bv_upload_dir(): string
{
	$candidates = array(
		dirname(__DIR__, 3) . '/asset/img/business-verification/',
		dirname(__DIR__, 2) . '/asset/img/business-verification/',
	);
	foreach ($candidates as $dir) {
		if (is_dir($dir) || @mkdir($dir, 0755, true)) {
			return $dir;
		}
	}
	return $candidates[0];
}

function mubbi_bv_get_or_create_request($auth, string $businessId, string $userId): ?array
{
	$existing = $auth->sqlSelect(
		'SELECT * FROM tbl_business_verification_request WHERE business=? AND status IN (\'draft\',\'pending_payment\',\'pending_review\') ORDER BY id DESC LIMIT 1',
		's',
		$businessId
	);
	if ($existing && $existing->num_rows > 0) {
		return $existing->fetch_assoc();
	}
	$now = time();
	$id = $auth->sqlInsert(
		'INSERT INTO tbl_business_verification_request (business, user_id, status, created_at, updated_at) VALUES (?, ?, \'draft\', ?, ?)',
		'ssii',
		$businessId,
		$userId,
		$now,
		$now
	);
	if ($id === -1) {
		return null;
	}
	return mubbi_bv_admin_row($auth, 'tbl_business_verification_request', 'id', $id);
}

function mubbi_bv_request_answers($auth, int $requestId): array
{
	$out = array();
	$res = $auth->sqlSelect('SELECT * FROM tbl_business_verification_answer WHERE request_id=?', 'i', $requestId);
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$out[(int) $row['field_id']] = $row;
		}
	}
	return $out;
}

function mubbi_bv_documents_complete($auth, int $requestId): bool
{
	$fields = mubbi_bv_active_fields($auth);
	$answers = mubbi_bv_request_answers($auth, $requestId);
	foreach ($fields as $f) {
		if (!(int) $f['is_required']) {
			continue;
		}
		$fid = (int) $f['id'];
		if (!isset($answers[$fid])) {
			return false;
		}
		$a = $answers[$fid];
		if ($f['field_type'] === 'file') {
			if (empty($a['file_path'])) {
				return false;
			}
		} elseif (trim((string) ($a['value_text'] ?? '')) === '') {
			return false;
		}
	}
	return count($fields) > 0;
}

function mubbi_bv_payment_complete(array $request, array $config): bool
{
	if (mubbi_bv_price_ngn($config) <= 0) {
		return true;
	}
	return ($request['payment_status'] ?? '') === 'success';
}

function mubbi_bv_approve_request($auth, int $requestId, string $reviewedBy, bool $auto = false, string $notes = ''): bool
{
	$req = mubbi_bv_admin_row($auth, 'tbl_business_verification_request', 'id', $requestId);
	if ($req === false) {
		return false;
	}
	$now = time();
	$ok = $auth->sqlUpdate(
		'UPDATE tbl_business_verification_request SET status=\'approved\', reviewed_at=?, reviewed_by=?, admin_notes=?, auto_approved=?, updated_at=? WHERE id=?',
		'issiii',
		$now,
		$reviewedBy,
		$notes,
		$auto ? 1 : 0,
		$now,
		$requestId
	);
	if (!$ok) {
		return false;
	}
	return $auth->sqlUpdate(
		'UPDATE tbl_business SET biz_verified=1, verified_at=? WHERE business=?',
		'is',
		$now,
		$req['business']
	);
}

function mubbi_bv_try_auto_approve($auth, int $requestId): bool
{
	$config = mubbi_bv_get_config($auth);
	$mode = $config['auto_approve_mode'] ?? 'manual';
	if ($mode === 'manual') {
		return false;
	}
	$req = mubbi_bv_admin_row($auth, 'tbl_business_verification_request', 'id', $requestId);
	if ($req === false) {
		return false;
	}
	$docsOk = mubbi_bv_documents_complete($auth, $requestId);
	$payOk = mubbi_bv_payment_complete($req, $config);
	$should = false;
	if ($mode === 'on_documents') {
		$should = $docsOk;
	} elseif ($mode === 'on_payment') {
		$should = $payOk && mubbi_bv_price_ngn($config) > 0;
	} elseif ($mode === 'on_documents_and_payment') {
		$should = $docsOk && $payOk;
	}
	if (!$should) {
		return false;
	}
	return mubbi_bv_approve_request($auth, $requestId, 'SYSTEM', true);
}

function mubbi_bv_after_submit_status(array $config): string
{
	$price = mubbi_bv_price_ngn($config);
	if ($price > 0) {
		return 'pending_payment';
	}
	return 'pending_review';
}

function mubbi_bv_status_label(string $status): string
{
	$labels = array(
		'draft' => 'Draft',
		'pending_payment' => 'Pending payment',
		'pending_review' => 'Pending review',
		'approved' => 'Approved',
		'rejected' => 'Rejected',
	);
	$key = strtolower(trim($status));
	if (isset($labels[$key])) {
		return $labels[$key];
	}
	return ucwords(str_replace('_', ' ', $key));
}

function mubbi_bv_status_badge_class(string $status): string
{
	switch (strtolower(trim($status))) {
		case 'approved':
			return 'success';
		case 'rejected':
			return 'danger';
		case 'pending_review':
			return 'info';
		case 'pending_payment':
			return 'warning';
		case 'draft':
		default:
			return 'default';
	}
}

function mubbi_bv_sanitize_filename_part(string $value): string
{
	$value = trim($value);
	if ($value === '') {
		return '';
	}
	$value = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $value);
	$value = preg_replace('/_+/', '_', $value);
	return trim($value, '_');
}

function mubbi_bv_normalize_dob(string $raw): string
{
	$raw = trim($raw);
	if ($raw === '') {
		return '';
	}
	if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $raw, $m)) {
		return $m[1];
	}
	$ts = strtotime($raw);
	if ($ts !== false) {
		return date('Y-m-d', $ts);
	}
	return mubbi_bv_sanitize_filename_part($raw);
}

function mubbi_bv_field_is_name(array $field): bool
{
	$key = strtolower(trim($field['field_key'] ?? ''));
	$label = strtolower(trim($field['label'] ?? ''));
	if (strpos($key, 'business') !== false || strpos($label, 'business') !== false) {
		return false;
	}
	if (preg_match('/^(full_?name|applicant_?name|legal_?name|merchant_?name|owner_?name|name)$/', $key)) {
		return true;
	}
	if (preg_match('/\b(full name|legal name|your name|applicant name|owner name)\b/', $label)) {
		return true;
	}
	return $key === 'name' || $label === 'name';
}

function mubbi_bv_field_is_dob(array $field): bool
{
	$key = strtolower(trim($field['field_key'] ?? ''));
	$label = strtolower(trim($field['label'] ?? ''));
	if (preg_match('/^(dob|date_of_birth|birth_?date|birthday)$/', $key)) {
		return true;
	}
	if (preg_match('/\b(date of birth|d\.?o\.?b\.?|birth date|birthday)\b/', $label)) {
		return true;
	}
	if (($field['field_type'] ?? '') === 'date' && preg_match('/birth|dob/', $key . ' ' . $label)) {
		return true;
	}
	return false;
}

function mubbi_bv_applicant_identity($auth, int $requestId): array
{
	$name = '';
	$dob = '';
	$answers = mubbi_bv_request_answers($auth, $requestId);
	foreach (mubbi_bv_active_fields($auth) as $field) {
		$fid = (int) ($field['id'] ?? 0);
		if ($fid <= 0 || !isset($answers[$fid])) {
			continue;
		}
		$value = trim((string) ($answers[$fid]['value_text'] ?? ''));
		if ($value === '' || ($field['field_type'] ?? '') === 'file') {
			continue;
		}
		if ($name === '' && mubbi_bv_field_is_name($field)) {
			$name = $value;
		}
		if ($dob === '' && mubbi_bv_field_is_dob($field)) {
			$dob = mubbi_bv_normalize_dob($value);
		}
	}
	if ($name === '') {
		$req = mubbi_bv_admin_row($auth, 'tbl_business_verification_request', 'id', $requestId);
		if ($req && !empty($req['user_id'])) {
			$user = mubbi_bv_admin_row($auth, 'tbl_user', 'unique_id', $req['user_id']);
			if ($user) {
				$name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
			}
		}
	}
	return array('name' => $name, 'dob' => $dob);
}

function mubbi_bv_build_upload_filename($auth, int $requestId, int $fieldId, string $ext): string
{
	$identity = mubbi_bv_applicant_identity($auth, $requestId);
	$field = mubbi_bv_admin_row($auth, 'tbl_business_verification_field', 'id', $fieldId);
	$fieldSlug = $field
		? mubbi_bv_sanitize_filename_part($field['field_key'] ?? ('f' . $fieldId))
		: ('f' . $fieldId);
	$parts = array();
	if ($identity['name'] !== '') {
		$parts[] = mubbi_bv_sanitize_filename_part(str_replace(' ', '_', $identity['name']));
	}
	if ($identity['dob'] !== '') {
		$parts[] = mubbi_bv_normalize_dob($identity['dob']);
	}
	$parts[] = $fieldSlug;
	$base = implode('_', array_values(array_filter($parts, function ($p) {
		return $p !== '';
	})));
	if ($base === '') {
		$base = $fieldSlug . '_' . time();
	}
	return $base . '.' . strtolower($ext);
}

function mubbi_bv_sync_request_file_names($auth, int $requestId): void
{
	$identity = mubbi_bv_applicant_identity($auth, $requestId);
	if ($identity['name'] === '' || $identity['dob'] === '') {
		return;
	}
	$answers = mubbi_bv_request_answers($auth, $requestId);
	$uploadRoot = mubbi_bv_upload_dir();
	foreach ($answers as $fid => $answer) {
		$rel = trim((string) ($answer['file_path'] ?? ''));
		if ($rel === '') {
			continue;
		}
		$ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
		if ($ext === '') {
			continue;
		}
		$newName = mubbi_bv_build_upload_filename($auth, $requestId, (int) $fid, $ext);
		$newRel = $requestId . '/' . $newName;
		if ($newRel === $rel) {
			continue;
		}
		$oldAbs = $uploadRoot . $rel;
		$newAbs = $uploadRoot . $newRel;
		if (!is_file($oldAbs)) {
			continue;
		}
		if (is_file($newAbs) && realpath($newAbs) !== realpath($oldAbs)) {
			@unlink($newAbs);
		}
		if (@rename($oldAbs, $newAbs)) {
			$auth->sqlUpdate(
				'UPDATE tbl_business_verification_answer SET file_path=? WHERE request_id=? AND field_id=?',
				'sii',
				$newRel,
				$requestId,
				(int) $fid
			);
		}
	}
}

function mubbi_bv_field_schema_for_api(array $fields): array
{
	$out = array();
	foreach ($fields as $f) {
		$opts = null;
		if (!empty($f['options_json'])) {
			$decoded = json_decode($f['options_json'], true);
			if (is_array($decoded)) {
				$opts = $decoded;
			}
		}
		$out[] = array(
			'id' => (int) $f['id'],
			'key' => $f['field_key'],
			'label' => $f['label'],
			'type' => $f['field_type'],
			'required' => (int) $f['is_required'] === 1,
			'sortOrder' => (int) ($f['sort_order'] ?? 0),
			'options' => $opts,
		);
	}
	return $out;
}

function mubbi_bv_request_history($auth, string $businessId): array
{
	$out = array();
	$res = $auth->sqlSelect(
		'SELECT id, status, admin_notes, submitted_at, reviewed_at, created_at FROM tbl_business_verification_request WHERE business=? ORDER BY id DESC',
		's',
		$businessId
	);
	if (!$res) {
		return $out;
	}
	while ($row = $res->fetch_assoc()) {
		$out[] = array(
			'id' => (int) $row['id'],
			'status' => $row['status'],
			'statusLabel' => mubbi_bv_status_label($row['status']),
			'adminNotes' => $row['admin_notes'] ?? '',
			'submittedAt' => !empty($row['submitted_at']) ? (int) $row['submitted_at'] : null,
			'reviewedAt' => !empty($row['reviewed_at']) ? (int) $row['reviewed_at'] : null,
			'createdAt' => (int) ($row['created_at'] ?? 0),
		);
	}
	return $out;
}

function mubbi_bv_request_for_api(array $request): array
{
	return array(
		'id' => (int) $request['id'],
		'status' => $request['status'],
		'statusLabel' => mubbi_bv_status_label($request['status']),
		'adminNotes' => $request['admin_notes'] ?? '',
		'paymentReference' => $request['payment_reference'] ?? null,
		'paymentStatus' => $request['payment_status'] ?? null,
		'submittedAt' => !empty($request['submitted_at']) ? (int) $request['submitted_at'] : null,
		'reviewedAt' => !empty($request['reviewed_at']) ? (int) $request['reviewed_at'] : null,
	);
}

function mubbi_bv_status_payload($auth, string $businessId): array
{
	mubbi_bv_ensure_schema($auth);
	$config = mubbi_bv_get_config($auth);
	$biz = mubbi_bv_admin_row($auth, 'tbl_business', 'business', $businessId);
	$verified = $biz !== false && mubbi_biz_verified_from_row($biz);
	$res = $auth->sqlSelect(
		'SELECT * FROM tbl_business_verification_request WHERE business=? ORDER BY id DESC LIMIT 1',
		's',
		$businessId
	);
	$request = null;
	if ($res && $res->num_rows > 0) {
		$request = $res->fetch_assoc();
	}
	$answers = array();
	if ($request) {
		foreach (mubbi_bv_request_answers($auth, (int) $request['id']) as $fid => $a) {
			$answers[] = array(
				'fieldId' => $fid,
				'value' => $a['value_text'],
				'filePath' => $a['file_path'],
			);
		}
	}
	return array(
		'enabled' => (int) ($config['is_enabled'] ?? 0) === 1,
		'priceNgn' => mubbi_bv_price_ngn($config),
		'currency' => $config['currency'] ?? 'NGN',
		'bizVerified' => $verified,
		'request' => $request ? mubbi_bv_request_for_api($request) : null,
		'history' => mubbi_bv_request_history($auth, $businessId),
		'answers' => $answers,
	);
}
