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

	// Code we want to run on every page/script
	date_default_timezone_set('Africa/Lagos'); 
	// error_reporting(0);
	session_set_cookie_params(['samesite' => 'Strict']);
	session_start();