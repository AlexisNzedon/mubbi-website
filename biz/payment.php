<?php
  require_once'inc/header.php';
?>
<script src="<?php echo $setting->file_url('asset/js/types.js'); ?>"></script>
<div class="wrapper">

	<div class="preloader"></div>

  <?php
    $nav_payment = ' active';
    $sidebar_payment = ' -is-active';
    require_once'inc/nav.php';

    $bizs = $authed->getData('table','tbl_business WHERE user="'.$user_data["unique_id"].'" AND status<>3 AND status<>4');
    $methods = $authed->getData('table','tbl_payment_methods WHERE user="'.$user_data["unique_id"].'" AND status<>3 ORDER BY created DESC');
  ?>

  <!-- Body Ovelay Behind Sidebar -->
  <div class="hiddenbar-body-ovelay" style="z-index:100!important;"></div>

  <!-- Shop Hiddn SideBar -->
  <div class="editmethod-hidden-sbar" style="z-index:101!important;">
     <div class="hsidebar-header">
        <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
        <h4 class="title">Edit Payment Method</h4>
     </div>
     <div class="hsidebar-content">
        <div class="log_reg_form sidebar_area" style="padding:20px;">
           <div class="login_form">
              <form id="editMethod">
                <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                <input type="hidden" hidden style="display:none;" name="type" value="bank">
                <input type="hidden" hidden style="display:none;" name="method">
                <input type="hidden" hidden style="display:none;" name="idcnt">
                <p class="mb20">
                  Note: Special characters are not allowed.
                  <br>
                  Fields with <span class="text-thm3">*</span> are required.
                </p>
                
                <div class="ui_kit_select_search mb15">
                  <h5 class="short_code_title">Bank Name <span class="text-thm3">*</span></h5>
                  <div class="search_select_box">
                    <select name="bank" class="selectpicker" data-live-search="true" data-width="100%" required>
                      <option value="">Select bank name</option>
                      <?php
                        $banks = $auth->getData('table','tbl_banks');
                        if ($banks !== false) {
                          foreach ($banks as $bank) {
                      ?>
                      <option value="<?php echo $bank['bank_code']; ?>" data-tokens="<?php echo strtolower($bank['bank_name'] ?? ''); ?>"><?php echo $bank['bank_name']; ?></option>
                      <?php } } ?>
                    </select>
                  </div>
                </div>

                <div class="form-group mb5">
                  <label class="form-label">Account Number <span class="text-thm3">*</span></label>
                  <input type="text" name="acc_number" class="form-control number-only" placeholder="Enter account number" required>
                </div>

                <div class="form-group mb5">
                  <label class="form-label">Account Name <span class="text-thm3">*</span></label>
                  <input type="text" name="acc_name" class="form-control" placeholder="Enter account name" required>
                </div>

                 <button type="submit" class="btn btn-log btn-thm mt20"><i class="fa fa-check-circle"></i>&nbsp; Save Changes</button>
              </form>
           </div>
        </div>
     </div>
  </div>
  <!--End Shop Hiddn SideBar -->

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
                <h2>Payment Method</h2>
                <p class="para">Create payment methods. Manage how you get paid.</p>
              </div>
            </div>
          </div>
          
          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="ui_kit_tab"> 
                  <!-- nav Pills Nav List Start -->
                  <ul class="nav nav-pills" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                      <button class="nav-link active" id="payment-tab" data-bs-toggle="pill" data-bs-target="#payment" type="button" role="tab" aria-controls="payment" aria-selected="true"><i class="fa fa-hamburger"></i>&nbsp; PAYMENT METHODS</button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="add-tab" data-bs-toggle="pill" data-bs-target="#add" type="button" role="tab" aria-controls="add" aria-selected="false"><i class="fa fa-plus-circle"></i>&nbsp; NEW PAYMENT METHOD</button>
                    </li>
                  </ul>
                  <div class="tab-content pb30" id="pills-tabContent">
                    <div class="tab-pane fade show active" id="payment" role="tabpanel" aria-labelledby="payment-tab">
                      
                      <div class="faq_according text-start">
                        <div class="accordion" id="accordionExample">
                          <div class="card">
                            <div class="card-header" id="headingOne">
                              <h2 class="mb-0">
                                <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"><i class="fa fa-cog"></i> PAYMENT GUIDE</button>
                              </h2>
                            </div>
                            <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                              <div class="card-body">
                                <div class="ui_page_heading mb30">
                                  <p class="mt20">Create payment options and for each payment methods created, choose which of your business locations(shops) uses each payment option.</p>
                                </div>
                                <div class="ui_page_heading mb30">
                                  <h4 class="mb20 short_code_title">Action buttons</h4>
                                  <p>In the payment options table below, these buttons help you manage each payment method.</p>
                                  <ul class="order_list list-style-type-bullet">
                                    <li style="list-style-type:none;">
                                      <span style="font-size:20px;" class="fa fa-check"></span> &nbsp; <a>Publish payment method button: Payment method is active upon creation, if you happen to unpublish a payment method, click this button to publish the payment method.</a>
                                    </li>
                                    <li style="list-style-type:none;">
                                      <span style="font-size:20px;" class="flaticon-close"></span> &nbsp; <a>Unpublish payment method button: Click this button to uppublish your payment method making this payment method unavailable to users.</a>
                                    </li>
                                    <li style="list-style-type:none;">
                                      <span style="font-size:20px;" class="flaticon-pencil"></span> &nbsp; <a>Edit payment method button: Click this button to change your payment method information.</a>
                                    </li>
                                    <li style="list-style-type:none;">
                                      <span style="font-size:20px;" class="flaticon-delete"></span> &nbsp; <a>Delete payment method button: Clicking this button will delete your payment method.</a>
                                    </li>
                                  </ul>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>

                      <section class="save-bundle pt0" style="border:1px solid #ebebeb;border-radius:3px;">
                        <div class="row">
                          <div class="col-xl-12">
                            <?php
                              if ($methods !== false) {
                                $cnt = 0;
                                foreach ($methods as $method) {
                                  $cnt++;
                            ?>
                            <div class="cart_list_home5_style">
                              <div class="row">

                                <?php
                                // Check if subaccount exists
                                $subaccount_status = $authed->getSubAccountInfo();
                                if ($subaccount_status['status'] == 'success') {
                                    foreach ($subaccount_status['data'] as $subaccount_data) {
                                        $subaccount = $subaccount_data['subaccount'];
                                        $payment_method = $subaccount_data['payment_method'];
                                        $business = $subaccount_data['business'];
                                ?>

                                <!-- Existing Subaccount Display -->
                                <div class="ui_kit_message_box mb5 mt10">
                                  <div class="alert bgc-alice-blue" style="height:auto!important;">
                                    <div class="d-flex justify-content-between align-items-center">
                                      <div>
                                        <h5 class="mb-0"><i class="fas fa-check-circle"></i> Online Payment Gateway Active</h5>
                                        <p class="mb-0"><strong>Bank:</strong> <?php echo $payment_method['bank']; ?></p>
                                        <p class="mb-0"><strong>Account:</strong> <?php echo $payment_method['account_number']; ?></p>
                                        <p class="mb-0"><strong>Business:</strong> <?php echo $business['name']; ?></p>
                                        <p class="mb-0"><strong>Created:</strong> <?php echo date('M d, Y', $subaccount['created_at']); ?></p>
                                      </div>
                                      <div>
                                        <button type="button" class="btn btn-sm btn-danger deleteSubaccount" data-business="<?php echo $subaccount['business']; ?>">
                                          <i class="fas fa-trash"></i> Unlink account
                                        </button>
                                      </div>
                                    </div>
                                  </div>
                                </div>
                                <?php 
                                    }
                                } ?>

                                <div id="method-section<?php echo $cnt; ?>" class="col-12 col-lg-6 col-md-6" style="padding-right:0;">

                                  <div class="cart_list_home5_style" style="background-color:#f8f9fa;padding:25px 10px;">
                                    <span class="title">Bank Transfer Details</span>
                                  </div>

                                  <div style="padding:10px;margin-top:20px;">
                                    <span class="title">
                                      <?php echo $method["account_name"]; ?>
                                      
                                      <br style="display:inline-block;margin-bottom:10px;">
                                      
                                      <?php echo $method["bank"]; ?>: <?php echo $method["account_number"]; ?>
                                      
                                      <br style="display:inline-block;margin-bottom:10px;">
                                      
                                      <?php if($method["status"] == 1){ ?>
                                      <span style="margin-right:10px;font-size:14px;background-color:#E8FFF3;border-radius:5px;color:#50CD89;padding:5px 10px;margin-top:10px;margin-bottom:15px;display: inline-block;">Active</span>
                                      <?php } if($method["status"] == 2){ ?>
                                        <span style="margin-right:10px;font-size:14px;background-color:#fff5f8;border-radius:5px;color:#f1416c;padding:5px 10px;margin-top:10px;margin-bottom:15px;display: inline-block;">Inactive</span>
                                      <?php } if($method["status"] == 5){ ?>
                                        <span style="margin-right:10px;font-size:14px;background-color:#E8FFF3;border-radius:5px;color:#50CD89;padding:5px 10px;margin-top:10px;margin-bottom:15px;display: inline-block;">Online Payment Account</span>
                                      <?php } ?>
                                    </span>
                                    
                                    <div style="margin-top:10px;">
                                      <?php if($method["status"] == 2){ ?>
                                      <li class="list-inline-item mb-1 publishMethod" idcnt="<?php echo $cnt; ?>" name="<?php echo $method["method"]; ?>" style="background-color:#F3F5F6;border-radius:5px;height:40px;line-height:45px;text-align:center;width:40px;">
                                        <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Publish payment method" data-bs-original-title="Publish payment method" aria-label="Publish payment method">
                                          <span style="font-size:20px;" class="fa fa-check"></span>
                                        </a>
                                      </li>
                                      <?php } if($method["status"] == 1){ ?>
                                      <li class="list-inline-item mb-1 unpublishMethod" idcnt="<?php echo $cnt; ?>" name="<?php echo $method["method"]; ?>" style="background-color:#F3F5F6;border-radius:5px;height:40px;line-height:45px;text-align:center;width:40px;">
                                        <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Unpublish payment method" data-bs-original-title="Unpublish payment method" aria-label="Unpublish payment method">
                                          <span class="flaticon-close"></span>
                                        </a>
                                      </li>
                                      <?php } ?>
                                      <?php if($method["status"] == 1 || $method["status"] == 2){ ?>
                                      <li class="list-inline-item mb-1 editshop-filter-btn edit-method" idcnt="<?php echo $cnt; ?>" table="tbl_payment_methods" col="method" uid="<?php echo $method["method"]; ?>" style="background-color:#F3F5F6;border-radius:5px;height:40px;line-height:45px;text-align:center;width:40px;">
                                        <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit payment method" data-bs-original-title="Edit payment method" aria-label="Edit payment method"><span class="flaticon-pencil"></span></a>
                                      </li>
                                      <?php } if($method["status"] == 2){ ?>
                                      <li class="list-inline-item mb-1 deleteMethod" idcnt="<?php echo $cnt; ?>" name="<?php echo $method["method"]; ?>" style="background-color:#F3F5F6;border-radius:5px;height:40px;line-height:45px;text-align:center;width:40px;">
                                        <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete payment method" data-bs-original-title="Delete payment method" aria-label="Delete payment method"><span class="flaticon-delete"></span></a>
                                      </li>
                                      <?php } ?>
                                    </div>
                                  </div>
                                </div>

                                <div class="col-12 col-lg-6 col-md-6" style="padding-left:0;">

                                  <div class="cart_list_home5_style" style="background-color:#f8f9fa;padding:25px 10px;">
                                    <span class="title">Business/Shop Linking</span>
                                  </div>

                                  <div style="padding:10px;margin-top:20px;">
                                    <span class="title">
                                      <div class="ui_kit_select_search">
                                        <h5 class="short_code_title">Select business payments</h5>
                                      <div class="search_select_box">
                                        <select id="business-method-select<?php echo $cnt; ?>" title="Select business" style="max-width:100%;" multiple="multiple" class="form-control selectpicker show-tick">
                                          <option value="">Select business</option>
                                          <?php
                                            if ($bizs !== false) {
                                              foreach ($bizs as $biz) {
                                                $sel = '';
                                                if ($biz["payment_method"] == $method["method"]) {
                                                  $sel = 'selected="selected"';
                                                }
                                          ?>
                                          <option <?php echo $sel; ?> value="<?php echo $biz["business"]; ?>"><?php echo $biz["name"]; ?></option>
                                          <?php
                                              }
                                            }
                                          ?>
                                        </select>
                                      </div>
                                    </div>
                                    <div class="ui_kit_button mb25">
                                      <button mid="<?php echo $method["method"]; ?>" idcnt="<?php echo $cnt; ?>" type="button" style="margin:0;" class="btn btn-lg btn-thm w100 business-method">Save Business Payment</button>
                                    </div>

                                    <br class="d-none d-sm-block">

                                    <div class="ui_kit_select_search">
                                      <h5 class="short_code_title">Select shop payments</h5>
                                      <div class="search_select_box">
                                        <select id="shop-method-select<?php echo $cnt; ?>" title="Select shop" multiple="multiple" class="form-control selectpicker show-tick">
                                          <option value="">Select shop</option>
                                          <?php
                                            if ($bizs !== false) {
                                              foreach ($bizs as $biz) {
                                                $shops = $authed->getData('table','tbl_shop WHERE business="'.$biz["business"].'" AND status<>3 AND status<>4');
                                                if($shops !== false){
                                          ?>
                                          <optgroup label="<?php echo $biz["name"]; ?>">
                                            <?php
                                              foreach ($shops as $shop) {
                                                $sel = '';
                                                if ($shop["payment_method"] == $method["method"]) {
                                                  $sel = 'selected="selected"';
                                                }
                                            ?>
                                            <option <?php echo $sel; ?> value="<?php echo $shop["shop"]; ?>"><?php echo $shop["town"].' '.$shop["lga"].', '.$shop["state"]; ?></option>
                                            <?php } ?>
                                          </optgroup>
                                          <?php
                                                }
                                              }
                                            }
                                          ?>
                                        </select>
                                      </div>
                                    </div>
                                    <div class="ui_kit_button mb25">
                                      <button mid="<?php echo $method["method"]; ?>" idcnt="<?php echo $cnt; ?>" type="button" style="margin:0;" class="btn btn-lg btn-thm w100 shop-method">Save Shop Payment</button>
                                    </div>
                                  </span>
                                </div>
                                </div>

                              </div>
                            </div>
                            <?php
                                }
                              }
                            ?>
                          </div>
                        </div>
                      </section>
                    </div>

                    <div class="tab-pane fade" id="add" role="tabpanel" aria-labelledby="add-tab">
                      <div class="login_form">
                        <div class="ui_kit_message_box mb20">
                          <div class="alert bgc-alice-blue" style="height:auto!important;">
                            <p class="mb5">
                              Select a payment method below, fill the form details and upload your preferred payment method(s).
                              <br>
                              Note: Special characters are not allowed.
                              <br>
                              Fields with <span class="text-thm3">*</span> are required.
                            </p>
                          </div>
                        </div>

                        <div class="shortcode_widget_accprdons px-0">
                          <div class="faq_according text-start">
                            <div class="accordion" id="accordionPayment">
                              <div class="card">
                                <div class="card-header" id="headingOne">
                                  <h2 class="mb-0">
                                    <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">Method 1: Bank Transfer</button>
                                  </h2>
                                </div>
                                <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionPayment">
                                  <div class="card-body">
                                    <form id="newPayment" class="mt30">
                                      <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                                      <input type="hidden" name="type" style="display:none;" value="bank">
                                      <div class="row">
                                        <div class="col-12 col-lg-6 col-md-6">
                                          <div class="ui_kit_select_search mb25">
                                            <h5 class="short_code_title">Bank Name <span class="text-thm3">*</span></h5>
                                            <div class="search_select_box">
                                              <select name="bank" class="selectpicker" data-live-search="true" data-width="100%" required>
                                                <option value="">Select bank name</option>
                                                <?php
                                                  $banks = $auth->getData('table','tbl_banks');
                                                  if ($banks !== false) {
                                                    foreach ($banks as $bank) {
                                                ?>
                                                <option value="<?php echo $bank['bank_code']; ?>" data-tokens="<?php echo strtolower($bank['bank_name'] ?? ''); ?>"><?php echo $bank['bank_name']; ?></option>
                                                <?php } } ?>
                                              </select>
                                            </div>
                                          </div>
                                        </div>

                                        <div class="col-12 col-lg-6 col-md-6">
                                          <div class="ui_kit_input mb25">
                                            <h5 class="short_code_title">Account Number <span class="text-thm3">*</span></h5>
                                            <div class="form-group">
                                              <input type="text" name="acc_number" class="form-control number-only" placeholder="Enter account number" required>
                                            </div>
                                          </div>
                                        </div>

                                        <div class="col-12">
                                          <div class="ui_kit_input mb25">
                                            <h5 class="short_code_title">Account Name <span class="text-thm3">*</span></h5>
                                            <div class="form-group">
                                              <input type="text" name="acc_name" class="form-control" placeholder="Enter account name" required>
                                            </div>
                                          </div>
                                        </div>

                                        <div class="col-12">
                                          <div class="mb25">
                                            <button type="submit" class="btn btn-log btn-thm">
                                              <i class="fa fa-check-circle"></i> ADD PAYMENT METHOD
                                            </button>
                                          </div>
                                        </div>
                                      </div>
                                    </form>
                                  </div>
                                </div>
                              </div>
                              <div class="card">
                                <div class="card-header" id="headingTwo">
                                  <h2 class="mb-0">
                                    <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">Method 2: Online Payment</button>
                                  </h2>
                                </div>
                                <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionPayment">
                                  <div class="card-body">

                                      <div class="ui_kit_message_box mb20 mt10">
                                      <div class="alert bgc-alice-blue" style="height:auto!important;">
                                        <p class="mb5">
                                          Please select the account you wish to receive online payments with.
                                        </p>
                                      </div>
                                    </div>

                                    <!-- Setup Form -->
                                    <form id="onlinePaymentForm" class="mt20">
                                      <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                                      <div class="form-group">
                                        <div class="ui_kit_select_search mb20">
                                          <label for="bank_account">Select Bank Account <span class="text-thm3">*</span></label>
                                          <select name="method" id="bank_account" class="selectpicker" data-width="100%" required>
                                            <option value="">Select an account</option>
                                            <?php
                                              $accounts = $auth->getData(true,'tbl_payment_methods',array('user'=>$user_data["unique_id"]));
                                              if ($accounts !== false) {
                                                foreach ($accounts as $account) {
                                            ?>
                                            <option value="<?php echo $account['method']; ?>"><?php echo $account['bank']." - ".$account['account_number']; ?></option>
                                            <?php } } ?>
                                          </select>
                                        </div>
                                        <div class="ui_kit_select_search mb20">
                                          <label for="ppBiz">Select Business <span class="text-thm3">*</span></label>
                                          <select id="ppBiz" name="business" class="selectpicker" data-width="100%" required>
                                            <option value="">Select business</option>
                                            <?php
                                              $bizs = $authed->getData('table','tbl_business WHERE user="'.$user_data["unique_id"].'" AND status<>3 AND status<>4');
                                              if ($bizs !== false) {
                                                foreach ($bizs as $biz) {
                                            ?>
                                            <option value="<?php echo $biz["business"]; ?>"><?php echo $biz["name"]; ?></option>
                                            <?php
                                                }
                                              }
                                            ?>
                                          </select>
                                        </div>
                                        <small class="form-text text-muted">
                                          Click the button below to confirm your selection. 
                                          <br>
                                          Contact support if you wish to make any changes.
                                        </small>
                                        <div class="ui_kit_button mb25 mt20">
                                          <button type="submit" id="confirmOnlinePayment" class="btn btn-lg btn-thm w100">Confirm Online Payment</button>
                                        </div>
                                      </div>
                                    </form>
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

<?php
  require_once'inc/footer.php';
?>

<script>
$(document).ready(function() {

    // Delete Subaccount functionality
    $('.deleteSubaccount').on('click', function() {
        var business = $(this).data('business');
        
        var timeStart = new Date().getTime();
        swal({
            type: 'question',
            title: 'Unlink Online Payment',
            confirmButtonText: 'Unlink Account',
            reverseButtons: true,
            showCancelButton: true,
            cancelButtonColor: '#ff6666',
            cancelButtonText: 'Dismiss',
            text: 'Are you sure you want to unlink the online payment gateway? This action cannot be undone.'
        }).then((result) => {
            if (result.value) {
                swal({
                    type: 'info',
                    title: 'Unlink Online Payment',
                    onBeforeOpen: () => {
                        Swal.showLoading();
                        $.ajax({
                            type: 'POST',
                            url: site.url + '/asset/php/User.php?action=delete-subaccount',
                            data: {
                                csrf_token: '<?php echo $csrf; ?>',
                                business: business
                            },
                            cache: false,
                            dataType: 'JSON',
                            success: function(response) {
                                var timeEnd = new Date().getTime();
                                var timeDiff = timeEnd - timeStart;
                                var tout = 0;
                                if (timeDiff < 1000) {
                                    tout = 1000 - timeDiff;
                                }
                                setTimeout(function() {
                                    if ('error' in response) {
                                        Swal.close();
                                        $.each(response.error, function(index, msg) {
                                            toastr.error(msg, 'Error Notice!');
                                        });
                                    } else {
                                        if (response.status == 'error') {
                                            swal({
                                                type: 'error',
                                                title: 'Unlink Online Payment Failed!',
                                                html: "<p>" + response.msg + "</p>"
                                            });
                                        } else {
                                            swal({
                                                type: 'success',
                                                title: 'Unlink Online Payment Successful!',
                                                html: "<p>" + response.msg + "</p>"
                                            });
                                            setTimeout(function() {
                                                window.location.href = '';
                                            }, 2000);
                                        }
                                    }
                                }, tout);
                            }
                        });
                    },
                    allowOutsideClick: false,
                    html: "<hr>Processing your request, please wait..."
                });
            }
        });
    });
});
</script>