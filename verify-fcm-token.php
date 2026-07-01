<?php
/**
 * Verify FCM Token
 * 
 * This script validates FCM tokens by attempting to send a test notification
 * and provides detailed information about the token
 */

require_once 'asset/php/Auth.php';
require_once 'asset/php/FirebaseNotification.php';

?>
<!DOCTYPE html>
<html>
<head>
    <title>FCM Token Verifier</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        h1 { color: #3873df; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 15px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 15px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 15px 0; }
        .warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin: 15px 0; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; word-break: break-all; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; white-space: pre-wrap; word-wrap: break-word; }
        .token-box { background: #f8f9fa; border: 2px solid #3873df; padding: 15px; border-radius: 5px; margin: 15px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #3873df; color: white; }
        input[type="text"] { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        .btn { display: inline-block; padding: 10px 20px; background: #3873df; color: white; text-decoration: none; border-radius: 5px; margin: 5px; border: none; cursor: pointer; }
        .btn:hover { background: #2862ce; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 FCM Token Verifier</h1>
        
        <?php
        $tokens = $auth->getData('table', 'tbl_fcm_tokens');
        
        if (!$tokens || empty($tokens)) {
            echo '<div class="error">';
            echo '<strong>❌ No FCM Tokens Found in Database!</strong><br><br>';
            echo 'This means the app has NOT registered any FCM token with your server.<br><br>';
            echo '<strong>Steps to fix:</strong><br>';
            echo '1. Open the Mubbi app on your phone<br>';
            echo '2. Make sure you\'re logged in<br>';
            echo '3. Grant notification permission when prompted<br>';
            echo '4. Check Logcat for "FCM token registered successfully"<br>';
            echo '</div>';
        } else {
            echo '<div class="success">';
            echo '<strong>✅ Found ' . count($tokens) . ' registered token(s)</strong>';
            echo '</div>';
            
            foreach ($tokens as $index => $tokenData) {
                $token = $tokenData['fcm_token'];
                $userId = $tokenData['user_id'];
                $deviceType = $tokenData['device_type'];
                $created = date('Y-m-d H:i:s', $tokenData['created']);
                $updated = $tokenData['updated'] ? date('Y-m-d H:i:s', $tokenData['updated']) : 'Never';
                
                echo '<div class="token-box">';
                echo '<h2>📱 Token #' . ($index + 1) . '</h2>';
                
                // Basic Info
                echo '<table>';
                echo '<tr><th colspan="2">Basic Information</th></tr>';
                echo '<tr><td><strong>User ID:</strong></td><td><code>' . htmlspecialchars($userId) . '</code></td></tr>';
                echo '<tr><td><strong>Device Type:</strong></td><td>' . htmlspecialchars($deviceType) . '</td></tr>';
                echo '<tr><td><strong>Created:</strong></td><td>' . $created . '</td></tr>';
                echo '<tr><td><strong>Updated:</strong></td><td>' . $updated . '</td></tr>';
                echo '</table>';
                
                // Token Analysis
                echo '<h3>🔑 Token Analysis</h3>';
                echo '<table>';
                echo '<tr><th>Property</th><th>Value</th><th>Status</th></tr>';
                
                // Check token length
                $tokenLength = strlen($token);
                $lengthStatus = ($tokenLength >= 140 && $tokenLength <= 200) ? 
                    '<span style="color: green;">✅ Valid</span>' : 
                    '<span style="color: red;">❌ Suspicious</span>';
                echo '<tr><td>Length</td><td>' . $tokenLength . ' characters</td><td>' . $lengthStatus . '</td></tr>';
                
                // Check token format (should contain : and - characters)
                $hasColon = strpos($token, ':') !== false;
                $hasDash = strpos($token, '-') !== false;
                $hasUnderscore = strpos($token, '_') !== false;
                
                $formatStatus = ($hasColon || $hasDash || $hasUnderscore) ? 
                    '<span style="color: green;">✅ Valid</span>' : 
                    '<span style="color: red;">❌ Invalid</span>';
                echo '<tr><td>Format</td><td>' . 
                    ($hasColon ? 'Contains :' : '') . 
                    ($hasDash ? ' Contains -' : '') . 
                    ($hasUnderscore ? ' Contains _' : '') . 
                    '</td><td>' . $formatStatus . '</td></tr>';
                
                // Token prefix
                $prefix = substr($token, 0, 4);
                echo '<tr><td>Prefix</td><td><code>' . htmlspecialchars($prefix) . '</code></td><td><span style="color: orange;">ℹ️ Info</span></td></tr>';
                
                // Token age
                $age = time() - $tokenData['created'];
                $days = floor($age / 86400);
                $ageStatus = ($days < 60) ? 
                    '<span style="color: green;">✅ Fresh</span>' : 
                    '<span style="color: orange;">⚠️ Old (may need refresh)</span>';
                echo '<tr><td>Age</td><td>' . $days . ' days old</td><td>' . $ageStatus . '</td></tr>';
                
                echo '</table>';
                
                // Full Token
                echo '<h3>📋 Full Token (Copy this to test in Firebase Console)</h3>';
                echo '<pre id="token-' . $index . '" style="cursor: pointer; user-select: all;">' . htmlspecialchars($token) . '</pre>';
                echo '<button class="btn" onclick="copyToken(' . $index . ')">📋 Copy Token</button>';
                
                // Test Send
                echo '<h3>🧪 Send Test Notification</h3>';
                echo '<form method="POST" style="margin: 10px 0;">';
                echo '<input type="hidden" name="test_token" value="' . htmlspecialchars($token) . '">';
                echo '<input type="hidden" name="user_id" value="' . htmlspecialchars($userId) . '">';
                echo '<input type="text" name="test_title" placeholder="Notification Title" value="🔔 Test Notification">';
                echo '<input type="text" name="test_body" placeholder="Notification Body" value="This is a test from token verifier at ' . date('H:i:s') . '">';
                echo '<button type="submit" name="send_test" class="btn">🚀 Send Test Notification</button>';
                echo '</form>';
                
                echo '</div>';
            }
            
            // Handle test send
            if (isset($_POST['send_test'])) {
                $testToken = $_POST['test_token'];
                $testTitle = $_POST['test_title'];
                $testBody = $_POST['test_body'];
                $userId = $_POST['user_id'];
                
                echo '<div class="info">';
                echo '<h3>🚀 Sending Test Notification...</h3>';
                echo '<p><strong>To User:</strong> ' . htmlspecialchars($userId) . '</p>';
                echo '<p><strong>Title:</strong> ' . htmlspecialchars($testTitle) . '</p>';
                echo '<p><strong>Body:</strong> ' . htmlspecialchars($testBody) . '</p>';
                echo '</div>';
                
                $fcm = new FirebaseNotification();
                $result = $fcm->sendToTokens(array($testToken), $testTitle, $testBody, array(
                    'type' => 'test',
                    'timestamp' => (string)time()
                ));
                
                if ($result) {
                    echo '<div class="success">';
                    echo '<h3>✅ Test Sent Successfully!</h3>';
                    echo '<p><strong>Check your phone now!</strong></p>';
                    echo '<p>If you don\'t see a notification:</p>';
                    echo '<ol>';
                    echo '<li>Check Logcat for "FCM Service" logs</li>';
                    echo '<li>Verify notification permissions in phone Settings → Apps → Mubbi</li>';
                    echo '<li>Check battery optimization (Settings → Battery → Mubbi → Don\'t optimize)</li>';
                    echo '<li>Make sure app is not force-closed</li>';
                    echo '</ol>';
                    echo '</div>';
                } else {
                    echo '<div class="error">';
                    echo '<h3>❌ Failed to Send Test</h3>';
                    echo '<p>Check the error logs for details.</p>';
                    echo '<p>Common issues:</p>';
                    echo '<ul>';
                    echo '<li>Token is invalid or expired</li>';
                    echo '<li>Firebase service account not configured correctly</li>';
                    echo '<li>FCM v1 API not enabled in Firebase Console</li>';
                    echo '</ul>';
                    echo '</div>';
                }
            }
        }
        ?>
        
        <div class="info">
            <h3>📖 How to Test in Firebase Console</h3>
            <ol>
                <li>Go to: <a href="https://console.firebase.google.com/project/mubbi-market/messaging" target="_blank">Firebase Console → Cloud Messaging</a></li>
                <li>Click <strong>"Send test message"</strong></li>
                <li>In the popup, paste the token from above (click "Copy Token" button)</li>
                <li>Click the <strong>"Test"</strong> button</li>
                <li>If it works in Firebase Console but not from PHP, the issue is with your PHP code</li>
                <li>If it doesn't work in Firebase Console either, the issue is with the app or device</li>
            </ol>
        </div>
        
        <div class="warning">
            <h3>⚠️ Common Issues & Solutions</h3>
            
            <h4>1. Token Not Found in Database</h4>
            <ul>
                <li><strong>Problem:</strong> App hasn't sent token to server</li>
                <li><strong>Solution:</strong> Check HomeFragment.java logs, verify user is logged in</li>
            </ul>
            
            <h4>2. Token Exists but Notification Not Received</h4>
            <ul>
                <li><strong>Problem:</strong> Device/app configuration</li>
                <li><strong>Solution:</strong> Check Logcat, battery optimization, notification permissions</li>
            </ul>
            
            <h4>3. Firebase Console Test Also Fails</h4>
            <ul>
                <li><strong>Problem:</strong> App not properly connected to Firebase</li>
                <li><strong>Solution:</strong> Verify google-services.json is correct and app is rebuilt</li>
            </ul>
            
            <h4>4. Token Looks Wrong</h4>
            <ul>
                <li><strong>Problem:</strong> Invalid token generated</li>
                <li><strong>Solution:</strong> Reinstall app, clear data, try on different device</li>
            </ul>
        </div>
        
        <div class="info">
            <h3>🔧 Debugging Checklist</h3>
            <input type="checkbox"> App is installed and logged in<br>
            <input type="checkbox"> Notification permission granted<br>
            <input type="checkbox"> Battery optimization disabled for Mubbi<br>
            <input type="checkbox"> Token appears in database (this page)<br>
            <input type="checkbox"> Token copied and tested in Firebase Console<br>
            <input type="checkbox"> Logcat filtered by "FCM Service"<br>
            <input type="checkbox"> App is running (at least in background)<br>
            <input type="checkbox"> google-services.json is correct and app rebuilt<br>
            <input type="checkbox"> Firebase Cloud Messaging API (V1) is enabled<br>
        </div>
    </div>
    
    <script>
        function copyToken(index) {
            const tokenElement = document.getElementById('token-' + index);
            const token = tokenElement.textContent;
            
            // Copy to clipboard
            navigator.clipboard.writeText(token).then(() => {
                alert('✅ Token copied to clipboard!\n\nNow paste it in Firebase Console → Send test message');
            }).catch(err => {
                // Fallback for older browsers
                const textarea = document.createElement('textarea');
                textarea.value = token;
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                alert('✅ Token copied to clipboard!\n\nNow paste it in Firebase Console → Send test message');
            });
        }
    </script>
</body>
</html>

