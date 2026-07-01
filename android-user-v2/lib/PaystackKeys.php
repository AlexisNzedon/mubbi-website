<?php
/**
 * Paystack API keys (library only — HTTP endpoint is paystack-keys.php).
 * Requires config.php (loaded via api_bootstrap.php).
 */

class PaystackKeys
{
    public function getPublicKey()
    {
        return [
            'success' => true,
            'public_key' => PAYSTACK_PUBLIC_KEY,
        ];
    }

    public function getSecretKey()
    {
        return [
            'success' => true,
            'secret_key' => PAYSTACK_SECRET_KEY,
        ];
    }
}
