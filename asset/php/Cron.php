<?php
	require_once('Subscription.php');

	Class Cron extends Subscription {

		function __construct(){
			$this->deactivate_expired_subscriptions();
			$this->deactivate_excess_resources();
		}

		// 0 2 * * * /usr/bin/php /path/to/mubbi/asset/php/Cron.php

		/**
		 * Deactivate expired subscriptions
		 * Runs automatically via cron job
		 */
		public function deactivate_expired_subscriptions(){
			try {
				$subscription = new Subscription();
				$result = $subscription->deactivateExpiredSubscriptions();
				if ($result !== false && $result > 0) {
					error_log("Cron: Deactivated $result expired subscription(s)");
				}
			} catch (Exception $e) {
				error_log("Cron deactivate_expired_subscriptions exception: " . $e->getMessage());
			}
		}

		/**
		 * Deactivate excess resources (businesses, shops, products) for users on free plan
		 * Runs automatically via cron job
		 */
		public function deactivate_excess_resources(){
			try {
				$subscription = new Subscription();
				$result = $subscription->deactivateExcessResources();
				if ($result !== false && $result > 0) {
					error_log("Cron: Deactivated $result excess resource(s) for users on free plan");
				}
			} catch (Exception $e) {
				error_log("Cron deactivate_excess_resources exception: " . $e->getMessage());
			}
		}

	}
?>