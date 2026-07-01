<?php
require_once '../asset/php/Auth.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){

    if($_POST['action'] == "create-payment"){
        try {
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $bank_code = $auth->XSS($_POST['bank_code']);
            $bank_name = $auth->XSS($_POST['bank_name']);
            $account_number = $auth->XSS($_POST['account_number']);
            $account_name = $auth->XSS($_POST['account_name']);
            
            // Validation
            if (empty($merchant_id) || empty($bank_code) || empty($account_number) || empty($account_name)) {
                throw new Exception('All fields are required');
            }
            
            if (!preg_match("/^[0-9]{10}$/", $account_number)) {
                throw new Exception('Account number must be 10 digits');
            }
            
            if (!preg_match("/^[a-zA-Z ]+$/", $account_name)) {
                throw new Exception('Account name can only contain letters and spaces');
            }
            
            // Verify marketer has access to this merchant through referrals (must have at least one business)
            $verify = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            if (!$verify || $verify->num_rows === 0) {
                throw new Exception('Access denied. You must create a business for this merchant first before managing payment methods.');
            }
            
            // Generate unique payment method ID
            $method_id = 'PAY-'.str_shuffle(rand(11111111111,99999999999));
            
            // Create payment method
            $sql = $auth->sqlInsert(
                'INSERT INTO tbl_payment_methods(method,user,type,bank,bank_code,account_number,account_name,status,created) VALUES (?,?,?,?,?,?,?,1,?)', 
                'sssssssi', 
                $method_id, $merchant_id, 'bank', $bank_name, $bank_code, $account_number, $account_name, time()
            );
            
            if($sql !== -1) {
                echo json_encode(array('error' => false, 'message' => 'Payment method created successfully', 'method_id' => $method_id));
            } else {
                throw new Exception('Failed to create payment method');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "list-payments"){
        try {
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            
            // Verify marketer has access to this merchant through referrals (must have at least one business)
            $verify = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            if (!$verify || $verify->num_rows === 0) {
                throw new Exception('Access denied. You must create a business for this merchant first before managing payment methods.');
            }
            
            // Get all payment methods for this merchant (exclude deleted ones with status=2)
            // Status values: 0=inactive, 1=active, 2=deleted
            $payments_result = $auth->sqlSelect('SELECT * FROM tbl_payment_methods WHERE user=? AND (status IS NULL OR status != 2) ORDER BY created DESC', 's', $merchant_id);
            
            $payments = array();
            if ($payments_result && $payments_result->num_rows > 0) {
                while ($row = $payments_result->fetch_assoc()) {
                    $payments[] = $row;
                }
            }
            
            echo json_encode(array('error' => false, 'payments' => $payments));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "update-payment"){
        try {
            $method_id = $auth->XSS($_POST['method_id']);
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $bank_code = $auth->XSS($_POST['bank_code']);
            $bank_name = $auth->XSS($_POST['bank_name']);
            $account_number = $auth->XSS($_POST['account_number']);
            $account_name = $auth->XSS($_POST['account_name']);
            
            // Validation
            if (empty($method_id) || empty($bank_code) || empty($account_number) || empty($account_name)) {
                throw new Exception('All fields are required');
            }
            
            if (!preg_match("/^[0-9]{10}$/", $account_number)) {
                throw new Exception('Account number must be 10 digits');
            }
            
            if (!preg_match("/^[a-zA-Z ]+$/", $account_name)) {
                throw new Exception('Account name can only contain letters and spaces');
            }
            
            // Verify marketer has access to this merchant through referrals (must have at least one business)
            $verify = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            if (!$verify || $verify->num_rows === 0) {
                throw new Exception('Access denied. You must create a business for this merchant first before managing payment methods.');
            }
            
            // Verify payment method belongs to this merchant
            $payment = $auth->getData(false, "tbl_payment_methods", ["method" => $method_id, "user" => $merchant_id]);
            if (!$payment) {
                throw new Exception('Payment method not found or access denied');
            }
            
            // Update payment method
            $sql = $auth->connect()->query("UPDATE tbl_payment_methods SET bank='$bank_name', bank_code='$bank_code', account_number='$account_number', account_name='$account_name' WHERE method='$method_id' AND user='$merchant_id'");
            
            if($sql) {
                echo json_encode(array('error' => false, 'message' => 'Payment method updated successfully'));
            } else {
                throw new Exception('Failed to update payment method');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "request-delete-payment-code"){
        try {
            $method_id = $auth->XSS($_POST['method_id']);
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $email = $auth->XSS($_POST['email']);
            
            // Verify marketer has access to this merchant
            $verify = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            if (!$verify || $verify->num_rows === 0) {
                throw new Exception('Access denied. You must create a business for this merchant first before managing payment methods.');
            }
            
            // Verify payment method belongs to this merchant
            $payment = $auth->getData(false, "tbl_payment_methods", ["method" => $method_id, "user" => $merchant_id]);
            if (!$payment) {
                throw new Exception('Payment method not found or access denied');
            }
            
            // Generate 6-digit code
            $code = strval(rand(100000, 999999));
            
            // Store code in database with 5-minute expiry
            $created_at = time();
            $expires_at = $created_at + 300; // 5 minutes = 300 seconds
            
            // Delete any existing unused codes for this payment method and type
            $auth->connect()->query("DELETE FROM tbl_verification_codes WHERE business_id='$method_id' AND code_type='delete_payment_method' AND used=0");
            
            // Insert new code (using business_id field to store method_id) - use prepared statement
            $insert = $auth->sqlInsert(
                'INSERT INTO tbl_verification_codes (business_id, user_id, code, code_type, created_at, expires_at, used) VALUES (?,?,?,?,?,?,?)',
                'ssssiii',
                $method_id, $merchant_id, $code, 'delete_payment_method', $created_at, $expires_at, 0
            );
            
            if ($insert === -1) {
                $error = $auth->connect()->error;
                throw new Exception('Failed to store verification code. Error: ' . $error);
            }
            
            // Get merchant name
            $merchant = $auth->getData(false, 'tbl_user', ['unique_id' => $merchant_id]);
            $merchantName = $merchant ? ($merchant['first_name'] . ' ' . $merchant['last_name']) : 'Merchant';
            
            // Send email with code
            $subject = "Payment Method Deletion Verification Code";
            $message = "
                <h2>Payment Method Deletion Request</h2>
                <p>A request has been made to delete your payment method: <strong>" . htmlspecialchars($payment['bank'] . ' - ' . substr($payment['account_number'], -4)) . "</strong></p>
                <p>Your verification code is: <strong style='font-size: 24px; color: #6200EE;'>$code</strong></p>
                <p>This code will expire in 5 minutes.</p>
                <p>If you did not request this, please ignore this email.</p>
            ";
            
            // Use your email sending function (4 parameters: to, toName, subject, message)
            $emailSent = $auth->sendEmail($email, $merchantName, $subject, $message);
            
            if ($emailSent) {
                echo json_encode(array('error' => false, 'message' => 'Verification code sent to email'));
            } else {
                echo json_encode(array('error' => true, 'message' => 'Failed to send email'));
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "delete-payment"){
        try {
            $method_id = $auth->XSS($_POST['method_id']);
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $verification_code = $auth->XSS($_POST['verification_code']);
            
            // Verify marketer has access to this merchant through referrals (must have at least one business)
            $verify = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            if (!$verify || $verify->num_rows === 0) {
                throw new Exception('Access denied. You must create a business for this merchant first before managing payment methods.');
            }
            
            // Verify payment method belongs to this merchant
            $payment = $auth->getData(false, "tbl_payment_methods", ["method" => $method_id, "user" => $merchant_id]);
            if (!$payment) {
                throw new Exception('Payment method not found or access denied');
            }
            
            // Get verification code from database
            // Trim and normalize the code
            $verification_code = trim($verification_code);
            $verification_code_int = intval($verification_code);
            
            $current_time = time();
            // Get all unused codes for this payment method and verify manually (handles both string and int comparison)
            $code_result = $auth->connect()->query("SELECT * FROM tbl_verification_codes WHERE business_id='$method_id' AND user_id='$merchant_id' AND code_type='delete_payment_method' AND used=0 ORDER BY created_at DESC");
            
            if (!$code_result || $code_result->num_rows === 0) {
                throw new Exception('Invalid or expired verification code. Please request a new code.');
            }
            
            // Find matching code (compare both as string and int to handle type differences)
            $code_data = null;
            while ($row = $code_result->fetch_assoc()) {
                $db_code = trim($row['code']);
                $db_code_int = intval($db_code);
                // Compare both as string and integer to handle type differences
                if ($db_code === $verification_code || $db_code_int === $verification_code_int || 
                    intval($db_code) === intval($verification_code)) {
                    $code_data = $row;
                    break;
                }
            }
            
            if (!$code_data) {
                throw new Exception('Invalid or expired verification code. Please request a new code.');
            }
            
            // Check if code expired (5 minutes)
            if ($current_time > $code_data['expires_at']) {
                // Mark code as used/expired
                $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
                throw new Exception('Verification code expired. Please request a new code.');
            }
            
            // Mark code as used
            $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
            
            // Soft delete (status = 2)
            $sql = $auth->connect()->query("UPDATE tbl_payment_methods SET status=2 WHERE method='$method_id' AND user='$merchant_id'");
            
            if($sql) {
                echo json_encode(array('error' => false, 'message' => 'Payment method deleted successfully'));
            } else {
                throw new Exception('Failed to delete payment method');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "request-toggle-payment-code"){
        try {
            $method_id = $auth->XSS($_POST['method_id']);
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $new_status = intval($_POST['new_status']);
            $email = $auth->XSS($_POST['email']);
            
            // Verify marketer has access to this merchant
            $verify = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            if (!$verify || $verify->num_rows === 0) {
                throw new Exception('Access denied. You must create a business for this merchant first before managing payment methods.');
            }
            
            // Verify payment method belongs to this merchant
            $payment = $auth->getData(false, "tbl_payment_methods", ["method" => $method_id, "user" => $merchant_id]);
            if (!$payment) {
                throw new Exception('Payment method not found or access denied');
            }
            
            // Generate 6-digit code
            $code = strval(rand(100000, 999999));
            
            // Store code in database with 5-minute expiry
            $created_at = time();
            $expires_at = $created_at + 300; // 5 minutes = 300 seconds
            
            // Delete any existing unused codes for this payment method and type
            $auth->connect()->query("DELETE FROM tbl_verification_codes WHERE business_id='$method_id' AND code_type='toggle_payment_status' AND used=0");
            
            // Insert new code with new_status (using business_id field to store method_id) - use prepared statement
            $insert = $auth->sqlInsert(
                'INSERT INTO tbl_verification_codes (business_id, user_id, code, code_type, new_status, created_at, expires_at, used) VALUES (?,?,?,?,?,?,?,?)',
                'ssssiiii',
                $method_id, $merchant_id, $code, 'toggle_payment_status', $new_status, $created_at, $expires_at, 0
            );
            
            if ($insert === -1) {
                $error = $auth->connect()->error;
                throw new Exception('Failed to store verification code. Error: ' . $error);
            }
            
            $action = $new_status == 1 ? 'enable' : 'disable';
            $actionText = $new_status == 1 ? 'Enable' : 'Disable';
            
            // Get merchant name
            $merchant = $auth->getData(false, 'tbl_user', ['unique_id' => $merchant_id]);
            $merchantName = $merchant ? ($merchant['first_name'] . ' ' . $merchant['last_name']) : 'Merchant';
            
            // Send email with code
            $subject = "Payment Method Status Change Verification Code";
            $message = "
                <h2>Payment Method Status Change Request</h2>
                <p>A request has been made to $action your payment method: <strong>" . htmlspecialchars($payment['bank'] . ' - ' . substr($payment['account_number'], -4)) . "</strong></p>
                <p>Your verification code is: <strong style='font-size: 24px; color: #6200EE;'>$code</strong></p>
                <p>This code will expire in 5 minutes.</p>
                <p>If you did not request this, please ignore this email.</p>
            ";
            
            // Use your email sending function (4 parameters: to, toName, subject, message)
            $emailSent = $auth->sendEmail($email, $merchantName, $subject, $message);
            
            if ($emailSent) {
                echo json_encode(array('error' => false, 'message' => 'Verification code sent to email'));
            } else {
                echo json_encode(array('error' => true, 'message' => 'Failed to send email'));
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "toggle-status"){
        try {
            $method_id = $auth->XSS($_POST['method_id']);
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $new_status = intval($_POST['new_status']);
            $verification_code = $auth->XSS($_POST['verification_code']);
            
            // Verify marketer has access to this merchant through referrals (must have at least one business)
            $verify = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            if (!$verify || $verify->num_rows === 0) {
                throw new Exception('Access denied. You must create a business for this merchant first before managing payment methods.');
            }
            
            // Verify payment method belongs to this merchant
            $payment = $auth->getData(false, "tbl_payment_methods", ["method" => $method_id, "user" => $merchant_id]);
            if (!$payment) {
                throw new Exception('Payment method not found or access denied');
            }
            
            // Get verification code from database
            // Trim and normalize the code
            $verification_code = trim($verification_code);
            $verification_code_int = intval($verification_code);
            
            $current_time = time();
            // Get all unused codes for this payment method and verify manually (handles both string and int comparison)
            $code_result = $auth->connect()->query("SELECT * FROM tbl_verification_codes WHERE business_id='$method_id' AND user_id='$merchant_id' AND code_type='toggle_payment_status' AND used=0 ORDER BY created_at DESC");
            
            if (!$code_result || $code_result->num_rows === 0) {
                throw new Exception('Invalid or expired verification code. Please request a new code.');
            }
            
            // Find matching code (compare both as string and int to handle type differences)
            $code_data = null;
            while ($row = $code_result->fetch_assoc()) {
                $db_code = trim($row['code']);
                $db_code_int = intval($db_code);
                // Compare both as string and integer to handle type differences
                if ($db_code === $verification_code || $db_code_int === $verification_code_int || 
                    intval($db_code) === intval($verification_code)) {
                    $code_data = $row;
                    break;
                }
            }
            
            if (!$code_data) {
                throw new Exception('Invalid or expired verification code. Please request a new code.');
            }
            
            // Check if code expired (5 minutes)
            if ($current_time > $code_data['expires_at']) {
                // Mark code as used/expired
                $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
                throw new Exception('Verification code expired. Please request a new code.');
            }
            
            // Verify status matches what was requested
            if ($new_status != $code_data['new_status']) {
                throw new Exception('Status mismatch. Please request a new code.');
            }
            
            // Mark code as used
            $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
            
            // Update status
            $sql = $auth->connect()->query("UPDATE tbl_payment_methods SET status=$new_status WHERE method='$method_id' AND user='$merchant_id'");
            
            if($sql) {
                $status_text = $new_status == 1 ? 'activated' : 'deactivated';
                echo json_encode(array('error' => false, 'message' => "Payment method $status_text successfully"));
            } else {
                throw new Exception('Failed to update payment method status');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "setup-online-payment"){
        try {
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $method_id = $auth->XSS($_POST['method_id']);
            $business_id = $auth->XSS($_POST['business_id']);
            
            // Verify marketer has access to this merchant
            // Check if merchant relationship exists (with or without business_id)
            $verify_merchant = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=?', 'ss', $marketer_id, $merchant_id);
            $verify_business = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            
            if ((!$verify_merchant || $verify_merchant->num_rows === 0) && (!$verify_business || $verify_business->num_rows === 0)) {
                throw new Exception('Access denied. This merchant is not associated with you.');
            }
            
            // Verify payment method exists and belongs to merchant
            $payment_method = $auth->getData(false, "tbl_payment_methods", ["method" => $method_id, "user" => $merchant_id]);
            if (!$payment_method) {
                throw new Exception('Payment method not found or access denied');
            }
            
            // Verify business exists and belongs to merchant
            $business = $auth->getData(false, "tbl_business", ["business" => $business_id, "user" => $merchant_id]);
            if (!$business) {
                throw new Exception('Business not found or access denied');
            }
            
            // Check if subaccount already exists for this business
            $existing_subaccount = $auth->getData('sub_acc_id', 'tbl_sub_accounts', array('business' => $business_id));
            if ($existing_subaccount !== false) {
                throw new Exception('Online payment gateway already set up for this business');
            }
            
            // Create Paystack subaccount
            $url = "https://api.paystack.co/subaccount";
            $fields = [
                'business_name' => $business['name'],
                'settlement_bank' => $payment_method['bank_code'],
                'account_number' => $payment_method['account_number'],
                'percentage_charge' => 0
            ];
            $fields_string = http_build_query($fields);
            
            // Initialize cURL
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_string);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                "Authorization: Bearer sk_test_e09e87b799a55f6f19fca9ef8009129f91bd7548",
                "Cache-Control: no-cache",
            ));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            // Execute request
            $paystack_response = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);
            
            // Handle cURL errors
            if ($err) {
                throw new Exception('Failed to connect to payment gateway: ' . $err);
            }
            
            // Parse Paystack response
            $result = json_decode($paystack_response, true);
            if ($result && $result['status']) {
                // Successfully created Paystack subaccount
                $sub_id = $result['data']['subaccount_code'];
                
                // Insert into tbl_sub_accounts
                $sql = $auth->sqlInsert(
                    'INSERT INTO tbl_sub_accounts(user, business, payment_method, sub_acc_id, created_at) VALUES (?, ?, ?, ?, ?)', 
                    'ssssi', 
                    $merchant_id, $business_id, $method_id, $sub_id, time()
                );
                
                if ($sql !== -1) {
                    echo json_encode(array(
                        'error' => false, 
                        'message' => 'Online payment gateway successfully set up',
                        'data' => array(
                            'subaccount_code' => $sub_id,
                            'business_name' => $business['name'],
                            'bank_account' => $payment_method['bank'] . ' - ' . $payment_method['account_number']
                        )
                    ));
                } else {
                    throw new Exception('Failed to save subaccount data');
                }
            } else {
                $error_message = isset($result['message']) ? $result['message'] : 'Unknown error from payment gateway';
                throw new Exception('Payment gateway error: ' . $error_message);
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "get-subaccounts"){
        try {
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            
            // Verify marketer has access to this merchant
            // Check if merchant relationship exists (with or without business_id)
            $verify_merchant = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=?', 'ss', $marketer_id, $merchant_id);
            $verify_business = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            
            if ((!$verify_merchant || $verify_merchant->num_rows === 0) && (!$verify_business || $verify_business->num_rows === 0)) {
                throw new Exception('Access denied. This merchant is not associated with you.');
            }
            
            // Get all subaccounts for this merchant
            $subaccounts = $auth->getData(true, 'tbl_sub_accounts', array('user' => $merchant_id));
            
            $result = array();
            if ($subaccounts !== false) {
                foreach ($subaccounts as $subaccount) {
                    // Get payment method details
                    $payment_method = $auth->getData(false, 'tbl_payment_methods', array('method' => $subaccount['payment_method']));
                    // Get business details
                    $business = $auth->getData(false, 'tbl_business', array('business' => $subaccount['business']));
                    
                    $result[] = array(
                        'subaccount' => $subaccount,
                        'payment_method' => $payment_method,
                        'business' => $business
                    );
                }
            }
            
            echo json_encode(array('error' => false, 'data' => $result));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "delete-subaccount"){
        try {
            $merchant_id = $auth->XSS($_POST['merchant_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $business_id = $auth->XSS($_POST['business_id']);
            
            // Verify marketer has access to this merchant
            // Check if merchant relationship exists (with or without business_id)
            $verify_merchant = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=?', 'ss', $marketer_id, $merchant_id);
            $verify_business = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            
            if ((!$verify_merchant || $verify_merchant->num_rows === 0) && (!$verify_business || $verify_business->num_rows === 0)) {
                throw new Exception('Access denied. This merchant is not associated with you.');
            }
            
            // Get subaccount info
            $subaccount = $auth->getData(false, 'tbl_sub_accounts', array('user' => $merchant_id, 'business' => $business_id));
            
            if ($subaccount === false) {
                throw new Exception('No online payment gateway found for this business');
            }
            
            // Delete from database
            $sql = $auth->connect()->query("DELETE FROM tbl_sub_accounts WHERE user='$merchant_id' AND business='$business_id'");
            
            if ($sql) {
                echo json_encode(array('error' => false, 'message' => 'Online payment gateway removed successfully'));
            } else {
                throw new Exception('Failed to remove online payment gateway');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }
}

// GET request for banks list
if($_SERVER['REQUEST_METHOD'] == "GET"){
    if(isset($_GET['action']) && $_GET['action'] == "get-banks"){
        try {
            // Use the same method as the existing payment page
            $banks = $auth->getData('table', 'tbl_banks');
            
            if($banks === false) {
                $banks = array();
            }
            
            echo json_encode(array('error' => false, 'banks' => $banks));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }
    
    // Debug endpoint to check referrals
    if(isset($_GET['action']) && $_GET['action'] == "check-access"){
        try {
            $merchant_id = $auth->XSS($_GET['merchant_id']);
            $marketer_id = $auth->XSS($_GET['marketer_id']);
            
            // First check: referrals table with business_id (primary check)
            $referrals = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $merchant_id);
            
            $has_access = false;
            $result = array();
            
            // If referrals with business_id exist, we have access
            if($referrals && $referrals->num_rows > 0) {
                $has_access = true;
                while($row = $referrals->fetch_assoc()) {
                    $result[] = $row;
                }
            } else {
                // Fallback check: verify businesses exist for this merchant
                // First check if merchant referral exists (any status)
                $merchant_referral = $auth->sqlSelect(
                    'SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=?', 
                    'ss', 
                    $marketer_id, 
                    $merchant_id
                );
                
                // Check if businesses exist for this merchant (exclude only deleted status 3)
                // Status 0=inactive, 1=active, 2=pending are all valid
                $businesses = $auth->sqlSelect('SELECT * FROM tbl_business WHERE user=? AND status<>3', 's', $merchant_id);
                
                // If businesses exist, grant access (check businesses first, regardless of referral status)
                if($businesses && $businesses->num_rows > 0) {
                    $has_access = true;
                    
                    // Backfill the referral record with business_id if it's missing
                    // This ensures future checks work correctly
                    $existing_referral = $auth->sqlSelect(
                        'SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NULL', 
                        'ss', 
                        $marketer_id, 
                        $merchant_id
                    );
                    
                    // Get the first business for backfilling
                    $first_business = $businesses->fetch_assoc();
                    if($first_business) {
                        if($existing_referral && $existing_referral->num_rows > 0) {
                            // Update the existing referral with the first business_id
                            $auth->sqlUpdate(
                                'UPDATE tbl_marketer_referrals SET business_id=? WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NULL LIMIT 1', 
                                'sss', 
                                $first_business['business'], 
                                $marketer_id, 
                                $merchant_id
                            );
                        } else if(!$merchant_referral || $merchant_referral->num_rows === 0) {
                            // If no referral exists at all, create one with the business_id
                            $auth->sqlInsert(
                                'INSERT INTO tbl_marketer_referrals(marketer_id,merchant_user_id,business_id,created_at) VALUES (?,?,?,?)', 
                                'sssi', 
                                $marketer_id, 
                                $merchant_id,
                                $first_business['business'],
                                time()
                            );
                        }
                    }
                }
            }
            
            echo json_encode(array(
                'error' => false, 
                'has_access' => $has_access,
                'referral_count' => $referrals ? $referrals->num_rows : 0,
                'referrals' => $result,
                'merchant_id' => $merchant_id,
                'marketer_id' => $marketer_id
            ));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }
}
?>

