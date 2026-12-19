<?php
$title = 'Homepage';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>Dashboard</h3>
			<ol class="breadcrumb">
					<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('Dashboard') ?>">Home</a></li>
					<li class="breadcrumb-item active">Overview</li>
			</ol>
		</div>
		<section class="content">
			<div class="dashboard-intro">
				<div>
					<span class="dashboard-eyebrow">MUBBI ADMINISTRATION</span>
					<h2>Welcome back</h2>
					<p>Here is a quick overview of your platform.</p>
				</div>
				<div class="dashboard-intro-mark"><i class="ti-dashboard"></i></div>
			</div>
			<div class="row">
				<div class="col-lg-3 col-md-6 col-12">
					<div class="info-box pull-up">
						<span class="info-box-icon bg-primary"><i class="fa fa-drivers-license-o"></i></span>
						<div class="info-box-content pull-right text-right">
							<span class="info-box-text">Users</span>
							<span class="info-box-number"><?php echo $authed->countRows("SELECT * from tbl_user") ?></span>
						</div>
						<!-- /.info-box-content -->
					</div>
					<!-- /.info-box -->
				</div>
				<div class="col-lg-3 col-md-6 col-12">
					<div class="info-box pull-up">
						<span class="info-box-icon bg-danger"><i class="fa fa-bank"></i></span>
						<div class="info-box-content pull-right text-right">
							<span class="info-box-text">Shops</span>
							<span class="info-box-number"><?php echo $authed->countRows("SELECT * from tbl_shop where status=1") ?></span>
						</div>
						<!-- /.info-box-content -->
					</div>
					<!-- /.info-box -->
				</div>
				<div class="col-lg-3 col-md-6 col-12">
					<div class="info-box pull-up">
						<span class="info-box-icon bg-info"><i class="fa fa-suitcase"></i></span>
						<div class="info-box-content pull-right text-right">
							<span class="info-box-text">Business</span>
							<span class="info-box-number"><?php echo $authed->countRows("SELECT * from tbl_business where status=1") ?></span>
						</div>
						<!-- /.info-box-content -->
					</div>
					<!-- /.info-box -->
				</div>
				<div class="col-lg-3 col-md-6 col-12">
					<div class="info-box pull-up">
						<span class="info-box-icon bg-success"><i class="fa fa-shopping-cart"></i></span>
						<div class="info-box-content pull-right text-right">
							<span class="info-box-text">Items</span>
							<span class="info-box-number"><?php echo $authed->countRows("SELECT * from tbl_product where status=1") ?></span>
						</div>
						<!-- /.info-box-content -->
					</div>
					<!-- /.info-box -->
				</div>
		</div>
	</section>
</div>
</div>
<!-- /.content-wrapper -->
<?php
require_once('../assets/auth/footer.php');
?>
