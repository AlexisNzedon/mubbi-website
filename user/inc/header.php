<?php
	require_once'../asset/php/User.php';
	$user_data = $authed->userData();
?>
<!DOCTYPE html> 
<html class="no-js" lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="csrf_token" content="<?php echo $csrf=$auth->createToken(); ?>" />
    <title>Mubbi - Online Shopping made easy </title>
    <meta name="CreativeLayers" content="">
    <meta name="description" content="Your Digital Marketplace where sellers meet buyers">
    <meta name="keywords" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Favicon -->
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $setting->generate_url('asset/img/favicon.svg'); ?>">

     <!-- CSS 
    ========================= -->
     <!--bootstrap min css-->
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/dashbord_navitaion.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/plugins/bootstrap-select/bootstrap-select.min.css'); ?>">
    <!--magnific popup min css-->
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/responsive.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/plugins/sweetalert2/sweetalert2.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/plugins/toastr/toastr.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/plugins/datatables/datatables.min.css'); ?>">
    <link href="<?php echo $setting->file_url('asset/img/favicon.svg'); ?>" sizes="128x128" rel="shortcut icon" type="image/x-icon" />
    <link href="<?php echo $setting->file_url('asset/img/favicon.svg'); ?>" sizes="128x128" rel="shortcut icon" />
</head>
<body>
    <div class="wrapper">
    <div class="preloader"></div>