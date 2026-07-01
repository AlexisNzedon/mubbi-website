<?php
// Always return clean JSON (no PHP warnings/notices in output)
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../asset/php/Auth.php';

$auth = new Auth();
$response = [];
header('Content-Type: application/json');

// Function to get a fresh database connection
function getDbConnection($auth) {
    $conn = $auth->connect();
    if (!$conn || $conn->connect_error) {
        throw new Exception('Failed to connect to database: ' . ($conn->connect_error ?? 'Unknown error'));
    }
    // Set timeout to 60 seconds
    $conn->query('SET SESSION wait_timeout=60');
    return $conn;
}

try {
    // Check if this is a form fields request
    if (isset($_POST['action']) && $_POST['action'] === 'get_form_fields') {
        // Accept either sub_category_id or category_id (if subcategory is not selected)
        $sub_category_id = isset($_POST['sub_category_id']) && !empty($_POST['sub_category_id']) ? 
            $auth->XSS($_POST['sub_category_id']) : null;
        $category_id = isset($_POST['category_id']) && !empty($_POST['category_id']) ? 
            $auth->XSS($_POST['category_id']) : null;
        
        // Use subcategory if provided, otherwise use category
        $target_id = $sub_category_id ?? $category_id;
        
        $target_id = intval($target_id);
        if ($target_id <= 0) {
            throw new Exception('sub_category_id or category_id is required');
        }
        
        // Get the category/subcategory to extract the inputs JSON
        // In marketer structure, subcategories have a parent field, not a type field
        $query = "SELECT inputs FROM tbl_category WHERE id = ? AND status = 1";
        $conn = getDbConnection($auth);
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param('i', $target_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            // Return empty fields array instead of error
            $response = [
                'status' => 'success',
                'fields' => []
            ];
            echo json_encode($response);
            exit;
        }
        
        $category = $result->fetch_assoc();
        $inputs = $category['inputs'];
        
        // Check if inputs is null or empty
        if (empty($inputs) || $inputs === null) {
            $response = [
                'status' => 'success',
                'fields' => []
            ];
            echo json_encode($response);
            exit;
        }
        
        // Decode JSON inputs
        $inputsArray = json_decode($inputs, true);
        
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($inputsArray)) {
            // If JSON decode fails or is not an array, return empty fields
            $response = [
                'status' => 'success',
                'fields' => []
            ];
            echo json_encode($response);
            exit;
        }
        
        $fields = [];
        // Reuse one prepared statement for options (much faster than opening many connections)
        $optionsStmt = $conn->prepare("SELECT fields, variable FROM tbl_constants WHERE variable = ?");
        foreach ($inputsArray as $input) {
            if (!is_array($input)) {
                continue; // Skip invalid entries
            }
            
            $field = [
                'id' => (int)($input['id'] ?? 0),
                'name' => $input['name'] ?? '',
                'field_name' => $input['data'] ?? $input['name'] ?? '',
                'field_type' => $input['type'] ?? 'text',
                // required is usually the string "required"
                'is_required' => (isset($input['required']) && is_string($input['required']))
                    ? (strtolower(trim($input['required'])) === 'required')
                    : (bool)($input['required'] ?? false),
                'placeholder' => $input['placeholder'] ?? '',
            ];

            // If field type is select, get options from tbl_constants
            if (strtolower($field['field_type']) === 'select' && !empty($field['field_name'])) {
                $options = [];
                if ($optionsStmt) {
                    $var = $field['field_name'];
                    $optionsStmt->bind_param('s', $var);
                    $optionsStmt->execute();
                    $optionsResult = $optionsStmt->get_result();

                    while ($option = $optionsResult->fetch_assoc()) {
                        $options[] = [
                            'value' => $option['fields'] ?? '',
                            'label' => $option['variable'] ?? ''
                        ];
                    }
                }
                $field['options'] = $options;
            }

            $fields[] = $field;
        }

        if ($optionsStmt) {
            $optionsStmt->close();
        }
        
        $response = [
            'status' => 'success',
            'fields' => $fields
        ];
        
        $stmt->close();
        $conn->close();
    } 
    // Original functionality for backward compatibility
    else if (isset($_POST['field'])) {
        $field = $auth->XSS($_POST['field']);
        $options = $auth->getData('table', 'tbl_constants', ['variable' => $field]);
        
        if ($options !== false) {
            $response = [
                'status' => 'success',
                'field' => $field,
                'options' => $options
            ];
        } else {
            throw new Exception('No options found for the specified field');
        }
    } else if (isset($_POST['fields']) && is_array($_POST['fields'])) {
        // Handle multiple fields at once
        $fields = array_map([$auth, 'XSS'], $_POST['fields']);
        $result = [];
        
        foreach ($fields as $field) {
            $options = $auth->getData('table', 'tbl_constants', ['variable' => $field]);
            if ($options !== false) {
                $result[$field] = $options;
            }
        }
        
        if (!empty($result)) {
            $response = [
                'status' => 'success',
                'fields' => $result
            ];
        } else {
            throw new Exception('No valid fields found');
        }
    } else {
        throw new Exception('Invalid request. Please provide either action=get_form_fields&sub_category_id=X, field=field_name, or fields[]=field1&fields[]=field2');
    }
} catch (Exception $e) {
    $response = [
        'status' => 'error',
        'message' => $e->getMessage()
    ];
    http_response_code(400);
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>

