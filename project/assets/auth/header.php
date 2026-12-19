<?php
require_once('../assets/php/User.php');
?>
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
		
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/vendor_components/bootstrap/dist/css/bootstrap.css')?>">
		<link rel="stylesheet" type="text/css" href="<?php echo $setting->file_url('assets/vendor_components/datatable/datatables.min.css')?>"/>
		
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/css/style.css')?>">
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/css/skin_color.css')?>">
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/css/admin-refresh.css')?>">
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/plugins/toastr/toastr.min.css'); ?>">
		<link rel="stylesheet" href="<?php echo $setting->file_url('assets/plugins/sweetalert2/sweetalert2.min.css'); ?>">
		
	</head>
	<body class="hold-transition light-skin sidebar-mini theme-classic fixed">
		
		<div class="wrapper">
			<header class="main-header">
				<!-- Logo -->
				<a href="Dashboard" class="logo">
					<!-- mini logo -->
					<div class="logo-mini">
						<span class="light-logo"><img src="<?php echo $setting->site_logo() ?>" alt="logo"></span>
						<span class="dark-logo"><img src="<?php echo $setting->site_logo() ?>" alt="logo"></span>
					</div>
				</a>
				<!-- Header Navbar -->
				<nav class="navbar navbar-static-top">
					<!-- Sidebar toggle button-->
					<div>
						<a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
							<i class="ti-align-left"></i>
						</a>
					</div>
					
					<div class="navbar-custom-menu r-side">
						<ul class="nav navbar-nav">
							<!-- full Screen -->
							<!-- Messages -->
							<li class="dropdown messages-menu">
								<a href="#" class="dropdown-toggle" data-toggle="dropdown" title="Messages">
									<i class="mdi mdi-email"></i>
								</a>
								<ul class="dropdown-menu animated bounceIn">
									<li class="header">
										<div class="p-20">
											<div class="flexbox">
												<div>
													<h4 class="mb-0 mt-0">Messages</h4>
												</div>
												<div>
													<a href="#" class="text-danger">Clear All</a>
												</div>
											</div>
										</div>
									</li>
									<li>
										<!-- inner menu: contains the actual data -->
										<ul class="menu sm-scrol">
											<li><!-- start message -->
											<a href="#">
												<div class="pull-left">
													<img src="<?php echo $setting->get_image('avatar','1.jpg') ?>" class="rounded-circle" alt="User Image">
												</div>
												<div class="mail-contnet">
													<h4>
													Lorem Ipsum
													<small><i class="fa fa-clock-o"></i> 15 mins</small>
													</h4>
													<span>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</span>
												</div>
											</a>
										</li>
										<!-- end message -->
										<li>
											<a href="#">
												<div class="pull-left">
													<img src="<?php echo $setting->get_image('avatar','1.jpg') ?>" class="rounded-circle" alt="User Image">
												</div>
												<div class="mail-contnet">
													<h4>
													Nullam tempor
													<small><i class="fa fa-clock-o"></i> 4 hours</small>
													</h4>
													<span>Curabitur facilisis erat quis metus congue viverra.</span>
												</div>
											</a>
										</li>
										<li>
											<a href="#">
												<div class="pull-left">
													<img src="<?php echo $setting->get_image('avatar','1.jpg') ?>" class="rounded-circle" alt="User Image">
												</div>
												<div class="mail-contnet">
													<h4>
													Proin venenatis
													<small><i class="fa fa-clock-o"></i> Today</small>
													</h4>
													<span>Vestibulum nec ligula nec quam sodales rutrum sed luctus.</span>
												</div>
											</a>
										</li>
										<li>
											<a href="#">
												<div class="pull-left">
													<img src="<?php echo $setting->get_image('avatar','1.jpg') ?>" class="rounded-circle" alt="User Image">
												</div>
												<div class="mail-contnet">
													<h4>
													Praesent suscipit
													<small><i class="fa fa-clock-o"></i> Yesterday</small>
													</h4>
													<span>Curabitur quis risus aliquet, luctus arcu nec, venenatis neque.</span>
												</div>
											</a>
										</li>
										<li>
											<a href="#">
												<div class="pull-left">
													<img src="<?php echo $setting->get_image('avatar','1.jpg') ?>" class="rounded-circle" alt="User Image">
												</div>
												<div class="mail-contnet">
													<h4>
													Donec tempor
													<small><i class="fa fa-clock-o"></i> 2 days</small>
													</h4>
													<span>Praesent vitae tellus eget nibh lacinia pretium.</span>
												</div>
											</a>
										</li>
									</ul>
								</li>
								<li class="footer">
									<a href="#">See all e-Mails</a>
								</li>
							</ul>
						</li>
						<!-- Notifications -->
						<li class="dropdown notifications-menu">
							<a href="#" class="dropdown-toggle" data-toggle="dropdown" title="Notifications">
								<i class="mdi mdi-bell"></i>
							</a>
							<ul class="dropdown-menu animated bounceIn">
								<li class="header">
									<div class="p-20">
										<div class="flexbox">
											<div>
												<h4 class="mb-0 mt-0">Notifications</h4>
											</div>
											<div>
												<a href="#" class="text-danger">Clear All</a>
											</div>
										</div>
									</div>
								</li>
								<li>
									<!-- inner menu: contains the actual data -->
									<ul class="menu sm-scrol">
										<li>
											<a href="#">
												<i class="fa fa-users text-info"></i> Curabitur id eros quis nunc suscipit blandit.
											</a>
										</li>
										<li>
											<a href="#">
												<i class="fa fa-warning text-warning"></i> Duis malesuada justo eu sapien elementum, in semper diam posuere.
											</a>
										</li>
										<li>
											<a href="#">
												<i class="fa fa-users text-danger"></i> Donec at nisi sit amet tortor commodo porttitor pretium a erat.
											</a>
										</li>
										<li>
											<a href="#">
												<i class="fa fa-shopping-cart text-success"></i> In gravida mauris et nisi
											</a>
										</li>
										<li>
											<a href="#">
												<i class="fa fa-user text-danger"></i> Praesent eu lacus in libero dictum fermentum.
											</a>
										</li>
										<li>
											<a href="#">
												<i class="fa fa-user text-primary"></i> Nunc fringilla lorem
											</a>
										</li>
										<li>
											<a href="#">
												<i class="fa fa-user text-success"></i> Nullam euismod dolor ut quam interdum, at scelerisque ipsum imperdiet.
											</a>
										</li>
									</ul>
								</li>
								<li class="footer">
									<a href="#">View all</a>
								</li>
							</ul>
						</li>
						
						<!-- User Account-->
						<li class="dropdown user user-menu">
							<a href="#" class="dropdown-toggle" data-toggle="dropdown" title="User">
								<img src="<?php echo $setting->get_image('avatar',$authed->userData()['avatar']) ?>" class="user-image rounded-circle" alt="User Image">
							</a>
							<ul class="dropdown-menu animated flipInX">
								<!-- User image -->
								<li class="user-header bg-img" style="background-image: url(<?php echo $setting->get_image('default','user-info.jpg') ?>)" data-overlay="3">
									<div class="flexbox align-self-center">
										<img src="<?php echo $setting->get_image('avatar','1.jpg') ?>" class="float-left rounded-circle" alt="User Image">
										<h4 class="user-name align-self-center">
										<span><?php echo $authed->userData()['fullname'] ?></span><br>
										<small><?php echo $authed->userData()['owner_email'] ?></small>
										</h4>
									</div>
								</li>
								<!-- Menu Body -->
								<li class="user-body">
									<a class="dropdown-item" href="<?php echo $authed->generate_url('profile') ?>"><i class="ion ion-settings"></i> My Profile</a>
									<a class="dropdown-item" href="<?php echo $authed->generate_url('inbox') ?>"><i class="ion ion-email-unread"></i> Inbox</a>
									<div class="dropdown-divider"></div>
									<a class="dropdown-item" href="javascript:void(0)" id="logOut"><i class="ion-log-out"></i> Logout</a>
								</li>
							</ul>
						</li>
					</ul>
				</div>
			</nav>
		</header>
