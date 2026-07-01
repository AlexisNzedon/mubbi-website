<?php
	require_once('Auth.php');

	class Subscription extends Auth {

		/**
		 * Get user's active subscription with plan details
		 */
		public function getUserActiveSubscription($user_id) {
			$query = "SELECT us.*, sp.plan_name, sp.num_businesses, sp.num_shops, sp.max_products, 
						sp.unpublish_access, sp.video_upload, sp.max_images, sp.monthly_price
					  FROM tbl_user_subscriptions us 
					  INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
					  WHERE us.user_id = ? AND us.status = 1 
					  AND (us.end_date IS NULL OR us.end_date > ?)
					  ORDER BY us.created_at DESC 
					  LIMIT 1";
			
			$result = $this->sqlSelect($query, 'si', $user_id, time());
			
			if ($result && $result->num_rows > 0) {
				return $result->fetch_assoc();
			}
			
			return false;
		}

		/**
		 * Get limits for a specific plan
		 */
		public function getPlanLimits($plan_id) {
			$plan = $this->getData(false, 'tbl_subscription_plans', array('plan_id' => $plan_id, 'status' => 1));
			if ($plan !== false) {
				return array(
					'num_businesses' => (int)$plan['num_businesses'],
					'num_shops' => (int)$plan['num_shops'],
					'max_products' => (int)$plan['max_products'],
					'unpublish_access' => (int)$plan['unpublish_access'],
					'video_upload' => (int)$plan['video_upload'],
					'max_images' => isset($plan['max_images']) ? (int)$plan['max_images'] : 10,
					'plan_name' => $plan['plan_name']
				);
			}
			return false;
		}

		/**
		 * Get Starter plan limits (default)
		 * Note: If no subscription, user is on Basic plan (free plan)
		 */
		public function getDefaultPlanLimits() {
			// Check Basic plan first (free plan)
			$basic = $this->getPlanLimits('PLAN-BASIC');
			if ($basic !== false) {
				return $basic;
			}
			// Fallback to Starter plan if Basic doesn't exist
			$starter = $this->getPlanLimits('PLAN-STARTER');
			if ($starter !== false) {
				return $starter;
			}
			// Fallback defaults if neither plan exists
			return array(
				'num_businesses' => 1,
				'num_shops' => 1,
				'max_products' => 5,
				'unpublish_access' => 0,
				'video_upload' => 0,
				'max_images' => 3,
				'plan_name' => 'Basic'
			);
		}

		/**
		 * Get current usage statistics for a user
		 */
		public function getUsageStats($user_id) {
			$C = $this->connect();
			if($C === false) {
				return false;
			}

			try {
				// Count businesses (status != 3 means not deleted)
				$business_query = $C->prepare("SELECT COUNT(*) as count FROM tbl_business WHERE user = ? AND status != 3");
				$business_query->bind_param('s', $user_id);
				$business_query->execute();
				$business_result = $business_query->get_result();
				$business_count = $business_result->fetch_assoc()['count'];
				$business_query->close();

				// Count shops (status != 3 means not deleted)
				$shop_query = $C->prepare("SELECT COUNT(*) as count FROM tbl_shop WHERE user = ? AND status != 3");
				$shop_query->bind_param('s', $user_id);
				$shop_query->execute();
				$shop_result = $shop_query->get_result();
				$shop_count = $shop_result->fetch_assoc()['count'];
				$shop_query->close();

				// Count products (status != 3 means not deleted)
				$product_query = $C->prepare("SELECT COUNT(*) as count FROM tbl_product WHERE user = ? AND status != 3");
				$product_query->bind_param('s', $user_id);
				$product_query->execute();
				$product_result = $product_query->get_result();
				$product_count = $product_result->fetch_assoc()['count'];
				$product_query->close();

				return array(
					'businesses' => (int)$business_count,
					'shops' => (int)$shop_count,
					'products' => (int)$product_count
				);
			} catch (Exception $e) {
				error_log("getUsageStats exception: " . $e->getMessage());
				return false;
			}
		}

		/**
		 * Check if user can create a business
		 */
		public function canCreateBusiness($user_id, $app_version_code = 999) {
			$subscription = $this->getUserActiveSubscription($user_id);
			
			$num_businesses_allowed = 1; // Default to Starter plan limit
			$plan_name = 'Starter';
			
			if ($subscription !== false) {
				$num_businesses_allowed = (int)$subscription['num_businesses'];
				$plan_name = $subscription['plan_name'];
			} else {
				// No active subscription, get Starter plan limit
				$starter_plan = $this->getDefaultPlanLimits();
				$num_businesses_allowed = $starter_plan['num_businesses'];
				$plan_name = $starter_plan['plan_name'];
			}

			// Get usage stats
			$usage = $this->getUsageStats($user_id);
			if ($usage === false) {
				return array(
					'allowed' => false,
					'status' => 'error',
					'msg' => 'Failed to check subscription limits. Please try again.'
				);
			}

			$business_count = $usage['businesses'];

			// Check app version - for website, always enforce (app_version_code = 999)
			$enforce_restrictions = ($app_version_code >= 2);

			// Check if user has reached the limit (999999 means unlimited)
			if($num_businesses_allowed < 999999 && $business_count >= $num_businesses_allowed) {
				$error_message = "You have reached your $plan_name plan limit of $num_businesses_allowed business(es). ";
				$error_message .= "Please upgrade your subscription plan to create more businesses.";
				
				if($enforce_restrictions) {
					return array(
						'allowed' => false,
						'status' => 'error',
						'msg' => $error_message,
						'limit_reached' => true,
						'current_count' => $business_count,
						'limit' => $num_businesses_allowed,
						'plan_name' => $plan_name,
						'upgrade_url' => $this->generate_url('en/vendor/subscription')
					);
				} else {
					// Older app versions: Show warning but allow creation
					error_log("Subscription limit warning - User: $user_id, Businesses: $business_count/$num_businesses_allowed, Plan: $plan_name, App Version: $app_version_code");
				}
			}

			return array('allowed' => true);
		}

		/**
		 * Check if user can create a shop
		 */
		public function canCreateShop($user_id, $business_id = null, $app_version_code = 999) {
			$subscription = $this->getUserActiveSubscription($user_id);
			
			$num_shops_allowed = 1; // Default to Starter plan limit
			$plan_name = 'Starter';
			
			if ($subscription !== false) {
				$num_shops_allowed = (int)$subscription['num_shops'];
				$plan_name = $subscription['plan_name'];
			} else {
				// No active subscription, get Starter plan limit
				$starter_plan = $this->getDefaultPlanLimits();
				$num_shops_allowed = $starter_plan['num_shops'];
				$plan_name = $starter_plan['plan_name'];
			}

			// Get usage stats
			$usage = $this->getUsageStats($user_id);
			if ($usage === false) {
				return array(
					'allowed' => false,
					'status' => 'error',
					'msg' => 'Failed to check subscription limits. Please try again.'
				);
			}

			$shop_count = $usage['shops'];

			// Check app version - for website, always enforce (app_version_code = 999)
			$enforce_restrictions = ($app_version_code >= 6);

			// Check if user has reached the limit (999999 means unlimited)
			if($num_shops_allowed < 999999 && $shop_count >= $num_shops_allowed) {
				$error_message = "You have reached your $plan_name plan limit of $num_shops_allowed shop(s). ";
				$error_message .= "Please upgrade your subscription plan to create more shops.";
				
				if($enforce_restrictions) {
					return array(
						'allowed' => false,
						'status' => 'error',
						'msg' => $error_message,
						'limit_reached' => true,
						'current_count' => $shop_count,
						'limit' => $num_shops_allowed,
						'plan_name' => $plan_name,
						'upgrade_url' => $this->generate_url('en/vendor/subscription')
					);
				} else {
					// Older app versions: Show warning but allow creation
					error_log("Subscription limit warning - User: $user_id, Shops: $shop_count/$num_shops_allowed, Plan: $plan_name, App Version: $app_version_code");
				}
			}

			return array('allowed' => true);
		}

		/**
		 * Check if user can create a product
		 */
		public function canCreateProduct($user_id, $has_video = false, $image_count = 0, $app_version_code = 999) {
			$subscription = $this->getUserActiveSubscription($user_id);
			
			$max_products_allowed = 10; // Default to Starter plan limit
			$plan_name = 'Starter';
			$video_upload_allowed = false;
			$max_images_allowed = 5; // Default to Starter plan limit
			
			if ($subscription !== false) {
				$max_products_allowed = (int)$subscription['max_products'];
				$plan_name = $subscription['plan_name'];
				$video_upload_allowed = (int)$subscription['video_upload'] == 1;
				$max_images_allowed = isset($subscription['max_images']) ? (int)$subscription['max_images'] : 5;
			} else {
				// No active subscription, get Starter plan limit
				$starter_plan = $this->getDefaultPlanLimits();
				$max_products_allowed = $starter_plan['max_products'];
				$plan_name = $starter_plan['plan_name'];
				$video_upload_allowed = $starter_plan['video_upload'] == 1;
				$max_images_allowed = isset($starter_plan['max_images']) ? (int)$starter_plan['max_images'] : 3;
			}

			// Check video upload access
			if ($has_video && !$video_upload_allowed) {
				return array(
					'allowed' => false,
					'status' => 'error',
					'msg' => "Video upload is not available on your $plan_name plan. Please upgrade to a plan that supports video uploads.",
					'feature_restricted' => true,
					'feature' => 'video_upload',
					'plan_name' => $plan_name,
					'upgrade_url' => $this->generate_url('en/vendor/subscription')
				);
			}

			// Check image count limit
			if ($image_count > 0 && $max_images_allowed < 999999 && $image_count > $max_images_allowed) {
				return array(
					'allowed' => false,
					'status' => 'error',
					'msg' => "You can only upload up to $max_images_allowed image(s) per product on your $plan_name plan. Please upgrade to upload more images.",
					'feature_restricted' => true,
					'feature' => 'max_images',
					'plan_name' => $plan_name,
					'current_count' => $image_count,
					'limit' => $max_images_allowed,
					'upgrade_url' => $this->generate_url('en/vendor/subscription')
				);
			}

			// Get usage stats
			$usage = $this->getUsageStats($user_id);
			if ($usage === false) {
				return array(
					'allowed' => false,
					'status' => 'error',
					'msg' => 'Failed to check subscription limits. Please try again.'
				);
			}

			$product_count = $usage['products'];

			// Check app version - for website, always enforce (app_version_code = 999)
			$enforce_restrictions = ($app_version_code >= 6);

			// Check if user has reached the limit (999999 means unlimited)
			if($max_products_allowed < 999999 && $product_count >= $max_products_allowed) {
				$error_message = "You have reached your $plan_name plan limit of $max_products_allowed product(s). ";
				$error_message .= "Please upgrade your subscription plan to create more products.";
				
				if($enforce_restrictions) {
					return array(
						'allowed' => false,
						'status' => 'error',
						'msg' => $error_message,
						'limit_reached' => true,
						'current_count' => $product_count,
						'limit' => $max_products_allowed,
						'plan_name' => $plan_name,
						'upgrade_url' => $this->generate_url('en/vendor/subscription')
					);
				} else {
					// Older app versions: Show warning but allow creation
					error_log("Subscription limit warning - User: $user_id, Products: $product_count/$max_products_allowed, Plan: $plan_name, App Version: $app_version_code");
				}
			}

			return array('allowed' => true);
		}

		/**
		 * Get user's maximum images per product limit
		 */
		public function getUserMaxImages($user_id) {
			$subscription = $this->getUserActiveSubscription($user_id);
			
			if ($subscription !== false) {
				return isset($subscription['max_images']) ? (int)$subscription['max_images'] : 10;
			} else {
				// No active subscription, get default plan limit
				$default_plan = $this->getDefaultPlanLimits();
				return isset($default_plan['max_images']) ? (int)$default_plan['max_images'] : 3;
			}
		}

		/**
		 * Get all active plans with discounts, optionally mark current plan
		 */
		public function getPlans($user_id = null) {
			$plans_query = $this->sqlSelect("SELECT * FROM tbl_subscription_plans WHERE status = 1 ORDER BY display_order ASC, monthly_price ASC");
			
			if (!$plans_query || $plans_query->num_rows == 0) {
				return array();
			}

			$plans = array();
			$current_plan_id = null;
			$current_plan_order = 0;

			// Get current plan if user_id provided
			if ($user_id) {
				$current_subscription = $this->getUserActiveSubscription($user_id);
				if ($current_subscription !== false) {
					$current_plan_id = $current_subscription['plan_id'];
					$current_plan_order = $this->getPlanOrder($current_plan_id);
				}
			}

			while ($plan = $plans_query->fetch_assoc()) {
				$plan_id = $plan['plan_id'];
				$plan_order = $this->getPlanOrder($plan_id);
				
				// Get discounts for this plan
				$discounts_query = $this->sqlSelect("SELECT * FROM tbl_subscription_discounts WHERE plan_id = ? AND status = 1 ORDER BY duration_months ASC", 's', $plan_id);
				$discounts = array();
				
				if ($discounts_query && $discounts_query->num_rows > 0) {
					while ($discount = $discounts_query->fetch_assoc()) {
						$discounts[] = array(
							'duration_months' => (int)$discount['duration_months'],
							'discount_percentage' => (float)$discount['discount_percentage'],
							'discounted_price' => (float)$discount['discounted_price']
						);
					}
				}

				// Determine if this is a downgrade (only if user has active subscription)
				$is_downgrade = false;
				if ($current_plan_id && $plan_id !== $current_plan_id && $plan_order < $current_plan_order) {
					$is_downgrade = true;
				}

				$plans[] = array(
					'plan_id' => $plan_id,
					'plan_name' => $plan['plan_name'],
					'monthly_price' => (float)$plan['monthly_price'],
					'is_current_plan' => ($plan_id === $current_plan_id),
					'is_downgrade' => $is_downgrade,
					'contact_support_pricing' => ($plan_id === 'PLAN-CUSTOM'),
					'num_businesses' => (int)$plan['num_businesses'],
					'num_shops' => (int)$plan['num_shops'],
					'max_products' => (int)$plan['max_products'],
					'unpublish_access' => (int)$plan['unpublish_access'] == 1,
					'video_upload' => (int)$plan['video_upload'] == 1,
					'max_images' => isset($plan['max_images']) ? (int)$plan['max_images'] : 10,
					'discounts' => $discounts
				);
			}

			return $plans;
		}

		/**
		 * Calculate price for plan and duration with discounts
		 */
		public function calculatePrice($plan_id, $duration_months) {
			$plan = $this->getData(false, 'tbl_subscription_plans', array('plan_id' => $plan_id, 'status' => 1));
			
			if ($plan === false) {
				return array(
					'error' => true,
					'message' => 'Plan not found or inactive'
				);
			}

			$monthly_price = (float)$plan['monthly_price'];
			$original_price = $monthly_price * $duration_months;

			// Check for discount using prepared statement (same approach as getPlans)
			$discount_query = $this->sqlSelect(
				"SELECT * FROM tbl_subscription_discounts WHERE plan_id = ? AND duration_months = ? AND status = 1 LIMIT 1",
				'si',
				$plan_id,
				$duration_months
			);
			
			$discount = false;
			if ($discount_query && $discount_query->num_rows > 0) {
				$discount = $discount_query->fetch_assoc();
			}

			$discount_percentage = 0.00;
			$discount_amount = 0.00;
			$final_price = $original_price;

			if ($discount !== false) {
				$discount_percentage = (float)$discount['discount_percentage'];
				$final_price = (float)$discount['discounted_price'];
				$discount_amount = $original_price - $final_price;
			}

			return array(
				'error' => false,
				'calculation' => array(
					'monthly_price' => $monthly_price,
					'duration_months' => (int)$duration_months,
					'original_price' => $original_price,
					'discount_percentage' => $discount_percentage,
					'discount_amount' => $discount_amount,
					'final_price' => $final_price
				)
			);
		}

		/**
		 * Get plan hierarchy order (higher number = higher tier)
		 * Based on display_order, with price as tiebreaker
		 */
		private function getPlanOrder($plan_id) {
			$plan = $this->getData(false, 'tbl_subscription_plans', array('plan_id' => $plan_id));
			if ($plan === false) {
				return 0;
			}
			// Use display_order as primary, monthly_price as secondary
			return (int)$plan['display_order'] * 10000 + (float)$plan['monthly_price'];
		}

		/**
		 * Check if user can switch to target plan (prevent downgrades)
		 */
		private function canSwitchPlan($user_id, $target_plan_id) {
			$current_subscription = $this->getUserActiveSubscription($user_id);
			
			// If no active subscription, allow any plan
			if ($current_subscription === false) {
				return array('allowed' => true);
			}
			
			$current_plan_id = $current_subscription['plan_id'];
			
			// If same plan, disallow (already on this plan)
			if ($current_plan_id === $target_plan_id) {
				return array(
					'allowed' => false,
					'message' => 'You are already subscribed to this plan.'
				);
			}
			
			$current_order = $this->getPlanOrder($current_plan_id);
			$target_order = $this->getPlanOrder($target_plan_id);
			
			// If target plan is lower tier (downgrade), disallow
			if ($target_order < $current_order) {
				$current_plan = $this->getData(false, 'tbl_subscription_plans', array('plan_id' => $current_plan_id));
				$target_plan = $this->getData(false, 'tbl_subscription_plans', array('plan_id' => $target_plan_id));
				
				return array(
					'allowed' => false,
					'message' => 'You cannot downgrade from ' . ($current_plan['plan_name'] ?? $current_plan_id) . ' to ' . ($target_plan['plan_name'] ?? $target_plan_id) . '. You can only upgrade to a higher plan.',
					'is_downgrade' => true,
					'current_plan' => $current_plan['plan_name'] ?? $current_plan_id,
					'target_plan' => $target_plan['plan_name'] ?? $target_plan_id
				);
			}
			
			// Upgrade allowed (target_order >= current_order)
			return array('allowed' => true, 'is_upgrade' => true);
		}

		/**
		 * Initialize Paystack payment for subscription
		 */
		public function initializePayment($user_id, $plan_id, $duration_months, $email) {
			// Validate plan
			$plan = $this->getData(false, 'tbl_subscription_plans', array('plan_id' => $plan_id, 'status' => 1));
			if ($plan === false) {
				return array(
					'error' => true,
					'message' => 'Plan not found or inactive'
				);
			}
			
			// Check if user can switch to this plan (prevent downgrades)
			$can_switch = $this->canSwitchPlan($user_id, $plan_id);
			if (!$can_switch['allowed']) {
				return array(
					'error' => true,
					'message' => $can_switch['message']
				);
			}

			// Calculate price
			$price_calc = $this->calculatePrice($plan_id, $duration_months);
			if ($price_calc['error']) {
				return $price_calc;
			}

			$final_price = $price_calc['calculation']['final_price'];

			// Check minimum amount (Paystack minimum is ₦1.00 = 100 kobo)
			if ($final_price < 1.00) {
				return array(
					'error' => true,
					'message' => 'Amount is too small. Minimum amount is ₦1.00'
				);
			}

			// Check if user already has a pending subscription for this plan
			$C = $this->connect();
			if ($C !== false) {
				try {
					$stmt = $C->prepare("SELECT subscription_id, created_at FROM tbl_user_subscriptions WHERE user_id = ? AND plan_id = ? AND status = 0 ORDER BY created_at DESC LIMIT 1");
					$stmt->bind_param('ss', $user_id, $plan_id);
					$stmt->execute();
					$result = $stmt->get_result();
					
					if ($result && $result->num_rows > 0) {
						$existing_pending = $result->fetch_assoc();
						$created_at = (int)$existing_pending['created_at'];
						$expiry_time = $created_at + (24 * 60 * 60); // 24 hours
						$current_time = time();
						
						// If payment hasn't expired yet, return the existing pending subscription
						if ($expiry_time > $current_time) {
							$stmt->close();
							return array(
								'error' => true,
								'message' => 'You already have a pending subscription for this plan. Please complete the payment or wait for it to expire before creating a new one.',
								'existing_subscription_id' => $existing_pending['subscription_id']
							);
						}
					}
					$stmt->close();
				} catch (Exception $e) {
					error_log("initializePayment - check pending subscription exception: " . $e->getMessage());
					// Continue with creation if check fails
				}
			}

			// Generate reference and subscription ID
			$timestamp = time();
			$reference = "SUB_" . $user_id . "_" . $plan_id . "_" . $timestamp;
			$subscription_id = 'SUB-' . rand(11111111111, 99999999999);

			// Create pending subscription record (status = 0)
			$calculation = $price_calc['calculation'];
			$current_time = time();
			
			// Create subscription with status = 0 (pending) - will be activated after payment verification
			// Note: payment_url will be updated after Paystack initialization
			$sql = $this->sqlInsert(
				"INSERT INTO tbl_user_subscriptions 
				(subscription_id, user_id, plan_id, duration_months, original_price, discount_percentage, final_price, status, start_date, end_date, created_at, updated_at) 
				VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?)",
				'sssidddiiii',
				$subscription_id,
				$user_id,
				$plan_id,
				$duration_months,
				$calculation['original_price'],
				$calculation['discount_percentage'],
				$calculation['final_price'],
				0, // start_date = 0 for pending subscriptions
				0, // end_date = 0 for pending subscriptions
				$current_time,
				$current_time
			);

			if ($sql === -1) {
				return array(
					'error' => true,
					'message' => 'Failed to create pending subscription record'
				);
			}

			// Initialize Paystack transaction
			$amount_kobo = (int)($final_price * 100); // Convert to kobo
			$secret_key = PAYSTACK_SECRET_KEY;

			$postdata = array(
				'email' => $email,
				'amount' => $amount_kobo,
				'reference' => $reference,
				'callback_url' => $this->generate_url('callback?payment=verify&reference=' . $reference),
				'metadata' => array(
					'user_id' => $user_id,
					'plan_id' => $plan_id,
					'duration_months' => $duration_months,
					'plan_name' => $plan['plan_name'],
					'subscription_id' => $subscription_id
				)
			);

			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, "https://api.paystack.co/transaction/initialize");
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_HTTPHEADER, array(
				"Authorization: Bearer " . $secret_key,
				"Content-Type: application/json"
			));
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, CURL_VERIFY_SSL);

			$response = curl_exec($ch);
			$err = curl_error($ch);
			// curl_close() is deprecated in PHP 8.0+ - handle closes automatically

			if ($err) {
				// If Paystack initialization fails, we should ideally delete the pending subscription
				// But for now, just return error - the pending subscription will remain
				return array(
					'error' => true,
					'message' => 'cURL Error: ' . $err
				);
			}

			$result = json_decode($response, true);

			if ($result['status']) {
				$authorization_url = $result['data']['authorization_url'];
				
				// Store payment URL in database (update the subscription record)
				// We'll store it in a JSON field or use a workaround - for now, store reference which we can use
				// Actually, let's check if we can add payment_url to metadata or use a separate approach
				// Since we can't modify schema easily, we'll store the reference and reconstruct URL when needed
				// But actually, Paystack URLs are reusable, so we can store it
				// Let's update the record to store payment_url in a way we can retrieve it
				// We'll use a simple approach: store it in a way that getPaymentUrl can retrieve
				// For now, we'll store the reference and reconstruct, but better to store URL
				// Since we need to store the URL, let's update the subscription record
				$C = $this->connect();
				if ($C !== false) {
					try {
						// Try to update with payment_url - if column doesn't exist, it will fail gracefully
						// We'll use ALTER TABLE if needed, but for now assume column exists or handle gracefully
						$stmt = $C->prepare("UPDATE tbl_user_subscriptions SET payment_url = ? WHERE subscription_id = ?");
						if ($stmt) {
							$stmt->bind_param('ss', $authorization_url, $subscription_id);
							$stmt->execute();
							$stmt->close();
						}
					} catch (Exception $e) {
						// If payment_url column doesn't exist, we'll need to add it
						// For now, log the error and continue
						error_log("Could not store payment_url: " . $e->getMessage());
						// Try to add the column if it doesn't exist
						try {
							$C->query("ALTER TABLE tbl_user_subscriptions ADD COLUMN payment_url TEXT NULL AFTER final_price");
						} catch (Exception $e2) {
							// Column might already exist or other error
							error_log("Could not add payment_url column: " . $e2->getMessage());
						}
						// Try again to update
						try {
							$stmt = $C->prepare("UPDATE tbl_user_subscriptions SET payment_url = ? WHERE subscription_id = ?");
							if ($stmt) {
								$stmt->bind_param('ss', $authorization_url, $subscription_id);
								$stmt->execute();
								$stmt->close();
							}
						} catch (Exception $e3) {
							error_log("Second attempt to store payment_url failed: " . $e3->getMessage());
						}
					}
				}
				
				return array(
					'error' => false,
					'message' => 'Transaction initialized successfully',
					'access_code' => $result['data']['access_code'],
					'reference' => $reference,
					'subscription_id' => $subscription_id,
					'authorization_url' => $authorization_url
				);
			} else {
				// If Paystack initialization fails, we should ideally delete the pending subscription
				// But for now, just return error - the pending subscription will remain
				return array(
					'error' => true,
					'message' => $result['message']
				);
			}
		}

		/**
		 * Verify Paystack payment and create subscription
		 */
		public function verifyPayment($reference) {
			$secret_key = PAYSTACK_SECRET_KEY;

			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, "https://api.paystack.co/transaction/verify/" . $reference);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_HTTPHEADER, array(
				"Authorization: Bearer " . $secret_key
			));
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, CURL_VERIFY_SSL);

			$response = curl_exec($ch);
			$err = curl_error($ch);
			// curl_close() is deprecated in PHP 8.0+ - handle closes automatically

			if ($err) {
				return array(
					'error' => true,
					'message' => 'cURL Error: ' . $err
				);
			}

			$result = json_decode($response, true);

			if ($result['status'] && $result['data']['status'] == 'success') {
				$metadata = isset($result['data']['metadata']) ? $result['data']['metadata'] : array();
				
				// Try to get from metadata, or parse from reference
				$subscription_id = null;
				if (isset($metadata['user_id']) && isset($metadata['plan_id'])) {
					$user_id = $metadata['user_id'];
					$plan_id = $metadata['plan_id'];
					$duration_months = isset($metadata['duration_months']) ? (int)$metadata['duration_months'] : 1;
					$plan_name = isset($metadata['plan_name']) ? $metadata['plan_name'] : '';
					$subscription_id = isset($metadata['subscription_id']) ? $metadata['subscription_id'] : null;
				} else {
					// Parse from reference: SUB_userid_planid_timestamp
					$ref_parts = explode('_', $reference);
					if (count($ref_parts) >= 3) {
						$user_id = $ref_parts[1];
						$plan_id = $ref_parts[2];
						$duration_months = 1; // Default to 1 month if not in metadata
						$plan_name = '';
					} else {
						return array(
							'error' => true,
							'message' => 'Invalid payment reference format'
						);
					}
				}

				// Get plan details
				$plan = $this->getData(false, 'tbl_subscription_plans', array('plan_id' => $plan_id));
				if ($plan === false) {
					return array(
						'error' => true,
						'message' => 'Plan not found'
					);
				}

				// Find existing pending subscription or create new one
				$pending_subscription = null;
				if ($subscription_id !== null) {
					// Try to find by subscription_id
					$pending_subscription = $this->getData(false, 'tbl_user_subscriptions', array('subscription_id' => $subscription_id, 'status' => 0));
				}
				
				// If not found by ID, find most recent pending subscription for this user and plan
				if ($pending_subscription === false) {
					$C = $this->connect();
					if ($C !== false) {
						try {
							$stmt = $C->prepare("SELECT * FROM tbl_user_subscriptions WHERE user_id = ? AND plan_id = ? AND status = 0 ORDER BY created_at DESC LIMIT 1");
							$stmt->bind_param('ss', $user_id, $plan_id);
							$stmt->execute();
							$result_query = $stmt->get_result();
							if ($result_query && $result_query->num_rows > 0) {
								$pending_subscription = $result_query->fetch_assoc();
								$subscription_id = $pending_subscription['subscription_id'];
							}
							$stmt->close();
						} catch (Exception $e) {
							error_log("verifyPayment - find pending subscription exception: " . $e->getMessage());
						}
					}
				}

				// Calculate price details
				$price_calc = $this->calculatePrice($plan_id, $duration_months);
				$calculation = $price_calc['calculation'];

				// Calculate dates
				$start_date = time();
				$end_date = $start_date + ($duration_months * 30 * 24 * 60 * 60); // Approximate months

				// Deactivate old subscriptions
				$this->deactivateOldSubscriptions($user_id);

				// Update existing pending subscription or create new one
				if ($pending_subscription !== false && is_array($pending_subscription)) {
					// Update existing pending subscription to active
					$C = $this->connect();
					if ($C !== false) {
						try {
							$stmt = $C->prepare("UPDATE tbl_user_subscriptions SET status = 1, start_date = ?, end_date = ?, updated_at = ? WHERE subscription_id = ?");
							$update_time = time();
							$stmt->bind_param('iiis', $start_date, $end_date, $update_time, $subscription_id);
							$stmt->execute();
							$stmt->close();
							
							// Record associate earnings if user was referred
							require_once 'Associate.php';
							$associate = new Associate();
							$final_price = (float)$calculation['final_price'];
							$earning_result = $associate->recordEarning($user_id, $subscription_id, $final_price);
							if (!$earning_result['error'] && !isset($earning_result['no_referral'])) {
								// Confirm earning immediately after payment verification
								$associate->confirmEarning($subscription_id);
							}
							
							return array(
								'error' => false,
								'message' => 'Payment verified and subscription activated successfully',
								'subscription_id' => $subscription_id,
								'reference' => $reference
							);
						} catch (Exception $e) {
							error_log("verifyPayment - update subscription exception: " . $e->getMessage());
							return array(
								'error' => true,
								'message' => 'Failed to activate subscription record'
							);
						}
					}
				} else {
					// Create new subscription (fallback if pending subscription not found)
					$subscription_id = 'SUB-' . rand(11111111111, 99999999999);
					
					$sql = $this->sqlInsert(
						"INSERT INTO tbl_user_subscriptions 
						(subscription_id, user_id, plan_id, duration_months, original_price, discount_percentage, final_price, status, start_date, end_date, created_at, updated_at) 
						VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)",
						'sssidddiiii',
						$subscription_id,
						$user_id,
						$plan_id,
						$duration_months,
						$calculation['original_price'],
						$calculation['discount_percentage'],
						$calculation['final_price'],
						$start_date,
						$end_date,
						time(),
						time()
					);

					if ($sql !== -1) {
						// Record associate earnings if user was referred
						require_once 'Associate.php';
						$associate = new Associate();
						$final_price = (float)$calculation['final_price'];
						$earning_result = $associate->recordEarning($user_id, $subscription_id, $final_price);
						if (!$earning_result['error'] && !isset($earning_result['no_referral'])) {
							// Confirm earning immediately after payment verification
							$associate->confirmEarning($subscription_id);
						}
						
						return array(
							'error' => false,
							'message' => 'Payment verified and subscription created successfully',
							'subscription_id' => $subscription_id,
							'reference' => $reference
						);
					} else {
						return array(
							'error' => true,
							'message' => 'Failed to create subscription record'
						);
					}
				}
			} else {
				return array(
					'error' => true,
					'message' => 'Payment verification failed: ' . ($result['message'] ?? 'Unknown error')
				);
			}
		}

		/**
		 * Deactivate old subscriptions when new one is activated
		 */
		public function deactivateOldSubscriptions($user_id) {
			$C = $this->connect();
			if($C === false) {
				return false;
			}

			try {
				$stmt = $C->prepare("UPDATE tbl_user_subscriptions SET status = 0, updated_at = ? WHERE user_id = ? AND status = 1");
				$update_time = time();
				$stmt->bind_param('is', $update_time, $user_id);
				$stmt->execute();
				$stmt->close();
				return true;
			} catch (Exception $e) {
				error_log("deactivateOldSubscriptions exception: " . $e->getMessage());
				return false;
			}
		}

		/**
		 * Deactivate expired subscriptions (for cron job)
		 * Sets status = 0 for subscriptions where end_date has passed
		 */
		public function deactivateExpiredSubscriptions() {
			$C = $this->connect();
			if($C === false) {
				return false;
			}

			try {
				$current_time = time();
				$update_time = time();
				$stmt = $C->prepare("UPDATE tbl_user_subscriptions SET status = 0, updated_at = ? WHERE status = 1 AND end_date IS NOT NULL AND end_date > 0 AND end_date <= ?");
				$stmt->bind_param('ii', $update_time, $current_time);
				$stmt->execute();
				$affected_rows = $stmt->affected_rows;
				$stmt->close();
				
				if ($affected_rows > 0) {
					error_log("deactivateExpiredSubscriptions: Deactivated $affected_rows expired subscription(s)");
				}
				
				return $affected_rows;
			} catch (Exception $e) {
				error_log("deactivateExpiredSubscriptions exception: " . $e->getMessage());
				return false;
			}
		}

		/**
		 * Deactivate excess resources (businesses, shops, products) for users without active subscriptions
		 * This enforces free plan limits
		 */
		public function deactivateExcessResources() {
			$C = $this->connect();
			if($C === false) {
				return false;
			}

			try {
				// Get free plan limits
				$free_plan = $this->getDefaultPlanLimits();
				$max_businesses = (int)$free_plan['num_businesses'];
				$max_shops = (int)$free_plan['num_shops'];
				$max_products = (int)$free_plan['max_products'];

				// Get all users
				$users_query = $C->query("SELECT unique_id FROM tbl_user WHERE account_status = 1");
				if (!$users_query) {
					error_log("deactivateExcessResources: Failed to fetch users");
					return false;
				}

				$total_deactivated = 0;

				while ($user = $users_query->fetch_assoc()) {
					$user_id = $user['unique_id'];
					
					// Check if user has active subscription
					$active_subscription = $this->getUserActiveSubscription($user_id);
					
					// If user has active subscription, skip (they're within their plan limits)
					if ($active_subscription !== false) {
						continue;
					}

					// User is on free plan, enforce limits
					$deactivated = 0;

					// Deactivate excess businesses (keep oldest ones, deactivate newest)
					$business_count_query = $C->prepare("SELECT COUNT(*) as count FROM tbl_business WHERE user = ? AND status = 1");
					$business_count_query->bind_param('s', $user_id);
					$business_count_query->execute();
					$business_count_result = $business_count_query->get_result();
					$business_count = (int)$business_count_result->fetch_assoc()['count'];
					$business_count_query->close();

					if ($business_count > $max_businesses) {
						$excess = (int)($business_count - $max_businesses);
						$update_time = time();
						// Get IDs of businesses to deactivate (newest ones)
						$get_businesses = $C->prepare("SELECT business FROM tbl_business WHERE user = ? AND status = 1 ORDER BY created DESC LIMIT ?");
						$get_businesses->bind_param('si', $user_id, $excess);
						$get_businesses->execute();
						$businesses_result = $get_businesses->get_result();
						$business_ids = array();
						while ($row = $businesses_result->fetch_assoc()) {
							$business_ids[] = $row['business'];
						}
						$get_businesses->close();
						
						// Deactivate the excess businesses
						if (!empty($business_ids)) {
							$placeholders = count($business_ids) > 1 ? str_repeat('?,', count($business_ids) - 1) . '?' : '?';
							$deactivate_businesses = $C->prepare("UPDATE tbl_business SET status = 2, updated = ? WHERE user = ? AND business IN ($placeholders)");
							$params = array_merge([$update_time, $user_id], $business_ids);
							$types = 'is' . str_repeat('s', count($business_ids));
							$deactivate_businesses->bind_param($types, ...$params);
							$deactivate_businesses->execute();
							$deactivated += $deactivate_businesses->affected_rows;
							$deactivate_businesses->close();
						}
					}

					// Deactivate excess shops (keep oldest ones, deactivate newest)
					$shop_count_query = $C->prepare("SELECT COUNT(*) as count FROM tbl_shop WHERE user = ? AND status = 1");
					$shop_count_query->bind_param('s', $user_id);
					$shop_count_query->execute();
					$shop_count_result = $shop_count_query->get_result();
					$shop_count = (int)$shop_count_result->fetch_assoc()['count'];
					$shop_count_query->close();

					if ($shop_count > $max_shops) {
						$excess = (int)($shop_count - $max_shops);
						$update_time = time();
						// Get IDs of shops to deactivate (newest ones)
						$get_shops = $C->prepare("SELECT shop FROM tbl_shop WHERE user = ? AND status = 1 ORDER BY created DESC LIMIT ?");
						$get_shops->bind_param('si', $user_id, $excess);
						$get_shops->execute();
						$shops_result = $get_shops->get_result();
						$shop_ids = array();
						while ($row = $shops_result->fetch_assoc()) {
							$shop_ids[] = $row['shop'];
						}
						$get_shops->close();
						
						// Deactivate the excess shops
						if (!empty($shop_ids)) {
							$placeholders = count($shop_ids) > 1 ? str_repeat('?,', count($shop_ids) - 1) . '?' : '?';
							$deactivate_shops = $C->prepare("UPDATE tbl_shop SET status = 2, updated = ? WHERE user = ? AND shop IN ($placeholders)");
							$params = array_merge([$update_time, $user_id], $shop_ids);
							$types = 'is' . str_repeat('s', count($shop_ids));
							$deactivate_shops->bind_param($types, ...$params);
							$deactivate_shops->execute();
							$deactivated += $deactivate_shops->affected_rows;
							$deactivate_shops->close();
						}
					}

					// Deactivate excess products (keep oldest ones, deactivate newest)
					$product_count_query = $C->prepare("SELECT COUNT(*) as count FROM tbl_product WHERE user = ? AND status = 1");
					$product_count_query->bind_param('s', $user_id);
					$product_count_query->execute();
					$product_count_result = $product_count_query->get_result();
					$product_count = (int)$product_count_result->fetch_assoc()['count'];
					$product_count_query->close();

					if ($product_count > $max_products) {
						$excess = (int)($product_count - $max_products);
						$update_time = time();
						// Get IDs of products to deactivate (newest ones)
						$get_products = $C->prepare("SELECT product FROM tbl_product WHERE user = ? AND status = 1 ORDER BY created DESC LIMIT ?");
						$get_products->bind_param('si', $user_id, $excess);
						$get_products->execute();
						$products_result = $get_products->get_result();
						$product_ids = array();
						while ($row = $products_result->fetch_assoc()) {
							$product_ids[] = $row['product'];
						}
						$get_products->close();
						
						// Deactivate the excess products
						if (!empty($product_ids)) {
							$placeholders = count($product_ids) > 1 ? str_repeat('?,', count($product_ids) - 1) . '?' : '?';
							$deactivate_products = $C->prepare("UPDATE tbl_product SET status = 2, updated = ? WHERE user = ? AND product IN ($placeholders)");
							$params = array_merge([$update_time, $user_id], $product_ids);
							$types = 'is' . str_repeat('s', count($product_ids));
							$deactivate_products->bind_param($types, ...$params);
							$deactivate_products->execute();
							$deactivated += $deactivate_products->affected_rows;
							$deactivate_products->close();
						}
					}

					if ($deactivated > 0) {
						$total_deactivated += $deactivated;
						error_log("deactivateExcessResources: Deactivated $deactivated resource(s) for user $user_id (on free plan)");
					}
				}

				if ($total_deactivated > 0) {
					error_log("deactivateExcessResources: Total deactivated $total_deactivated resource(s) across all users");
				}

				return $total_deactivated;
			} catch (Exception $e) {
				error_log("deactivateExcessResources exception: " . $e->getMessage());
				return false;
			}
		}

		/**
		 * Get payment URL for a pending subscription
		 */
		public function getPaymentUrl($subscription_id) {
			// Get subscription details
			$sub = $this->getData(false, 'tbl_user_subscriptions', array('subscription_id' => $subscription_id));
			if ($sub === false || (int)$sub['status'] != 0) {
				return array(
					'error' => true,
					'message' => 'Pending subscription not found'
				);
			}
			
			// Check if payment has expired (24 hours from creation)
			$created_at = (int)$sub['created_at'];
			$expiry_time = $created_at + (24 * 60 * 60); // 24 hours
			$current_time = time();
			
			if ($expiry_time <= $current_time) {
				return array(
					'error' => true,
					'message' => 'Payment has expired',
					'expired' => true
				);
			}
			
			// Fetch payment URL from database
			$payment_url = isset($sub['payment_url']) ? $sub['payment_url'] : null;
			
			if (empty($payment_url)) {
				return array(
					'error' => true,
					'message' => 'Payment URL not found for this subscription'
				);
			}
			
			return array(
				'error' => false,
				'authorization_url' => $payment_url
			);
		}

		/**
		 * Get user's subscription history
		 */
		public function getSubscriptionHistory($user_id) {
			$query = "SELECT us.*, sp.plan_name 
					  FROM tbl_user_subscriptions us 
					  INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
					  WHERE us.user_id = ? 
					  ORDER BY us.created_at DESC";
			
			$result = $this->sqlSelect($query, 's', $user_id);
			
			if (!$result || $result->num_rows == 0) {
				return array();
			}

			$subscriptions = array();
			$current_time = time();

			while ($sub = $result->fetch_assoc()) {
				$end_date = $sub['end_date'] ? (int)$sub['end_date'] : null;
				$is_active = ((int)$sub['status'] == 1) && ($end_date === null || $end_date > $current_time);
				$is_pending = ((int)$sub['status'] == 0);
				
				$remaining_days = null;
				if ($end_date && $end_date > $current_time) {
					$remaining_days = ceil(($end_date - $current_time) / (24 * 60 * 60));
				}
				
				// Calculate payment expiry time (24 hours from creation)
				$payment_expiry_time = null;
				$payment_time_remaining = null;
				if ($is_pending) {
					$payment_expiry_time = (int)$sub['created_at'] + (24 * 60 * 60); // 24 hours
					$time_remaining = $payment_expiry_time - $current_time;
					if ($time_remaining > 0) {
						$payment_time_remaining = $time_remaining;
					} else {
						$payment_time_remaining = 0; // Expired
					}
				}

				$subscriptions[] = array(
					'subscription_id' => $sub['subscription_id'],
					'plan_id' => $sub['plan_id'],
					'plan_name' => $sub['plan_name'],
					'duration_months' => (int)$sub['duration_months'],
					'original_price' => (float)$sub['original_price'],
					'discount_percentage' => (float)$sub['discount_percentage'],
					'final_price' => (float)$sub['final_price'],
					'start_date' => (int)$sub['start_date'],
					'end_date' => $end_date,
					'status' => (int)$sub['status'],
					'is_active' => $is_active,
					'is_pending' => $is_pending,
					'remaining_days' => $remaining_days,
					'created_at' => (int)$sub['created_at'],
					'payment_expiry_time' => $payment_expiry_time,
					'payment_time_remaining' => $payment_time_remaining
				);
			}

			return $subscriptions;
		}
	}
?>