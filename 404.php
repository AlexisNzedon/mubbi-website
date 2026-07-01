<?php
require_once'inc/header.php';
?>
<div class="wrapper">
  <div class="preloader"></div>
  <?php
  require_once'inc/nav.php';
  ?>
  <!-- Our Error Page -->
  <section class="our-error">
    <div class="container">
      <div class="row">
        <div class="col-xl-6">
          <div class="animate_content text-center text-xl-start">
            <div class="animate_thumb">
              <img src="<?php echo $auth->generate_url('asset/images/resource/error-page-img.svg'); ?>" alt="error-page-img">
            </div>
          </div>
        </div>
        <div class="col-xl-6">
          <div class="error_page_content mt80 mt50-lg text-center text-xl-start">
            <div class="erro_code">40<span class="text-thm">4</span></div>
            <div class="error_title">Oops! It looks like you're lost.</div>
            <p>The page you're looking for isn't available. Try going back or use the go to.</p>
            <a class="btn-thm btn_error btn-dark" href="#" onclick="window.history.go(-1); return false;"><i class="fas fa-reply"></i>&nbsp; Go Back</a>
            <a class="btn-thm btn_error" href="<?php echo $auth->site_url(); ?>"><i class="fas fa-home"></i>&nbsp; Go To Homepage</a>
          </div>
        </div>
      </div>
    </div>
  </section>
  <div class="bdrt1"></div>
  <?php
  require_once'inc/footer.php';
  ?>