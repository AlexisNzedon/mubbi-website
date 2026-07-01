<?php
  $token = $_GET['code'];
  $uid = 'UID-'.$_GET['id'];
	require_once'inc/header.php';
  $auth->checkLoggedSession();
  $last_seen = $auth->getData('last_seen','tbl_user',array("unique_id"=>$uid,"token"=>$token));
?>

<div class="wrapper">
    <div class="preloader"></div>

    <?php
        require_once'inc/nav.php';
    ?>

    <!-- Inner Page Breadcrumb -->
   <section class="inner_page_breadcrumb">
    <div class="container">
      <div class="row">
        <div class="col-xl-6">
          <div class="breadcrumb_content">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a>Password Reset</a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
   </section>

    <!-- Our SigIn -->
    <section class="our-log-reg bgc-f5">
        <div class="container">
            <div class="row">
              <div class="col-lg-6 col-xl-5 col-xxl-4 m-auto">
                <div class="log_reg_form mt70-992">
                  <h2 class="title"><i class="fab fa-unlock"></i> Reset Password</h2>
                  <br>
                  <?php
                    if($last_seen !== false){
                      if ((time() - $last_seen) < 86400) {
                  ?>
                  <div class="login_form">
                    <form id="passwordResetForm">
                      <input type="hidden" hidden name="uid" value="<?php echo $uid; ?>">
                      <label class="form-label">New Password</label>
                      <div class="form-group input-group mb5">
                        <input type="password" name="newpass" class="form-control pass" placeholder="******">
                        <button style="height:55px;" class="btn show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
                      </div>
                      <label class="form-label">Repeat New Password</label>
                      <div class="form-group input-group mb5">
                        <input type="password" name="cnewpass" class="form-control pass" placeholder="******">
                        <button style="height:55px;" class="btn show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
                      </div>
                      <button type="submit" class="btn btn-log btn-thm mt20">Save Password</button>
                    </form>
                  </div>
                  <?php } else { ?>
                    <div class="login_form">
                      <p class="text-center mb25 mt10">Password reset token has expired. Click the button below to get a new reset link.</p>
                      <button id="resetPass" class="btn btn-log btn-thm mt20">Generate New Link</button>
                    </div>
                  <?php
                      }
                    } else {
                  ?>
                    <div class="login_form">
                      <p class="text-center mb25 mt10">Password reset token is invalid. Click the button below to get a new reset link.</p>
                      <button id="resetPass" class="btn btn-log btn-thm mt20">Generate New Link</button>
                    </div>
                  <?php } ?>
                </div>
              </div>
            </div>
        </div>
    </section>

    <div class="bdrt1"></div>

<?php
  require_once'inc/footer.php';
?>