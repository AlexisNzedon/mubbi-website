<?php
require_once __DIR__ . '/api_bootstrap.php';


if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['type'] == "resolve-business-slug"){
        $business_slug = $auth->XSS($_POST['business_slug']);

        // Find the business ID from the business slug
        $business = $auth->getData(false, 'tbl_business', array('slug' => $business_slug));

        if ($business) {
            echo json_encode(array("error" => false, "business_id" => $business['business']));
        } else {
            echo json_encode(array("error" => true, "message" => "Business not found for the given slug."));
        }
        exit();
    }
}
echo json_encode(array("error" => true, "message" => "Invalid request."));
?>
