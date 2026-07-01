<?php
    require_once'asset/php/Subscription.php';
    $subscription_helper = new Subscription();
    
    // Handle payment verification callback FIRST - before any session checks
    // This prevents session issues when Paystack redirects back
    if (isset($_GET['payment']) && $_GET['payment'] == 'verify' && isset($_GET['reference'])) {
        $reference = $_GET['reference'];
        $result = $subscription_helper->verifyPayment($reference);
        
        if (!$result['error']) {
            // Success - redirect with success message
            header("Location: " . $subscription_helper->generate_url('en/vendor/subscription') . "?success=1&msg=" . urlencode($result['message']));
            exit;
        } else {
            // Error - redirect with error message
            header("Location: " . $subscription_helper->generate_url('en/vendor/subscription') . "?error=1&msg=" . urlencode($result['message']));
            exit;
        }
    }
?>