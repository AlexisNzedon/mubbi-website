<?php  
  // Start session and get user data before header
  require_once'../asset/php/User.php';
  require_once'../asset/php/Subscription.php';
  $subscription_helper = new Subscription();
  $user_data = $authed->userData();
  
  if (!$user_data) {
    header("Location: " . $auth->generate_url('log-in'));
    exit;
  }
  
  $user_id = $user_data["unique_id"];
  
  // Handle POST actions (API endpoints) - must be before header to prevent output
  if (isset($_REQUEST["action"]) && isset($_POST['csrf_token']) && $auth->validateToken($_POST['csrf_token'])) {
    // Set JSON header
    header('Content-Type: application/json');
    
    $action = $_REQUEST["action"];
    
    if ($action == "get-plans") {
      $plans = $subscription_helper->getPlans($user_id);
      echo json_encode(array(
        'error' => false,
        'plans' => $plans,
        'has_active_subscription' => ($subscription_helper->getUserActiveSubscription($user_id) !== false)
      ));
      exit;
    }
    
    if ($action == "get-user-subscription") {
      $subscription = $subscription_helper->getUserActiveSubscription($user_id);
      if ($subscription !== false) {
        $is_valid = ($subscription['end_date'] === null || $subscription['end_date'] > time());
        echo json_encode(array(
          'error' => false,
          'has_subscription' => true,
          'subscription' => array(
            'subscription_id' => $subscription['subscription_id'],
            'plan_id' => $subscription['plan_id'],
            'plan_name' => $subscription['plan_name'],
            'duration_months' => (int)$subscription['duration_months'],
            'original_price' => (float)$subscription['original_price'],
            'discount_percentage' => (float)$subscription['discount_percentage'],
            'final_price' => (float)$subscription['final_price'],
            'start_date' => (int)$subscription['start_date'],
            'end_date' => $subscription['end_date'] ? (int)$subscription['end_date'] : null,
            'is_valid' => $is_valid,
            'unpublish_access' => (int)$subscription['unpublish_access'] == 1,
            'video_upload' => (int)$subscription['video_upload'] == 1,
            'num_businesses' => (int)$subscription['num_businesses'],
            'num_shops' => (int)$subscription['num_shops'],
            'max_products' => (int)$subscription['max_products'],
            'max_images' => isset($subscription['max_images']) ? (int)$subscription['max_images'] : 10
          )
        ));
      } else {
        echo json_encode(array(
          'error' => false,
          'has_subscription' => false
        ));
      }
      exit;
    }
    
    if ($action == "calculate-price") {
      $plan_id = isset($_POST['plan_id']) ? $_POST['plan_id'] : '';
      $duration_months = isset($_POST['duration_months']) ? intval($_POST['duration_months']) : 1;
      
      $result = $subscription_helper->calculatePrice($plan_id, $duration_months);
      echo json_encode($result);
      exit;
    }
    
    if ($action == "initialize-payment") {
      $plan_id = isset($_POST['plan_id']) ? $_POST['plan_id'] : '';
      $duration_months = isset($_POST['duration_months']) ? intval($_POST['duration_months']) : 1;
      $email = isset($_POST['email']) ? $_POST['email'] : $user_data['email'];
      
      $result = $subscription_helper->initializePayment($user_id, $plan_id, $duration_months, $email);
      echo json_encode($result);
      exit;
    }
    
    if ($action == "verify-payment") {
      $reference = isset($_POST['reference']) ? $_POST['reference'] : '';
      
      $result = $subscription_helper->verifyPayment($reference);
      echo json_encode($result);
      exit;
    }
    
    if ($action == "get-subscription-history") {
      $history = $subscription_helper->getSubscriptionHistory($user_id);
      echo json_encode(array(
        'error' => false,
        'subscriptions' => $history
      ));
      exit;
    }
    
    if ($action == "get-payment-url") {
      $subscription_id = isset($_POST['subscription_id']) ? $_POST['subscription_id'] : '';
      $result = $subscription_helper->getPaymentUrl($subscription_id);
      echo json_encode($result);
      exit;
    }
  }
  
  // Include header after action handling to prevent output before JSON
  require_once'inc/header.php';
  
  // Get current subscription and usage stats
  $current_subscription = $subscription_helper->getUserActiveSubscription($user_id);
  $has_active_subscription = ($current_subscription !== false);
  $usage_stats = $subscription_helper->getUsageStats($user_id);
  $plans = $subscription_helper->getPlans($user_id);
  $subscription_history = $subscription_helper->getSubscriptionHistory($user_id);
  
  // If no active subscription, mark the free/basic plan as current
  if (!$has_active_subscription) {
    foreach ($plans as &$plan) {
      // Check if this is the free plan (PLAN-BASIC or PLAN-STARTER with 0 price)
      if (($plan['plan_id'] == 'PLAN-BASIC' || $plan['plan_id'] == 'PLAN-STARTER') && $plan['monthly_price'] == 0) {
        $plan['is_current_plan'] = true;
        break;
      }
    }
    unset($plan); // Break reference
  }
  
  // Calculate limits
  $limits = $subscription_helper->getDefaultPlanLimits();
  if ($current_subscription !== false) {
    $limits = array(
      'num_businesses' => (int)$current_subscription['num_businesses'],
      'num_shops' => (int)$current_subscription['num_shops'],
      'max_products' => (int)$current_subscription['max_products'],
      'plan_name' => $current_subscription['plan_name']
    );
  } else {
    // Use the free plan name if no subscription
    foreach ($plans as $plan) {
      if (($plan['plan_id'] == 'PLAN-BASIC' || $plan['plan_id'] == 'PLAN-STARTER') && $plan['monthly_price'] == 0) {
        $limits['plan_name'] = $plan['plan_name'];
        break;
      }
    }
  }
?>
<script src="<?php echo $setting->file_url('asset/js/types.js'); ?>"></script>
<div class="wrapper">

	<div class="preloader"></div>

  <?php
    $nav_subscription = ' active';
    $sidebar_subscription = ' -is-active';
    require_once'inc/nav.php';
  ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php
        require_once'inc/sidebar.php';
      ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb30">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Subscription</h2>
                <p class="para">Manage your subscription plan and view usage statistics.</p>
              </div>
            </div>
          </div>
          
          <?php if (isset($_GET['success'])): ?>
          <div class="row">
            <div class="col-lg-12">
              <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Success!</strong> <?php echo isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : 'Subscription activated successfully.'; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            </div>
          </div>
          <?php endif; ?>
          
          <?php if (isset($_GET['error'])): ?>
          <div class="row">
            <div class="col-lg-12">
              <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> <?php echo isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : 'An error occurred.'; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            </div>
          </div>
          <?php endif; ?>
          
          <!-- Mubbi Associates Promotional Card -->
          <?php 
            require_once'../asset/php/Associate.php';
            $associate_check = new Associate();
            $user_associate = $associate_check->getAssociateByUserId($user_id);
            if ($user_data["acc_type"] == 'business' && $user_associate === false):
          ?>
          <div class="row mb30">
            <div class="col-lg-12">
              <div class="card" style="background: linear-gradient(135deg, #041E42 0%, #F5C34B 100%); border: none;">
                <div class="card-body" style="color: white;">
                  <div class="row align-items-center">
                    <div class="col-md-8">
                      <h5 class="mb-2" style="color: white;"><i class="fa fa-handshake"></i> Become a Mubbi Associate</h5>
                      <p class="mb-0" style="font-size: 14px; color: white;">Earn <?php echo number_format($associate_check->getCommissionPercentage(), 0); ?>% commission when your referrals purchase subscriptions. Share your link and start earning!</p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                      <a href="<?php echo $auth->generate_url('become-an-associate'); ?>" class="btn btn-white btn-sm">Join Associates</a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <?php endif; ?>
          
          <!-- Current Subscription Status -->
          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="ui_kit_tab">
                  <ul class="nav nav-pills" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                      <button class="nav-link active" id="current-tab" data-bs-toggle="pill" data-bs-target="#current" type="button" role="tab"><i class="fa fa-info-circle"></i>&nbsp; CURRENT PLAN</button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="plans-tab" data-bs-toggle="pill" data-bs-target="#plans" type="button" role="tab"><i class="fa fa-list"></i>&nbsp; AVAILABLE PLANS</button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="history-tab" data-bs-toggle="pill" data-bs-target="#history" type="button" role="tab"><i class="fa fa-history"></i>&nbsp; HISTORY</button>
                    </li>
                  </ul>
                  
                  <div class="tab-content" id="pills-tabContent">
                    <!-- Current Plan Tab -->
                    <div class="tab-pane fade show active" id="current" role="tabpanel">
                      <div class="row mt30">
                        <div class="col-lg-12">
                          <div class="dashboard_product_list account_user_deails">
                            <div class="row">
                              <div class="col-lg-6">
                                <div class="card">
                                  <div class="card-body">
                                    <h5 class="card-title">Current Plan: <strong><?php echo htmlspecialchars($limits['plan_name']); ?></strong></h5>
                                    <?php if ($current_subscription !== false): ?>
                                      <?php 
                                        $end_date = $current_subscription['end_date'] ? (int)$current_subscription['end_date'] : null;
                                        $remaining_days = null;
                                        if ($end_date && $end_date > time()) {
                                          $remaining_days = ceil(($end_date - time()) / (24 * 60 * 60));
                                        }
                                      ?>
                                      <?php if ($remaining_days !== null): ?>
                                        <p class="text-muted">Expires in: <strong><?php echo $remaining_days; ?> days</strong></p>
                                      <?php else: ?>
                                        <p class="text-success"><strong>Active</strong></p>
                                      <?php endif; ?>
                                    <?php else: ?>
                                      <p class="text-muted">You are on the free Starter plan</p>
                                    <?php endif; ?>
                                  </div>
                                </div>
                              </div>
                              <div class="col-lg-6">
                                <div class="card">
                                  <div class="card-body">
                                    <h5 class="card-title">Usage Statistics</h5>
                                    <?php if ($usage_stats !== false): ?>
                                      <p><strong>Businesses:</strong> <?php echo $usage_stats['businesses']; ?> / <?php echo $limits['num_businesses'] == 999999 ? 'Unlimited' : $limits['num_businesses']; ?></p>
                                      <div class="progress mb-2" style="height: 20px;">
                                        <?php 
                                          $business_percent = $limits['num_businesses'] == 999999 ? 0 : min(100, ($usage_stats['businesses'] / $limits['num_businesses']) * 100);
                                        ?>
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $business_percent; ?>%" aria-valuenow="<?php echo $business_percent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                      </div>
                                      
                                      <p><strong>Shops:</strong> <?php echo $usage_stats['shops']; ?> / <?php echo $limits['num_shops'] == 999999 ? 'Unlimited' : $limits['num_shops']; ?></p>
                                      <div class="progress mb-2" style="height: 20px;">
                                        <?php 
                                          $shop_percent = $limits['num_shops'] == 999999 ? 0 : min(100, ($usage_stats['shops'] / $limits['num_shops']) * 100);
                                        ?>
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $shop_percent; ?>%" aria-valuenow="<?php echo $shop_percent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                      </div>
                                      
                                      <p><strong>Products:</strong> <?php echo $usage_stats['products']; ?> / <?php echo $limits['max_products'] == 999999 ? 'Unlimited' : $limits['max_products']; ?></p>
                                      <div class="progress mb-2" style="height: 20px;">
                                        <?php 
                                          $product_percent = $limits['max_products'] == 999999 ? 0 : min(100, ($usage_stats['products'] / $limits['max_products']) * 100);
                                        ?>
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $product_percent; ?>%" aria-valuenow="<?php echo $product_percent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                      </div>
                                    <?php endif; ?>
                                  </div>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                    
                    <!-- Available Plans Tab -->
                    <div class="tab-pane fade" id="plans" role="tabpanel">
                      <div class="row mt30">
                        <?php foreach ($plans as $plan): ?>
                        <div class="col-lg-3 col-md-6 mb-4">
                          <div class="card h-100 position-relative <?php echo $plan['is_current_plan'] ? 'border-primary' : ''; ?>" style="overflow: hidden;">
                            <?php if ($plan['is_current_plan']): ?>
                              <div class="position-absolute" style="top: 15px; right: -35px; background: #28a745; color: white; padding: 5px 40px; transform: rotate(45deg); font-size: 12px; font-weight: bold; z-index: 10; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">ACTIVE</div>
                            <?php endif; ?>
                            <div class="card-body">
                              <h5 class="card-title"><?php echo htmlspecialchars($plan['plan_name']); ?></h5>
                              <h3 class="text-primary">
                                <?php if ($plan['contact_support_pricing']): ?>
                                  Contact Support
                                <?php else: ?>
                                  ₦<?php echo number_format($plan['monthly_price'], 2); ?>/mo
                                <?php endif; ?>
                              </h3>
                              <ul class="list-unstyled">
                                <li><i class="fa fa-check text-success"></i> <?php echo $plan['num_businesses'] == 999999 ? 'Unlimited' : $plan['num_businesses']; ?> Businesses</li>
                                <li><i class="fa fa-check text-success"></i> <?php echo $plan['num_shops'] == 999999 ? 'Unlimited' : $plan['num_shops']; ?> Shops</li>
                                <li><i class="fa fa-check text-success"></i> <?php echo $plan['max_products'] == 999999 ? 'Unlimited' : $plan['max_products']; ?> Products</li>
                                <li><i class="fa <?php echo $plan['unpublish_access'] ? 'fa-check text-success' : 'fa-times text-danger'; ?>"></i> Unpublish Access</li>
                                <li><i class="fa <?php echo $plan['video_upload'] ? 'fa-check text-success' : 'fa-times text-danger'; ?>"></i> Video Upload</li>
                              </ul>
                              <?php 
                                $is_free_plan = (($plan['plan_id'] == 'PLAN-BASIC' || $plan['plan_id'] == 'PLAN-STARTER') && $plan['monthly_price'] == 0);
                                if ($plan['is_current_plan']): 
                              ?>
                                <?php if ($is_free_plan && !$has_active_subscription): ?>
                                  <button class="btn btn-success w-100" disabled>Select</button>
                                <?php else: ?>
                                  <button class="btn btn-secondary w-100" disabled>Current Plan</button>
                                <?php endif; ?>
                              <?php elseif ($plan['is_downgrade']): ?>
                                <button class="btn btn-secondary w-100" disabled title="Cannot downgrade from your current plan">Downgrade Not Allowed</button>
                              <?php elseif ($is_free_plan && !$has_active_subscription): ?>
                                <button class="btn btn-success w-100" disabled>Select</button>
                              <?php elseif ($is_free_plan && $has_active_subscription): ?>
                                <button class="btn btn-secondary w-100" disabled>Select</button>
                              <?php elseif (!$plan['contact_support_pricing']): ?>
                                <button class="btn btn-primary w-100 upgrade-plan-btn" data-plan-id="<?php echo htmlspecialchars($plan['plan_id']); ?>" data-plan-name="<?php echo htmlspecialchars($plan['plan_name']); ?>" data-monthly-price="<?php echo $plan['monthly_price']; ?>" data-discounts='<?php echo json_encode($plan['discounts']); ?>'>Upgrade</button>
                              <?php else: ?>
                                <a href="<?php echo $auth->generate_url('en/vendor/contact-support'); ?>" class="btn btn-secondary w-100">Contact Support</a>
                              <?php endif; ?>
                            </div>
                          </div>
                        </div>
                        <?php endforeach; ?>
                      </div>
                    </div>
                    
                    <!-- History Tab -->
                    <div class="tab-pane fade" id="history" role="tabpanel">
                      <div class="row mt30">
                        <div class="col-lg-12">
                          <div class="table-responsive">
                            <table class="table table-striped">
                              <thead>
                                <tr>
                                  <th>Plan</th>
                                  <th>Duration</th>
                                  <th>Price</th>
                                  <th>Start Date</th>
                                  <th>End Date</th>
                                  <th>Status</th>
                                  <th>Action</th>
                                </tr>
                              </thead>
                              <tbody>
                                <?php if (count($subscription_history) > 0): ?>
                                  <?php foreach ($subscription_history as $sub): ?>
                                    <tr>
                                      <td><?php echo htmlspecialchars($sub['plan_name']); ?></td>
                                      <td><?php echo $sub['duration_months']; ?> months</td>
                                      <td>₦<?php echo number_format($sub['final_price'], 2); ?></td>
                                      <td><?php echo $sub['start_date'] > 0 ? date('Y-m-d', $sub['start_date']) : 'N/A'; ?></td>
                                      <td><?php echo $sub['end_date'] ? date('Y-m-d', $sub['end_date']) : 'Unlimited'; ?></td>
                                      <td>
                                        <?php if ($sub['is_active']): ?>
                                          <span class="badge bg-success">Active</span>
                                        <?php elseif ($sub['is_pending']): ?>
                                          <span class="badge bg-warning">Pending Payment</span>
                                          <?php if ($sub['payment_time_remaining'] !== null && $sub['payment_time_remaining'] > 0): ?>
                                            <br><small class="text-muted" id="time-remaining-<?php echo htmlspecialchars($sub['subscription_id']); ?>" data-expiry-time="<?php echo $sub['payment_expiry_time']; ?>"></small>
                                          <?php elseif ($sub['payment_time_remaining'] === 0): ?>
                                            <br><small class="text-danger">Payment Expired</small>
                                          <?php endif; ?>
                                        <?php else: ?>
                                          <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                      </td>
                                      <td>
                                        <?php if ($sub['is_pending'] && $sub['payment_time_remaining'] !== null && $sub['payment_time_remaining'] > 0): ?>
                                          <button class="btn btn-sm btn-primary pay-now-btn" data-subscription-id="<?php echo htmlspecialchars($sub['subscription_id']); ?>">Pay Now</button>
                                        <?php elseif ($sub['is_pending'] && $sub['payment_time_remaining'] === 0): ?>
                                          <span class="text-muted">Expired</span>
                                        <?php else: ?>
                                          <span class="text-muted">-</span>
                                        <?php endif; ?>
                                      </td>
                                    </tr>
                                  <?php endforeach; ?>
                                <?php else: ?>
                                  <tr>
                                    <td colspan="7" class="text-center">No subscription history found</td>
                                  </tr>
                                <?php endif; ?>
                              </tbody>
                            </table>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Upgrade Modal -->
<div class="modal fade" id="upgradeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Upgrade to <span id="modal-plan-name"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="upgradeForm">
          <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
          <input type="hidden" name="action" value="initialize-payment">
          <input type="hidden" name="plan_id" id="modal-plan-id">
          
          <div class="mb-3">
            <label for="duration" class="form-label">Select Duration</label>
            <select class="form-select" id="duration" name="duration_months" required>
              <option value="1">1 Month</option>
              <option value="3">3 Months <span id="discount-3"></span></option>
              <option value="6">6 Months <span id="discount-6"></span></option>
              <option value="12">12 Months <span id="discount-12"></span></option>
            </select>
          </div>
          
          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
          </div>
          
          <div class="alert alert-info" id="price-display">
            <div class="row">
              <div class="col-12 mb-2">
                <strong>Original Price:</strong> <span id="original-price">₦0.00</span>
              </div>
              <div class="col-12 mb-2" id="discount-display" style="display: none;">
                <strong>Discount:</strong> <span id="discount-amount" class="text-success">₦0.00</span> (<span id="discount-percentage">0</span>% off)
              </div>
              <div class="col-12">
                <strong>Final Price:</strong> <span id="total-price" class="fw-bold">₦0.00</span>
              </div>
            </div>
          </div>
          
          <button type="submit" class="btn btn-primary w-100">Proceed to Payment</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once'inc/footer.php'; ?>

<script>
$(document).ready(function() {
  var currentPlanId = '';
  var currentMonthlyPrice = 0;
  var currentDiscounts = [];
  
  // Handle upgrade button click
  $('.upgrade-plan-btn').on('click', function() {
    currentPlanId = $(this).data('plan-id');
    currentMonthlyPrice = $(this).data('monthly-price');
    currentDiscounts = $(this).data('discounts');
    
    $('#modal-plan-id').val(currentPlanId);
    $('#modal-plan-name').text($(this).data('plan-name'));
    
    // Clear discount spans
    $('#discount-3, #discount-6, #discount-12').text('');
    
    // Set discounts
    if (currentDiscounts && currentDiscounts.length > 0) {
      currentDiscounts.forEach(function(discount) {
        if (discount.discount_percentage > 0) {
          $('#discount-' + discount.duration_months).text('(' + discount.discount_percentage + '% off)');
        }
      });
    }
    
    // Calculate initial price
    calculatePrice();
    
    $('#upgradeModal').modal('show');
  });
  
  // Calculate price when duration changes
  $('#duration').on('change', function() {
    calculatePrice();
  });
  
  function calculatePrice() {
    var duration = parseInt($('#duration').val());
    var monthlyPrice = currentMonthlyPrice;
    var originalPrice = monthlyPrice * duration;
    var finalPrice = originalPrice;
    var discountPercent = 0;
    var discountAmount = 0;
    
    // Check for discount
    if (currentDiscounts && currentDiscounts.length > 0) {
      var discount = currentDiscounts.find(function(d) {
        return d.duration_months == duration;
      });
      
      if (discount) {
        discountPercent = discount.discount_percentage;
        finalPrice = discount.discounted_price;
        discountAmount = originalPrice - finalPrice;
      }
    }
    
    // Update price display
    $('#original-price').text('₦' + originalPrice.toLocaleString('en-NG', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    $('#total-price').text('₦' + finalPrice.toLocaleString('en-NG', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    
    // Show/hide discount display
    if (discountPercent > 0 && discountAmount > 0) {
      $('#discount-amount').text('₦' + discountAmount.toLocaleString('en-NG', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
      $('#discount-percentage').text(discountPercent);
      $('#discount-display').show();
    } else {
      $('#discount-display').hide();
    }
  }
  
  // Handle form submission
  $('#upgradeForm').on('submit', function(e) {
    e.preventDefault();
    
    var formData = {
      action: 'initialize-payment',
      csrf_token: $('input[name="csrf_token"]').val(),
      plan_id: $('#modal-plan-id').val(),
      duration_months: $('#duration').val(),
      email: $('#email').val()
    };
    swal({ type: 'info',title:'Initializing Payment',html:'<p>Please wait while we initialize your payment...</p>',onBeforeOpen: () => { Swal.showLoading();
      $.ajax({
        type: 'POST',
        url: '<?php echo $auth->generate_url('en/vendor/subscription?action=initialize-payment'); ?>',
        data: formData,
        dataType: 'json',
        success: function(response) {
          Swal.close();
          console.log('Payment initialization response:', response);
          
          if (response && response.error) {
            Swal.fire({
              type: 'error',
              title: 'Payment Initialization Failed',
              text: response.message || 'An error occurred during payment initialization'
            });
          } else if (response && response.authorization_url) {
            // Store authorization URL in variable for use in callback
            var paymentUrl = response.authorization_url;
            console.log('Payment URL:', paymentUrl);
            
            Swal.fire({
              type: 'success',
              title: 'Payment Initialization Successful',
              text: 'Payment has been initialized. Click "Pay Now" to continue or "Cancel" to go back.',
              showCancelButton: true,
              confirmButtonText: 'Pay Now',
              cancelButtonText: 'Cancel',
              confirmButtonColor: '#28a745',
              cancelButtonColor: '#6c757d'
            }).then((result) => {
              console.log('Swal result:', result);
              console.log('isConfirmed:', result.isConfirmed);
              console.log('value:', result.value);
              
              // Check if confirm button was clicked (multiple ways to check)
              var shouldRedirect = result.isConfirmed === true || result.value === true || (result.value !== false && result.dismiss === undefined);
              
              if (shouldRedirect) {
                // Redirect to Paystack
                console.log('Redirecting to:', paymentUrl);
                // Close Swal first, then redirect
                Swal.close();
                // Use setTimeout to ensure Swal closes before redirect
                setTimeout(function() {
                  window.location.href = paymentUrl;
                }, 100);
              } else {
                // Refresh the page
                console.log('Cancelled, reloading page');
                Swal.close();
                setTimeout(function() {
                  window.location.reload();
                }, 100);
              }
            });
          } else {
            Swal.fire({
              type: 'error',
              title: 'Error',
              text: 'Invalid response from server. Please try again.'
            });
          }
        },
        error: function(xhr, status, error) {
          Swal.close();
          console.error('AJAX Error:', status, error);
          console.error('Response:', xhr.responseText);
          var errorMsg = 'An error occurred. Please try again.';
          try {
            var jsonResponse = JSON.parse(xhr.responseText);
            if (jsonResponse.message) {
              errorMsg = jsonResponse.message;
            }
          } catch(e) {
            // Not JSON, use default message
          }
          Swal.fire({
            type: 'error',
            title: 'Error',
            text: errorMsg
          });
        }
      });
    },allowOutsideClick:false
    });
  });
  
  // Handle Pay Now button in history tab
  $(document).on('click', '.pay-now-btn', function(e) {
    e.preventDefault();
    var subscriptionId = $(this).data('subscription-id');
    var $btn = $(this);
    
    Swal.fire({
      type: 'info',
      title: 'Getting Payment URL',
      html: '<p>Please wait...</p>',
      onBeforeOpen: () => {
        Swal.showLoading();
      },
      allowOutsideClick: false
    });
    
    $.ajax({
      type: 'POST',
      url: '<?php echo $auth->generate_url('en/vendor/subscription?action=get-payment-url'); ?>',
      data: {
        csrf_token: $('input[name="csrf_token"]').val(),
        subscription_id: subscriptionId
      },
      dataType: 'json',
      success: function(response) {
        Swal.close();
        
        if (response.error) {
          if (response.expired) {
            // Payment expired - remove the button and show message
            $btn.closest('tr').find('.pay-now-btn').remove();
            $btn.closest('tr').find('td:last-child').html('<span class="text-muted">Expired</span>');
            Swal.fire({
              type: 'warning',
              title: 'Payment Expired',
              text: response.message || 'This payment has expired. Please create a new subscription.',
              timer: 3000,
              showConfirmButton: false
            });
          } else {
            Swal.fire({
              type: 'error',
              title: 'Error',
              text: response.message || 'Failed to get payment URL'
            });
          }
        } else if (response.authorization_url) {
          // Open payment URL in new tab
          window.open(response.authorization_url, '_blank');
        } else {
          Swal.fire({
            type: 'error',
            title: 'Error',
            text: 'Invalid response from server'
          });
        }
      },
      error: function(xhr, status, error) {
        Swal.close();
        Swal.fire({
          type: 'error',
          title: 'Error',
          text: 'An error occurred. Please try again.'
        });
      }
    });
  });
  
  // Initialize countdown timers for pending payments
  function updateCountdownTimers() {
    $('[id^="time-remaining-"]').each(function() {
      var $elem = $(this);
      var subscriptionId = $elem.attr('id').replace('time-remaining-', '');
      var expiryTime = $elem.data('expiry-time');
      
      if (!expiryTime) {
        return;
      }
      
      var now = Math.floor(Date.now() / 1000);
      var remaining = expiryTime - now;
      
      if (remaining <= 0) {
        $elem.text('Payment Expired').removeClass('text-muted').addClass('text-danger');
        $elem.closest('tr').find('.pay-now-btn').prop('disabled', true).text('Expired');
        return;
      }
      
      var hours = Math.floor(remaining / 3600);
      var minutes = Math.floor((remaining % 3600) / 60);
      var seconds = remaining % 60;
      
      var timeStr = '';
      if (hours > 0) {
        timeStr += hours + 'h ';
      }
      if (minutes > 0 || hours > 0) {
        timeStr += minutes + 'm ';
      }
      timeStr += seconds + 's';
      
      $elem.text('Time remaining: ' + timeStr);
    });
  }
  
  // Update countdown every second
  setInterval(updateCountdownTimers, 1000);
  updateCountdownTimers(); // Initial call
});
</script>

