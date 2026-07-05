<?php

	// Database Credentials
	define('DB_HOST', 'localhost');
	define('DB_DATABASE', 'wajuc_mubbi');
	define('DB_USERNAME', 'wajuc_mubbi');
	define('DB_PASSWORD', 'M=6DaVn[[0FJ');

	// Global Variables
	define('MAX_LOGIN_ATTEMPTS_PER_HOUR', 5);
	define('MAX_EMAIL_VERIFICATION_REQUESTS_PER_DAY', 5);
	define('MAX_PASSWORD_RESET_REQUESTS_PER_DAY', 3);
	define('PASSWORD_RESET_REQUEST_EXPIRY_TIME', 60*60);
	define('CSRF_TOKEN_SECRET', 'tfvtfuydrudyrybrd6d5cfgchfhcfh');
	
	// Environment Configuration
	// Set to 'production' for live server, 'development' for local testing
	define('ENVIRONMENT', 'production'); // Change to 'production' when deploying

	/** Secret for admin delete tools on production (?key= must match). Change on live server. */
	define('ADMIN_TOOLS_KEY', 'MubbiAdm1n_D3l_T7xK9p');

	/** Secret for android-user-v2/test-fcm.php on production (?key= must match). Change on live server. */
	define('TEST_FCM_KEY', 'MubbiFcM_T3st_9k2Xp');
	
	// Paystack Configuration
	define('PAYSTACK_SECRET_KEY', 'SK_LIVE_KEY_PLACEHOLDER'); // Replace with your actual Paystack secret key
	define('PAYSTACK_PUBLIC_KEY', 'PK_LIVE_KEY_PLACEHOLDER');
	
	// SSL Verification - true for production (secure), false for development only
	define('CURL_VERIFY_SSL', ENVIRONMENT === 'production');
	
    if (!defined('GEMINI_API_KEY')) {
        define('GEMINI_API_KEY', 'API_KEY_PLACEHOLDER'); // Replace with your actual Gemini API key
    }
    if (!defined('GEMINI_MODEL')) {
        define('GEMINI_MODEL', 'gemini-2.5-flash-lite');
    }
    if (!defined('GEMINI_BASE_URL')) {
        define('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta');
    }

	// Code we want to run on every page/script
	date_default_timezone_set('Africa/Lagos'); 
	// error_reporting(0);
	session_set_cookie_params(['samesite' => 'Strict']);
	session_start();