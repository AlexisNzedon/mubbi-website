<?php
// Include core dependencies
require_once '../../asset/php/Auth.php';

// Initialize auth object for user authentication and data access
//$auth = new Auth();

if (!isset($_SESSION["loggedUser"]["loggedin"]) || $_SESSION["loggedUser"]["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit;
}

if (!isset($_GET['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$order_id = $_GET['order_id'];
$user_data = $auth->getData(false, 'tbl_user', array('unique_id' => $_SESSION["loggedUser"]["userID"]));

// Get order details
$order = $auth->getData(false, 'tbl_order', array('order_id' => $order_id));
if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

// Get cart items to find the business
$cart_items = $auth->getData(true, 'tbl_order_cart_item', array('order_id' => $order_id));
if (!$cart_items) {
    echo json_encode(['success' => false, 'message' => 'Order items not found']);
    exit;
}

// Get first cart item to find the shop and business
$cart = $auth->getData(false, 'tbl_cart', array('id' => $cart_items[0]['cart']));
$shop = $auth->getData(false, 'tbl_shop', array('shop' => $cart['shop']));
$business = $auth->getData(false, 'tbl_business', array('business' => $shop['business']));
$business_user = $auth->getData(false, 'tbl_user', array('unique_id' => $business['user']));

// Check business status
if ($business['status'] != 1) {
    echo json_encode(['success' => false, 'message' => 'This business is currently unavailable']);
    exit;
}

// Get chat history
$chat_history = '';
$_bmsg = $auth->sqlSelect('SELECT * FROM tbl_chat WHERE user=? AND business=?', 'ss', $user_data["unique_id"], $business["business"]);
if ($_bmsg && $_bmsg->num_rows > 0) {
    $row = $_bmsg->fetch_assoc();
    $msg_data = json_decode($row["message"], true);
    
    foreach ($msg_data as $when => $msg) {
        if ($msg["from"] == 'business') {
            $chat_history .= '
            <li class="sent">
                <div class="df">
                    <img onerror="this.onerror=null; this.src=\''.$auth->generate_url('asset/img/avatar.webp').'\'" 
                         class="img-fluid align-self-start me-3" 
                         src="'.$setting->generate_url('asset/img/business/'.$business["logo"]).'" 
                         alt="Business logo" height="50px" width="50px">
                    <h5 class="title">'.$business["name"].' <small class="body-color ml15">'.$auth->getDateTime($when,'unix').'</small></h5>
                </div>
                <p>'.htmlspecialchars($msg["message"], ENT_QUOTES, 'UTF-8').'</p>
            </li>';
        } else {
            $chat_history .= '
            <li class="reply first">
                <div class="df justify-content-end">
                    <h5 class="title"><small class="body-color mr15">'.$auth->getDateTime($when,'unix').'</small> You</h5>
                    <img class="img-fluid align-self-end ms-3" 
                         onerror="this.onerror=null; this.src=\''.$auth->generate_url('asset/img/avatar.webp').'\'" 
                         src="'.$auth->generate_url('asset/img/user/'.$user_data["photo"]).'" 
                         alt="user photo" height="50px" width="50px">
                </div>
                <p>'.htmlspecialchars($msg["message"], ENT_QUOTES, 'UTF-8').'</p>
            </li>';
        }
    }
}

// Determine online status
$status = 'offline';
$online_status = 'Offline';
$last_seen = $auth->getData('last_seen', 'tbl_user', array('unique_id' => $business['user']));
if (time() - $last_seen <= 300) {
    $status = 'online';
    $online_status = 'Online';
} else if (time() - $last_seen <= 600) {
    $status = 'away';
    $online_status = 'Away';
}

// Prepare response data
$response = [
    'success' => true,
    'business_id' => $business['business'],
    'business_name' => $business['name'],
    'business_logo' => $setting->generate_url('asset/img/business/'.$business['logo']),
    'default_avatar' => $auth->generate_url('asset/img/avatar.webp'),
    'user_photo' => $user_data['photo'],
    'status' => $status,
    'online_status' => $online_status,
    'chat_history' => $chat_history
];

echo json_encode($response);
exit; 