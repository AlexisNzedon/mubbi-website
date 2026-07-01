<?php require_once'../asset/php/Auth.php'; ?>
<!DOCTYPE html>
<html dir="ltr" lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf_token" content="<?php echo $csrf=$auth->createToken(); ?>" />
<meta name="keywords" content="auto parts, baby store, ecommerce, electronics, fashion, food, marketplace, modern, multi vendor, multipurpose, organic, responsive, shop, shopping, store">
<meta name="description" content="Zeomart - Multi-Vendor & Marketplace HTML Template">
<meta name="CreativeLayers" content="ATFN">
<!-- css file -->
<link rel="stylesheet" href="asset/css/bootstrap.min.css">
<link rel="stylesheet" href="asset/css/style.css">
<!-- Responsive stylesheet -->
<link rel="stylesheet" href="asset/css/responsive.css">
<!-- Title -->
<title>Mubbi - Your Digital Marketplace</title>
<!-- Favicon -->
<link href="asset/img/favicon.png" sizes="128x128" rel="shortcut icon" type="image/x-icon" />
<link href="asset/img/favicon.png" sizes="128x128" rel="shortcut icon" />
<link rel="stylesheet" href="asset/plugins/sweetalert2/sweetalert2.min.css">
<link rel="stylesheet" href="asset/plugins/select2/select2.min.css">
<link rel="stylesheet" href="asset/plugins/select2/select2-theme.min.css">
<link rel="stylesheet" href="asset/plugins/toastr/toastr.min.css">
</head>
<body>
<div class="wrapper">
  <div class="preloader"></div>

  <!-- header middle -->
  <div class="header_middle home6_style pt20 pb20 dn-992 bb1">
    <div class="container">
      <div class="row">
        <div class="col-xxl-2">
          <div class="header_top_logo_home6 d-flex align-items-center mb-3 mb-xxl-0 justify-content-center justify-content-xxl-center">
            <div class="logo me-4">Mubbi<span class="text-thm">.</span></div>
            <div class="home6_header_mini_menu_btn">
              <a class="menu-filter-btn" href="#"><img class="me-2" src="asset/images/desktop-nav-menu-dark.svg" alt="Desktop Menu Icon"> <span class="fw500 fz16 heading-color vam">Menu</span></a>
            </div>
          </div>
        </div>
        <div class="col-lg-5 col-xl-6 col-xxl-5">
          <div class="header_middle_advnc_search home6_style bgc-gmart-gray mb-3 mb-xxl-0 ms-xl-5">
            <div class="search_form_wrapper">
              <div class="row justify-content-center justify-content-xl-start mb-4 mb-xl-0">
                <div class="col-auto px-0 bgc-gmart-gray bdrs6006">
                  <div class="actegory">
                    <select class="selectpicker" id="selectbox_alCategory">
                      
                    </select>
                  </div>
                </div>
                <div class="col-auto bgc-gmart-gray">
                  <div class="top-search home6_style">
                    <form action="#" method="get" class="form-search" accept-charset="utf-8">
                      <div class="box-search pre_line">
                        <input class="form_control" type="text" name="search" placeholder="Search products…">
                        <div class="search-suggestions">
                          
                        </div><!-- /.search-suggestions -->
                      </div><!-- /.box-search -->
                    </form><!-- /.form-search -->
                  </div><!-- /.top-search -->
                </div>
                <div class="col-auto bgc-gmart-gray posr">
                  <div class="advscrh_frm_btn home6_style">
                    <button type="submit" class="btn search-btn"><span class="flaticon-search"></span></button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-7 col-xl-6 col-xxl-5">
          <div class="hm_log_fav_cart_widget text-center text-xxl-end">
            <div class="wrapper">
              <ul class="mb0">
                <li class="list-inline-item me-4">
                  <a class="header_top_iconbox home6_style text-start" href="page-help.html">
                    <div class="d-block d-md-flex">
                      <div class="icon"><span class="flaticon-phone"></span></div>
                      <div class="details">
                        <p class="subtitle">Hotline</p>
                        <h5 class="title">070-7722-2747</h5>
                      </div>
                    </div>
                  </a>
                </li>
                
                <li class="list-inline-item me-4">
                  <a class="header_top_iconbox home6_style text-start signin-filter-btn" href="#">
                    <div class="d-block d-md-flex">
                      <div class="icon"><span class="flaticon-profile"></span></div>
                      <div class="details">
                        <p class="subtitle">Sign In</p>
                        <h5 class="title">Account</h5>
                      </div>
                    </div>
                  </a>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <!-- Main Header Nav For Mobile -->
  <div id="page" class="stylehome1">
    <div class="mobile-menu">
      <div class="header stylehome1 home6_style">
        <div class="menu_and_widgets">
          <div class="mobile_menu_bar float-start">
            <a class="menubar" href="#menu"><span></span></a>
            <a class="mobile_logo" href="#"><img src="asset/img/logo.svg" alt="Mubbi Logo" width="120"></a>
          </div>
          <div class="mobile_menu_widget_icons">
            <ul class="cart mt15">
              <li class="list-inline-item">
                <a class="cart_btn signin-filter-btn" href="#"><span class="icon flaticon-profile"></span></a>
              </li>
            </ul>
          </div>
        </div>
        <div class="mobile_menu_search_widget">
          <div class="header_middle_advnc_search">
            <div class="container search_form_wrapper">
              <div class="row">
                <div>
                  <div class="top-search text-start">
                    <form action="#" method="get" class="form-search" accept-charset="utf-8">
                      <div class="box-search">
                        <input class="form_control" type="text" name="search" placeholder="Search products…">
                        <div class="search-suggestions text-start">

                        </div>
                      </div>
                    </form>
                  </div>
                </div>
                <div>
                  <div class="advscrh_frm_btn">
                    <button type="submit" class="btn search-btn"><span class="flaticon-search"></span></button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="posr"><div class="mobile_menu_close_btn"><span class="flaticon-close"></span></div></div>
      </div>
    </div>
    <!-- /.mobile-menu -->
  </div>

  <!-- Our Error Page -->
  <section class="coming-soon">
    <div class="container">
      <div class="row">
        <div class="col-lg-6 col-xl-6">
          <div class="text-center text-xl-start">
            <div class="animate_thumb">
              <img src="asset/images/resource/coming-soon.svg" alt="coming-soon">
            </div>
          </div>
        </div>
        <div class="col-lg-6 col-xl-5">
          <div class="error_page_content mt80 mt30-lg mb30 text-center text-lg-start ps-0 ps-lg-3">
            <div class="error_title">Coming Soon</div>
            <p>We’re almost done. Subscribe us to get notified once we set everything online.</p>
          </div>
          <div class="event_counter_plugin_container ps-0 ps-lg-3 text-center text-lg-start">
            <div class="event_counter_plugin_content">
              <ul>
                <li class="text-center"><span id="days"></span><span class="schdule">days</span></li>
                <li class="text-center"><span id="hours"></span><span class="schdule">Hours</span></li>
                <li class="text-center"><span id="minutes"></span><span class="schdule">Minutes</span></li>
                <li class="text-center"><span id="seconds"></span><span class="schdule">Seconds</span></li>
              </ul>
            </div>
          </div>
          <div class="ui_kit_input mt20 ps-0 ps-lg-3">
            <form id="subForm">
              <div class="form-group">
                <input type="email" class="form-control" placeholder="Your email address" name="email">

                <button style="width: 100%;" class="btn btn-thm mt20" type="submit">Subscribe</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>

</div>
<!-- Wrapper End -->
<script src="asset/js/jquery-3.6.0.js"></script>
<script src="asset/js/jquery-migrate-3.0.0.min.js"></script>
<script src="asset/js/popper.min.js"></script>
<script src="asset/js/bootstrap.min.js"></script> 
<script src="asset/js/bootstrap-select.min.js"></script>
<script src="asset/js/jquery.mmenu.all.js"></script>
<script src="asset/js/ace-responsive-menu.js"></script>
<script src="asset/js/snackbar.min.js"></script>
<script src="asset/js/simplebar.js"></script>
<script src="asset/js/parallax.js"></script>
<script src="asset/js/scrollto.js"></script>
<script src="asset/js/jquery-scrolltofixed-min.js"></script>
<script src="asset/js/jquery.counterup.js"></script>
<script src="asset/js/wow.min.js"></script>
<script src="asset/js/progressbar.js"></script>
<script src="asset/js/slider.js"></script>
<script src="asset/js/timepicker.js"></script> 
<script src="asset/js/scrollbalance.js"></script>
<script src="asset/js/single-counter.js"></script> <!-- Custom script for all pages --> 
<script src="asset/js/script.js"></script>
<script src="asset/plugins/sweetalert2/sweetalert2.min.js"></script>
<script src="asset/plugins/select2/select2.min.js"></script>
<script src="asset/plugins/toastr/toastr.min.js"></script>
<script src="asset/js/custom.js"></script>
</body>
</html>