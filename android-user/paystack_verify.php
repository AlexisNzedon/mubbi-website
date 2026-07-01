<?php
require_once'../asset/php/Auth.php';
require_once'../project/assets/php/PaystackKeys.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

if($_SERVER['REQUEST_METHOD'] == "POST"){
    if(isset($_POST['reference'])) {
        $reference = $auth->XSS($_POST['reference']);
        
        // Get Paystack secret key from PaystackKeys
        $paystackKeys = new PaystackKeys();
        $secretKeyResult = $paystackKeys->getSecretKey();
        $secret_key = $secretKeyResult['secret_key'];
        
        // Initialize cURL
        $curl = curl_init();
        
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . $reference,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer " . $secret_key,
                "Cache-Control: no-cache",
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
            
            if($result['status'] == true && $result['data']['status'] == 'success') {
                // Payment verified successfully
                $amount = $result['data']['amount']; // Amount in kobo
                $customer_email = $result['data']['customer']['email'];
                
                // Here you can update your order status in the database
                // For now, just return success
                
                echo json_encode(array(
                    'error' => false,
                    'message' => 'Payment verified successfully',
                    'amount' => $amount,
                    'email' => $customer_email,
                    'reference' => $reference
                ));
            } else {
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Payment verification failed',
                    'details' => $result
                ));
            }
        }
    } else {
        echo json_encode(array(
            'error' => true,
            'message' => 'Payment reference is required'
        ));
    }
} else {
    echo json_encode(array(
        'error' => true,
        'message' => 'Invalid request method'
    ));
}
?>
