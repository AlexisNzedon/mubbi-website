<?php
// Temporary debug file - place in root directory
// Access via: https://mubbi.com.ng/debug_vendor.php
// DELETE THIS FILE AFTER DEBUGGING!

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h2>Debug Information for /en/vendor/</h2>";

// Test 1: Check if config.php loads
echo "<h3>1. Testing config.php</h3>";
try {
    require_once 'asset/php/config.php';
    echo "✓ config.php loaded successfully<br>";
    echo "ENVIRONMENT: " . (defined('ENVIRONMENT') ? ENVIRONMENT : 'NOT DEFINED') . "<br>";
    echo "CURL_VERIFY_SSL: " . (defined('CURL_VERIFY_SSL') ? (CURL_VERIFY_SSL ? 'true' : 'false') : 'NOT DEFINED') . "<br>";
} catch (Exception $e) {
    echo "✗ Error loading config.php: " . $e->getMessage() . "<br>";
}

// Test 2: Check database connection
echo "<h3>2. Testing Database Connection</h3>";
try {
    require_once 'asset/php/Connection.php';
    $conn = new Connection();
    $db = $conn->connect();
    if ($db !== false) {
        echo "✓ Database connection successful<br>";
    } else {
        echo "✗ Database connection failed<br>";
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
}

// Test 3: Check if User.php loads
echo "<h3>3. Testing User.php</h3>";
try {
    require_once 'asset/php/User.php';
    echo "✓ User.php loaded successfully<br>";
} catch (Exception $e) {
    echo "✗ Error loading User.php: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}

// Test 4: Check session
echo "<h3>4. Testing Session</h3>";
try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    echo "✓ Session started<br>";
    echo "Session ID: " . session_id() . "<br>";
} catch (Exception $e) {
    echo "✗ Session error: " . $e->getMessage() . "<br>";
}

// Test 5: Check if biz/index.php path exists
echo "<h3>5. Testing File Paths</h3>";
$paths = [
    'biz/index.php',
    'biz/inc/header.php',
    'asset/php/config.php',
    'asset/php/User.php'
];

foreach ($paths as $path) {
    if (file_exists($path)) {
        echo "✓ $path exists<br>";
    } else {
        echo "✗ $path NOT FOUND<br>";
    }
}

// Test 6: PHP Version and Extensions
echo "<h3>6. PHP Configuration</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "cURL Extension: " . (extension_loaded('curl') ? '✓ Loaded' : '✗ Not Loaded') . "<br>";
echo "mysqli Extension: " . (extension_loaded('mysqli') ? '✓ Loaded' : '✗ Not Loaded') . "<br>";

echo "<hr><p><strong>IMPORTANT: Delete this file after debugging!</strong></p>";
?>

