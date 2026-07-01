<?php
require_once'inc/header.php';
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
                     <li class="breadcrumb-item active" aria-current="page"><a>Become A Seller</a></li>
                     <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('sign-up'); ?>">Register</a></li>
                     <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('log-in'); ?>">Login</a></li>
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
                  <h2 class="breadcrumb_title">Become a seller</h2>
                  <p>Take your business online by registering as a seller. Create shops and upload your products.</p>
                  <a class="btn btn-thm" href="#BeSeller">Sign up</a>
               </div>
            </div>
         </div>
      </div>
   </section>
   
   <!-- Become A Vendor -->
   <section class="our-vendor pb35">
      <div class="container">

         <div class="row">
            <div class="col-lg-6 col-xl-5 offset-xl-1">
               <div class="main-title">
                  <h2 class="mtitle">Why become a seller on <br class="d-none d-md-block"> Mubbi?</h2>
                  <p>
                     Mubbi is an online market serving wide areas of coverage.
                     <br class="mb15">
                     With the traditional online shopping mall approach, sellers solely rely on the providers of the platform  for almost everything, ranging from placements of advertisements to interfacing buyers.
                     <br class="mb15">
                     <span class="fw500">At Mubbi Marketplace, Vendors enjoy privileges such as ownership of free e-shops, direct interaction  with buyers, direct advert placement to reach targeted organic audience, using customized  advertisement links.</span>
                     <br class="mb15">
                     All these are not possible with the traditional online malls.
                  </p>
               </div>
            </div>
            <div class="col-lg-6 col-xl-5 offset-xl-1">
               <div class="vendor_iconbox">
                  <span class="icon"><img src="asset/images/icons/parcel-box.svg" alt="parcel-box"></span>
                  <div class="details">
                     <h3 class="title">Free Online Shops</h3>
                     <p>
                        Mubbi offers distributors and sellers online shops free of charges. Vendors can relax and maximize this premium benefit while reaping from the large pool of mobile shoppers provided by the Mubbi marketplace.
                     </p>
                  </div>
               </div>
               <div class="vendor_iconbox">
                  <span class="icon"><img src="asset/images/icons/payment-card.svg" alt="payment-card"></span>
                  <div class="details">
                     <h3 class="title">Flexible Payment Methods</h3>
                     <p>Buyers have a pool of payment methods to choose from, during cash-out. Whether it is through the use  of cash, debit cards, credit cards, bank transfers, mobile payments or use of digital wallets.</p>
                  </div>
               </div>
               <div class="vendor_iconbox">
                  <span class="icon"><img src="asset/images/icons/online-support.svg" alt="online-support"></span>
                  <div class="details">
                     <h3 class="title">Direct Interaction with Buyers</h3>
                     <p>
                        Sellers/Vendors/Distributors interfaces buyers in such a way that there may not be an interference by Mubbi except when necessary. 
                     </p>
                  </div>
               </div>
               <div class="vendor_iconbox">
                  <span class="icon"><img src="asset/images/icons/online-support.svg" alt="online-support"></span>
                  <div class="details">
                     <h3 class="title">Online Support</h3>
                     <p>
                        We deliver support through various digital channels. Human agents are in control and users can be rest assured that all received issues would be treated promptly and effectively.
                     </p>
                  </div>
               </div>
            </div>
         </div>

         <div class="become_avendor_page_banner bdrs6 mb50">
            <div class="row align-items-center py-4">
               <div class="col-lg-6 col-xl-5 offset-xl-1">
                  <div class="seller_banner_content ps-4 ps-sm-5 ps-xl-0 mb-5 mb-md-0">
                     <h2 class="title mb-0">Start selling today</h2>
                     <p class="my-4">Put your products in front of the millions of customers<br class="d-none d-xl-block"> who search every day.</p>
                     <a class="btn btn-default btn-white" href="#BeSeller">Sign up</a>
                  </div>
               </div>
               <div class="col-lg-6">
                  <div class="seller_banner_content animate_content">
                     <div class="thumb animate_thumb"><img src="asset/images/about/1.png" alt=""></div>
                  </div>
               </div>
            </div>
         </div>
         <div class="row">
            <div class="col-lg-6 col-xl-5 offset-xl-1">
               <div class="main-title">
                  <h2 class="mtitle">Unlimited potential <br class="d-none d-md-block"> benefits</h2>
                  <p>Ready to sell? Launch your brand today with our platform for new sellers <br class="d-none d-xxl-block"> and unlimited potential benefits.</p>
               </div>
            </div>
            <div class="col-lg-6 col-xl-5 offset-xl-1">
               <div class="vendor_iconbox style2 d-block d-sm-flex">
                  <span class="icon mt10 me-3"><img src="asset/images/icons/step-1.svg" alt="step-1"></span>
                  <div class="details ms-0 ms-sm-4 mt-2 mt-sm-0">
                     <h3 class="title">Step 1</h3>
                     <p>Create an account on our website. It is fast and free.</p>
                  </div>
               </div>
               <div class="vendor_iconbox style2 d-block d-sm-flex">
                  <span class="icon mt10 me-3"><img src="asset/images/icons/step-2.svg" alt="step-2"></span>
                  <div class="details ms-0 ms-sm-4 mt-2 mt-sm-0">
                     <h3 class="title">Step 2</h3>
                     <p>Upload your products.</p>
                  </div>
               </div>
               <div class="vendor_iconbox style2 d-block d-sm-flex">
                  <span class="icon mt10 me-3"><img src="asset/images/icons/step-3.svg" alt="step-3"></span>
                  <div class="details ms-0 ms-sm-4 mt-2 mt-sm-0">
                     <h3 class="title">Step 3</h3>
                     <p>We’ll verify your account and then you can start <br class="d-none d-md-block"> selling!</p>
                  </div>
               </div>
            </div>
         </div>
         <div class="shortcode_widget_tab" id="BeSeller">
            <h3 class="short_code_title">Become A Seller</h3>
            <div class="ui_kit_tab mt30">
               <p class="mb25" style="font-size:16px;">Choose from the options below, fill the form to create a business account.</p>
               <!-- nav Pills Nav List Start -->
               <ul class="nav nav-pills" id="pills-tab" role="tablist">
                  <li class="nav-item" role="presentation">
                     <button class="nav-link active" id="pills-home-tab" data-bs-toggle="pill" data-bs-target="#pills-home" type="button" role="tab" aria-controls="pills-home" aria-selected="true">New User</button>
                  </li>
                  <li class="nav-item" role="presentation">
                     <button class="nav-link" id="pills-profile-tab" data-bs-toggle="pill" data-bs-target="#pills-profile" type="button" role="tab" aria-controls="pills-profile" aria-selected="false">Existing User</button>
                  </li>
               </ul>
               <!-- nav Pills Nav List End -->
               <!-- nav Pills Content Start -->
               <div class="tab-content pb30" id="pills-tabContent">
                  <div class="tab-pane fade show active" id="pills-home" role="tabpanel" aria-labelledby="pills-home-tab">
                     <p class="mb25" style="font-size:16px;">Create your business account today for free and start selling.</p>
                     <div class="row">
                        <div class="col-lg-6 col-md-6 d-none d-md-block">
                           <img src="<?php echo $auth->generate_url('asset/images/background/become-a-seller.webp'); ?>" style="width:100%;max-width:100%;border-radius:10px;" alt="become a seller">
                        </div>
                        <div class="col-12 col-lg-5 col-md-6 col-sm-12">
                           <div class="log_reg_form">
                             <h2 class="title text-center"><i class="fab fa-user"></i>&nbsp; Create Business Account</h2>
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
                                 <input type="hidden" style="display:none;" name="type" value="business">
                                 <?php 
                                 // Get referral code from URL or session
                                 $ref_code = null;
                                 if (isset($_GET['ref']) && !empty($_GET['ref'])) {
                                     $ref_code = $_GET['ref'];
                                 } elseif (isset($_SESSION['referral_code']) && !empty($_SESSION['referral_code'])) {
                                     $ref_code = $_SESSION['referral_code'];
                                 }
                                 if ($ref_code): ?>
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
                                 <div class="form-group input-group mb20">
                                   <input type="password" name="cpass" class="form-control pass" placeholder="******" required>
                                   <button style="height:55px;" class="btn btn-thm show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
                                 </div>
                                 <button type="submit" class="btn btn-signup btn-thm mt10">Create Account</button>
                               </form>
                             </div>
                           </div>
                        </div>
                     </div>

                  </div>
                  <div class="tab-pane fade" id="pills-profile" role="tabpanel" aria-labelledby="pills-profile-tab">
                     <p class="mb25" style="font-size:16px;">Change my account to a business account.</p>
                     <div class="row">
                        <div class="col-lg-6 col-md-6 d-none d-md-block">
                           <img src="<?php echo $auth->generate_url('asset/images/background/become-a-seller.webp'); ?>" style="width:100%;max-width:100%;border-radius:10px;" alt="become a seller">
                        </div>
                        <div class="col-12 col-lg-5 col-md-6 col-sm-12">
                           <div class="log_reg_form">
                             <h2 class="title text-center"><i class="fab fa-user"></i>&nbsp; Change To Business Account</h2>
                             <div class="sign_up_form">
                              <?php
                                 if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
                                    if ($user_data["acc_type"] != 'business') {
                              ?>
                               <form id="accSwitchForm">
                                 <div class="form-group">
                                   <label class="form-label">Your Email</label>
                                   <input type="email" name="email" class="form-control" placeholder="Enter your account email" required>
                                 </div>
                                 <button type="submit" class="btn btn-signup btn-thm mt10">Change Account</button>
                               </form>
                              <?php } else { ?>
                                 <div class="ui_kit_message_box">
                                   <div class="bgc-alice-blue p20" role="alert">Your account is already a business account?<br>You do not need to perform an account switch!
                                   </div>
                                 </div>
                              <?php
                                    }
                                 } else {
                              ?>
                                 <div class="ui_kit_message_box">
                                   <div class="bgc-alice-blue p20" role="alert">Already have an account with us?<br>You need to be logged in to perform an account switch!
                                   </div>
                                 </div>
                               <?php } ?>
                             </div>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
               <!-- nav Pills Content Start -->
            </div>
         </div>
      </div>
   </section>
   <div class="bdrt1"></div>
   
   <?php
   require_once'inc/footer.php';
   ?>