<?php
require_once __DIR__ . '/api_bootstrap.php';


if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['type'] == "resolve-product-slug"){
        $business_slug = $auth->XSS($_POST['business_slug']);
        $product_slug = $auth->XSS($_POST['product_slug']);

        // Find the business ID from the business slug
        $business = $auth->getData(false, 'tbl_business', array('slug' => $business_slug));

        if ($business) {
            $business_id = $business['business'];

            // Construct the full slug as stored in tbl_product
            $full_product_slug = strtolower($business_slug . "/" . $product_slug);

            // Find the product ID from the full product slug and business ID
            // Note: tbl_product stores the full slug, and user is the business owner's ID
            $product = $auth->getData(false, 'tbl_product', array('slug' => $full_product_slug, 'user' => $business['user']));

            if ($product) {
                echo json_encode(array("error" => false, "product_id" => $product['product']));
            } else {
                echo json_encode(array("error" => true, "message" => "Product not found for the given slug."));
            }
        } else {
            echo json_encode(array("error" => true, "message" => "Business not found for the given slug."));
        }
        exit();
    }
}
echo json_encode(array("error" => true, "message" => "Invalid request."));
?>
