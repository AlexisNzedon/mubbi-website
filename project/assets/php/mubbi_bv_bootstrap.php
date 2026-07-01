<?php

/**
 * Load business verification helpers for admin (Project/) — works when android-user-v2 is not deployed nearby.
 */
if (function_exists('mubbi_bv_ensure_schema')) {
	return true;
}

$candidates = array(
	__DIR__ . '/business_verification_helpers.php',
	dirname(__DIR__, 2) . '/android-user-v2/lib/business_verification_helpers.php',
	dirname(__DIR__, 3) . '/android-user-v2/lib/business_verification_helpers.php',
);

foreach ($candidates as $file) {
	if (is_file($file)) {
		require_once $file;
		if (function_exists('mubbi_bv_ensure_schema')) {
			return true;
		}
	}
}

return false;
