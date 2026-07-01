<?php
$title = 'Bulk Email & Export';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

// Get user counts for each filter
$total_all = $authed->countRows("SELECT * FROM tbl_user");
$total_business = $authed->countRows("SELECT * FROM tbl_user WHERE acc_type='business'");
$total_users = $authed->countRows("SELECT * FROM tbl_user WHERE acc_type='user'");
$total_marketers = $authed->countRows("SELECT * FROM tbl_user WHERE acc_type='marketer'");
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>Bulk Email & Export</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item active">Bulk Email & Export</li>
			</ol>
		</div>
		
		<!-- Main content -->
		<section class="content">
			<!-- Stats Row -->
			<div class="row">
				<div class="col-lg-3 col-md-6 col-12">
					<div class="info-box pull-up bg-hexagons-dark">
						<span class="info-box-icon bg-primary"><i class="fa fa-users"></i></span>
						<div class="info-box-content pull-right text-right">
							<span class="info-box-number">All Users</span>
							<span class="info-box-text"><?php echo $total_all; ?></span>
						</div>
						<!-- /.info-box-content -->
					</div>
					<!-- /.info-box -->
				</div>
				<div class="col-lg-3 col-md-6 col-12">
					<div class="info-box pull-up bg-hexagons-dark">
						<span class="info-box-icon bg-success"><i class="fa fa-briefcase"></i></span>
						<div class="info-box-content pull-right text-right">
							<span class="info-box-number">Business Owners</span>
							<span class="info-box-text"><?php echo $total_business; ?></span>
						</div>
						<!-- /.info-box-content -->
					</div>
					<!-- /.info-box -->
				</div>
				<div class="col-lg-3 col-md-6 col-12">
					<div class="info-box pull-up bg-hexagons-dark">
						<span class="info-box-icon bg-info"><i class="fa fa-user"></i></span>
						<div class="info-box-content pull-right text-right">
							<span class="info-box-number">Buyers</span>
							<span class="info-box-text"><?php echo $total_users; ?></span>
						</div>
						<!-- /.info-box-content -->
					</div>
					<!-- /.info-box -->
				</div>
				<div class="col-lg-3 col-md-6 col-12">
					<div class="info-box pull-up bg-hexagons-dark">
						<span class="info-box-icon bg-warning"><i class="fa fa-users"></i></span>
						<div class="info-box-content pull-right text-right">
							<span class="info-box-number">Marketers</span>
							<span class="info-box-text"><?php echo $total_marketers; ?></span>
						</div>
						<!-- /.info-box-content -->
					</div>
					<!-- /.info-box -->
				</div>
			</div>

			<!-- Email Form -->
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">Send Bulk Email</h4>
						</div>
						<div class="box-body">
							<form id="bulkEmailForm">
								<div class="row">
									<div class="col-md-12">
										<div class="form-group">
											<label>Filter Recipients <span class="text-danger">*</span></label>
											<select name="filter_type" id="filter_type" class="form-control" required>
												<option value="all">All Users (<?php echo $total_all; ?>)</option>
												<option value="business">Business Owners Only (<?php echo $total_business; ?>)</option>
												<option value="user">Buyers Only (<?php echo $total_users; ?>)</option>
												<option value="marketer">Marketers Only (<?php echo $total_marketers; ?>)</option>
											</select>
											<small class="text-muted">Select which users should receive this email</small>
										</div>
									</div>
								</div>
								<div class="row">
									<div class="col-md-12">
										<div class="form-group">
											<label>Email Subject <span class="text-danger">*</span></label>
											<input type="text" name="email_subject" id="email_subject" class="form-control" placeholder="Enter email subject" required>
										</div>
									</div>
								</div>
								<div class="row">
									<div class="col-md-12">
										<div class="form-group">
											<label>Email Message <span class="text-danger">*</span></label>
											<textarea name="email_message" id="email_message" class="form-control" rows="10" placeholder="Enter your email message here. You can use HTML formatting." required></textarea>
											<small class="text-muted">HTML is supported. You can personalize with {first_name}, {last_name}, {email}</small>
										</div>
									</div>
								</div>
								<div class="row">
									<div class="col-md-12">
										<div class="alert alert-info" id="recipientCount">
											<i class="fa fa-info-circle"></i> <strong>Recipients:</strong> <span id="countText"><?php echo $total_all; ?> users will receive this email</span>
										</div>
									</div>
								</div>
								<div class="form-group">
									<button type="submit" class="btn btn-primary btn-lg">
										<i class="fa fa-envelope"></i> Send Email
									</button>
									<button type="button" class="btn btn-secondary" onclick="previewEmail()">
										<i class="fa fa-eye"></i> Preview
									</button>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>

			<!-- Export Section -->
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">Export Users Data</h4>
						</div>
						<div class="box-body">
							<form id="exportForm">
								<div class="row">
									<div class="col-md-6">
										<div class="form-group">
											<label>Filter Users <span class="text-danger">*</span></label>
											<select name="export_filter" id="export_filter" class="form-control" required>
												<option value="all">All Users</option>
												<option value="business">Business Owners Only</option>
												<option value="user">Buyers Only</option>
												<option value="marketer">Marketers Only</option>
											</select>
										</div>
									</div>
									<div class="col-md-6">
										<div class="form-group">
											<label>Export Format <span class="text-danger">*</span></label>
											<select name="export_format" id="export_format" class="form-control" required>
												<option value="csv">CSV (Comma Separated Values)</option>
												<option value="xlsx">Excel (XLSX)</option>
											</select>
										</div>
									</div>
								</div>
								<div class="form-group">
									<button type="submit" class="btn btn-success btn-lg">
										<i class="fa fa-download"></i> Export Data
									</button>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>

		</section>
		<!-- /.content -->
		
	</div>
</div>
<!-- /.content-wrapper -->

<!-- Hidden elements to pass PHP data to JavaScript -->
<span id="total_all_count" style="display:none;"><?php echo $total_all; ?></span>
<span id="total_business_count" style="display:none;"><?php echo $total_business; ?></span>
<span id="total_users_count" style="display:none;"><?php echo $total_users; ?></span>
<span id="total_marketers_count" style="display:none;"><?php echo $total_marketers; ?></span>

<?php
require_once('../assets/auth/footer.php');
?>

