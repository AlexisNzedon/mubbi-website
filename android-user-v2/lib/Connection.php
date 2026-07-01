<?php
	require_once __DIR__ . '/Setting.php';
	
	class Connection extends Setting{

		public function connect(){
			$C = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
			if($C->connect_error) {
				return false;
			}
			return $C;
		}

		/** mysqli bind_param requires references; variadic spread breaks multi-arg binds on some PHP versions. */
		private function bindStmtParams($stmt, $format, array $vars) {
			$bind = array_merge([$format], $vars);
			$refs = [];
			foreach ($bind as $key => $_) {
				$refs[$key] = &$bind[$key];
			}
			return call_user_func_array([$stmt, 'bind_param'], $refs);
		}

		public function sqlSelect($query, $format = false, ...$vars) {
			if ($format !== false && $format !== '' && count($vars) === 1 && is_array($vars[0])) {
				return $this->sqlSelectParams($query, $format, $vars[0]);
			}
			return $this->sqlSelectParams($query, $format ?: '', $format ? $vars : array());
		}

		/** Bind using a param array (avoids spread/bind issues with many placeholders). */
		public function sqlSelectParams($query, $format, array $params = array()) {
			$C = $this->connect();
			if ($C === false) {
				return false;
			}
			$stmt = $C->prepare($query);
			if ($stmt === false) {
				error_log('sqlSelect prepare failed: ' . $C->error . ' | ' . $query);
				return false;
			}
			if ($format !== '' && !$this->bindStmtParams($stmt, $format, $params)) {
				error_log('sqlSelect bind failed: format=' . $format . ' count=' . count($params));
				$stmt->close();
				return false;
			}
			try {
				if ($stmt->execute()) {
					$res = $stmt->get_result();
					$stmt->close();
					return $res;
				}
				error_log('sqlSelect execute failed: ' . $stmt->error . ' | ' . $query);
			} catch (Throwable $e) {
				error_log('sqlSelect exception: ' . $e->getMessage() . ' | ' . $query);
				$stmt->close();
				throw $e;
			}
			$stmt->close();
			return false;
		}

		public function sqlInsert($query, $format = false, ...$vars) {
			$C = $this->connect();
			if ($C === false) {
				return -1;
			}
			$stmt = $C->prepare($query);
			if ($stmt === false) {
				return -1;
			}
			if ($format && !$this->bindStmtParams($stmt, $format, $vars)) {
				$stmt->close();
				return -1;
			}
			if($stmt->execute()) {
				$id = $stmt->insert_id;
				$stmt->close();
				return $id;
			}
			$stmt->close();
			return -1;
		}

		public function sqlUpdate($query, $format = false, ...$vars) {
			$C = $this->connect();
			if ($C === false) {
				return false;
			}
			$stmt = $C->prepare($query);
			if ($stmt === false) {
				return false;
			}
			if ($format && !$this->bindStmtParams($stmt, $format, $vars)) {
				$stmt->close();
				return false;
			}
			if($stmt->execute()) {
				$stmt->close();
				return true;
			}
			error_log('sqlUpdate execute failed: ' . $stmt->error . ' | ' . $query);
			$stmt->close();
			return false;
		}


		public function createToken() {
			$seed = $this->urlSafeEncode(random_bytes(8));
			$t = time();
			$hash = $this->urlSafeEncode(hash_hmac('sha256', session_id() . $seed . $t, CSRF_TOKEN_SECRET, true));
			return $this->urlSafeEncode($hash . '|' . $seed . '|' . $t);
		}

		public function validateToken($token) {
			$parts = explode('|', $this->urlSafeDecode($token));
			if(count($parts) === 3) {
				$hash = hash_hmac('sha256', session_id() . $parts[1] . $parts[2], CSRF_TOKEN_SECRET, true);
				if(hash_equals($hash, $this->urlSafeDecode($parts[0]))) {
					return true;
				}
			}
			return false;
		}

		public function urlSafeEncode($m) {
			return rtrim(strtr(base64_encode($m), '+/', '-_'), '=');
		}

		public function urlSafeDecode($m) {
			return base64_decode(strtr($m, '-_', '+/'));
		}

		/**
		 * Sanitize user text for JSON APIs (do not HTML-encode — that breaks apostrophes in apps).
		 */
		public function sanitizeText($data)
		{
			if ($data === null) {
				return '';
			}
			return trim(str_replace("\0", '', (string) $data));
		}

		/**
		 * Repair text corrupted by the old XSS() implementation (&#039; → 039;s).
		 */
		public function repairQuotedText($data)
		{
			$data = $this->sanitizeText($data);
			if ($data === '') {
				return '';
			}
			$data = str_replace(['039;s', '039;S', '039; t', '039; T'], ["'s", "'s", "'t", "'t"], $data);
			$decoded = html_entity_decode($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
			return is_string($decoded) ? trim($decoded) : $data;
		}

		/** @deprecated Use sanitizeText() on input, repairQuotedText() when reading stored text. */
		public function XSS($data)
		{
			return $this->sanitizeText($data);
		}

	}
?>