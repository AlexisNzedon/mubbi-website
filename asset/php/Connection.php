<?php
	require_once('Setting.php');
	
	class Connection extends Setting{

		public function connect(){
			$C = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
			if($C->connect_error) {
				return false;
			}
			return $C;
		}

		public function sqlSelect($query, $format = false, ...$vars) {
			$C = $this->connect();
			$stmt = $C->prepare($query);
			if($format) {
				$stmt->bind_param($format, ...$vars);
			}
			if($stmt->execute()) {
				$res = $stmt->get_result();
				$stmt->close();
				return $res;
			}
			$stmt->close();
			return false;
		}

		public function sqlInsert($query, $format = false, ...$vars) {
			$C = $this->connect();
			$stmt = $C->prepare($query);
			if($format) {
				$stmt->bind_param($format, ...$vars);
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
			$stmt = $C->prepare($query);
			if($format) {
				$stmt->bind_param($format, ...$vars);
			}
			if($stmt->execute()) {
				$stmt->close();
				return true;
			}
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

		public function XSS($data){
			return trim(preg_replace('/[^a-zA-Z0-9@,.:;+_ -]/s',' ',htmlspecialchars($data,ENT_QUOTES)));
		}

	}

	$con = new Connection;
?>