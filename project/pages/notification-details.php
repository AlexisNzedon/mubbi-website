<?php
$title = 'Notification Details';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

$notification_id = isset($_GET['id']) ? trim($_GET['id']) : '';

if (empty($notification_id)) {
    header('Location: ' . $setting->generate_url('notification-management'));
    exit;
}
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>Notification Details</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('dashboard') ?>"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('notification-management') ?>">Notification Management</a></li>
				<li class="breadcrumb-item active">Notification Details</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box" data-notification-id="<?php echo htmlspecialchars($notification_id); ?>">
						<div class="box-header with-border">
							<h4 class="box-title">Notification Information</h4>
							<div class="box-tools pull-right">
								<a href="<?php echo $setting->generate_url('notification-management') ?>" class="btn btn-default">
									<i class="fa fa-arrow-left"></i> Back to List
								</a>
							</div>
						</div>
						<div class="box-body" id="notification-details">
							<div class="text-center">
								<i class="fa fa-spinner fa-spin fa-3x"></i>
								<p>Loading notification details...</p>
							</div>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Statistics Section -->
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">Statistics</h4>
						</div>
						<div class="box-body" id="notification-stats">
							<div class="text-center">
								<i class="fa fa-spinner fa-spin fa-3x"></i>
								<p>Loading statistics...</p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>
		<!-- /.content -->
	</div>
</div>
<!-- /.content-wrapper -->

<?php
require_once('../assets/auth/footer.php');
?>

