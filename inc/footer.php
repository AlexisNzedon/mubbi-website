
  <!-- Our Footer -->
  <section class="footer_one bgc-gmart-gray">
    <div class="container pb80">
      <div class="row mt40">
        <div class="col-sm-6 col-md-3 col-lg-3 col-xl-3">
          <div class="footer_contact_widget">
            <h4>Send Us A Message</h4>
            <div class="footer_contact_iconbox d-flex mb-4">
              <div class="icon"><span class="flaticon-phone-call"></span></div>
              <div class="details ms-4">
                <h5 class="title">Monday - Saturday : 8am - 8pm</h5>
                <a href="tel:07077222747">+(234) 070 7722 2747</a>
              </div>
            </div>
            <div class="footer_contact_iconbox d-flex">
              <div class="icon"><span class="flaticon-email"></span></div>
              <div class="details ms-4">
                <h5 class="title">Need help with your account?</h5>
                <a href="mailto:contact@mubbi.com.ng">contact@mubbi.com.ng</a>
              </div>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-md-3 col-lg-3 col-xl-3">
          <div class="footer_qlink_widget">
            <h4>Our Information</h4>
            <ul class="list-unstyled">
              <li><a href="<?php echo $auth->generate_url('about-us'); ?>">About Us</a></li>
              <li><a href="<?php echo $auth->generate_url('contact-us'); ?>">Contact Us</a> <!-- &nbsp; <i class="fab fa-angle-right"></i> &nbsp; <a href="<?php echo $auth->generate_url('help-centre'); ?>">Help Centre</a></li> -->
              <li><a href="<?php echo $auth->generate_url('frequently-asked-questions'); ?>">Frequently Asked Questions</a></li>
            </ul>
          </div>
        </div>
        <div class="col-sm-6 col-md-3 col-lg-3 col-xl-3">
          <div class="footer_qlink_widget">
            <h4>Usage Guide</h4>
            <ul class="list-unstyled">
              <li><a href="<?php echo $auth->generate_url('become-seller'); ?>">Become A Seller</a></li>
              <li><a href="<?php echo $auth->generate_url('privacy-policy'); ?>">Privacy Policy</a></li>
              <li><a href="<?php echo $auth->generate_url('terms-condition'); ?>">Terms & Conditions</a></li>
            </ul>
          </div>
        </div>
        <div class="col-sm-6 col-md-3 col-lg-3 col-xl-3">
          <div class="footer_social_widget">
            <h4 class="title">Social Media</h4>
            <div class="social_icon_list mt30">
              <ul class="mb20">
                <li class="list-inline-item"><a href="https://www.facebook.com/profile.php?id=61563743887240" target="_blank"><i class="fab fa-facebook"></i></a></li>
                <li class="list-inline-item"><a href="https://x.com/MUBBIMarket?t=S39A5kJ_9GTSGhodJ7iu7A&s=09" target="_blank"><i class="fab fa-twitter"></i></a></li>
                <li class="list-inline-item"><a href="https://www.instagram.com/mubbi.com.ng?igsh=YzljYTk1ODg3Zg==" target="_blank"><i class="fab fa-instagram"></i></a></li>
                <!-- <li class="list-inline-item"><a href="#" target="_blank"><i class="fab fa-linkedin-in"></i></a></li> -->
              </ul>
            </div>
          </div>
          <div class="mailchimp_widget mb30">
            <div class="details">
              <h4 class="mb-4">Subscribe for updates</h4>
              <div class="footer_social_widget">
                <form class="footer_mailchimp_form home5 at_home6">
                  <div class="row align-items-center">
                    <div class="col-auto">
                      <input type="email" class="form-control" placeholder="Your email address">
                      <button type="submit">Subscribe</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="container bdrt1 pt20 pb20">
      <div class="row">
        <div class="col-lg-12">
          <div class="copyright-widget text-center text-lg-start d-block d-lg-flex mb15-md">
            <p class="me-4">© 2025 <a href="<?php echo $auth->site_url(); ?>">Mubbi.</a> All Rights Reserved</p>
          </div>
        </div>
      </div>
    </div>
  </section>


  <style>
      .whatsapp-chat {
          position: fixed;
          bottom: 20px;
          right: 20px;
          z-index: 1000;
      }
      .whatsapp-chat .btn {
          width: 60px;
          height: 60px;
          display: flex;
          justify-content: center;
          align-items: center;
          font-size: 24px;
      }
  </style>
  <div class="whatsapp-chat">
      <a href="https://wa.me/2347077222747?text=Hey MubbiNG, i wish to make an inquiry." target="_blank" class="btn btn-success rounded-circle shadow">
          <i class="fab fa-whatsapp"></i>
      </a>
  </div>
</div>
<!-- Wrapper End -->
    <script src="<?php echo $auth->generate_url('asset/js/jquery-3.6.0.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/jquery-migrate-3.0.0.min.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/popper.min.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/bootstrap.min.js'); ?>"></script> 
    <script src="<?php echo $setting->generate_url('asset/plugins/bootstrap-select/bootstrap-select.min.js'); ?>"></script>
    <script src="<?php echo $auth->generate_url('asset/js/jquery.mmenu.all.js'); ?>"></script>
    <script src="<?php echo $auth->generate_url('asset/js/ace-responsive-menu.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/isotop.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/snackbar.min.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/simplebar.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/parallax.js'); ?>"></script> 
    <script src="<?php //echo $auth->generate_url('asset/js/scrollto.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/jquery-scrolltofixed-min.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/scrollbalance.js'); ?>"></script>
    <script src="<?php echo $auth->generate_url('asset/js/jquery.counterup.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/wow.min.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/progressbar.js'); ?>"></script> 
    <script src="<?php echo $auth->generate_url('asset/js/slider.js'); ?>"></script>
    <script src="<?php echo $auth->generate_url('asset/js/timepicker.js'); ?>"></script> 
    <script src="<?php echo $auth->file_url('asset/js/script.js'); ?>"></script>
    <script src="<?php echo $auth->generate_url('asset/plugins/sweetalert2/sweetalert2.min.js'); ?>"></script>
    <script src="<?php echo $auth->generate_url('asset/plugins/toastr/toastr.min.js'); ?>"></script>
    <script src="<?php echo $auth->file_url('asset/js/custom.js'); ?>"></script>
</body>
</html>