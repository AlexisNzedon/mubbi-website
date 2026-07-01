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
	
	// Paystack Configuration
	define('PAYSTACK_SECRET_KEY', 'sk_live_bef996bbfac3038db5ef8c73e992b3ed57f2b2fc');
	define('PAYSTACK_PUBLIC_KEY', 'pk_live_c09504115c36c1345df50cbb0578e411b16ecaa2');
	
	// SSL Verification - true for production (secure), false for development only
	define('CURL_VERIFY_SSL', ENVIRONMENT === 'production');
	
    define('GEMINI_API_KEY', 'AIzaSyAEJZgPwDwyaOJZ7A0L1ZTIndSYVkHscdE');
    define('GEMINI_MODEL', 'gemini-2.0-flash-exp');
    define('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta');
    
    define('OPENAI_API_KEY', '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');
    define('OPENAI_MODEL', 'gpt-3.5-turbo'); // or 'gpt-4' for better quality
    define('OPENAI_BASE_URL', 'https://api.openai.com/v1');

	// Code we want to run on every page/script
	date_default_timezone_set('Africa/Lagos'); 
	// error_reporting(0);
	session_set_cookie_params(['samesite' => 'Strict']);
	session_start();