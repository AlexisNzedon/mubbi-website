<!-- header middle -->
<div class="header_middle home6_style pt20 pb20 dn-992 bb1">
   <div class="container">
      <div class="row">
         <div class="col-xxl-2">
            <div class="header_top_logo_home6 d-flex align-items-center mb-3 mb-xxl-0 justify-content-center justify-content-xxl-center">
               <div class="home6_header_mini_menu_btn mt10">
                  <a class="menu-filter-btn" href="javascript:void(0)">
                     <img class="me-2" style="height:25px" src="<?php echo $auth->generate_url('asset/images/desktop-nav-menu-dark.svg'); ?>" alt="Desktop Menu Icon">
                     <img style="height:30px" src="<?php echo $auth->generate_url('asset/img/logo.svg'); ?>" alt="Mubbi Logo">
                  </a>
               </div>
            </div>
         </div>
         <div class="col-lg-5 col-xl-6 col-xxl-5">
            <div class="header_middle_advnc_search home6_style bgc-gmart-gray mb-3 mb-xxl-0 ms-xl-5">
               <div class="search_form_wrapper">
                  <div class="row justify-content-center justify-content-xl-start mb-4 mb-xl-0">
                     <div class="col-auto px-0 bgc-gmart-gray bdrs6006" hidden>
                        <div class="actegory">
                           <select class="selectpicker" id="selectbox_alCategory">
                              <option value="">Search type</option>
                              <option value="business">Search Business</option>
                              <option value="product">Search Product</option>
                           </select>
                        </div>
                     </div>
                     <div class="col-auto bgc-gmart-gray">
                        <div class="top-search home6_style">
                           <form class="form-search searchForm">
                              <div class="box-search pre_line">
                                 <input class="form_control" type="text" name="search-input" placeholder="Looking for?">
                                 <div class="search-suggestions" hidden>
                                    <div class="box-suggestions">
                                       <ul>
                                          <li>
                                             <div class="thumb">
                                                <img src="<?php echo $auth->generate_url('asset/images/listing/sf1.png'); ?>" alt="sf1.png">
                                             </div>
                                             <div class="info-product">
                                                <div class="item_title">Sony DJ Headphones 4334205465, Black, Standard</div>
                                                <div class="price"><span class="sale">$32.50</span></div>
                                             </div>
                                          </li>
                                       </ul>
                                    </div><!-- /.box-suggestions -->
                                 </div><!-- /.search-suggestions -->
                              </div><!-- /.box-search -->
                           </form><!-- /.form-search -->
                        </div><!-- /.top-search -->
                     </div>
                     <div class="col-auto bgc-gmart-gray posr">
                        <div class="advscrh_frm_btn home6_style">
                           <button class="btn search-btn searchBtn"><span class="flaticon-search"></span></button>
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
                     <?php
                        if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
                           $cntwish = $cntcart = 0;
                           if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
                               $sql = $auth->sqlSelect('SELECT quantity FROM tbl_cart WHERE user="'.$_SESSION['loggedUser']["userID"].'" AND type="wishlist" AND status=1');
                               if ($sql && $sql->num_rows > 0) {
                                   $cntwish = $sql->num_rows;
                               }
                               $sql1 = $auth->sqlSelect('SELECT quantity FROM tbl_cart WHERE user="'.$_SESSION['loggedUser']["userID"].'" AND type="cart" AND status=1');
                               if ($sql1 && $sql1->num_rows > 0) {
                                   while ($row = $sql1->fetch_assoc()) {
                                   $cntcart += $row["quantity"];
                                   }
                               }
                           }
                     ?>
                     <li class="list-inline-item me-4">
                        <a class="header_top_iconbox home6_style text-start" href="<?php echo $auth->generate_url('wishlist'); ?>">
                           <div class="d-block d-md-flex">
                              <div class="icon">
                                 <span>
                                    <img src="<?php echo $auth->generate_url('asset/images/icons/flaticon-heart-blue.svg'); ?>" alt="">
                                 </span>
                                 <span class="badge span-wish"><?php echo $cntwish; ?></span>
                              </div>
                              <div class="details">
                                 <p class="subtitle">My Item</p>
                                 <h5 class="title">Wishlist</h5>
                              </div>
                           </div>
                        </a>
                     </li>
                     <li class="list-inline-item">
                        <a class="header_top_iconbox home6_style text-start cart-filter-btn" href="javascript:void(0)">
                           <div class="d-block d-md-flex">
                              <div class="icon">
                                 <span>
                                    <img src="<?php echo $auth->generate_url('asset/images/icons/flaticon-shopping-cart-blue.svg'); ?>" alt="">
                                 </span>
                                 <span class="badge span-cart"><?php echo $cntcart; ?></span>
                              </div>
                              <div class="details">
                                 <p class="subtitle">My Order</p>
                                 <h5 class="title">Cart</h5>
                              </div>
                           </div>
                        </a>
                     </li>
                     <li class="list-inline-item me-4">
                        <a class="header_top_iconbox home6_style text-start" href="<?php echo $auth->generate_url('dashboard'); ?>">
                           <div class="d-block d-md-flex">
                              <div class="details">
                                 <img style="height:55px;width:55px;border-radius:50%;margin-top:-7px;" src="<?php echo $auth->generate_url('asset/img/user/'.$user_data["photo"]); ?>" alt="user account image">
                              </div>
                           </div>
                        </a>
                     </li>
                     <?php } else { ?>
                     <li class="list-inline-item me-4">
                        <a class="header_top_iconbox home6_style text-start signin-filter-btn" href="<?php echo $auth->generate_url('log-in'); ?>">
                           <div class="d-block d-md-flex">
                              <div class="icon"><span class="flaticon-profile"></span></div>
                              <div class="details">
                                 <p class="subtitle">Sign In</p>
                                 <h5 class="title">Account</h5>
                              </div>
                           </div>
                        </a>
                     </li>
                     <?php } ?>
                  </ul>
               </div>
            </div>
         </div>
      </div>
   </div>
</div>

<!-- Body Ovelay Behind Sidebar -->
<div class="hiddenbar-body-ovelay"></div>

<!-- Sign In Hiddn SideBar -->
<div class="signin-hidden-sbar">
   <div class="hsidebar-header">
      <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
      <h4 class="title">Sign-In</h4>
   </div>
   <div class="hsidebar-content">
      <div class="log_reg_form sidebar_area">
         <div class="login_form">
            <form id="loginForm">
               <div class="mb-2 mr-sm-2">
                  <label class="form-label">Email address</label>
                  <input type="email" name="email" class="form-control" placeholder="username@domain.com" required>
               </div>
               <label class="form-label">Password</label>
               <div class="form-group input-group mb5">
                  <input type="password" name="secret" class="form-control pass" placeholder="******" required>
                  <button style="height:55px;" class="btn btn-thm show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
               </div>
               <div class="custom-control custom-checkbox">
                  <a class="btn-fpswd float-end" href="javascript:void(0)" id="resetPass">Lost your password?</a>
               </div>
               <button type="submit" class="btn btn-log btn-thm mt20">Login</button>
               <p class="text-center mb25 mt10">Don't have an account? <a href="<?php echo $auth->generate_url('sign-up'); ?>">Create account</a></p>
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
<!--End Sign In Hiddn SideBar -->

  <div class="contactseller-hidden-sbar">
    <div class="hsidebar-header">
        <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
        <h4 class="title">Seller Contact Information</h4>
    </div>
    <div class="hsidebar-content">
      <div class="log_reg_form sidebar_area">
         <div class="login_form">
            <p class="heading-color fz16">You can contact this seller directly using the information below.</p>
            <hr>
            <div class="ui_kit_table">
              <table class="table">
                <tbody>
                  <tr class="bgc-alice-blue">
                    <td class="body-color"><i class="fas fa-phone"></i></td>
                    <td class="body-color"><a id="biz-phone1"></a></td>
                  </tr>
                  <tr>
                    <td class="body-color"><i class="fas fa-phone"></i></td>
                    <td class="body-color"><a id="biz-phone2"></a></td>
                  </tr>
                  <tr class="bgc-alice-blue">
                    <td class="body-color"><i class="fas fa-at"></i></td>
                    <td class="body-color"><a id="biz-email"></a></td>
                  </tr>
                </tbody>
              </table>
            </div>
         </div>
      </div>
    </div>
  </div>

<!-- Your Cart Hiddn SideBar -->
<div class="cart-hidden-sbar">
   <div class="hsidebar-header">
      <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
      <h4 class="title">Your Cart</h4>
   </div>
   <div class="hsidebar-content">
      <div class="log_fav_cart_widget hsidebar_home_page">
         <div class="wrapper mini_cart">
            <ul class="cart">
               <?php
                  $arr_cart = array();
                  if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
                    $sql = $auth->sqlSelect('SELECT product,color,quantity,siz FROM tbl_cart WHERE user="'.$_SESSION['loggedUser']["userID"].'" AND type="cart" AND status=1');
                    if ($sql && $sql->num_rows > 0) {
                        while ($row = $sql->fetch_assoc()) {
                           if(!empty(trim(str_replace('PID-', '', $row["product"])))){
                              $arr_cart[] = array('pid'=>str_replace('PID-', '', $row["product"]),'colr'=>$row["color"],'qty'=>$row["quantity"],'siz'=>$row["siz"]);
                           } else {
                              $auth->sqlUpdate('DELETE FROM tbl_cart WHERE product=?', 's', $row['product']);
                           }
                        }
                    }
                  }
                  if (count($arr_cart) > 0) {
                    $cartTotal = 0;
               ?>
               <li class="list-inline-item">
                  <ul class="dropdown_content">
                     <?php
                        foreach ($arr_cart as $key => $value) {
                           $cartProductId = 'PID-'.$value['pid'];
                           $cartProduct = $auth->getData(false,'tbl_product',array('product'=>$auth->XSS($cartProductId)));
                           $cartProductInfo = $auth->getData(true,'tbl_product_details',array('product_id'=>$cartProductId));
                           $cartInfoArr = array();
                           $cartInfoArr[0] = mubbi_product_cover_filename($auth, $cartProductId, $cartProduct);
                           if ($cartProductInfo !== false) {
                              for ($i=0; $i < count($cartProductInfo); $i++) { 
                                  $cartInfoArr[$cartProductInfo[$i]["input_name"]] = $cartProductInfo[$i]["input_value"];
                              }
                           }
                           $cartTotal += $cartProduct["price"]*$value["qty"];
                     ?>
                     <li class="list_content">
                        <div>
                           <img class="float-start mt10" onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $auth->generate_url('asset/img/product/'.$cartInfoArr[0]); ?>" alt="product image">
                           <p><?php echo $cartProduct["name"]; ?></p>
                           <div class="cart_btn home_page_sidebar mt10">
                              <div class="quantity-block" style="padding:5px 12px;">
                                 Quantity: <span class="mini_cart_qty"><?php echo $value["qty"] ?></span>
                              </div>
                              <span class="home_page_sidebar price"><?php echo $auth->naira($cartProduct["price"]); ?></span>
                           </div>
                           <a href="javascript:void(0)" class="delete-cart-item" name="<?php echo $value["pid"]; ?>" qty="<?php echo $value["qty"] ?>" colr="<?php echo $value["colr"] ?>" siz="<?php echo $value["siz"] ?>"><span class="close_icon"><i class="flaticon-close"></i></span></a>
                        </div>
                     </li>
                     <?php
                        }
                     ?>
                     
                     <li class="list_content_total_price">
                        <h5>Total: <span class="total_price float-end"><?php echo $auth->naira($cartTotal); ?></span></h5>
                     </li>
                  </ul>
               </li>
               <?php
                  } else {
               ?>
               <div class="container ui_kit_message_box mt50">
                 <div class="alert alart_style_two alert-dismissible fade show" role="alert"> You have no items in your cart.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                 </div>
              </div>
               <?php } ?>
            </ul>
         </div>
      </div>
   </div>
   <div class="hsidebar_footer_content">
      <?php
         if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
      ?>
      <div class="list_last_content">
         <div class="lc">
            <a style="max-width:90%!important;" href="<?php echo $auth->generate_url('cart'); ?>" class="cart_btns btn btn-white">View Cart</a>
         </div>
      </div>
      <?php } ?>
   </div>
</div>
<!--End Your Cart Hiddn SideBar -->
                  
<!-- Your Menu Hiddn SideBar -->
<div class="menu-hidden-sbar-left">
   <div class="hsidebar-header">
      <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
      <h4 class="title">Menu</h4>
   </div>
   <div class="hsidebar-content">
      <div class="leftside_navbar_content_details">
         <div class="leftside_navbar_menu">
            <ul class="navbar-nav">
               <?php
                  if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
               ?>
               <li class="nav-item">
                  <a class="nav-link" href="<?php echo $auth->generate_url('dashboard'); ?>">My Dashboard</a>
               </li>
               <?php } ?>
               <li class="nav-item">
                 <a class="nav-link collapsed" href="#sidebarHomePages" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarHomePages">Our Pages <i class="fa fa-angle-right arrow"></i></a>
                 <div class="collapse" id="sidebarHomePages">
                   <ul class="nav nav-sm flex-column">
                     <li class="nav-item"><a href="<?php echo $auth->site_url(); ?>" class="nav-link">Home</a></li>
                     <li class="nav-item"><a href="<?php echo $auth->generate_url('about-us'); ?>" class="nav-link">About Us</a></li>
                     <li class="nav-item"><a href="<?php echo $auth->generate_url('contact-us'); ?>" class="nav-link">Contact Us</a></li>
                     <li class="nav-item"><a href="<?php echo $auth->generate_url('help-centre'); ?>" class="nav-link">Help Centre</a></li>
                     <li class="nav-item"><a href="<?php echo $auth->generate_url('become-seller'); ?>" class="nav-link">Become A Seller</a></li>
                     <li class="nav-item"><a href="<?php echo $auth->generate_url('frequently-asked-questions'); ?>" class="nav-link">Frequently Asked Questions</a></li>
                   </ul>
                 </div>
               </li>
               <li class="nav-item"><a href="<?php echo $auth->generate_url('privacy-policy'); ?>" class="nav-link">Privacy Policy</a></li>
               <li class="nav-item"><a href="<?php echo $auth->generate_url('terms-condition'); ?>" class="nav-link">Terms & Conditions</a></li>
               <li class="title my-3 bb1 pl20 fz20 fw500 pb-3">Browse Categories</li>
               <?php
                  $side_nav_cats = $auth->getData(true,'tbl_category',array('parent'=>0));
                  if ($side_nav_cats !== false) {
                     $cnt = 0;
                     foreach ($side_nav_cats as $side_nav_cat) {
                        $cnt++;
                        $side_nav_cat_subs = $auth->getData(true,'tbl_category',array('parent'=>$side_nav_cat["id"]));
               ?>
               <li class="nav-item">
                  <a class="nav-link collapsed" href="#sidebarHomeCat<?php echo $cnt; ?>" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarHomeCat<?php echo $cnt; ?>"><span class="<?php echo $side_nav_cat["icon"] ?>"></span> <?php echo $side_nav_cat["name"]; ?> <i class="fa fa-angle-right arrow"></i></a>
                  <div class="collapse" id="sidebarHomeCat<?php echo $cnt; ?>">
                     <?php if($side_nav_cat_subs !== false){ ?>
                     <ul class="nav nav-sm flex-column">
                        <?php foreach($side_nav_cat_subs as $side_nav_cat_sub){ ?>
                        <li class="nav-item"><a href="<?php echo $auth->generate_url('category/'.$side_nav_cat_sub["slug"]); ?>" class="nav-link"><?php echo $side_nav_cat_sub["name"]; ?></a></li>
                        <?php } ?>
                     </ul>
                     <?php } ?>
                 </div>
               </li>
               <?php
                     }
                  }
               ?>
            </ul>
         </div>
      </div>
   </div>
</div>
<!--End Your Menu Hiddn SideBar -->
                  
<!-- Main Header Nav For Mobile -->
<div id="page" class="stylehome1">
   <div class="mobile-menu">
      <div class="header stylehome1 home6_style">
         <div class="menu_and_widgets">
            <div class="mobile_menu_bar float-start">
               <a class="menubar" href="#menu"><span></span></a>
               <a class="mobile_logo" href="#menu">
                  <img style="height:25px" src="<?php echo $auth->generate_url('asset/img/logo.svg'); ?>" alt="mubbi logo">
               </a>
            </div>
            <div class="mobile_menu_widget_icons">
               <ul class="cart mt15">
                  <?php
                     if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
                        $cntwish = $cntcart = 0;
                        if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
                            $sql = $auth->sqlSelect('SELECT quantity FROM tbl_cart WHERE user="'.$_SESSION['loggedUser']["userID"].'" AND type="wishlist" AND status=1');
                            if ($sql && $sql->num_rows > 0) {
                                $cntwish = $sql->num_rows;
                            }
                            $sql1 = $auth->sqlSelect('SELECT quantity FROM tbl_cart WHERE user="'.$_SESSION['loggedUser']["userID"].'" AND type="cart" AND status=1');
                            if ($sql1 && $sql1->num_rows > 0) {
                                while ($row = $sql1->fetch_assoc()) {
                                $cntcart += $row["quantity"];
                                }
                            }
                        }
                  ?>
                  <li class="list-inline-item">
                     <a class="cart_btn" href="<?php echo $auth->generate_url('en/account/wishlist'); ?>">
                        <span class="icon">
                           <img src="<?php echo $auth->generate_url('asset/images/icons/flaticon-heart.svg'); ?>" alt="">
                        </span>
                        <span class="badge bgc-thm"><?php echo $cntwish; ?></span>
                     </a>
                  </li>
                  <li class="list-inline-item">
                     <a class="cart_btn cart-filter-btn" href="javascript:void(0)">
                        <span class="icon">
                           <img src="<?php echo $auth->generate_url('asset/images/icons/flaticon-shopping-cart.svg'); ?>" alt="">
                        </span>
                        <span class="badge bgc-thm"><?php echo $cntcart; ?></span>
                     </a>
                  </li>
                  <li class="list-inline-item" style="overflow:hidden;">
                     <a class="cart_btn" style="border:none;" href="<?php echo $auth->generate_url('dashboard'); ?>">
                        <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" style="width:100%;border-radius:50%;margin-top:-5px;" src="<?php echo $auth->generate_url('asset/img/user/'.$user_data["photo"]); ?>" alt="user account image">
                     </a>
                  </li>
                  <?php } else { ?>
                  <li class="list-inline-item">
                     <a class="cart_btn signin-filter-btn" href="javascript:void(0)"><span style="font-size:20px;" class="icon flaticon-profile"></span></a>
                  </li>
                  <?php } ?>
               </ul>
            </div>
         </div>
         <div class="mobile_menu_search_widget">
            <div class="header_middle_advnc_search">
               <div class="container search_form_wrapper">
                  <div class="row">
                     <div>
                        <div class="top-search text-start">
                           <form class="form-search searchForm">
                              <div class="box-search">
                                 <input class="form_control" type="text" name="search-input2" placeholder="Looking for?">
                                 <div class="search-suggestions text-start" hidden>
                                    <div class="box-suggestions">
                                       <ul>
                                          <li>
                                             <div class="thumb">
                                                <img src="<?php echo $auth->generate_url('asset/images/listing/sf1.png'); ?>" alt="sf1.png">
                                             </div>
                                             <div class="info-product">
                                                <div class="item_title">Sony DJ Headphones 4334205465, Black, Standard</div>
                                                <div class="price"><span class="sale">$32.50</span></div>
                                             </div>
                                          </li>
                                       </ul>
                                    </div><!-- /.box-suggestions -->
                                 </div>
                              </div>
                           </form>
                        </div>
                     </div>
                     <div>
                        <div class="advscrh_frm_btn">
                           <button class="btn search-btn searchBtn"><span class="flaticon-search"></span></button>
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
   <nav id="menu" class="stylehome1">
      <ul>
         <li><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
         <li>
            <span>Our Pages</span>
            <ul>
               <li><a href="<?php echo $auth->generate_url('about-us'); ?>">About Us</a></li>
               <li><a href="<?php echo $auth->generate_url('contact-us'); ?>">Contact Us</a></li>
               <li><a href="<?php echo $auth->generate_url('help-centre'); ?>">Help Centre</a></li>
               <li><a href="<?php echo $auth->generate_url('become-seller'); ?>">Become A Seller</a></li>
               <li><a href="<?php echo $auth->generate_url('frequently-asked-questions'); ?>">Frequently Asked Questions</a></li>
            </ul>
         </li>
         <li><a href="<?php echo $auth->generate_url('privacy-policy'); ?>">Privacy Policy</a></li>
         <li><a href="<?php echo $auth->generate_url('terms-condition'); ?>">Terms & Conditions</a></li>
         <li class="title my-3 bb1 pl20 fz20 fw500 pb-3">Browse Categories</li>
         <?php
            $side_nav_cats = $auth->getData(true,'tbl_category',array('parent'=>0));
            if ($side_nav_cats !== false) {
               $cnt = 0;
               foreach ($side_nav_cats as $side_nav_cat) {
                  $cnt++;
                  $side_nav_cat_subs = $auth->getData(true,'tbl_category',array('parent'=>$side_nav_cat["id"]));
         ?>
         <li>
            <span><i class="<?php echo $side_nav_cat["icon"] ?> mr20"></i><?php echo $side_nav_cat["name"]; ?></span>
            <?php if($side_nav_cat_subs !== false){ ?>
            <ul>
               <?php foreach($side_nav_cat_subs as $side_nav_cat_sub){ ?>
               <li>
                  <a href="<?php echo $auth->generate_url('category/'.$side_nav_cat_sub["slug"]); ?>">
                     <?php echo $side_nav_cat_sub["name"]; ?>
                  </a>
               </li>
               <?php } ?>
            </ul>
            <?php } ?>
         </li>
         <?php
               }
            }
         ?>
      </ul>
   </nav>
</div>

<?php if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) { ?>
<input type="hidden" id="session">
<?php } ?>