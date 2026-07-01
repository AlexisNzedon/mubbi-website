<?php
	require_once __DIR__ . '/Auth.php';

	class Associate extends Auth {

		/**
		 * Check if user can become an associate (must have business account)
		 */
		public function canBecomeAssociate($user_id) {
			$user = $this->getData(false, 'tbl_user', array('unique_id' => $user_id));
			if ($user === false) {
				return array(
					'allowed' => false,
					'message' => 'User not found'
				);
			}

			if ($user['acc_type'] !== 'business') {
				return array(
					'allowed' => false,
					'message' => 'You must have a business account to become a Mubbi Associate. Please upgrade your account first.',
					'needs_upgrade' => true
				);
			}

			// Check if already an associate
			$existing = $this->getData(false, 'tbl_associates', array('user_id' => $user_id));
			if ($existing !== false) {
				return array(
					'allowed' => false,
					'message' => 'You are already a Mubbi Associate',
					'already_associate' => true,
					'associate' => $existing
				);
			}

			return array('allowed' => true);
		}

		/**
		 * Opt-in to become an associate
		 */
		public function optIn($user_id, $commission_percentage = 10.00, $min_withdrawal = 5000.00) {
			// Check if user can become associate
			$can_become = $this->canBecomeAssociate($user_id);
			if (!$can_become['allowed']) {
				return $can_become;
			}

			$C = $this->connect();
			if ($C === false) {
				return array(
					'error' => true,
					'message' => 'Database connection failed'
				);
			}

			try {
				// Generate unique referral code
				$referral_code = $this->generateReferralCode($user_id);
				$associate_id = 'ASSOC-' . rand(11111111111, 99999999999);
				$referral_link = $this->site_url() . '/sign-up/' . $referral_code;
				
				$created_at = time();
				$updated_at = time();

				$stmt = $C->prepare("INSERT INTO tbl_associates (associate_id, user_id, referral_code, referral_link, commission_percentage, min_withdrawal_amount, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
				$stmt->bind_param('ssssddii', $associate_id, $user_id, $referral_code, $referral_link, $commission_percentage, $min_withdrawal, $created_at, $updated_at);
				
				if ($stmt->execute()) {
					$stmt->close();
					return array(
						'error' => false,
						'message' => 'Successfully became a Mubbi Associate!',
						'associate_id' => $associate_id,
						'referral_code' => $referral_code,
						'referral_link' => $referral_link
					);
				} else {
					$stmt->close();
					return array(
						'error' => true,
						'message' => 'Failed to register as associate. Please try again.'
					);
				}
			} catch (Exception $e) {
				error_log("Associate optIn exception: " . $e->getMessage());
				return array(
					'error' => true,
					'message' => 'An error occurred. Please try again.'
				);
			}
		}

		/**
		 * Generate unique referral code for user
		 */
		private function generateReferralCode($user_id) {
			// Use first 3 letters of user ID + random string
			$prefix = strtoupper(substr($user_id, 4, 3)); // Skip 'UID-' prefix
			$random = strtoupper(substr(md5($user_id . time()), 0, 6));
			$code = $prefix . $random;
			
			// Ensure uniqueness
			$check = $this->getData(false, 'tbl_associates', array('referral_code' => $code));
			if ($check !== false) {
				// If exists, regenerate
				return $this->generateReferralCode($user_id . rand(1, 999));
			}
			
			return $code;
		}

		/**
		 * Get associate details by user ID
		 */
		public function getAssociateByUserId($user_id) {
			return $this->getData(false, 'tbl_associates', array('user_id' => $user_id, 'status' => 1));
		}

		/**
		 * Get associate details by referral code
		 */
		public function getAssociateByReferralCode($referral_code) {
			return $this->getData(false, 'tbl_associates', array('referral_code' => $referral_code, 'status' => 1));
		}

		/**
		 * Track referral when user registers
		 */
		public function trackReferral($referred_user_id, $referral_code) {
			$associate = $this->getAssociateByReferralCode($referral_code);
			if ($associate === false) {
				return array(
					'error' => true,
					'message' => 'Invalid referral code'
				);
			}

			// Check if user was already referred
			$existing = $this->getData(false, 'tbl_associate_referrals', array('referred_user_id' => $referred_user_id));
			if ($existing !== false) {
				return array(
					'error' => false,
					'message' => 'Referral already tracked',
					'already_tracked' => true
				);
			}

			$C = $this->connect();
			if ($C === false) {
				return array('error' => true, 'message' => 'Database connection failed');
			}

			try {
				$referral_id = 'REF-' . rand(11111111111, 99999999999);
				$created_at = time();

				$stmt = $C->prepare("INSERT INTO tbl_associate_referrals (referral_id, associate_id, referred_user_id, created_at) VALUES (?, ?, ?, ?)");
				$stmt->bind_param('sssi', $referral_id, $associate['associate_id'], $referred_user_id, $created_at);
				
				if ($stmt->execute()) {
					$stmt->close();
					return array(
						'error' => false,
						'message' => 'Referral tracked successfully',
						'referral_id' => $referral_id
					);
				} else {
					$stmt->close();
					return array('error' => true, 'message' => 'Failed to track referral');
				}
			} catch (Exception $e) {
				error_log("Associate trackReferral exception: " . $e->getMessage());
				return array('error' => true, 'message' => 'An error occurred');
			}
		}

		/**
		 * Calculate and record earnings when referred user purchases subscription
		 */
		public function recordEarning($referred_user_id, $subscription_id, $subscription_amount) {
			// Find the referral
			$referral = $this->getData(false, 'tbl_associate_referrals', array('referred_user_id' => $referred_user_id));
			if ($referral === false) {
				return array(
					'error' => false,
					'message' => 'User was not referred by an associate',
					'no_referral' => true
				);
			}

			// Get associate details
			$associate = $this->getData(false, 'tbl_associates', array('associate_id' => $referral['associate_id']));
			if ($associate === false || (int)$associate['status'] != 1) {
				return array('error' => true, 'message' => 'Associate not found or inactive');
			}

			// Check if earning already recorded for this subscription
			$existing = $this->getData(false, 'tbl_associate_earnings', array('subscription_id' => $subscription_id));
			if ($existing !== false) {
				return array(
					'error' => false,
					'message' => 'Earning already recorded for this subscription',
					'already_recorded' => true
				);
			}

			$C = $this->connect();
			if ($C === false) {
				return array('error' => true, 'message' => 'Database connection failed');
			}

			try {
				$commission_percentage = (float)$associate['commission_percentage'];
				$commission_amount = ($subscription_amount * $commission_percentage) / 100;

				$earning_id = 'EARN-' . rand(11111111111, 99999999999);
				$created_at = time();
				$updated_at = time();
				$status = 1; // Pending - will be confirmed after payment verification

				$stmt = $C->prepare("INSERT INTO tbl_associate_earnings (earning_id, associate_id, referred_user_id, subscription_id, subscription_amount, commission_percentage, commission_amount, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
				$stmt->bind_param('ssssdddiis', $earning_id, $associate['associate_id'], $referred_user_id, $subscription_id, $subscription_amount, $commission_percentage, $commission_amount, $status, $created_at, $updated_at);
				
				if ($stmt->execute()) {
					$stmt->close();
					
					// Update associate balance (will be confirmed later)
					$this->updateAssociateBalance($associate['associate_id'], $commission_amount, 'pending');
					
					return array(
						'error' => false,
						'message' => 'Earning recorded successfully',
						'earning_id' => $earning_id,
						'commission_amount' => $commission_amount
					);
				} else {
					$stmt->close();
					return array('error' => true, 'message' => 'Failed to record earning');
				}
			} catch (Exception $e) {
				error_log("Associate recordEarning exception: " . $e->getMessage());
				return array('error' => true, 'message' => 'An error occurred');
			}
		}

		/**
		 * Confirm earning after payment verification
		 */
		public function confirmEarning($subscription_id) {
			$earning = $this->getData(false, 'tbl_associate_earnings', array('subscription_id' => $subscription_id));
			if ($earning === false) {
				return array('error' => true, 'message' => 'Earning not found');
			}

			if ((int)$earning['status'] == 2) {
				return array('error' => false, 'message' => 'Earning already confirmed');
			}

			$C = $this->connect();
			if ($C === false) {
				return array('error' => true, 'message' => 'Database connection failed');
			}

			try {
				$updated_at = time();
				$status = 2; // Confirmed

				$stmt = $C->prepare("UPDATE tbl_associate_earnings SET status = ?, updated_at = ? WHERE earning_id = ?");
				$stmt->bind_param('iis', $status, $updated_at, $earning['earning_id']);
				
				if ($stmt->execute()) {
					$stmt->close();
					
					// Update associate balance (move from pending to available)
					$this->updateAssociateBalance($earning['associate_id'], $earning['commission_amount'], 'confirm');
					
					return array('error' => false, 'message' => 'Earning confirmed');
				} else {
					$stmt->close();
					return array('error' => true, 'message' => 'Failed to confirm earning');
				}
			} catch (Exception $e) {
				error_log("Associate confirmEarning exception: " . $e->getMessage());
				return array('error' => true, 'message' => 'An error occurred');
			}
		}

		/**
		 * Update associate balance
		 */
		private function updateAssociateBalance($associate_id, $amount, $action = 'confirm') {
			$C = $this->connect();
			if ($C === false) {
				return false;
			}

			try {
				$associate = $this->getData(false, 'tbl_associates', array('associate_id' => $associate_id));
				if ($associate === false) {
					return false;
				}

				$total_earnings = (float)$associate['total_earnings'];
				$available_balance = (float)$associate['available_balance'];
				$pending_withdrawal = (float)$associate['pending_withdrawal'];

				if ($action === 'confirm') {
					// Move from pending to available
					// Only add to total_earnings if it wasn't already added as pending
					// Since pending earnings are not added to total_earnings, we add it here
					$total_earnings += $amount;
					$available_balance += $amount;
				} else if ($action === 'pending') {
					// Don't add to total_earnings yet - wait for confirmation
					// This prevents double counting when confirm is called immediately after
				} else if ($action === 'withdraw') {
					// Move from available to pending withdrawal
					$available_balance -= $amount;
					$pending_withdrawal += $amount;
				} else if ($action === 'complete_withdrawal') {
					// Move from pending withdrawal to total withdrawn
					$pending_withdrawal -= $amount;
					$total_withdrawn = (float)$associate['total_withdrawn'] + $amount;
					
					$stmt = $C->prepare("UPDATE tbl_associates SET pending_withdrawal = ?, total_withdrawn = ?, updated_at = ? WHERE associate_id = ?");
					$update_time = time();
					$stmt->bind_param('ddis', $pending_withdrawal, $total_withdrawn, $update_time, $associate_id);
					$stmt->execute();
					$stmt->close();
					return true;
				}

				$stmt = $C->prepare("UPDATE tbl_associates SET total_earnings = ?, available_balance = ?, pending_withdrawal = ?, updated_at = ? WHERE associate_id = ?");
				$update_time = time();
				$stmt->bind_param('dddis', $total_earnings, $available_balance, $pending_withdrawal, $update_time, $associate_id);
				$stmt->execute();
				$stmt->close();
				return true;
			} catch (Exception $e) {
				error_log("Associate updateAssociateBalance exception: " . $e->getMessage());
				return false;
			}
		}

		/**
		 * Request withdrawal
		 */
		public function requestWithdrawal($user_id, $amount) {
			$associate = $this->getAssociateByUserId($user_id);
			if ($associate === false) {
				return array('error' => true, 'message' => 'You are not a Mubbi Associate');
			}

			$available_balance = (float)$associate['available_balance'];
			$min_withdrawal = (float)$associate['min_withdrawal_amount'];

			if ($amount < $min_withdrawal) {
				return array(
					'error' => true,
					'message' => "Minimum withdrawal amount is ₦" . number_format($min_withdrawal, 2)
				);
			}

			if ($amount > $available_balance) {
				return array(
					'error' => true,
					'message' => 'Insufficient balance. Available: ₦' . number_format($available_balance, 2)
				);
			}

			$C = $this->connect();
			if ($C === false) {
				return array('error' => true, 'message' => 'Database connection failed');
			}

			try {
				$withdrawal_id = 'WD-' . rand(11111111111, 99999999999);
				$requested_at = time();
				$status = 1; // Pending
				$processing_days = 2;

				$stmt = $C->prepare("INSERT INTO tbl_associate_withdrawals (withdrawal_id, associate_id, amount, status, requested_at, processing_days) VALUES (?, ?, ?, ?, ?, ?)");
				$stmt->bind_param('ssdiii', $withdrawal_id, $associate['associate_id'], $amount, $status, $requested_at, $processing_days);
				
				if ($stmt->execute()) {
					$stmt->close();
					
					// Update associate balance
					$this->updateAssociateBalance($associate['associate_id'], $amount, 'withdraw');
					
					return array(
						'error' => false,
						'message' => 'Withdrawal request submitted successfully. It will be processed within 2 business days.',
						'withdrawal_id' => $withdrawal_id
					);
				} else {
					$stmt->close();
					return array('error' => true, 'message' => 'Failed to submit withdrawal request');
				}
			} catch (Exception $e) {
				error_log("Associate requestWithdrawal exception: " . $e->getMessage());
				return array('error' => true, 'message' => 'An error occurred');
			}
		}

		/**
		 * Get associate dashboard data
		 */
		public function getDashboardData($user_id) {
			$associate = $this->getAssociateByUserId($user_id);
			if ($associate === false) {
				return array('error' => true, 'message' => 'You are not a Mubbi Associate');
			}

			$C = $this->connect();
			if ($C === false) {
				return array('error' => true, 'message' => 'Database connection failed');
			}

			try {
				// Get referral count
				$referrals_query = $C->prepare("SELECT COUNT(*) as count FROM tbl_associate_referrals WHERE associate_id = ?");
				$referrals_query->bind_param('s', $associate['associate_id']);
				$referrals_query->execute();
				$referrals_result = $referrals_query->get_result();
				$referral_count = (int)$referrals_result->fetch_assoc()['count'];
				$referrals_query->close();

				// Get total earnings count
				$earnings_query = $C->prepare("SELECT COUNT(*) as count FROM tbl_associate_earnings WHERE associate_id = ? AND status = 2");
				$earnings_query->bind_param('s', $associate['associate_id']);
				$earnings_query->execute();
				$earnings_result = $earnings_query->get_result();
				$earnings_count = (int)$earnings_result->fetch_assoc()['count'];
				$earnings_query->close();

				// Get recent referrals
				$recent_referrals_query = $C->prepare("SELECT ar.*, u.first_name, u.last_name, u.email FROM tbl_associate_referrals ar LEFT JOIN tbl_user u ON ar.referred_user_id = u.unique_id WHERE ar.associate_id = ? ORDER BY ar.created_at DESC LIMIT 10");
				$recent_referrals_query->bind_param('s', $associate['associate_id']);
				$recent_referrals_query->execute();
				$recent_referrals_result = $recent_referrals_query->get_result();
				$recent_referrals = array();
				while ($row = $recent_referrals_result->fetch_assoc()) {
					$recent_referrals[] = $row;
				}
				$recent_referrals_query->close();

				// Get recent earnings
				$recent_earnings_query = $C->prepare("SELECT ae.*, u.first_name, u.last_name FROM tbl_associate_earnings ae LEFT JOIN tbl_user u ON ae.referred_user_id = u.unique_id WHERE ae.associate_id = ? ORDER BY ae.created_at DESC LIMIT 10");
				$recent_earnings_query->bind_param('s', $associate['associate_id']);
				$recent_earnings_query->execute();
				$recent_earnings_result = $recent_earnings_query->get_result();
				$recent_earnings = array();
				while ($row = $recent_earnings_result->fetch_assoc()) {
					$recent_earnings[] = $row;
				}
				$recent_earnings_query->close();

				// Get withdrawal history
				$withdrawals_query = $C->prepare("SELECT * FROM tbl_associate_withdrawals WHERE associate_id = ? ORDER BY requested_at DESC LIMIT 10");
				$withdrawals_query->bind_param('s', $associate['associate_id']);
				$withdrawals_query->execute();
				$withdrawals_result = $withdrawals_query->get_result();
				$withdrawals = array();
				while ($row = $withdrawals_result->fetch_assoc()) {
					$withdrawals[] = $row;
				}
				$withdrawals_query->close();

				return array(
					'error' => false,
					'associate' => $associate,
					'stats' => array(
						'total_referrals' => $referral_count,
						'total_earnings_count' => $earnings_count,
						'total_earnings' => (float)$associate['total_earnings'],
						'available_balance' => (float)$associate['available_balance'],
						'pending_withdrawal' => (float)$associate['pending_withdrawal'],
						'total_withdrawn' => (float)$associate['total_withdrawn'],
						'min_withdrawal' => (float)$associate['min_withdrawal_amount']
					),
					'recent_referrals' => $recent_referrals,
					'recent_earnings' => $recent_earnings,
					'withdrawals' => $withdrawals
				);
			} catch (Exception $e) {
				error_log("Associate getDashboardData exception: " . $e->getMessage());
				return array('error' => true, 'message' => 'An error occurred');
			}
		}

		/**
		 * Get commission percentage (can be configured)
		 */
		public function getCommissionPercentage() {
			// Can be moved to settings table later
			return 10.00; // Default 10%
		}

		/**
		 * Get minimum withdrawal amount (can be configured)
		 */
		public function getMinWithdrawalAmount() {
			// Can be moved to settings table later
			return 5000.00; // Default ₦5,000
		}
	}

	// Handle AJAX actions
	$associate = new Associate();
	
	if (isset($_REQUEST["action"])) {
		header('Content-Type: application/json');
		
		if ($_REQUEST["action"] == "opt-in") {
			if (!isset($_SESSION["loggedUser"]["loggedin"]) || $_SESSION["loggedUser"]["loggedin"] !== true) {
				echo json_encode(array('error' => true, 'message' => 'Please login first'));
				exit;
			}
			
			$user_id = $_SESSION["loggedUser"]["userID"];
			$commission_percentage = $associate->getCommissionPercentage();
			$min_withdrawal = $associate->getMinWithdrawalAmount();
			$result = $associate->optIn($user_id, $commission_percentage, $min_withdrawal);
			echo json_encode($result);
			exit;
		}
		
		if ($_REQUEST["action"] == "get-dashboard") {
			if (!isset($_SESSION["loggedUser"]["loggedin"]) || $_SESSION["loggedUser"]["loggedin"] !== true) {
				echo json_encode(array('error' => true, 'message' => 'Please login first'));
				exit;
			}
			
			$user_id = $_SESSION["loggedUser"]["userID"];
			$result = $associate->getDashboardData($user_id);
			echo json_encode($result);
			exit;
		}
		
		if ($_REQUEST["action"] == "request-withdrawal") {
			if (!isset($_SESSION["loggedUser"]["loggedin"]) || $_SESSION["loggedUser"]["loggedin"] !== true) {
				echo json_encode(array('error' => true, 'message' => 'Please login first'));
				exit;
			}
			
			if (!isset($_POST['amount']) || empty($_POST['amount'])) {
				echo json_encode(array('error' => true, 'message' => 'Amount is required'));
				exit;
			}
			
			$user_id = $_SESSION["loggedUser"]["userID"];
			$amount = (float)$_POST['amount'];
			$result = $associate->requestWithdrawal($user_id, $amount);
			echo json_encode($result);
			exit;
		}
	}

