<?php
require_once'../asset/php/Auth.php';
if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
	$user_data = $auth->getData(false,'tbl_user',array('unique_id'=>$_SESSION['loggedUser']["userID"]));
	
	// If account is already verified, redirect to dashboard
	if ($user_data !== false && isset($user_data['account_status']) && $user_data['account_status'] == 1) {
		echo "<script>window.location.href='".$auth->generate_url('/dashboard')."';</script>";
		die();
	}
}
?>
<!DOCTYPE html>
<html dir="ltr" lang="en">
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf_token" content="<?php echo $csrf=$auth->createToken(); ?>" />
    <title>Mubbi - Your Digital Marketplace - Sellers Meet Buyers</title>
    <!-- css file -->
    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/dashbord_navitaion.css'); ?>">
    <!-- Responsive stylesheet -->
    <link rel="stylesheet" href="<?php echo $setting->file_url('asset/css/responsive.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/plugins/sweetalert2/sweetalert2.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo $setting->generate_url('asset/plugins/toastr/toastr.min.css'); ?>">
    <!-- Title -->
    <!-- Favicon -->
    <link href="<?php echo $setting->generate_url('asset/img/favicon.svg'); ?>" sizes="128x128" rel="shortcut icon" type="image/x-icon" />
    <link href="<?php echo $setting->generate_url('asset/img/favicon.svg'); ?>" sizes="128x128" rel="shortcut icon" />
  </head>
  <body>
    <div class="wrapper">
      <div class="preloader"></div>
      <?php
      require_once'inc/nav.php';
      ?>
      <br><br><br>
      <!-- Our SigIn -->
      <section class="our-log-reg">
        <div class="container">
          <div class="row">
            <div class="col-lg-6 col-xl-5 col-xxl-4 m-auto">
              <div class="log_reg_form mt70-992">
                <h2 class="title"><i class="fab fa-unlock"></i> Activate Account</h2>
                <div class="login_form">
                  <form id="activationForm">
                    <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                    <div class="mb-2 mr-sm-2">
                      <label class="form-label">Enter Email Code</label>
                      <input type="text" name="code" class="form-control" placeholder="000000" required>
                    </div>
                    <button type="submit" class="btn btn-log btn-thm mt20">Verify Account</button>
                  </form>
                  <p class="text-center mt-4 mb-0">Did not receive activation code?</p>
                  <button type="button" id="resendActivationCode" class="btn btn-log btn-thm4 mt20">Resend code</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
    <!-- Wrapper End -->
    <script src="<?php echo $setting->generate_url('asset/js/jquery-3.6.0.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/jquery-migrate-3.0.0.min.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/popper.min.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/plugins/bootstrap-select/bootstrap-select.min.js'); ?>"></script>
    <!-- <script src="<?php echo $setting->generate_url('asset/js/chart.min.js'); ?>"></script> -->
    <!-- <script src="<?php echo $setting->generate_url('asset/js/chart-custome.js'); ?>"></script> -->
    <script src="<?php echo $setting->generate_url('asset/js/jquery.mmenu.all.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/ace-responsive-menu.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/snackbar.min.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/simplebar.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/progressbar.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/parallax.js'); ?>"></script>
    <script src="<?php //echo $setting->generate_url('asset/js/scrollto.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/jquery-scrolltofixed-min.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/scrollbalance.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/jquery.counterup.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/wow.min.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/slider.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/timepicker.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/js/dashboard-script.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/plugins/sweetalert2/sweetalert2.min.js'); ?>"></script>
    <script src="<?php echo $setting->generate_url('asset/plugins/toastr/toastr.min.js'); ?>"></script>
    <!-- Custom script for all pages -->
    <script src="<?php echo $setting->file_url('asset/js/script.js'); ?>"></script>
    <script src="<?php echo $setting->file_url('asset/js/custom.js'); ?>"></script>
  </body>
</html>