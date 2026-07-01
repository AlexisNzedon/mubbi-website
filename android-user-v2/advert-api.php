<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $adverts = $auth->getData('table', 'tbl_adverts ORDER BY display_order ASC, created_at DESC');
    $advertArray = [];
    if ($adverts !== false) {
        foreach ($adverts as $advert) {
            $img_url = ltrim($advert['image_url'], '/');
            $advertArray[] = [
                'id' => $advert['id'],
                'unique_id' => $advert['unique_id'],
                'image_url' => $img_url,
                'image_url_full' => $auth->generate_url('asset/img/adverts/' . $img_url),
                'title' => $advert['title'],
                'description' => $advert['description'],
                'button_text' => $advert['button_text'],
                'action_type' => $advert['action_type'],
                'action_value' => $advert['action_value'],
                'display_order' => (int) $advert['display_order'],
                'is_active' => (int) $advert['is_active'],
                'duration' => (int) $advert['duration'],
                'starts_at' => $advert['starts_at'],
                'expires_at' => $advert['expires_at'],
                'created_at' => $advert['created_at'],
                'updated_at' => $advert['updated_at'],
            ];
        }
    }
    echo json_encode(['success' => true, 'adverts' => $advertArray]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
