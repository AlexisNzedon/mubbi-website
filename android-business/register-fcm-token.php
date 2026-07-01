<?php
require_once'../asset/php/Auth.php';

header('Content-Type: application/json');

if($_SERVER['REQUEST_METHOD'] == "POST"){
    $fcm_token = isset($_POST['fcm_token']) ? trim($_POST['fcm_token']) : '';
    $user_id = isset($_POST['user_id']) ? trim($_POST['user_id']) : '';
    $device_type = isset($_POST['device_type']) ? trim($_POST['device_type']) : 'android_user';
    
    if(empty($fcm_token) || empty($user_id)){
        echo json_encode(array(
            'success' => false, 
            'message' => 'FCM token and user ID are required'
        ));
        exit;
    }
    
    try {
        // Store by (user_id, device_type) so buyer and merchant apps keep separate tokens
        $check = $auth->getData(false, 'tbl_fcm_tokens', array('user_id'=>$user_id, 'device_type'=>$device_type));
            // Update existing token
        
        if($check){
            $result = $auth->sqlUpdate(
                'UPDATE tbl_fcm_tokens SET fcm_token=?, updated=? WHERE user_id=? AND device_type=?',
                'ssis',
                $fcm_token,
                time(),
                $user_id,
                $device_type
            );
            
            if($result){
                echo json_encode(array(
                    'success' => true, 
                    'message' => 'FCM token updated successfully',
                    'action' => 'updated'
                ));
            } else {
                echo json_encode(array(
            // Insert new token
                    'success' => false, 
                    'message' => 'Failed to update FCM token'
                ));
            }
        } else {
            $result = $auth->sqlInsert(
                'INSERT INTO tbl_fcm_tokens (user_id, fcm_token, device_type, created) VALUES (?,?,?,?)',
                'sssi', 
                $user_id, 
                $fcm_token, 
                $device_type, 
                time()
            );
            
            if($result){
                echo json_encode(array(
                    'success' => true, 
                    'message' => 'FCM token registered successfully',
                    'action' => 'created'
                ));
            } else {
                echo json_encode(array(
                    'success' => false, 
                    'message' => 'Failed to register FCM token'
                ));
            }
        }
    } catch (Exception $e) {
        echo json_encode(array(
            'success' => false, 
            'message' => 'Error: ' . $e->getMessage()
        ));
    }
} else {
    echo json_encode(array(
        'success' => false, 
        'message' => 'Invalid request method'
    ));
}
?>

