<?php  
  // Start session and get user data before header
  require_once'../asset/php/User.php';
  require_once'../asset/php/Associate.php';
  $associate_helper = new Associate();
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
    
    if ($action == "get-dashboard") {
      $result = $associate_helper->getDashboardData($user_id);
      echo json_encode($result);
      exit;
    }
    
    if ($action == "request-withdrawal") {
      $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
      $result = $associate_helper->requestWithdrawal($user_id, $amount);
      echo json_encode($result);
      exit;
    }
  }
  
  // Include header after action handling to prevent output before JSON
  require_once'inc/header.php';
  
  // Get associate dashboard data
  $dashboard_data = $associate_helper->getDashboardData($user_id);
  $is_associate = !$dashboard_data['error'];
  
  if (!$is_associate) {
    // Redirect to opt-in page if not an associate
    header("Location: " . $auth->generate_url('become-an-associate'));
    exit;
  }
  
  $associate = $dashboard_data['associate'];
  $stats = $dashboard_data['stats'];
  $recent_referrals = $dashboard_data['recent_referrals'];
  $recent_earnings = $dashboard_data['recent_earnings'];
  $withdrawals = $dashboard_data['withdrawals'];
?>
<div class="wrapper">

	<div class="preloader"></div>

  <?php
    $nav_associates = ' active';
    $sidebar_associates = ' -is-active';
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
                <h2>Mubbi Associates</h2>
                <p class="para">Manage your referrals, track earnings, and request withdrawals.</p>
              </div>
            </div>
          </div>
          
          <?php if (isset($_GET['success'])): ?>
          <div class="row">
            <div class="col-lg-12">
              <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Success!</strong> <?php echo isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : 'Operation completed successfully.'; ?>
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
          
          <!-- Statistics Cards -->
          <div class="row">
            <div class="col-lg-3 col-md-6">
              <div class="dashboard_product_list account_user_deails">
                <div class="card">
                  <div class="card-body text-center">
                    <h3 class="text-primary"><?php echo number_format($stats['total_referrals']); ?></h3>
                    <p class="text-muted mb-0">Total Referrals</p>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="dashboard_product_list account_user_deails">
                <div class="card">
                  <div class="card-body text-center">
                    <h3 class="text-success">₦<?php echo number_format($stats['total_earnings'], 2); ?></h3>
                    <p class="text-muted mb-0">Total Earnings</p>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="dashboard_product_list account_user_deails">
                <div class="card">
                  <div class="card-body text-center">
                    <h3 class="text-info">₦<?php echo number_format($stats['available_balance'], 2); ?></h3>
                    <p class="text-muted mb-0">Available Balance</p>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="dashboard_product_list account_user_deails">
                <div class="card">
                  <div class="card-body text-center">
                    <h3 class="text-warning">₦<?php echo number_format($stats['total_withdrawn'], 2); ?></h3>
                    <p class="text-muted mb-0">Total Withdrawn</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Referral Link Section -->
          <div class="row mt30">
            <div class="col-lg-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="card">
                  <div class="card-header">
                    <h5 class="mb-0"><i class="fa fa-link"></i> Your Referral Link</h5>
                  </div>
                  <div class="card-body">
                    <div class="input-group">
                      <input type="text" class="form-control" id="referralLink" value="<?php echo htmlspecialchars($associate['referral_link']); ?>" readonly>
                      <button class="btn btn-thm" type="button" onclick="copyReferralLink()"><i class="fa fa-copy"></i> Copy Link</button>
                    </div>
                    <p class="text-muted mt-2 mb-0"><small>Share this link with others. When they register and purchase a subscription, you earn <?php echo number_format($associate['commission_percentage'], 0); ?>% commission!</small></p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tabs Section -->
          <div class="row mt30">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="ui_kit_tab">
                  <ul class="nav nav-pills" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                      <button class="nav-link active" id="referrals-tab" data-bs-toggle="pill" data-bs-target="#referrals" type="button" role="tab"><i class="fa fa-users"></i>&nbsp; REFERRALS</button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="earnings-tab" data-bs-toggle="pill" data-bs-target="#earnings" type="button" role="tab"><i class="fa fa-money-bill"></i>&nbsp; EARNINGS</button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="withdrawals-tab" data-bs-toggle="pill" data-bs-target="#withdrawals" type="button" role="tab"><i class="fa fa-bank"></i>&nbsp; WITHDRAWALS</button>
                    </li>
                  </ul>
                  
                  <div class="tab-content" id="pills-tabContent">
                    <!-- Referrals Tab -->
                    <div class="tab-pane fade show active" id="referrals" role="tabpanel">
                      <div class="row mt30">
                        <div class="col-lg-12">
                          <div class="table-responsive">
                            <table class="table table-striped">
                              <thead>
                                <tr>
                                  <th>#</th>
                                  <th>User Name</th>
                                  <th>Email</th>
                                  <th>Date Referred</th>
                                </tr>
                              </thead>
                              <tbody>
                                <?php if (count($recent_referrals) > 0): ?>
                                  <?php foreach ($recent_referrals as $index => $referral): ?>
                                    <tr>
                                      <td><?php echo $index + 1; ?></td>
                                      <td><?php echo htmlspecialchars(($referral['first_name'] ?? '') . ' ' . ($referral['last_name'] ?? 'N/A')); ?></td>
                                      <td><?php echo htmlspecialchars($referral['email'] ?? 'N/A'); ?></td>
                                      <td><?php echo date('M d, Y', $referral['created_at']); ?></td>
                                    </tr>
                                  <?php endforeach; ?>
                                <?php else: ?>
                                  <tr>
                                    <td colspan="4" class="text-center text-muted">No referrals yet. Share your link to start earning!</td>
                                  </tr>
                                <?php endif; ?>
                              </tbody>
                            </table>
                          </div>
                        </div>
                      </div>
                    </div>
                    
                    <!-- Earnings Tab -->
                    <div class="tab-pane fade" id="earnings" role="tabpanel">
                      <div class="row mt30">
                        <div class="col-lg-12">
                          <div class="table-responsive">
                            <table class="table table-striped">
                              <thead>
                                <tr>
                                  <th>#</th>
                                  <th>Referred User</th>
                                  <th>Subscription Amount</th>
                                  <th>Commission (<?php echo number_format($associate['commission_percentage'], 0); ?>%)</th>
                                  <th>Status</th>
                                  <th>Date</th>
                                </tr>
                              </thead>
                              <tbody>
                                <?php if (count($recent_earnings) > 0): ?>
                                  <?php foreach ($recent_earnings as $index => $earning): ?>
                                    <tr>
                                      <td><?php echo $index + 1; ?></td>
                                      <td><?php echo htmlspecialchars(($earning['first_name'] ?? '') . ' ' . ($earning['last_name'] ?? 'N/A')); ?></td>
                                      <td>₦<?php echo number_format($earning['subscription_amount'], 2); ?></td>
                                      <td>₦<?php echo number_format($earning['commission_amount'], 2); ?></td>
                                      <td>
                                        <?php 
                                          $status_labels = [1 => '<span class="badge bg-warning">Pending</span>', 2 => '<span class="badge bg-success">Confirmed</span>', 3 => '<span class="badge bg-danger">Cancelled</span>'];
                                          echo $status_labels[$earning['status']] ?? '<span class="badge bg-secondary">Unknown</span>';
                                        ?>
                                      </td>
                                      <td><?php echo date('M d, Y', $earning['created_at']); ?></td>
                                    </tr>
                                  <?php endforeach; ?>
                                <?php else: ?>
                                  <tr>
                                    <td colspan="6" class="text-center text-muted">No earnings yet. Start referring users to earn commissions!</td>
                                  </tr>
                                <?php endif; ?>
                              </tbody>
                            </table>
                          </div>
                        </div>
                      </div>
                    </div>
                    
                    <!-- Withdrawals Tab -->
                    <div class="tab-pane fade" id="withdrawals" role="tabpanel">
                      <div class="row mt30">
                        <div class="col-lg-6">
                          <div class="card">
                            <div class="card-header">
                              <h5 class="mb-0"><i class="fa fa-bank"></i> Request Withdrawal</h5>
                            </div>
                            <div class="card-body">
                              <p class="text-muted">Available Balance: <strong>₦<?php echo number_format($stats['available_balance'], 2); ?></strong></p>
                              <p class="text-muted">Minimum Withdrawal: <strong>₦<?php echo number_format($stats['min_withdrawal'], 2); ?></strong></p>
                              <p class="text-muted">Processing Time: <strong>2 business days</strong></p>
                              
                              <form id="withdrawalForm">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                                <div class="form-group">
                                  <label>Amount (₦)</label>
                                  <input type="number" name="amount" class="form-control" step="0.01" min="<?php echo $stats['min_withdrawal']; ?>" max="<?php echo $stats['available_balance']; ?>" required>
                                </div>
                                <button type="submit" class="btn btn-thm mt10" <?php echo $stats['available_balance'] < $stats['min_withdrawal'] ? 'disabled' : ''; ?>>
                                  Request Withdrawal
                                </button>
                                <?php if ($stats['available_balance'] < $stats['min_withdrawal']): ?>
                                  <p class="text-danger mt-2"><small>You need at least ₦<?php echo number_format($stats['min_withdrawal'], 2); ?> to request a withdrawal.</small></p>
                                <?php endif; ?>
                              </form>
                            </div>
                          </div>
                        </div>
                        <div class="col-lg-6">
                          <div class="card">
                            <div class="card-header">
                              <h5 class="mb-0"><i class="fa fa-history"></i> Withdrawal History</h5>
                            </div>
                            <div class="card-body">
                              <div class="table-responsive">
                                <table class="table table-sm">
                                  <thead>
                                    <tr>
                                      <th>Amount</th>
                                      <th>Status</th>
                                      <th>Date</th>
                                    </tr>
                                  </thead>
                                  <tbody>
                                    <?php if (count($withdrawals) > 0): ?>
                                      <?php foreach ($withdrawals as $withdrawal): ?>
                                        <tr>
                                          <td>₦<?php echo number_format($withdrawal['amount'], 2); ?></td>
                                          <td>
                                            <?php 
                                              $status_labels = [1 => '<span class="badge bg-warning">Pending</span>', 2 => '<span class="badge bg-info">Processing</span>', 3 => '<span class="badge bg-success">Completed</span>', 4 => '<span class="badge bg-danger">Cancelled</span>'];
                                              echo $status_labels[$withdrawal['status']] ?? '<span class="badge bg-secondary">Unknown</span>';
                                            ?>
                                          </td>
                                          <td><?php echo date('M d, Y', $withdrawal['requested_at']); ?></td>
                                        </tr>
                                      <?php endforeach; ?>
                                    <?php else: ?>
                                      <tr>
                                        <td colspan="3" class="text-center text-muted">No withdrawal requests yet</td>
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
  </div>
</div>

<?php require_once'inc/footer.php'; ?>

<script>
function copyReferralLink() {
    var linkInput = document.getElementById('referralLink');
    linkInput.select();
    linkInput.setSelectionRange(0, 99999); // For mobile devices
    
    try {
        document.execCommand('copy');
        Swal.fire({
            type: 'success',
            title: 'Copied!',
            text: 'Referral link copied to clipboard',
            timer: 2000,
            showConfirmButton: false
        });
    } catch (err) {
        Swal.fire({
            type: 'error',
            title: 'Error',
            text: 'Failed to copy link. Please copy manually.'
        });
    }
}

$(document).ready(function() {
    $('#withdrawalForm').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        var btn = $(this).find('button[type="submit"]');
        var originalText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
        
        $.ajax({
            url: site.url + '/en/vendor/associates?action=request-withdrawal',
            type: 'POST',
            data: formData,
            dataType: 'JSON',
            success: function(response) {
                if (response.error) {
                    Swal.fire({
                        type: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to submit withdrawal request'
                    });
                    btn.prop('disabled', false).html(originalText);
                } else {
                    Swal.fire({
                        type: 'success',
                        title: 'Success!',
                        text: response.message || 'Withdrawal request submitted successfully',
                        confirmButtonText: 'OK'
                    }).then(function() {
                        window.location.reload();
                    });
                }
            },
            error: function() {
                Swal.fire({
                    type: 'error',
                    title: 'Error',
                    text: 'An error occurred. Please try again.'
                });
                btn.prop('disabled', false).html(originalText);
            }
        });
    });
});
</script>