<?php
/**
 * Merchant API — shared DB layer from android-user-v2.
 */
$userLib = dirname(__DIR__, 2) . '/android-user-v2/lib';
require_once $userLib . '/config.php';
require_once $userLib . '/Templates.php';
require_once $userLib . '/Setting.php';
require_once $userLib . '/Connection.php';
require_once $userLib . '/Auth.php';
$mediaHelpers = $userLib . '/business_media_helpers.php';
if (is_file($mediaHelpers)) {
    require_once $mediaHelpers;
}
$followHelpers = dirname(__DIR__, 2) . '/android-user-v2/follow_helpers.php';
if (is_file($followHelpers)) {
    require_once $followHelpers;
}
$viewHelpers = dirname(__DIR__, 2) . '/android-user-v2/lib/view_helpers.php';
if (is_file($viewHelpers)) {
    require_once $viewHelpers;
}
require_once __DIR__ . '/MerchantHelpers.php';
require_once __DIR__ . '/MerchantAiHelpers.php';
$bvCandidates = array(
	__DIR__ . '/business_verification_helpers.php',
	dirname(__DIR__, 2) . '/android-user-v2/lib/business_verification_helpers.php',
);
foreach ($bvCandidates as $bvHelpers) {
	if (is_file($bvHelpers)) {
		require_once $bvHelpers;
		if (function_exists('mubbi_bv_ensure_schema')) {
			break;
		}
	}
}
