<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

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
        if (!isset($_POST['sub_category_id']) || empty($_POST['sub_category_id'])) {
            throw new Exception('sub_category_id is required');
        }
        
        $sub_category_id = $auth->XSS($_POST['sub_category_id']);
        
        // Get the subcategory to extract the inputs JSON
        $query = "SELECT inputs FROM tbl_category WHERE id = ? AND type = 'sub' AND status = 1";
        $conn = getDbConnection($auth);
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param('i', $sub_category_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Subcategory not found or inactive');
        }
        
        $subcategory = $result->fetch_assoc();
        $inputs = json_decode($subcategory['inputs'], true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid inputs format in subcategory');
        }
        
        $fields = [];
        foreach ($inputs as $input) {
            $field = [
                'id' => (int)($input['id'] ?? 0),
                'name' => $input['name'] ?? '',
                'field_name' => $input['data'] ?? '',
                'field_type' => $input['type'] ?? 'text',
                'is_required' => (bool)($input['required'] ?? false),
                'placeholder' => $input['placeholder'] ?? '',
            ];

            // If field type is select, get options from tbl_constants
            if (strtolower($field['field_type']) === 'select' && !empty($field['field_name'])) {
                $options = [];
                $optionsQuery = "SELECT * FROM tbl_constants WHERE variable = ?";
                $optionsConn = getDbConnection($auth);
                $optionsStmt = $optionsConn->prepare($optionsQuery);
                if (!$optionsStmt) {
                    throw new Exception('Prepare failed for options: ' . $optionsConn->error);
                }
                $optionsStmt->bind_param('s', $field['field_name']);
                $optionsStmt->execute();
                $optionsResult = $optionsStmt->get_result();
                
                while ($option = $optionsResult->fetch_assoc()) {
                    $options[] = [
                        'value' => $option['fields'],
                        'label' => $option['variable']
                    ];
                }
                $field['options'] = $options;
                $optionsStmt->close();
                $optionsConn->close();
            }

            $fields[] = $field;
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
            $options = $auth->getData('table','tbl_constants', ['variable' => $field]);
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
        throw new Exception('Invalid request. Please provide either action=get_form_fields&subcategory_id=X, field=field_name, or fields[]=field1&fields[]=field2');
    }
} catch (Exception $e) {
    $response = [
        'status' => 'error',
        'message' => $e->getMessage()
    ];
    http_response_code(400);
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
