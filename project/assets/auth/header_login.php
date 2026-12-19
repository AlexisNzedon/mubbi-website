<?php require_once('../assets/php/Auth.php'); ?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta name="csrf_token" content="<?php echo $auth->createToken(); ?>" />
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta name="description" content="">
		<meta name="author" content="">
		<link rel="icon" href="<?php echo $setting->site_icon() ?>">
		<title><?php echo $title ?> | Mubbi Administrator</title>
		
		<!-- Bootstrap 4.0-->
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/vendor_components/bootstrap/dist/css/bootstrap.min.css') ?>">
		
		<!-- theme style -->
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/css/style.css')?>">
		
		<!-- Admin skins -->
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/css/skin_color.css')?>">
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/css/admin-refresh.css')?>">
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/plugins/toastr/toastr.min.css'); ?>">
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/plugins/sweetalert2/sweetalert2.min.css'); ?>">
	</head>
