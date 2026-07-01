<?php
    require_once'inc/header.php';
    $auth->checkLoggedSession();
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
              <li class="breadcrumb-item active" aria-current="page"><a>Create Account</a></li>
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
                    <h2 class="title"><i class="fab fa-user"></i>&nbsp; Create Your Account</h2>
                    <?php 
                    // Show referral code notice if active
                    $ref_code = null;
                    if (isset($_GET['ref']) && !empty($_GET['ref'])) {
                        $ref_code = $_GET['ref'];
                    } elseif (isset($_SESSION['referral_code']) && !empty($_SESSION['referral_code'])) {
                        $ref_code = $_SESSION['referral_code'];
                    }
                    if ($ref_code): ?>
                    <div class="alert alert-info mb-3" role="alert">
                        <i class="fa fa-gift"></i> <strong>Referral Active!</strong> You're signing up with a referral code.
                    </div>
                    <?php endif; ?>
                    <div class="sign_up_form">
                      <form id="registerForm">
                        <input type="hidden" style="display:none;" name="type" value="user">
                        <?php if ($ref_code): ?>
                        <input type="hidden" name="ref" value="<?php echo htmlspecialchars($ref_code); ?>">
                        <?php endif; ?>
                        <div class="form-group">
                          <label class="form-label">First name</label>
                          <input type="text" name="firstname" class="form-control" placeholder="Peter" required>
                        </div>
                        <div class="form-group">
                          <label class="form-label">Last name</label>
                          <input type="text" name="lastname" class="form-control" placeholder="Johns" required>
                        </div>
                        <div class="form-group">
                          <label class="form-label">Phone number</label>
                          <input type="text" name="phone" class="form-control" placeholder="08012345678" required>
                        </div>
                        <div class="form-group">
                          <label class="form-label">Your Email</label>
                          <input type="email" name="email" class="form-control" placeholder="username@domain.com" required>
                        </div>
                        <label class="form-label">Password</label>
                        <div class="form-group input-group">
                          <input type="password" name="pass" class="form-control pass" placeholder="******" required>
                          <button style="height:55px;" class="btn btn-thm show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
                        </div>
                        <label class="form-label">Confirm Password</label>
                        <div class="form-group input-group mb10">
                          <input type="password" name="cpass" class="form-control pass" placeholder="******" required>
                          <button style="height:55px;" class="btn btn-thm show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
                        </div>
                        <p class="mb15">By creating an account with us, you agree to our <a href="<?php echo $auth->generate_url('terms-condition'); ?>"><strong>Terms & Conditions Agreement<strong></a></p>
                        <button type="submit" class="btn btn-signup btn-thm mt10">Create Account</button>
                        <div class="hr_content">
                          <hr>
                          <span class="hr_top_text">or</span>
                        </div>
                        <button type="button" id="register-business" class="btn btn-signup btn-thm4 mt10" style="color:#fff;">Create Business Account</button>
                        <p class="mb25 mt10">Already have an account? <a href="<?php echo $setting->generate_url('log-in'); ?>">Sign in</a></p>
                        <div class="hr_content">
                          <hr>
                        </div>
                        <!-- <ul class="login_with_social text-center mt30 mb0">
                          <li class="list-inline-item"><a href="#"><i class="fab fa-facebook"></i></a></li>
                          <li class="list-inline-item"><a href="#"><i class="fab fa-google"></i></a></li>
                          <li class="list-inline-item"><a href="#"><i class="fab fa-twitter"></i></a></li>
                          <li class="list-inline-item"><a href="#"><i class="fab fa-apple"></i></a></li>
                        </ul> -->
                      </form>
                    </div>
                  </div>
                </div>
            </div>
        </div>
    </section>

    <div class="bdrt1"></div>

<?php
  require_once'inc/footer.php';
?>