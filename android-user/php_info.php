<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$url = "https://mubbi.com.ng/android-user/upload.php";
$filePath = "D:\Pictures\wallpaper\60910.jpg";

$curl = curl_init();
$data = [
    "type" => "have-paid-pop",
    "user_id" => "UID-38605234975",
    "order_id" => "01753342386",
    "image" => new CURLFile($filePath, "image/jpeg", "test.jpg")
];

curl_setopt($curl, CURLOPT_TIMEOUT, 60); // Wait up to 60 seconds
curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 30); // 30 sec connection timeout
curl_setopt($curl, CURLOPT_LOW_SPEED_LIMIT, 1024);
curl_setopt($curl, CURLOPT_LOW_SPEED_TIME, 30); // Allow slow uploads for 30 sec


curl_setopt($curl, CURLOPT_URL, $url);
curl_setopt($curl, CURLOPT_POST, true);
curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($curl);

if ($response === false) {
    echo "CURL Error: " . curl_error($curl);
}

curl_close($curl);
echo $response;

?>
