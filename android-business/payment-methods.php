<?php
require_once '../asset/php/Auth.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => 'Invalid request',
    'data' => null
];

// Get request method
$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$endpoint = $request[0] ?? '';
$param = $request[1] ?? '';

// Initialize Auth
$auth = new Auth();

// Helper function to send JSON response
function sendResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Helper function to get request body as JSON
function getRequestBody() {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    // If JSON decode fails, try getting form data
    if (json_last_error() !== JSON_ERROR_NONE) {
        $data = $_POST;
    }
    return $data ?? [];
}

try {
    // Get request body for POST requests
    $body = [];
    if ($method === 'POST') {
        $body = getRequestBody();
    }

    // Handle GET request
    if ($method === 'GET') {
        // GET /payment-methods.php?action=get_banks
        if (isset($_GET['action']) && $_GET['action'] === 'get_banks') {
            // Get all banks from database
            $banksResult = $auth->sqlSelect("SELECT bank_name, bank_code FROM tbl_banks ORDER BY bank_name ASC", '', '');
            $banks = [];
            
            if ($banksResult) {
                while ($row = $banksResult->fetch_assoc()) {
                    $banks[] = [
                        'name' => $row['bank_name'],
                        'code' => $row['bank_code']
                    ];
                }
            }
            
            $response = [
                'success' => true,
                'message' => 'Banks retrieved successfully',
                'data' => $banks
            ];
        }
        // GET /payment-methods.php?user_id=USER_ID  
        elseif (isset($_GET['user_id'])) {
            $userId = $auth->XSS(trim($_GET['user_id']));
            
            // Get all payment methods for user (exclude deleted ones with status=2)
            // Status values: 0=inactive, 1=active, 2=deleted
            $payMethod = $auth->sqlSelect("SELECT * FROM tbl_payment_methods WHERE user=? AND (status IS NULL OR status != 2) ORDER BY created DESC", 's', $userId);
            $paymentMethods = [];
            
            if ($payMethod) {
                while ($row = $payMethod->fetch_assoc()) {
                    $paymentMethods[] = $row;
                }
            }
            
            $response = [
                'success' => true,
                'message' => 'Payment methods retrieved successfully',
                'data' => $paymentMethods
            ];
        } else {
            $response['message'] = 'User ID or action parameter is required. GET params: ' . json_encode($_GET);
            http_response_code(400);
        }
    } 
    // Handle POST requests with actions
    elseif ($method === 'POST') {
        // Validate required parameters
        if (empty($body['action'])) {
            $response['message'] = 'Action is required. Body: ' . json_encode($body);
            http_response_code(400);
            sendResponse($response);
        }

        $action = $auth->XSS(strtolower(trim($body['action'])));
        
        switch ($action) {
            case 'add':
                // Validate required fields
                $required = ['user_id', 'type', 'account_number', 'account_name', 'bank'];
                $missing = array_diff($required, array_keys($body));
                
                if (!empty($missing)) {
                    $response['message'] = 'Missing required fields: ' . implode(', ', $missing);
                    http_response_code(400);
                    break;
                }
                
                // Get bank code from bank name (Android app sends bank name)
                $bank_name = $auth->XSS(trim($body['bank']));
                
                // Skip bank validation for default option
                if ($bank_name === 'Select bank name' || $bank_name === 'Select a bank') {
                    $response['message'] = 'Please select a valid bank';
                    http_response_code(400);
                    break;
                }
                
                $bank_code = $auth->getData('bank_code', 'tbl_banks', array('bank_name' => $bank_name));
                
                if ($bank_code === false) {
                    // Clean the bank name for better matching
                    $cleanBankName = trim($bank_name);
                    $cleanBankName = preg_replace('/\s+/', ' ', $cleanBankName); // Replace multiple spaces with single space
                    $cleanBankName = str_replace(['(', ')'], [' ', ' '], $cleanBankName); // Replace parentheses with spaces
                    $cleanBankName = trim($cleanBankName);
                    
                    // Try multiple fuzzy matching approaches
                    $searchPatterns = [
                        "%$bank_name%",                    // Original name
                        "%$cleanBankName%",               // Cleaned name
                        "%".strtoupper($bank_name)."%",   // Uppercase original
                        "%".strtoupper($cleanBankName)."%", // Uppercase cleaned
                    ];
                    
                    // Also try matching individual words
                    $words = explode(' ', $cleanBankName);
                    if (count($words) > 1) {
                        foreach ($words as $word) {
                            if (strlen($word) > 3) { // Only use words longer than 3 characters
                                $searchPatterns[] = "%$word%";
                            }
                        }
                    }
                    
                    
                    
                    $bankResult = null;
                    foreach ($searchPatterns as $pattern) {
                        $bankResult = $auth->sqlSelect("SELECT bank_name, bank_code FROM tbl_banks WHERE bank_name LIKE ? LIMIT 1", 's', $pattern);
                        if ($bankResult && $bankResult->num_rows > 0) {
                            break;
                        }
                    }
                    
                    if ($bankResult && $bankResult->num_rows > 0) {
                        $bankRow = $bankResult->fetch_assoc();
                        $bank_name = $bankRow['bank_name'];
                        $bank_code = $bankRow['bank_code'];
                    } else {
                        // Log the attempted bank name for debugging and list available banks
                        try {
                            $allBanksResult = $auth->sqlSelect("SELECT bank_name FROM tbl_banks ORDER BY bank_name", '', '');
                            $availableBanks = [];
                            if ($allBanksResult) {
                                while ($row = $allBanksResult->fetch_assoc()) {
                                    $availableBanks[] = $row['bank_name'];
                                }
                            }
                        } catch (Exception $e) {
                            
                        }
                        $response['message'] = 'Invalid bank name provided: ' . $bank_name . '. Please check the spelling or contact support.';
                        http_response_code(400);
                        break;
                    }
                }
                
                // Prepare payment method data using exact same structure as working User.php
                $method = 'MID-'.str_shuffle(rand(11111111111,99999999999));
                $user = $auth->XSS(trim($body['user_id']));
                $type = $auth->XSS(trim($body['type']));
                $account_name = $auth->XSS(trim($body['account_name']));
                $account_number = $auth->XSS(trim($body['account_number']));
                $created = time();
                $updated = time();
                
                // Check if this is the first payment method for the user
                $existingMethods = $auth->getData(true, 'tbl_payment_methods', ['user' => $user]);
                
                // Use exact same SQL as working User.php code but with all required fields
                $sql = 'INSERT INTO tbl_payment_methods(method,type,user,account_name,bank,bank_code,account_number,ipn,url,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)';
                $values = [$method, $type, $user, $account_name, $bank_name, $bank_code, $account_number, '', '', 1, $created, $updated];
                $types = 'ssssssssssss'; // 12 string parameters
                
                $insertId = $auth->sqlInsert($sql, $types, ...$values);
                
                if ($insertId !== -1) {
                    $response = [
                        'success' => true,
                        'message' => 'Payment method added successfully',
                        'data' => [
                            'method' => $method,
                            'type' => $type,
                            'user' => $user,
                            'account_name' => $account_name,
                            'bank' => $bank_name,
                            'bank_code' => $bank_code,
                            'account_number' => $account_number,
                            'status' => 1,
                            'created' => $created,
                            'updated' => $updated
                        ]
                    ];
                } else {
                    $response['message'] = 'Failed to add payment method. Please check your data and try again.';
                    http_response_code(500);
                }
                break;
                
            case 'update':
                // Validate required fields
                if (empty($body['method'])) {
                    $response['message'] = 'Payment method ID is required';
                    http_response_code(400);
                    break;
                }
                
                $paymentMethodId = $auth->XSS(trim($body['method']));
                
                // Get existing payment method
                $paymentMethod = $auth->getData(false, 'tbl_payment_methods', ['method' => $paymentMethodId]);
                
                if (!$paymentMethod) {
                    $response['message'] = 'Payment method not found';
                    http_response_code(404);
                    break;
                }
                
                // Prepare update data
                $updateData = [];
                $allowedFields = ['type', 'account_number', 'account_name'];
                
                foreach ($allowedFields as $field) {
                    if (isset($body[$field])) {
                        $updateData[$field] = $auth->XSS(trim($body[$field]));
                    }
                }
                
                // Handle bank update separately to validate bank name (Android app sends bank name)
                if (isset($body['bank'])) {
                    $bank_name = $auth->XSS(trim($body['bank']));
                    $bank_code = $auth->getData('bank_code', 'tbl_banks', array('bank_name' => $bank_name));
                    
                    if ($bank_code === false) {
                        $response['message'] = 'Invalid bank name provided';
                        http_response_code(400);
                        break;
                    }
                    
                    $updateData['bank'] = $bank_name;
                    $updateData['bank_code'] = $bank_code;
                }
                
                if (empty($updateData)) {
                    $response['message'] = 'No fields to update';
                    http_response_code(400);
                    break;
                }
                
                // Build update query
                $setClause = [];
                $values = [];
                $types = '';
                
                foreach ($updateData as $field => $value) {
                    $setClause[] = "$field = ?";
                    $values[] = $value;
                    $types .= 's';
                }
                
                $values[] = $paymentMethodId;
                $types .= 's';
                
                $sql = "UPDATE tbl_payment_methods SET " . implode(', ', $setClause) . " WHERE method = ?";
                $updated = $auth->sqlUpdate($sql, $types, ...$values);
                
                if ($updated) {
                    $response = [
                        'success' => true,
                        'message' => 'Payment method updated successfully',
                        'data' => array_merge($paymentMethod, $updateData)
                    ];
                } else {
                    $response['message'] = 'Failed to update payment method';
                    http_response_code(500);
                }
                break;
                
            case 'delete':
                // Validate required fields
                if (empty($body['method'])) {
                    $response['message'] = 'Payment method ID is required';
                    http_response_code(400);
                    break;
                }
                
                $paymentMethodId = $auth->XSS(trim($body['method']));
                
                // Check if payment method exists
                $paymentMethod = $auth->getData(false, 'tbl_payment_methods', ['method' => $paymentMethodId]);
                
                if (!$paymentMethod) {
                    $response['message'] = 'Payment method not found';
                    http_response_code(404);
                    break;
                }
                
                // Soft delete by setting status to 2
                $deleted = $auth->sqlUpdate(
                    "UPDATE tbl_payment_methods SET status = 2 WHERE method = ?",
                    's',
                    $paymentMethodId
                );
                
                if ($deleted) {
                    // If this was the default payment method (status=1), set another active one as default
                    if ($paymentMethod['status'] == 1) {
                        $auth->sqlUpdate(
                            "UPDATE tbl_payment_methods SET status = 1 WHERE user = ? AND method != ? AND status != 2 LIMIT 1",
                            'ss',
                            $paymentMethod['user'],
                            $paymentMethodId
                        );
                    }
                    
                    $response = [
                        'success' => true,
                        'message' => 'Payment method deleted successfully'
                    ];
                } else {
                    $response['message'] = 'Failed to delete payment method';
                    http_response_code(500);
                }
                break;
                
            case 'update_status':
                // Validate required fields
                if (empty($body['method']) || !isset($body['status'])) {
                    $response['message'] = 'Payment method ID and status are required';
                    http_response_code(400);
                    break;
                }
                
                $paymentMethodId = $auth->XSS(trim($body['method']));
                $status = (int)$body['status'];
                
                if (!in_array($status, [0, 1])) {
                    $response['message'] = 'Invalid status value. Must be 0 (inactive) or 1 (active)';
                    http_response_code(400);
                    break;
                }
                
                // Check if payment method exists
                $paymentMethod = $auth->getData(false, 'tbl_payment_methods', ['method' => $paymentMethodId]);
                
                if (!$paymentMethod) {
                    $response['message'] = 'Payment method not found';
                    http_response_code(404);
                    break;
                }
                
                // Update status
                $updated = $auth->sqlUpdate(
                    "UPDATE tbl_payment_methods SET status = ? WHERE method = ?",
                    'is',
                    $status,
                    $paymentMethodId
                );
                
                if ($updated) {
                    $response = [
                        'success' => true,
                        'message' => 'Payment method status updated successfully'
                    ];
                } else {
                    $response['message'] = 'Failed to update payment method status';
                    http_response_code(500);
                }
                break;
                
            case 'set_default':
                // Validate required fields
                if (empty($body['method'])) {
                    $response['message'] = 'Payment method ID is required';
                    http_response_code(400);
                    break;
                }
                
                $paymentMethodId = $auth->XSS(trim($body['method']));
                
                // Get payment method to verify it exists and get user_id
                $paymentMethod = $auth->getData(false, 'tbl_payment_methods', ['method' => $paymentMethodId]);
                
                if (!$paymentMethod) {
                    $response['message'] = 'Payment method not found';
                    http_response_code(404);
                    break;
                }
                
                // First, unset any existing default for this user (set to inactive)
                // Only update active payment methods (status=1), not deleted ones
                $auth->sqlUpdate(
                    "UPDATE tbl_payment_methods SET status = 0 WHERE user = ? AND status = 1",
                    's',
                    $paymentMethod['user']
                );
                
                // Set the selected method as default (status=1 for active)
                $updated = $auth->sqlUpdate(
                    "UPDATE tbl_payment_methods SET status = 1 WHERE method = ?",
                    's',
                    $paymentMethodId
                );
                
                if ($updated) {
                    $response = [
                        'success' => true,
                        'message' => 'Default payment method updated successfully'
                    ];
                } else {
                    $response['message'] = 'Failed to update default payment method';
                    http_response_code(500);
                }
                break;
                
            case 'setup_online':
                // Validate required fields for online payment setup
                $required = ['user_id', 'method', 'business'];
                $missing = array_diff($required, array_keys($body));
                
                if (!empty($missing)) {
                    $response['message'] = 'Missing required fields for online payment setup: ' . implode(', ', $missing);
                    http_response_code(400);
                    break;
                }
                
                $user_id = $auth->XSS(trim($body['user_id']));
                $method_id = $auth->XSS(trim($body['method']));
                $business_id = $auth->XSS(trim($body['business']));
                
                // Verify the payment method exists and belongs to the user
                $paymentMethod = $auth->getData(false, 'tbl_payment_methods', ['method' => $method_id, 'user' => $user_id]);
                if (!$paymentMethod) {
                    $response['message'] = 'Payment method not found or does not belong to user';
                    http_response_code(404);
                    break;
                }
                
                // Verify the business exists and belongs to the user  
                $business = $auth->getData(false, 'tbl_business', ['business' => $business_id, 'user' => $user_id]);
                if (!$business) {
                    $response['message'] = 'Business not found or does not belong to user';
                    http_response_code(404);
                    break;
                }
                
                // Check if user already has a subaccount for this business
                $existing_subaccount = $auth->getData('sub_acc_id', 'tbl_sub_accounts', array('business' => $business_id));
                if ($existing_subaccount !== false) {
                    $response['message'] = 'You already have an online payment gateway set up for this business.';
                    http_response_code(409);
                    break;
                }
                
                // Create Paystack subaccount
                $url = "https://api.paystack.co/subaccount";
                $fields = [
                    'business_name' => $business['name'],
                    'settlement_bank' => $paymentMethod['bank_code'],
                    'account_number' => $paymentMethod['account_number'],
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
                $curlResponse = curl_exec($ch);
                $err = curl_error($ch);
                curl_close($ch);
                
                // Handle cURL errors
                if ($err) {
                    $response['message'] = 'Failed to connect to payment gateway: ' . $err;
                    http_response_code(500);
                    break;
                }
                
                // Parse Paystack response
                $result = json_decode($curlResponse, true);
                
                // Validate JSON decode was successful and result is an array
                if (!is_array($result)) {
                    $response['message'] = 'Invalid response from payment gateway';
                    http_response_code(500);
                    break;
                }
                
                // Check if request was successful
                if (isset($result['status']) && $result['status'] === true) {
                    // Successfully created Paystack subaccount
                    if (!isset($result['data']['subaccount_code'])) {
                        $response['message'] = 'Payment gateway response missing subaccount code';
                        http_response_code(500);
                        break;
                    }
                    
                    $sub_id = $result['data']['subaccount_code'];
                    
                    // Insert into tbl_sub_accounts
                    $sql = $auth->sqlInsert('INSERT INTO tbl_sub_accounts(user, business, payment_method, sub_acc_id, created_at) VALUES (?, ?, ?, ?, ?)', 'sssss', $user_id, $business_id, $method_id, $sub_id, time());
                    
                    if ($sql !== -1) {
                        $response = [
                            'success' => true,
                            'message' => 'Your online payment gateway was successfully set up.',
                            'data' => [
                                'subaccount_code' => $sub_id,
                                'business_name' => $business['name'],
                                'bank_account' => $paymentMethod['bank'] . ' - ' . $paymentMethod['account_number']
                            ]
                        ];
                    } else {
                        $response['message'] = 'Failed to save subaccount data to database.';
                        http_response_code(500);
                    }
                } else {
                    // Payment gateway returned an error
                    $errorMessage = isset($result['message']) ? $result['message'] : 'Unknown error from payment gateway';
                    $response['message'] = 'Payment gateway error: ' . $errorMessage;
                    http_response_code(500);
                }
                break;
                
            case 'get_subaccounts':
                // Get all subaccounts for the user
                $user_id = $auth->XSS(trim($body['user_id']));
                
                $subaccounts = $auth->getData(true, 'tbl_sub_accounts', array('user' => $user_id));
                
                if ($subaccounts !== false) {
                    $result = array();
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
                    
                    $response = [
                        'success' => true,
                        'data' => $result
                    ];
                } else {
                    $response['message'] = 'No subaccounts found for this user.';
                    http_response_code(404);
                }
                break;
                
            case 'delete_subaccount':
                // Delete a subaccount
                $user_id = $auth->XSS(trim($body['user_id']));
                $business_id = $auth->XSS(trim($body['business']));
                
                // Get subaccount info for specific business
                $subaccount = $auth->getData(false, 'tbl_sub_accounts', array('user' => $user_id, 'business' => $business_id));
                
                if ($subaccount === false) {
                    $response['message'] = 'No subaccount found for this business.';
                    http_response_code(404);
                    break;
                }
                
                // Delete from database
                $sql = $auth->sqlUpdate('DELETE FROM tbl_sub_accounts WHERE user=? AND business=?', 'ss', $user_id, $business_id);
                
                if ($sql) {
                    $response = [
                        'success' => true,
                        'message' => 'Subaccount deleted successfully.'
                    ];
                } else {
                    $response['message'] = 'Failed to delete subaccount.';
                    http_response_code(500);
                }
                break;
                
            default:
                $response['message'] = 'Invalid action: ' . $action;
                http_response_code(400);
                break;
        }
    } 
    else {
        $response['message'] = 'Method not allowed';
        http_response_code(405);
    }
    
} catch (Exception $e) {
    $response['message'] = 'An error occurred: ' . $e->getMessage();
    http_response_code(500);
}

// Send JSON response
sendResponse($response);
