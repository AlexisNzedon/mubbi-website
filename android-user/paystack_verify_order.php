<?php
require_once'../asset/php/Auth.php';
require_once'../project/assets/php/PaystackKeys.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

if($_SERVER['REQUEST_METHOD'] == "POST"){
    if(isset($_POST['order_id'])) {
        $order_id = $auth->XSS($_POST['order_id']);
        
        // Get Paystack secret key from PaystackKeys
        $paystackKeys = new PaystackKeys();
        $secretKeyResult = $paystackKeys->getSecretKey();
        $secret_key = $secretKeyResult['secret_key'];
        
        // Create the expected reference pattern
        $reference_pattern = "MUB_" . $order_id . "_";
        
        // Get recent transactions from Paystack and find one matching our order
        $curl = curl_init();
        
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.paystack.co/transaction?perPage=100",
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
            
            if($result['status'] == true) {
                $transactions = $result['data'];
                $found_transaction = null;
                
                // Look for a successful transaction with our order reference pattern
                foreach($transactions as $transaction) {
                    if(strpos($transaction['reference'], $reference_pattern) === 0 && 
                       $transaction['status'] == 'success') {
                        $found_transaction = $transaction;
                        break;
                    }
                }
                
                if($found_transaction) {
                    echo json_encode(array(
                        'error' => false,
                        'message' => 'Payment verified successfully',
                        'reference' => $found_transaction['reference'],
                        'amount' => $found_transaction['amount'],
                        'email' => $found_transaction['customer']['email']
                    ));
                } else {
                    echo json_encode(array(
                        'error' => true,
                        'message' => 'No successful payment found for this order'
                    ));
                }
            } else {
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Failed to fetch transactions from Paystack'
                ));
            }
        }
    } else {
        echo json_encode(array(
            'error' => true,
            'message' => 'Order ID is required'
        ));
    }
} else {
    echo json_encode(array(
        'error' => true,
        'message' => 'Invalid request method'
    ));
}
?>
