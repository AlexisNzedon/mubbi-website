<?php
    require_once'asset/php/Auth.php';
    require_once'asset/php/SEO.php';
    
    // Capture and store referral code in session if present in URL
    // This ensures the referral code persists even if user navigates to other pages
    if (isset($_GET['ref']) && !empty($_GET['ref'])) {
        $ref_code = trim($_GET['ref']);
        // Validate referral code format (alphanumeric, reasonable length)
        if (preg_match('/^[a-zA-Z0-9]{6,20}$/', $ref_code)) {
            // Only store if user is not logged in (can't refer yourself)
            if (!isset($_SESSION["loggedUser"]["loggedin"]) || $_SESSION["loggedUser"]["loggedin"] !== true) {
                $_SESSION['referral_code'] = $ref_code;
                $_SESSION['referral_code_set_at'] = time();
            }
        }
    }
    
    // Check if stored referral code has expired (30 days)
    if (isset($_SESSION['referral_code_set_at'])) {
        $expiry_time = 30 * 24 * 60 * 60; // 30 days in seconds
        if ((time() - $_SESSION['referral_code_set_at']) > $expiry_time) {
            unset($_SESSION['referral_code']);
            unset($_SESSION['referral_code_set_at']);
        }
    }
    
    if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
        $user_data = $auth->getData(false,'tbl_user',array('unique_id'=>$_SESSION['loggedUser']["userID"]));
        // Clear referral code if user is already logged in (they can't refer themselves)
        if (isset($_SESSION['referral_code'])) {
            unset($_SESSION['referral_code']);
            unset($_SESSION['referral_code_set_at']);
        }
    }
    
    // Initialize SEO class
    $seo_helper = new SEO();
    
    // Check if SEO data is provided by the page (set before including header)
    if (!isset($seo_data)) {
        $seo_data = [];
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf_token" content="<?php echo $csrf=$auth->createToken(); ?>" />
    
    <?php 
        // Generate dynamic SEO meta tags
        echo $seo_helper->generateMetaTags($seo_data);
        
        // Generate structured data if provided
        if (!empty($seo_data['structured_data'])) {
            echo $seo_helper->generateStructuredData($seo_data);
        }
    ?>
    <!-- css file -->
    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/plugins/bootstrap-select/bootstrap-select.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/plugins/sweetalert2/sweetalert2.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/plugins/toastr/toastr.min.css'); ?>">
    <!-- Responsive stylesheet -->
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/responsive.css'); ?>">
    <!-- Favicon -->
    <link href="<?php echo $setting->generate_url('asset/img/favicon.svg'); ?>" sizes="128x128" rel="shortcut icon" type="image/x-icon" />
    <link href="<?php echo $setting->generate_url('asset/img/favicon.svg'); ?>" sizes="128x128" rel="shortcut icon" />
    
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-Z9YJ739LJY"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
    
      gtag('config', 'G-Z9YJ739LJY');
    </script>
</head>
<body>