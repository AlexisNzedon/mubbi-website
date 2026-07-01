<?php
require_once 'Auth.php';
require_once __DIR__ . '/mubbi_bv_bootstrap.php';

class VerificationAdmin extends Auth {

	private function bvReady() {
		if (!function_exists('mubbi_bv_ensure_schema')) {
			require_once __DIR__ . '/mubbi_bv_bootstrap.php';
		}
		return function_exists('mubbi_bv_ensure_schema');
	}

	private function bvError($msg = 'Verification module is not available.') {
		return array('status' => 'error', 'msg' => $msg, 'requests' => array());
	}

	private function bvPriceNgnFromPost() {
		if (isset($_POST['price_ngn'])) {
			return max(0, (int) $_POST['price_ngn']);
		}
		if (isset($_POST['price'])) {
			return max(0, (int) $_POST['price']);
		}
		return 0;
	}

	public function getVerificationConfig() {
		if (!$this->bvReady()) {
			return array('status' => 'error', 'msg' => 'Verification helpers not loaded.');
		}
		mubbi_bv_ensure_schema($this);
		$config = mubbi_bv_get_config($this);
		$fields = mubbi_bv_active_fields($this);
		return array(
			'status' => 'success',
			'config' => array(
				'is_enabled' => (int) ($config['is_enabled'] ?? 0),
				'price_ngn' => mubbi_bv_price_ngn($config),
				'currency' => $config['currency'] ?? 'NGN',
				'auto_approve_mode' => $config['auto_approve_mode'] ?? 'manual',
			),
			'fields' => $fields,
		);
	}

	public function saveVerificationConfig() {
		mubbi_bv_ensure_schema($this);
		$enabled = isset($_POST['is_enabled']) ? (int) $_POST['is_enabled'] : 0;
		$priceNgn = $this->bvPriceNgnFromPost();
		$currency = $this->XSS($_POST['currency'] ?? 'NGN');
		$mode = $this->XSS($_POST['auto_approve_mode'] ?? 'manual');
		$allowed = array('manual', 'on_documents', 'on_payment', 'on_documents_and_payment');
		if (!in_array($mode, $allowed, true)) {
			$mode = 'manual';
		}
		$ok = $this->sqlUpdate(
			'UPDATE tbl_business_verification_config SET is_enabled=?, price_ngn=?, currency=?, auto_approve_mode=?, updated_at=? WHERE id=1',
			'iissi',
			$enabled,
			$priceNgn,
			$currency,
			$mode,
			time()
		);
		if ($ok) {
			return array('status' => 'success', 'msg' => 'Verification settings saved.');
		}
		return array('status' => 'error', 'msg' => 'Failed to save settings.');
	}

	public function saveVerificationField() {
		mubbi_bv_ensure_schema($this);
		$id = isset($_POST['field_id']) ? (int) $_POST['field_id'] : 0;
		$label = html_entity_decode(trim($this->XSS($_POST['label'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$fieldKey = preg_replace('/[^a-z0-9_]/', '_', strtolower($this->XSS($_POST['field_key'] ?? '')));
		$fieldType = $this->XSS($_POST['field_type'] ?? 'text');
		$allowedTypes = array('text', 'textarea', 'number', 'date', 'select', 'file');
		if (!in_array($fieldType, $allowedTypes, true)) {
			$fieldType = 'text';
		}
		$optionsJson = isset($_POST['options_json']) ? trim($_POST['options_json']) : null;
		$isRequired = isset($_POST['is_required']) ? (int) $_POST['is_required'] : 1;
		$sortOrder = isset($_POST['sort_order']) ? (int) $_POST['sort_order'] : 0;
		$isActive = isset($_POST['is_active']) ? (int) $_POST['is_active'] : 1;
		if ($label === '' || $fieldKey === '') {
			return array('status' => 'error', 'msg' => 'Label and field key are required.');
		}
		$now = time();
		if ($id > 0) {
			$ok = $this->sqlUpdate(
				'UPDATE tbl_business_verification_field SET label=?, field_key=?, field_type=?, options_json=?, is_required=?, sort_order=?, is_active=? WHERE id=?',
				'ssssiiii',
				$label,
				$fieldKey,
				$fieldType,
				$optionsJson,
				$isRequired,
				$sortOrder,
				$isActive,
				$id
			);
		} else {
			$id = $this->sqlInsert(
				'INSERT INTO tbl_business_verification_field (label, field_key, field_type, options_json, is_required, sort_order, is_active, created_at) VALUES (?,?,?,?,?,?,?,?)',
				'ssssiiii',
				$label,
				$fieldKey,
				$fieldType,
				$optionsJson,
				$isRequired,
				$sortOrder,
				$isActive,
				$now
			);
			$ok = $id !== -1;
		}
		if ($ok) {
			return array('status' => 'success', 'msg' => 'Field saved.', 'field_id' => $id);
		}
		return array('status' => 'error', 'msg' => 'Failed to save field (duplicate key?).');
	}

	public function deleteVerificationField() {
		$id = (int) ($this->XSS($_POST['field_id'] ?? 0));
		if ($id <= 0) {
			return array('status' => 'error', 'msg' => 'Invalid field.');
		}
		$ok = $this->sqlUpdate('UPDATE tbl_business_verification_field SET is_active=0 WHERE id=?', 'i', $id);
		return $ok
			? array('status' => 'success', 'msg' => 'Field removed.')
			: array('status' => 'error', 'msg' => 'Failed to remove field.');
	}

	public function listVerificationRequests() {
		if (!$this->bvReady()) {
			return $this->bvError();
		}
		try {
			mubbi_bv_ensure_schema($this);
		} catch (Throwable $e) {
			return $this->bvError($e->getMessage());
		}

		$status = isset($_POST['status']) ? $this->XSS($_POST['status']) : '';
		$allowed = array('draft', 'pending_payment', 'pending_review', 'approved', 'rejected');
		if ($status !== '' && $status !== 'all' && !in_array($status, $allowed, true)) {
			$status = '';
		}

		$sql = 'SELECT r.*, b.name AS business_name FROM tbl_business_verification_request r LEFT JOIN tbl_business b ON b.business = r.business';
		if ($status !== '' && $status !== 'all') {
			$sql .= ' WHERE r.status = ?';
			$res = $this->sqlSelect($sql . ' ORDER BY r.updated_at DESC LIMIT 200', 's', $status);
		} else {
			$res = $this->sqlSelect($sql . ' ORDER BY r.updated_at DESC LIMIT 200');
		}

		if ($res === false) {
			return $this->bvError('Could not load verification requests. Ensure verification tables exist (run migration 015).');
		}

		$rows = array();
		while ($row = $res->fetch_assoc()) {
			$rows[] = $row;
		}
		return array('status' => 'success', 'requests' => $rows);
	}

	public function getVerificationRequestDetail() {
		if (!$this->bvReady()) {
			return array('status' => 'error', 'msg' => 'Verification helpers not loaded.');
		}
		mubbi_bv_ensure_schema($this);
		$id = (int) ($this->XSS($_POST['request_id'] ?? 0));
		if ($id <= 0) {
			return array('status' => 'error', 'msg' => 'Invalid request.');
		}
		$req = mubbi_bv_admin_row($this, 'tbl_business_verification_request', 'id', $id);
		if ($req === false) {
			return array('status' => 'error', 'msg' => 'Request not found.');
		}
		$biz = mubbi_bv_admin_row($this, 'tbl_business', 'business', $req['business']);
		$fields = mubbi_bv_active_fields($this);
		$allFields = mubbi_bv_admin_table($this, 'tbl_business_verification_field ORDER BY sort_order ASC');
		$answers = mubbi_bv_request_answers($this, $id);
		$answerList = array();
		foreach ($allFields as $f) {
			$fid = (int) $f['id'];
			$a = $answers[$fid] ?? null;
			$answerList[] = array(
				'field' => $f,
				'value_text' => $a['value_text'] ?? '',
				'file_path' => $a['file_path'] ?? '',
			);
		}
		return array(
			'status' => 'success',
			'request' => $req,
			'business' => $biz,
			'answers' => $answerList,
		);
	}

	public function approveVerificationRequest() {
		if (!$this->bvReady()) {
			return array('status' => 'error', 'msg' => 'Verification helpers not loaded.');
		}
		$id = (int) ($this->XSS($_POST['request_id'] ?? 0));
		$notes = html_entity_decode(trim($this->XSS($_POST['admin_notes'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$adminId = $_SESSION['admID'] ?? 'ADMIN';
		if ($id <= 0) {
			return array('status' => 'error', 'msg' => 'Invalid request.');
		}
		if (mubbi_bv_approve_request($this, $id, (string) $adminId, false, $notes)) {
			return array('status' => 'success', 'msg' => 'Business verified.');
		}
		return array('status' => 'error', 'msg' => 'Failed to approve.');
	}

	public function rejectVerificationRequest() {
		$id = (int) ($this->XSS($_POST['request_id'] ?? 0));
		$notes = html_entity_decode(trim($this->XSS($_POST['admin_notes'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$adminId = $_SESSION['admID'] ?? 'ADMIN';
		if ($id <= 0) {
			return array('status' => 'error', 'msg' => 'Invalid request.');
		}
		$now = time();
		$ok = $this->sqlUpdate(
			'UPDATE tbl_business_verification_request SET status=\'rejected\', reviewed_at=?, reviewed_by=?, admin_notes=?, updated_at=? WHERE id=?',
			'issii',
			$now,
			$adminId,
			$notes,
			$now,
			$id
		);
		return $ok
			? array('status' => 'success', 'msg' => 'Request rejected.')
			: array('status' => 'error', 'msg' => 'Failed to reject.');
	}

	public function revokeBusinessVerification() {
		$business = $this->XSS($_POST['business'] ?? '');
		if ($business === '') {
			return array('status' => 'error', 'msg' => 'Invalid business.');
		}
		$ok = $this->sqlUpdate(
			'UPDATE tbl_business SET biz_verified=0, verified_at=NULL WHERE business=?',
			's',
			$business
		);
		return $ok
			? array('status' => 'success', 'msg' => 'Verification revoked.')
			: array('status' => 'error', 'msg' => 'Failed to revoke.');
	}
}
