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
              <li class="breadcrumb-item active" aria-current="page"><a>Account Login</a></li>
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
            <h2 class="title"><i class="fab fa-lock"></i> Sign In</h2>
            <div class="login_form">
              <form id="loginForm">
                <input type="hidden" hidden name="login_page">
                <div class="mb-2 mr-sm-2">
                  <label class="form-label">Email address</label>
                  <input type="email" name="email" class="form-control" placeholder="username@domain.com">
                </div>
                <label class="form-label">Password</label>
                <div class="form-group input-group mb5">
                  <input type="password" name="secret" class="form-control pass" placeholder="******">
                  <button style="height:55px;" class="btn btn-thm show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
                </div>
                <div class="custom-control custom-checkbox">
                  <a class="btn-fpswd float-end" href="#" id="resetPass">Lost your password?</a>
                </div>
                <button type="submit" class="btn btn-log btn-thm mt20">Login</button>
                <p class="text-center mb25 mt10">Don't have an account? <a href="<?php echo $setting->generate_url('sign-up'); ?>">Create account</a></p>
                <!-- <div class="hr_content">
                  <hr>
                  <span class="hr_top_text">or</span>
                </div>
                <ul class="login_with_social text-center mt30 mb0">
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