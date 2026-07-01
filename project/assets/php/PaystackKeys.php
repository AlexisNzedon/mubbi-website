<?php
/**
 * PaystackKeys.php
 * Manages Paystack API keys
 * Keys are stored directly in this file - edit the values below to update keys
 */

// ============================================
// PAYSTACK API KEYS
// ============================================
// Update these values to change your Paystack keys
// Public Key: Used by Android apps (safe to expose)
// Secret Key: Used by backend only (keep secure!)

define('PAYSTACK_PUBLIC_KEY', 'pk_live_c09504115c36c1345df50cbb0578e411b16ecaa2');
define('PAYSTACK_SECRET_KEY', 'sk_live_bef996bbfac3038db5ef8c73e992b3ed57f2b2fc');

// ============================================
// END OF CONFIGURATION
// ============================================

class PaystackKeys {
    
    /**
     * Get Paystack public key (for Android apps)
     * This endpoint is accessible without authentication for mobile apps
     */
    public function getPublicKey() {
        return array(
            'success' => true,
            'public_key' => PAYSTACK_PUBLIC_KEY
        );
    }
    
    /**
     * Get Paystack secret key (for backend use only)
     * This should only be accessible from authenticated admin requests
     */
    public function getSecretKey() {
        return array(
            'success' => true,
            'secret_key' => PAYSTACK_SECRET_KEY
        );
    }
}

// Set headers for CORS and JSON response
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

// Handle GET request (for Android apps to fetch public key)
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $paystackKeys = new PaystackKeys();
    $response = $paystackKeys->getPublicKey();
    echo json_encode($response);
    exit;
}

// Handle POST request (for backend PHP files to get secret key)
// Note: This is a simple implementation - in production you may want to add authentication
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_REQUEST["action"])) {
    $paystackKeys = new PaystackKeys();
    
    if($_REQUEST["action"]=="get_public_key"){
        $response = $paystackKeys->getPublicKey();
        echo json_encode($response);
    }
    
    if($_REQUEST["action"]=="get_secret_key"){
        $response = $paystackKeys->getSecretKey();
        echo json_encode($response);
    }
}
?>
