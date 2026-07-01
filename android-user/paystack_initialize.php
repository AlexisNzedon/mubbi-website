<?php
require_once'../asset/php/Auth.php';
require_once'../project/assets/php/PaystackKeys.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

if($_SERVER['REQUEST_METHOD'] == "POST"){
    if(isset($_POST['email']) && isset($_POST['amount']) && isset($_POST['order_id'])) {
        $email = $auth->XSS($_POST['email']);
        $amount = (int)$auth->XSS($_POST['amount']); // Amount in kobo
        $order_id = $auth->XSS($_POST['order_id']);
        
        // Validate minimum amount (Paystack minimum is 1 NGN = 100 kobo)
        if ($amount < 100) {
            echo json_encode(array(
                'error' => true,
                'message' => 'Amount too small. Minimum amount is ₦1.00'
            ));
            exit();
        }
        
        // Get Paystack secret key from PaystackKeys
        $paystackKeys = new PaystackKeys();
        $secretKeyResult = $paystackKeys->getSecretKey();
        $secret_key = $secretKeyResult['secret_key'];
        
        // Create transaction reference
        $reference = "MUB_" . $order_id . "_" . time();
        
        // Prepare data for Paystack with all available payment channels
        // Note: Available channels depend on your Paystack account settings
        // Visit https://dashboard.paystack.com/#/settings/preferences to enable channels
        $postdata = array(
            'email' => $email,
            'amount' => $amount,
            'reference' => $reference,
            'channels' => array('card', 'bank', 'ussd', 'bank_transfer', 'qr'),
            'metadata' => array(
                'order_id' => $order_id,
                'customer_name' => $email,
                'payment_for' => 'Order #' . $order_id,
                'custom_fields' => array(
                    array(
                        'display_name' => 'Order ID',
                        'variable_name' => 'order_id',
                        'value' => $order_id
                    )
                )
            )
        );
        
        // Initialize cURL
        $curl = curl_init();
        
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.paystack.co/transaction/initialize",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => json_encode($postdata),
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer " . $secret_key,
                "Cache-Control: no-cache",
                "Content-Type: application/json",
            ),
        ));
        
        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);
        
        if ($err) {
            echo json_encode(array(
                'error' => true,
                'message' => 'cURL Error: ' . $err
            ));
        } else {
            $result = json_decode($response, true);
            
            if($result && $result['status'] == true) {
                // Transaction initialized successfully
                echo json_encode(array(
                    'error' => false,
                    'message' => 'Transaction initialized successfully',
                    'access_code' => $result['data']['access_code'],
                    'reference' => $result['data']['reference'],
                    'authorization_url' => $result['data']['authorization_url']
                ));
            } else {
                $error_message = 'Failed to initialize transaction';
                if ($result && isset($result['message'])) {
                    $error_message = $result['message'];
                }
                echo json_encode(array(
                    'error' => true,
                    'message' => $error_message,
                    'details' => $result,
                    'raw_response' => $response
                ));
            }
        }
    } else {
        echo json_encode(array(
            'error' => true,
            'message' => 'Email, amount, and order_id are required'
        ));
    }
} else {
    echo json_encode(array(
        'error' => true,
        'message' => 'Invalid request method'
    ));
}
?>
