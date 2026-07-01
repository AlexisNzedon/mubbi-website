<?php
require_once '../asset/php/Auth.php';

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$response = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['image']) && isset($_POST['name'])) {
        $imageData = $_POST['image'];
        $imageName = $_POST['name'];
        $order_id = $_POST['order_id'];
        $user_id = $_POST['user_id'];
        $uploadPath = "../asset/img/pop/";

        // Ensure the uploads folder exists
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        // Decode Base64
        $imageDecoded = base64_decode($imageData);

        $filePath = $uploadPath . $imageName;

        // Save the file
        if (file_put_contents($filePath, $imageDecoded)) {
            $sql = $auth->sqlUpdate('UPDATE tbl_order SET pop=?,paid=2 WHERE order_id=?', 'ss', $imageName,"OID-".$_POST['order_id']);
            if ($sql !== -1) {
                $response['status'] = "success";
                $response['message'] = "Your proof of payment has been uploaded.";
                $response['image_url'] = "https://mubbi.com.ng/android-user/" . $filePath;
            } else {
                @unlink($filePath);
                $response['status'] = "error";
                $response['message'] = "There was an error uploading your image, please try again.";
            }
        } else {
            $response['status'] = "error";
            $response['message'] = "Failed to save image.";
        }
    } else {
        $response['status'] = "error";
        $response['message'] = "Invalid parameters.";
    }
} else {
    $response['status'] = "error";
    $response['message'] = "Invalid request method.";
}

echo json_encode($response);
?>