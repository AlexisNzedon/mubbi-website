<?php
require_once('../assets/php/SubscriptionPlans.php');

$title = 'Subscription Plans';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

$plans = $subscriptionPlans->getAllPlans();
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>Subscription Plans</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item" aria-current="page">Settings</li>
				<li class="breadcrumb-item active">Subscription Plans</li>
			</ol>
		</div>
		
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">Create New Plan</h4>
						</div>
						<div class="box-body">
							<form method="POST" id="create-plan-form">
								<input type="hidden" name="action" value="create">
								<div class="row">
									<div class="col-md-6 col-12">
										<div class="form-group">
											<label>Plan ID</label>
											<input type="text" name="plan_id" class="form-control" placeholder="PLAN-XXXXX" required>
										</div>
									</div>
									<div class="col-md-6 col-12">
										<div class="form-group">
											<label>Plan Name</label>
											<input type="text" name="plan_name" class="form-control" placeholder="e.g., Starter, Business" required>
										</div>
									</div>
									<div class="col-md-4 col-12">
										<div class="form-group">
											<label>Monthly Price (₦)</label>
											<div class="input-group">
												<input type="number" name="monthly_price" id="monthly_price" class="form-control" step="0.01" min="0" value="0" required>
												<span class="input-group-addon">
													<input type="checkbox" name="contact_support_pricing" id="contact_support_pricing" value="1" title="Contact Support for Pricing">
													<label for="contact_support_pricing" style="margin:0; font-weight:normal;">Contact Support</label>
												</span>
											</div>
										</div>
									</div>
									<div class="col-md-4 col-12">
										<div class="form-group">
											<label>Number of Businesses</label>
											<div class="input-group">
												<input type="number" name="num_businesses" id="num_businesses" class="form-control" min="1" value="1" required>
												<span class="input-group-addon">
													<input type="checkbox" id="unlimited_businesses" title="Unlimited">
													<label for="unlimited_businesses" style="margin:0; font-weight:normal;">Unlimited</label>
												</span>
											</div>
										</div>
									</div>
									<div class="col-md-4 col-12">
										<div class="form-group">
											<label>Number of Shops</label>
											<div class="input-group">
												<input type="number" name="num_shops" id="num_shops" class="form-control" min="1" value="1" required>
												<span class="input-group-addon">
													<input type="checkbox" id="unlimited_shops" title="Unlimited">
													<label for="unlimited_shops" style="margin:0; font-weight:normal;">Unlimited</label>
												</span>
											</div>
										</div>
									</div>
									<div class="col-md-4 col-12">
										<div class="form-group">
											<label>Max Products</label>
											<div class="input-group">
												<input type="number" name="max_products" id="max_products" class="form-control" min="1" value="10" required>
												<span class="input-group-addon">
													<input type="checkbox" id="unlimited_products" title="Unlimited">
													<label for="unlimited_products" style="margin:0; font-weight:normal;">Unlimited</label>
												</span>
											</div>
										</div>
									</div>
									<div class="col-md-4 col-12">
										<div class="form-group">
											<label>Unpublish Access</label>
											<select name="unpublish_access" class="form-control" required>
												<option value="0">Not Allowed</option>
												<option value="1">Allowed</option>
											</select>
										</div>
									</div>
									<div class="col-md-4 col-12">
										<div class="form-group">
											<label>Video Upload</label>
											<select name="video_upload" class="form-control" required>
												<option value="0">Not Allowed</option>
												<option value="1">Allowed</option>
											</select>
										</div>
									</div>
									<div class="col-md-4 col-12">
										<div class="form-group">
											<label>Status</label>
											<select name="status" class="form-control" required>
												<option value="1">Active</option>
												<option value="0">Inactive</option>
											</select>
										</div>
									</div>
								</div>
								<button type="submit" class="btn btn-primary">Create Plan</button>
							</form>
						</div>
					</div>
				</div>
			</div>
			
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">All Subscription Plans</h4>
							<div class="box-tools pull-right">
								<button type="button" class="btn btn-sm btn-success" id="save-order-btn" style="display:none;">
									<i class="fa fa-save"></i> Save Order
								</button>
							</div>
						</div>
						<div class="box-body">
							<div class="table-responsive">
								<table class="table table-bordered table-striped">
									<thead>
										<tr>
											<th style="width: 60px;">Order</th>
											<th>Plan ID</th>
											<th>Plan Name</th>
											<th>Monthly Price</th>
											<th>Businesses</th>
											<th>Shops</th>
											<th>Max Products</th>
											<th>Unpublish</th>
											<th>Video</th>
											<th>Status</th>
											<th>Actions</th>
										</tr>
									</thead>
									<tbody id="plans-table-body">
										<?php if($plans && count($plans) > 0): ?>
											<?php foreach($plans as $index => $plan): ?>
												<tr data-plan-id="<?php echo htmlspecialchars($plan['plan_id']); ?>" data-display-order="<?php echo isset($plan['display_order']) ? $plan['display_order'] : ($index + 1); ?>">
													<td>
														<div class="btn-group-vertical" role="group">
															<button type="button" class="btn btn-xs btn-default move-up-btn" data-index="<?php echo $index; ?>" <?php echo $index == 0 ? 'disabled' : ''; ?> title="Move Up">
																<i class="fa fa-arrow-up"></i>
															</button>
															<button type="button" class="btn btn-xs btn-default move-down-btn" data-index="<?php echo $index; ?>" <?php echo $index == count($plans) - 1 ? 'disabled' : ''; ?> title="Move Down">
																<i class="fa fa-arrow-down"></i>
															</button>
														</div>
													</td>
													<td><?php echo htmlspecialchars($plan['plan_id']); ?></td>
													<td>
														<?php echo htmlspecialchars($plan['plan_name']); ?>
														<?php if(isset($plan['contact_support_pricing']) && $plan['contact_support_pricing'] == 1): ?>
															<br><small class="text-warning"><i class="fa fa-info-circle"></i> Contact support for pricing</small>
														<?php endif; ?>
													</td>
													<td>
														<?php if(isset($plan['contact_support_pricing']) && $plan['contact_support_pricing'] == 1): ?>
															<span class="text-warning"><strong>Contact Support</strong></span>
														<?php else: ?>
															₦<?php echo number_format($plan['monthly_price'], 2); ?>
														<?php endif; ?>
													</td>
													<td><?php echo $plan['num_businesses'] == 999999 ? 'Unlimited' : $plan['num_businesses']; ?></td>
													<td><?php echo $plan['num_shops'] == 999999 ? 'Unlimited' : $plan['num_shops']; ?></td>
													<td><?php echo $plan['max_products'] == 999999 ? 'Unlimited' : $plan['max_products']; ?></td>
													<td><?php echo $plan['unpublish_access'] ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-danger">No</span>'; ?></td>
													<td><?php echo $plan['video_upload'] ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-danger">No</span>'; ?></td>
													<td><?php echo $plan['status'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>'; ?></td>
													<td>
														<button type="button" class="btn btn-sm btn-info" onclick="editPlan('<?php echo $plan['plan_id']; ?>')">Edit</button>
														<button type="button" class="btn btn-sm btn-warning" onclick="manageDiscounts('<?php echo $plan['plan_id']; ?>')">Discounts</button>
														<form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this plan?');">
															<input type="hidden" name="action" value="delete">
															<input type="hidden" name="plan_id" value="<?php echo $plan['plan_id']; ?>">
															<button type="submit" class="btn btn-sm btn-danger">Delete</button>
														</form>
													</td>
												</tr>
											<?php endforeach; ?>
										<?php else: ?>
											<tr>
												<td colspan="11" class="text-center">No plans found</td>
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

<!-- Edit Plan Modal -->
<div class="modal center-modal fade" id="editPlanModal" tabindex="-1">
	<form method="POST" id="edit-plan-form">
		<input type="hidden" name="action" value="update">
		<input type="hidden" name="plan_id" id="edit_plan_id">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Edit Subscription Plan</h5>
					<button type="button" class="close" data-dismiss="modal">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6 col-12">
							<div class="form-group">
								<label>Plan Name</label>
								<input type="text" name="plan_name" id="edit_plan_name" class="form-control" required>
							</div>
						</div>
						<div class="col-md-6 col-12">
							<div class="form-group">
								<label>Monthly Price (₦)</label>
								<div class="input-group">
									<input type="number" name="monthly_price" id="edit_monthly_price" class="form-control" step="0.01" min="0" required>
									<span class="input-group-addon">
										<input type="checkbox" name="contact_support_pricing" id="edit_contact_support_pricing" value="1" title="Contact Support for Pricing">
										<label for="edit_contact_support_pricing" style="margin:0; font-weight:normal;">Contact Support</label>
									</span>
								</div>
							</div>
						</div>
						<div class="col-md-4 col-12">
							<div class="form-group">
								<label>Number of Businesses</label>
								<div class="input-group">
									<input type="number" name="num_businesses" id="edit_num_businesses" class="form-control" min="1" required>
									<span class="input-group-addon">
										<input type="checkbox" id="edit_unlimited_businesses" title="Unlimited">
										<label for="edit_unlimited_businesses" style="margin:0; font-weight:normal;">Unlimited</label>
									</span>
								</div>
							</div>
						</div>
						<div class="col-md-4 col-12">
							<div class="form-group">
								<label>Number of Shops</label>
								<div class="input-group">
									<input type="number" name="num_shops" id="edit_num_shops" class="form-control" min="1" required>
									<span class="input-group-addon">
										<input type="checkbox" id="edit_unlimited_shops" title="Unlimited">
										<label for="edit_unlimited_shops" style="margin:0; font-weight:normal;">Unlimited</label>
									</span>
								</div>
							</div>
						</div>
						<div class="col-md-4 col-12">
							<div class="form-group">
								<label>Max Products</label>
								<div class="input-group">
									<input type="number" name="max_products" id="edit_max_products" class="form-control" min="1" required>
									<span class="input-group-addon">
										<input type="checkbox" id="edit_unlimited_products" title="Unlimited">
										<label for="edit_unlimited_products" style="margin:0; font-weight:normal;">Unlimited</label>
									</span>
								</div>
							</div>
						</div>
						<div class="col-md-4 col-12">
							<div class="form-group">
								<label>Unpublish Access</label>
								<select name="unpublish_access" id="edit_unpublish_access" class="form-control" required>
									<option value="0">Not Allowed</option>
									<option value="1">Allowed</option>
								</select>
							</div>
						</div>
						<div class="col-md-4 col-12">
							<div class="form-group">
								<label>Video Upload</label>
								<select name="video_upload" id="edit_video_upload" class="form-control" required>
									<option value="0">Not Allowed</option>
									<option value="1">Allowed</option>
								</select>
							</div>
						</div>
						<div class="col-md-4 col-12">
							<div class="form-group">
								<label>Status</label>
								<select name="status" id="edit_status" class="form-control" required>
									<option value="1">Active</option>
									<option value="0">Inactive</option>
								</select>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer modal-footer-uniform">
					<button type="button" class="btn btn-rounded btn-secondary" data-dismiss="modal">Close</button>
					<button type="submit" class="btn btn-rounded btn-primary float-right">Save changes</button>
				</div>
			</div>
		</div>
	</form>
</div>

<!-- Manage Discounts Modal -->
<div class="modal center-modal fade" id="discountsModal" tabindex="-1">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Manage Discounts - <span id="discount-plan-name"></span></h5>
				<button type="button" class="close" data-dismiss="modal">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div id="discounts-content">
					<!-- Discounts will be loaded here via AJAX -->
				</div>
				
				<hr>
				<h6>Add New Discount</h6>
				<form method="POST" id="add-discount-form">
					<input type="hidden" name="action" value="create-discount">
					<input type="hidden" name="plan_id" id="add-discount-plan-id">
					<div class="row">
						<div class="col-md-4 col-12">
							<div class="form-group">
								<label>Duration (Months)</label>
								<input type="number" name="duration_months" id="add_duration_months" class="form-control" min="1" max="12" value="3" required onchange="calculateDiscountPrice()">
							</div>
						</div>
						<div class="col-md-4 col-12">
							<div class="form-group">
								<label>Discount Percentage (%)</label>
								<input type="number" name="discount_percentage" id="add_discount_percentage" class="form-control" step="0.01" min="0" max="100" value="5" required onchange="calculateDiscountPrice()">
							</div>
						</div>
						<div class="col-md-4 col-12">
							<div class="form-group">
								<label>Discounted Price (₦)</label>
								<input type="number" name="discounted_price" id="add_discounted_price" class="form-control" step="0.01" min="0" required>
								<small class="text-muted">Auto-calculated based on monthly price and discount %</small>
							</div>
						</div>
					</div>
					<button type="button" class="btn btn-secondary" onclick="calculateDiscountPrice()">Recalculate Price</button>
					<button type="submit" class="btn btn-primary">Add Discount</button>
				</form>
			</div>
			<div class="modal-footer modal-footer-uniform">
				<button type="button" class="btn btn-rounded btn-secondary" data-dismiss="modal">Close</button>
			</div>
		</div>
	</div>
</div>

<!-- Edit Discount Modal -->
<div class="modal center-modal fade" id="editDiscountModal" tabindex="-1">
	<form method="POST" id="edit-discount-form">
		<input type="hidden" name="action" value="update-discount">
		<input type="hidden" name="discount_id" id="edit_discount_id">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Edit Discount</h5>
					<button type="button" class="close" data-dismiss="modal">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6 col-12">
							<div class="form-group">
								<label>Duration (Months)</label>
								<input type="number" name="duration_months" id="edit_duration_months" class="form-control" min="1" max="12" required>
							</div>
						</div>
						<div class="col-md-6 col-12">
							<div class="form-group">
								<label>Discount Percentage (%)</label>
								<input type="number" name="discount_percentage" id="edit_discount_percentage" class="form-control" step="0.01" min="0" max="100" required>
							</div>
						</div>
						<div class="col-md-6 col-12">
							<div class="form-group">
								<label>Discounted Price (₦)</label>
								<input type="number" name="discounted_price" id="edit_discounted_price" class="form-control" step="0.01" min="0" required>
							</div>
						</div>
						<div class="col-md-6 col-12">
							<div class="form-group">
								<label>Status</label>
								<select name="status" id="edit_discount_status" class="form-control" required>
									<option value="1">Active</option>
									<option value="0">Inactive</option>
								</select>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer modal-footer-uniform">
					<button type="button" class="btn btn-rounded btn-secondary" data-dismiss="modal">Close</button>
					<button type="submit" class="btn btn-rounded btn-primary float-right">Save changes</button>
				</div>
			</div>
		</div>
	</form>
</div>


<style>
.input-group-addon {
    padding: 6px 12px;
    font-size: 14px;
    font-weight: normal;
    line-height: 1;
    color: #555;
    text-align: center;
    background-color: #eee;
    border: 1px solid #ccc;
    border-left: 0;
}
.input-group-addon input[type="checkbox"] {
    margin-right: 5px;
    margin-top: 0;
    vertical-align: middle;
}
.input-group-addon label {
    margin-bottom: 0;
    cursor: pointer;
}
</style>

<!-- /.content-wrapper -->
<?php
require_once('../assets/auth/footer.php');
?>

