<?php
require_once('../assets/php/SubscriptionPlans.php');

$title = 'User Subscriptions';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

// Get filter parameters
$filter_user = isset($_GET['user_id']) ? $_GET['user_id'] : null;
$filter_plan = isset($_GET['plan_id']) ? $_GET['plan_id'] : null;
$filter_status = isset($_GET['status']) ? $_GET['status'] : null;

// Get all subscriptions
$all_subscriptions = $subscriptionPlans->getUserSubscriptions($filter_user);

// Filter by plan and status if provided
$subscriptions = array();
foreach($all_subscriptions as $sub) {
    if($filter_plan && $sub['plan_id'] != $filter_plan) continue;
    if($filter_status !== null && $sub['status'] != $filter_status) continue;
    $subscriptions[] = $sub;
}

// Get all plans for filter dropdown
$all_plans = $subscriptionPlans->getAllPlans();
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>User Subscriptions</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item" aria-current="page">Settings</li>
				<li class="breadcrumb-item active">User Subscriptions</li>
			</ol>
		</div>
		
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">Filter Subscriptions</h4>
						</div>
						<div class="box-body">
							<form method="GET" class="row">
								<div class="col-md-4 col-12">
									<div class="form-group">
										<label>Plan</label>
										<select name="plan_id" class="form-control">
											<option value="">All Plans</option>
											<?php foreach($all_plans as $plan): ?>
												<option value="<?php echo $plan['plan_id']; ?>" <?php echo ($filter_plan == $plan['plan_id']) ? 'selected' : ''; ?>>
													<?php echo htmlspecialchars($plan['plan_name']); ?>
												</option>
											<?php endforeach; ?>
										</select>
									</div>
								</div>
								<div class="col-md-4 col-12">
									<div class="form-group">
										<label>Status</label>
										<select name="status" class="form-control">
											<option value="">All Status</option>
											<option value="1" <?php echo ($filter_status === '1') ? 'selected' : ''; ?>>Active</option>
											<option value="0" <?php echo ($filter_status === '0') ? 'selected' : ''; ?>>Inactive/Expired</option>
										</select>
									</div>
								</div>
								<div class="col-md-4 col-12">
									<div class="form-group">
										<label>&nbsp;</label>
										<button type="submit" class="btn btn-primary form-control">Filter</button>
									</div>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>
			
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">All User Subscriptions</h4>
							<div class="box-tools pull-right">
								<button type="button" class="btn btn-success" data-toggle="modal" data-target="#addSubscriptionModal">
									<i class="fa fa-plus"></i> Add Subscription
								</button>
							</div>
						</div>
						<div class="box-body">
							<div class="table-responsive">
								<table class="table table-bordered table-striped">
									<thead>
										<tr>
											<th>Subscription ID</th>
											<th>User</th>
											<th>Plan</th>
											<th>Duration</th>
											<th>Price</th>
											<th>Discount</th>
											<th>Start Date</th>
											<th>End Date</th>
											<th>Status</th>
										</tr>
									</thead>
									<tbody>
										<?php if(!empty($subscriptions)): ?>
											<?php foreach($subscriptions as $sub): ?>
												<tr>
													<td><?php echo htmlspecialchars($sub['subscription_id']); ?></td>
													<td>
														<?php echo htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name']); ?><br>
														<small class="text-muted"><?php echo htmlspecialchars($sub['email']); ?></small>
													</td>
													<td><?php echo htmlspecialchars($sub['plan_name']); ?></td>
													<td><?php echo $sub['duration_months']; ?> month(s)</td>
													<td>₦<?php echo number_format($sub['final_price'], 2); ?></td>
													<td>
														<?php if($sub['discount_percentage'] > 0): ?>
															<span class="badge badge-success"><?php echo $sub['discount_percentage']; ?>%</span>
														<?php else: ?>
															<span class="text-muted">None</span>
														<?php endif; ?>
													</td>
													<td><?php echo date('M d, Y', $sub['start_date']); ?></td>
													<td>
														<?php if($sub['end_date']): ?>
															<?php echo date('M d, Y', $sub['end_date']); ?>
															<?php if($sub['end_date'] < time()): ?>
																<br><small class="text-danger">(Expired)</small>
															<?php endif; ?>
														<?php else: ?>
															<span class="text-muted">Unlimited</span>
														<?php endif; ?>
													</td>
													<td>
														<?php if($sub['status'] == 1): ?>
															<?php if($sub['end_date'] && $sub['end_date'] < time()): ?>
																<span class="badge badge-warning">Expired</span>
															<?php else: ?>
																<span class="badge badge-success">Active</span>
															<?php endif; ?>
														<?php else: ?>
															<span class="badge badge-danger">Inactive</span>
														<?php endif; ?>
													</td>
												</tr>
											<?php endforeach; ?>
										<?php else: ?>
											<tr>
												<td colspan="9" class="text-center">No subscriptions found</td>
											</tr>
										<?php endif; ?>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>
		<!-- /.content -->
	</div>
</div>

<!-- Add Subscription Modal -->
<div class="modal fade" id="addSubscriptionModal" tabindex="-1" role="dialog" aria-labelledby="addSubscriptionModalLabel">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="addSubscriptionModalLabel">Add Subscription to User</h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<form id="addSubscriptionForm">
					<div class="form-group">
						<label for="user_search">Search User (Email, Name, or User ID)</label>
						<input type="text" class="form-control" id="user_search" placeholder="Start typing to search..." autocomplete="off">
						<div id="user_search_results" class="list-group" style="display: none; max-height: 200px; overflow-y: auto; margin-top: 5px;"></div>
						<input type="hidden" id="selected_user_id" name="user_id">
						<div id="selected_user_info" style="margin-top: 10px; display: none;">
							<div class="alert alert-info">
								<strong>Selected User:</strong> <span id="selected_user_name"></span><br>
								<small id="selected_user_email"></small>
							</div>
						</div>
					</div>
					<div class="form-group">
						<label for="subscription_plan">Subscription Plan</label>
						<select class="form-control" id="subscription_plan" name="plan_id" required>
							<option value="">Select a plan...</option>
							<?php foreach($all_plans as $plan): ?>
								<option value="<?php echo $plan['plan_id']; ?>">
									<?php echo htmlspecialchars($plan['plan_name']); ?> - ₦<?php echo number_format($plan['monthly_price'], 2); ?>/month
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="form-group">
						<label for="subscription_duration">Duration (Months)</label>
						<input type="number" class="form-control" id="subscription_duration" name="duration_months" min="1" value="1" required>
					</div>
					<div id="subscription_summary" style="display: none; margin-top: 15px;">
						<div class="alert alert-info">
							<strong>Subscription Summary:</strong><br>
							<span id="summary_text"></span>
						</div>
					</div>
				</form>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
				<button type="button" class="btn btn-success" id="submitSubscriptionBtn">Create Subscription</button>
			</div>
		</div>
	</div>
</div>

<!-- /.content-wrapper -->
<?php
require_once('../assets/auth/footer.php');
?>

