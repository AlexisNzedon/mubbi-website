<?php
	require_once('Setting.php');
	
	class Connection extends Setting{

		private $connection = null;

		public function connect(){
			// If we have a connection, check if it's still alive
			if($this->connection !== null && $this->connection instanceof mysqli) {
				if($this->connection->ping()) {
					return $this->connection;
				} else {
					// Connection is dead, close it
					@$this->connection->close();
					$this->connection = null;
				}
			}
			
			// Create new connection
			$C = @new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
			
			if($C->connect_error) {
				$this->connection = null;
				return false;
			}
			
			// Set connection options to prevent "MySQL server has gone away" errors
			// Note: MYSQLI_OPT_RECONNECT was removed in PHP 8.0, but mysqli auto-reconnects in PHP 7.0+
			$C->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
			$C->options(MYSQLI_OPT_READ_TIMEOUT, 30);
			$C->set_charset("utf8mb4");
			
			$this->connection = $C;
			return $C;
		}

		public function sqlSelect($query, $format = false, ...$vars) {
			$C = $this->connect();
			if(!$C) {
				return false;
			}
			
			$stmt = $C->prepare($query);
			if(!$stmt) {
				// Try to reconnect if connection is lost
				if($C->errno == 2006 || $C->errno == 2013) { // MySQL server has gone away / Lost connection
					$this->connection = null;
					$C = $this->connect();
					if($C) {
						$stmt = $C->prepare($query);
						if(!$stmt) {
							return false;
						}
					} else {
						return false;
					}
				} else {
					return false;
				}
			}
			
			if($format) {
				$stmt->bind_param($format, ...$vars);
			}
			
			if($stmt->execute()) {
				$res = $stmt->get_result();
				$stmt->close();
				return $res;
			} else {
				$stmt->close();
				return false;
			}
		}

		public function sqlInsert($query, $format = false, ...$vars) {
			$C = $this->connect();
			if(!$C) {
				return -1;
			}
			
			$stmt = $C->prepare($query);
			if(!$stmt) {
				// Try to reconnect if connection is lost
				if($C->errno == 2006 || $C->errno == 2013) { // MySQL server has gone away / Lost connection
					$this->connection = null;
					$C = $this->connect();
					if($C) {
						$stmt = $C->prepare($query);
						if(!$stmt) {
							return -1;
						}
					} else {
						return -1;
					}
				} else {
					return -1;
				}
			}
			
			if($format) {
				$stmt->bind_param($format, ...$vars);
			}
			
			if($stmt->execute()) {
				$id = $stmt->insert_id;
				$stmt->close();
				return $id;
			} else {
				$stmt->close();
				return -1;
			}
		}

		public function sqlUpdate($query, $format = false, ...$vars) {
			$C = $this->connect();
			if(!$C) {
				return false;
			}
			
			$stmt = $C->prepare($query);
			if(!$stmt) {
				// Try to reconnect if connection is lost
				if($C->errno == 2006 || $C->errno == 2013) { // MySQL server has gone away / Lost connection
					$this->connection = null;
					$C = $this->connect();
					if($C) {
						$stmt = $C->prepare($query);
						if(!$stmt) {
							return false;
						}
					} else {
						return false;
					}
				} else {
					return false;
				}
			}
			
			if($format) {
				$stmt->bind_param($format, ...$vars);
			}
			
			if($stmt->execute()) {
				$stmt->close();
				return true;
			} else {
				$stmt->close();
				return false;
			}
		}

		/**
		 * Execute a direct query with automatic reconnection on failure
		 * Use this for queries that don't need prepared statements
		 */
		public function sqlQuery($query) {
			$C = $this->connect();
			if(!$C) {
				return false;
			}
			
			$result = $C->query($query);
			if(!$result) {
				// Try to reconnect if connection is lost
				if($C->errno == 2006 || $C->errno == 2013) { // MySQL server has gone away / Lost connection
					$this->connection = null;
					$C = $this->connect();
					if($C) {
						$result = $C->query($query);
						if(!$result) {
							return false;
						}
					} else {
						return false;
					}
				} else {
					return false;
				}
			}
			
			return $result;
		}

		/**
		 * Safely escape a string for use in SQL queries
		 */
		public function escapeString($string) {
			$C = $this->connect();
			if(!$C) {
				return addslashes($string); // Fallback to addslashes if connection fails
			}
			return $C->real_escape_string($string);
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
			return trim(preg_replace('/{[^a-zA-Z0-9@&,.:;+_ -]}/s',' ',htmlspecialchars($data,ENT_QUOTES)));
		}

	}

	$con = new Connection;
?>