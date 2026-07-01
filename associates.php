<?php
require_once'inc/header.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true;
$user_data = null;
$can_become_associate = null;
$is_associate = false;
$associate_data = null;

require_once'asset/php/Associate.php';
$associate_helper = new Associate();

if ($is_logged_in) {
    $user_id = $_SESSION["loggedUser"]["userID"];
    // Get user data using $auth (available from header.php) or Associate class
    $user_data = $auth->getData(false, 'tbl_user', array('unique_id' => $user_id));
    
    // Check if already an associate
    $associate_data = $associate_helper->getAssociateByUserId($user_id);
    if ($associate_data !== false) {
        $is_associate = true;
    } else {
        // Check if can become associate
        $can_become_associate = $associate_helper->canBecomeAssociate($user_id);
    }
}
?>
<div class="wrapper">
   <div class="preloader"></div>
   <?php
   require_once'inc/nav.php';
   ?>
   <!-- Inner Page Breadcrumb -->
   <section class="inner_page_breadcrumb style2">
      <div class="container">
         <div class="row">
            <div class="col-xl-6">
               <div class="breadcrumb_content">
                  <ol class="breadcrumb">
                     <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
                     <li class="breadcrumb-item active" aria-current="page"><a>Mubbi Associates</a></li>
                     <?php if (!$is_logged_in): ?>
                     <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('sign-up'); ?>">Register</a></li>
                     <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('log-in'); ?>">Login</a></li>
                     <?php endif; ?>
                  </ol>
               </div>
            </div>
         </div>
      </div>
   </section>
   
   <!-- Inner Page Breadcrumb -->
   <section class="inner_page_breadcrumb style4">
      <div class="container">
         <div class="row">
            <div class="col-xl-7">
               <div class="breadcrumb_content style4">
                  <h2 class="breadcrumb_title">Become a Mubbi Associate</h2>
                  <p>Partner with Mubbi and earn commissions when your referrals purchase subscriptions. Start earning today!</p>
                  <?php if (!$is_logged_in): ?>
                  <a class="btn btn-thm" href="<?php echo $auth->generate_url('log-in'); ?>">Login to Join</a>
                  <?php elseif ($is_associate): ?>
                  <a class="btn btn-thm" href="<?php echo $auth->generate_url('en/vendor/associates'); ?>">Go to Dashboard</a>
                  <?php elseif ($can_become_associate && $can_become_associate['allowed']): ?>
                  <a class="btn btn-thm" href="#JoinAssociates">Join Now</a>
                  <?php elseif ($can_become_associate && isset($can_become_associate['needs_upgrade'])): ?>
                  <a class="btn btn-thm" href="<?php echo $auth->generate_url('become-a-seller'); ?>">Upgrade to Business Account</a>
                  <?php endif; ?>
               </div>
            </div>
         </div>
      </div>
   </section>
   
   <!-- Become A Associate -->
   <section class="our-vendor pb35">
      <div class="container">

         <div class="row">
            <div class="col-lg-6 col-xl-5 offset-xl-1">
               <div class="main-title">
                  <h2 class="mtitle">Why become a <br class="d-none d-md-block"> Mubbi Associate?</h2>
                  <p>
                     Join our affiliate program and earn money by referring users to Mubbi. When your referrals purchase subscription plans, you earn a commission on every sale.
                  </p>
               </div>
               <div class="list-style1" style="margin-top: 20px;">
                  <ul style="list-style: none; padding: 0; margin: 0;">
                     <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                        <i class="fa fa-check" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                        Earn <?php echo number_format($associate_helper->getCommissionPercentage(), 0); ?>% commission on every subscription purchase
                     </li>
                     <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                        <i class="fa fa-check" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                        Get your unique referral link to share
                     </li>
                     <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                        <i class="fa fa-check" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                        Track your referrals and earnings in real-time
                     </li>
                     <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                        <i class="fa fa-check" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                        Withdraw your earnings (minimum ₦<?php echo number_format($associate_helper->getMinWithdrawalAmount(), 0); ?>)
                     </li>
                     <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                        <i class="fa fa-check" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                        Fast withdrawal processing (2 business days)
                     </li>
                     <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                        <i class="fa fa-check" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                        No fees or hidden charges
                     </li>
                  </ul>
               </div>
            </div>
            <div class="col-lg-6 col-xl-5">
               <div class="main-title">
                  <h2 class="mtitle">How it works</h2>
                  <div class="list-style1" style="margin-top: 20px;">
                     <ul style="list-style: none; padding: 0; margin: 0;">
                        <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                           <i class="fa fa-arrow-right" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                           <strong>Step 1:</strong> Sign up as a Mubbi Associate (requires business account)
                        </li>
                        <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                           <i class="fa fa-arrow-right" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                           <strong>Step 2:</strong> Get your unique referral link
                        </li>
                        <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                           <i class="fa fa-arrow-right" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                           <strong>Step 3:</strong> Share your link with potential users
                        </li>
                        <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                           <i class="fa fa-arrow-right" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                           <strong>Step 4:</strong> When they register and purchase a subscription, you earn!
                        </li>
                        <li style="margin-bottom: 15px; padding-left: 30px; position: relative; line-height: 1.6; font-size: 16px;">
                           <i class="fa fa-arrow-right" style="position: absolute; left: 0; top: 4px; color: #041E42; font-size: 16px;"></i> 
                           <strong>Step 5:</strong> Request withdrawal when you reach the minimum amount
                        </li>
                     </ul>
                  </div>
               </div>
            </div>
         </div>

         <div class="shortcode_widget_tab" id="JoinAssociates">
            <h3 class="short_code_title">Join Mubbi Associates</h3>
            <div class="ui_kit_tab mt30">
               <?php if ($is_logged_in): ?>
                  <?php if ($is_associate): ?>
                     <div class="ui_kit_message_box">
                        <div class="bgc-success p20" role="alert">
                           <h4>You're already a Mubbi Associate!</h4>
                           <p>Your referral link: <strong><?php echo $associate_data['referral_link']; ?></strong></p>
                           <a href="<?php echo $auth->generate_url('en/vendor/associates'); ?>" class="btn btn-thm mt10">Go to Dashboard</a>
                        </div>
                     </div>
                  <?php elseif ($can_become_associate && isset($can_become_associate['needs_upgrade'])): ?>
                     <div class="ui_kit_message_box">
                        <div class="bgc-alice-blue p20" role="alert">
                           <h4>Business Account Required</h4>
                           <p><?php echo $can_become_associate['message']; ?></p>
                           <a href="<?php echo $auth->generate_url('become-a-seller'); ?>" class="btn btn-thm mt10">Upgrade to Business Account</a>
                        </div>
                     </div>
                  <?php elseif ($can_become_associate && $can_become_associate['allowed']): ?>
                     <div class="row">
                        <div class="col-lg-6 col-md-6 d-none d-md-block">
                           <img src="<?php echo $auth->generate_url('asset/images/background/become-a-seller.webp'); ?>" style="width:100%;max-width:100%;border-radius:10px;" alt="become an associate">
                        </div>
                        <div class="col-12 col-lg-5 col-md-6 col-sm-12">
                           <div class="log_reg_form">
                             <h2 class="title text-center"><i class="fab fa-handshake"></i>&nbsp; Join Mubbi Associates</h2>
                             <div class="sign_up_form">
                               <div class="ui_kit_message_box mb20">
                                 <div class="bgc-alice-blue p15" role="alert">
                                   <p><strong>Commission Rate:</strong> <?php echo number_format($associate_helper->getCommissionPercentage(), 0); ?>% of subscription amount</p>
                                   <p><strong>Minimum Withdrawal:</strong> ₦<?php echo number_format($associate_helper->getMinWithdrawalAmount(), 0); ?></p>
                                   <p><strong>Processing Time:</strong> 2 business days</p>
                                 </div>
                               </div>
                               <button type="button" id="optInAssociate" class="btn btn-signup btn-thm mt10 w-100">Become an Associate</button>
                               <p class="text-center mt15" style="font-size:12px;">By joining, you agree to our Associates Program Terms & Conditions</p>
                             </div>
                           </div>
                        </div>
                     </div>
                  <?php endif; ?>
               <?php else: ?>
                  <p class="mb25" style="font-size:16px;">Please <a href="<?php echo $auth->generate_url('log-in'); ?>">login</a> or <a href="<?php echo $auth->generate_url('sign-up'); ?>">create an account</a> to become a Mubbi Associate.</p>
               <?php endif; ?>
            </div>
         </div>
      </div>
   </section>

    <div class="bdrt1"></div>

<?php
  require_once'inc/footer.php';
?>

<script>
$(document).ready(function() {
    $('#optInAssociate').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true).text('Processing...');
        
        $.ajax({
            url: site.url + '/asset/php/Associate.php?action=opt-in',
            type: 'POST',
            dataType: 'JSON',
            success: function(response) {
                if (response.error) {
                    Swal.fire({
                        type: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to join associates program'
                    });
                    btn.prop('disabled', false).text('Become an Associate');
                } else {
                    Swal.fire({
                        type: 'success',
                        title: 'Success!',
                        html: '<p>' + response.message + '</p><p><strong>Your Referral Link:</strong><br><input type="text" class="form-control mt10" value="' + response.referral_link + '" readonly onclick="this.select()"></p>',
                        confirmButtonText: 'Go to Dashboard'
                    }).then(function() {
                        window.location.href = site.url + '/en/vendor/associates';
                    });
                }
            },
            error: function() {
                Swal.fire({
                    type: 'error',
                    title: 'Error',
                    text: 'An error occurred. Please try again.'
                });
                btn.prop('disabled', false).text('Become an Associate');
            }
        });
    });
});
</script>