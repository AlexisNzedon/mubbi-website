<?php
	require_once'../asset/php/User.php';
	require_once'../asset/php/SEO.php';
	$user_data = $authed->userData();
	$seo_helper = new SEO();
?>
<!DOCTYPE html>
<html dir="ltr" lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf_token" content="<?php echo $csrf=$auth->createToken(); ?>" />
    <meta name="robots" content="noindex, nofollow">
    <?php 
        // Dashboard pages should not be indexed
        $seo_data = [
            'title' => 'Dashboard - Mubbi',
            'description' => 'Business Dashboard',
            'noindex' => true
        ];
        echo $seo_helper->generateMetaTags($seo_data);
    ?>
    <!-- css file -->
    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/dashbord_navitaion.css'); ?>">
    <!-- Responsive stylesheet -->
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/responsive.css'); ?>">

    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/plugins/sweetalert2/sweetalert2.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/plugins/toastr/toastr.min.css'); ?>">
    <!-- Title -->
    <!-- Favicon -->
    <link href="<?php echo $setting->generate_url('asset/img/favicon.svg'); ?>" sizes="128x128" rel="shortcut icon" type="image/x-icon" />
    <link href="<?php echo $setting->generate_url('asset/img/favicon.svg'); ?>" sizes="128x128" rel="shortcut icon" />
</head>
<body>