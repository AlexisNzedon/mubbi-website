<?php
require_once'../asset/php/Auth.php';
require_once'../asset/php/Setting.php';
require_once'../../project/assets/php/User.php';

header('Content-Type: application/json');

$auth = new Auth();
$setting = new Setting();
$user = new User();

if($_SERVER['REQUEST_METHOD'] == "GET"){
	// List all adverts - for buyer app
	$adverts = $auth->getData('table','tbl_adverts ORDER BY display_order ASC, created_at DESC');
	$advertArray = array();
	if ($adverts !== false) {
		foreach($adverts as $advert) {
			// Ensure image_url doesn't have leading slash
			$img_url = ltrim($advert['image_url'], '/');
			$advertItem = array(
				'id' => $advert['id'],
				'unique_id' => $advert['unique_id'],
				'image_url' => $img_url,
				'image_url_full' => $setting->generate_url('asset/img/adverts/'.$img_url),
				'title' => $advert['title'],
				'description' => $advert['description'],
				'button_text' => $advert['button_text'],
				'action_type' => $advert['action_type'],
				'action_value' => $advert['action_value'],
				'display_order' => (int)$advert['display_order'],
				'is_active' => (int)$advert['is_active'],
				'duration' => (int)$advert['duration'],
				'starts_at' => $advert['starts_at'],
				'expires_at' => $advert['expires_at'],
				'created_at' => $advert['created_at'],
				'updated_at' => $advert['updated_at']
			);
			array_push($advertArray, $advertItem);
		}
	}
	echo json_encode(array('success' => true, 'adverts' => $advertArray));
	exit();
}

echo json_encode(array('success' => false, 'message' => 'Invalid request'));
?>

