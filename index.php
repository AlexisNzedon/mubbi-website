<?php
   // Load required classes for SEO before header
   require_once'asset/php/Auth.php';
   require_once'asset/php/SEO.php';
   $seo_helper_temp = new SEO();
   
   // Generate Organization structured data
   $organization_data = $seo_helper_temp->generateOrganizationStructuredData([
       'description' => 'Mubbi - Your Digital Marketplace where sellers meet buyers',
       'contact_email' => 'contact@mubbi.com.ng'
   ]);
   
   // Generate Website structured data with SearchAction
   $website_data = $seo_helper_temp->generateWebsiteStructuredData();
   
   $seo_data = [
       'title' => 'Mubbi - Your Digital Marketplace - Sellers Meet Buyers',
       'description' => 'Shop from trusted sellers on Mubbi. Your digital marketplace for quality products. Create your business account and start selling today!',
       'keywords' => 'Mubbi, online marketplace, ecommerce, buy online, sellers, digital marketplace, Nigeria',
       'image' => $seo_helper_temp->generate_url('asset/img/Mubbi.jpg'),
       'url' => $seo_helper_temp->site_url(),
       'canonical' => $seo_helper_temp->site_url(),
       'type' => 'website',
       'noindex' => false,
       'structured_data' => [
           $organization_data,
           $website_data
       ]
   ];

   require_once'inc/header.php';
?>
<script type="text/javascript" src="<?php echo $setting->generate_url('asset/js/types.js'); ?>"></script>
<div class="wrapper ovh">
   <!--<div class="preloader"></div>-->

   <?php
      require_once'inc/nav.php';
      require_once'inc/nav-cat.php';
   ?>
   
   <!-- Home Design -->
   <section class="home-one mt50">
      <div class="container">
         <div class="row">
            <div class="col-xl-8">
               <div class="main-banner-wrapper home1_style at_home6 bdrs6 mb-4 mb-xl-0">
                  <div class="banner-style-one owl-theme owl-carousel">
                     <div class="slide slide-one" style="background-image: url(<?php echo $auth->generate_url('asset/images/background/home6-bg1.png'); ?>);background-position: center;height: 510px;">
                        <div class="container">
                           <div class="row home-content">
                              <div class="col-lg-5 pl60">
                                 <span class="tag home6_style">Special Offer</span>
                                 <h3 class="banner-title color-white"><span class="fw400">Own </span><br>A Shop</h3>
                                 <p class="color-white">Register your business, Create your online shop & Get your business link.</p>
                                 <a href="<?php echo $auth->generate_url('become-seller'); ?>" class="btn banner-btn home6_style btn-white btn-thm bdrs6">Create Business Account</a>
                              </div>
                              <div class="col-lg-7 px-0 d-none d-lg-block">
                                 <div class="animate_content text-center text-xl-start">
                                    <div class="animate_thumb">
                                       <!-- <img src="<?php echo $auth->generate_url('asset/images/home/home6-item.png'); ?>" alt="Home 6 Product"> -->
                                    </div>
                                 </div>
                              </div>
                           </div>
                        </div>
                     </div>
                     <div class="slide slide-one" style="background-image: url(<?php echo $auth->generate_url('asset/images/background/home6-bg1.png'); ?>);background-position: center;height: 510px;">
                        <div class="container">
                           <div class="row home-content">
                              <div class="col-lg-5 pl60">
                                 <span class="tag home6_style">Meet Vendors</span>
                                 <h3 class="banner-title color-white"><span class="fw400">Create</span><br>An Account</h3>
                                 <p class="color-white">Signup today and shop from top business owners.</p>
                                 <a href="<?php echo $auth->generate_url('sign-up'); ?>" class="btn banner-btn home6_style btn-white btn-thm bdrs6">Register Now</a>
                              </div>
                              <div class="col-lg-7 px-0 d-none d-lg-block">
                                 <div class="animate_content text-center text-xl-start">
                                    <div class="animate_thumb">
                                       <!-- <img src="<?php echo $auth->generate_url('asset/images/home/home6-item.png'); ?>" alt="Home 6 Product"> -->
                                    </div>
                                 </div>
                              </div>
                           </div>
                        </div>
                     </div>
                  </div>
                  </div><!-- /.main-banner-wrapper -->
               </div>
               <div class="col-xl-4">
                  <!-- Mubbi Associates Promotional Banner -->
                  <div class="banner_one home1_style at_home6_home_area color1 mb30" style="background: linear-gradient(135deg, #041E42 0%, #F5C34B 100%); border-radius: 10px; padding: 20px;">
                     <div class="text-center" style="color: white;">
                        <h4 class="mb-2" style="color: white;"><i class="fa fa-handshake"></i> Become An Associate</h4>
                        <p class="mb-3" style="font-size: 14px; color: white;">Earn <?php echo number_format(10, 0); ?>% commission on every subscription referral!</p>
                        <a href="<?php echo $auth->generate_url('become-an-associate'); ?>" class="btn btn-white btn-sm">Learn More</a>
                     </div>
                  </div>
                  <div class="banner_one home1_style at_home6_home_area color1 mb30 text-center">
                     <div class="thumb style1"><a href="https://wa.me/2347077222747?text=Thanks for reaching out to MubbiNG" target="_blank"><img src="<?php echo $auth->generate_url('asset/img/ads.jpg'); ?>" alt="advert"></a></div>
                  </div>
               </div>
            </div>
         </div>
      </section>
      
      <!-- Top Category -->
      <section class="top-category pb60 pt70">
         <div class="container">
            <div class="row">
               <div class="col-sm-6">
                  <div class="main-title text-center text-sm-start">
                     <h2>Shop by Category</h2>
                  </div>
               </div>
               <div class="col-sm-6">
                  <div class="main-title text-center text-sm-end mb-5">
                     <a class="title_more_btn mt10" href="<?php echo $setting->generate_url('category-list/'); ?>">View All Categories</a>
                  </div>
               </div>
            </div>
            <div class="row">
               <div class="col-lg-12">
                  <div class="shop_item_7grid_slider nav_none dots_none">
                     <?php
                        $cats = $auth->getData('table','tbl_category WHERE status=1 ORDER BY name ASC');
                        if ($cats !== false) {
                            foreach ($cats as $cat) {
                                if($cat["parent"] == 0){
                     ?>
                     <div class="item">
                        <a href="<?php echo $setting->generate_url('category/').$cat["slug"]; ?>">
                           <div class="iconbox home6_style">
                              <div class="icon"><img src="<?php echo $auth->generate_url('asset/img/category/'.$cat["img"]); ?>" alt="<?php echo $cat["name"]; ?>"></div>
                              <div class="details">
                                 <h5 class="title"><?php echo $cat["name"]; ?></h5>
                              </div>
                           </div>
                        </a>
                     </div>
                     <?php
                                }
                            }
                        }
                     ?>
                  </div>
               </div>
            </div>
         </div>
      </section>

      <?php
         $featured_bizs = $auth->sqlSelect('SELECT * FROM tbl_business WHERE status=1 ORDER BY RAND() LIMIT 12');
      ?>

      <!-- Top Business  -->
      <section class="featured-product pt0">
         <div class="container">
            <div class="row">
               <div class="col-md-7">
                  <div class="main-title text-center text-md-start">
                     <h2>Top Selling Businesses</h2>
                  </div>
               </div>
               <div class="col-md-5">
                  <div class="main-title text-center text-sm-end mb-5">
                     <a class="title_more_btn mt10" href="<?php echo $setting->generate_url('business-list/'); ?>">See All</a>
                  </div>
               </div>
            </div>
            <div class="row">
               <div class="col-lg-12">
                  <div class="row">
                     <?php
                        if ($featured_bizs !== false) {
                           while ($featured_biz = $featured_bizs->fetch_assoc()) {
                              $biz_shops = $auth->getData(true,'tbl_shop',array('business'=>$featured_biz["business"]));
                              $b_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
                              $b_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$featured_biz["business"]));
                              if ($b_reviews !== false) {
                              $total = 0;
                              $rt_cnt = count($b_reviews);
                              foreach ($b_reviews as $rev) {
                                $total += $rev["rating"];
                                if ($rev["rating"] == 5) {
                                  $five++;
                                }
                                if ($rev["rating"] == 4) {
                                  $four++;
                                }
                                if ($rev["rating"] == 3) {
                                  $three++;
                                }
                                if ($rev["rating"] == 2) {
                                  $two++;
                                }
                                if ($rev["rating"] == 1) {
                                  $one++;
                                }
                              }
                              $b_rating = round($total/$rt_cnt);
                              }
                     ?>
                     <div class="col-md-6 col-xl-3">
                        <div class="vendor_grid">
                           <div class="thumb">
                              <a href="<?php echo $auth->generate_url('business/'.$featured_biz["slug"]); ?>">
                                 <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/business/'.$featured_biz['logo']); ?>" alt="Business Image">
                              </a>
                           </div>
                           <div class="details">
                              <h5 class="title"><?php echo $featured_biz["name"]; ?></h5>
                              <div class="flex-grow-1 mb5">
                                 <div class="d-block d-md-flex">
                                    <div class="sspd_postdate me-2 mb10-sm">
                                       <div class="sspd_review">
                                          <ul class="mb0">
                                             <?php
                                                for ($i=1; $i <= 5; $i++) {
                                                  if ($i <= $b_rating) {
                                              ?>
                                              <li class="list-inline-item"><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                                              <?php
                                                  } else {
                                              ?>
                                              <li class="list-inline-item"><a href="javascript:void(0)"><i class="fal fa-star"></i></a></li>
                                              <?php
                                                  }
                                                }
                                             ?>
                                          </ul>
                                       </div>
                                    </div>
                                    <h6 class="sub_title"><?php echo $rt_cnt; ?>&nbsp;review(s)</h6>
                                 </div>
                              </div>
                              <div class="vendor_address mb10">
                                 <ul class="mb0">
                                    <?php if($featured_biz["description"] != ''){  ?>
                                       <li class="mb-2"><span class="fa fa-cog"></span>&nbsp; 
                                          <a href="<?php echo $auth->generate_url('business/'.$featured_biz["slug"]); ?>">
                                             <?php echo $auth->truncateString($featured_biz["description"]); ?>
                                          </a>
                                       </li>
                                    <?php } ?>
                                    <?php
                                        if($biz_shops !== false){
                                            $_shopped = array();
                                    ?>
                                    <li style="overflow:hidden;max-height:120px;">
                                       <span class="fa fa-location-dot"></span>&nbsp; 
                                       <a href="<?php echo $auth->generate_url('business/'.$featured_biz["slug"]); ?>">
                                          <?php
                                             foreach ($biz_shops as $_shp) {
                                                 if(!in_array($_shp["lga"],$_shopped)){
                                                     $_shopped[] = $_shp["lga"];
                                                    echo '<span style="border:1px solid #eaeaea;border-radius:30px;padding:2px 5px;margin:2px;font-size:14px;">'.$_shp["lga"].' '.$_shp["state"].'</span>';
                                                 }
                                             }
                                          ?>
                                       </a>
                                    </li>
                                    <?php } ?>
                                 </ul>
                              </div>
                              <div class="d-grid">
                                 <a class="btn btn-gray" href="<?php echo $auth->generate_url('business/'.$featured_biz["slug"]); ?>">Visit Store</a>
                              </div>
                           </div>
                        </div>
                     </div>
                     <?php
                           }
                        }
                     ?>
                  </div>
               </div>
            </div>
         </div>
      </section>
      
      <!-- Delivery Divider -->
      <!-- <section class="deliver-divider-home6 pt0 pb90">
         <div class="container">
            <div class="row">
               <div class="col-lg-12">
                  <div class="online_delivery home6_style text-center">
                     <h5 class="title">We can decide to come up with a random quote here or remove it entirely.</h5>
                  </div>
               </div>
            </div>
         </div>
      </section> -->

      <!-- Headphones  -->
      <!-- <section class="electornics-product pt-0 pb60">
         <div class="container">
            <div class="row">
               <div class="col-sm-6">
                  <div class="main-title text-center text-sm-start mb10">
                     <h2>Headphones</h2>
                  </div>
               </div>
               <div class="col-sm-6">
                  <div class="main-title text-center text-sm-end mb-5">
                     <a class="title_more_btn mt10" href="page-shop-list-v2.html">See All</a>
                  </div>
               </div>
            </div>
            <div class="row">
               <div class="col-xl-5">
                  <div class="banner_home6_style large_style p-4 mb30">
                     <div class="thumb"><img class="img-fluid float-end dn-500" src="asset/images/banner/headphone-buds-large.png" alt="smartwatch"></div>
                     <div class="details">
                        <p class="para heading-color">Now in moon gray</p>
                        <h3 class="title">Beats <br>Studio Buds</h3>
                        <a href="page-shop-list-v1.html" class="shop_btn">Shop Now</a>
                     </div>
                  </div>
               </div>
               <div class="col-xl-7">
                  <div class="row">
                     <div class="col-sm-6 col-lg-4">
                        <div class="banner_home6_style p-4 mb30">
                           <div class="thumb">
                              <img class="img-fluid float-end mt-3" src="asset/images/shop-items/home6-hp1.png" alt="EarPhone">
                           </div>
                           <div class="details">
                              <h5 class="title">Over-Ear</h5>
                              <p class="para">29 items</p>
                           </div>
                        </div>
                        <div class="banner_home6_style p-4 mb30">
                           <div class="thumb">
                              <img class="img-fluid float-end mt-5" src="asset/images/shop-items/home6-hp2.png" alt="smartdevice.png">
                           </div>
                           <div class="details">
                              <h5 class="title">Sports & Fitness</h5>
                              <p class="para">29 items</p>
                           </div>
                        </div>
                     </div>
                     <div class="col-sm-6 col-lg-4">
                        <div class="banner_home6_style p-4 mb30">
                           <div class="thumb">
                              <img class="img-fluid float-end mt-3" src="asset/images/shop-items/home6-hp3.png" alt="EarPhone">
                           </div>
                           <div class="details">
                              <h5 class="title">On-Ear</h5>
                              <p class="para">29 items</p>
                           </div>
                        </div>
                        <div class="banner_home6_style p-4 mb30">
                           <div class="thumb">
                              <img class="img-fluid float-end mt-5" src="asset/images/shop-items/home6-hp4.png" alt="smartdevice.png">
                           </div>
                           <div class="details">
                              <h5 class="title">Bluetooth Headphones</h5>
                              <p class="para">29 items</p>
                           </div>
                        </div>
                     </div>
                     <div class="col-sm-6 col-lg-4">
                        <div class="banner_home6_style p-4 mb30">
                           <div class="thumb">
                              <img class="img-fluid float-end mt-4" src="asset/images/shop-items/home6-hp5.png" alt="EarPhone">
                           </div>
                           <div class="details">
                              <h5 class="title">In-Ear</h5>
                              <p class="para">29 items</p>
                           </div>
                        </div>
                        <div class="banner_home6_style p-4 mb30">
                           <div class="thumb">
                              <img class="img-fluid float-end mt-3" src="asset/images/shop-items/home6-hp6.png" alt="smartdevice.png">
                           </div>
                           <div class="details">
                              <h5 class="title">Premium Audio</h5>
                              <p class="para">29 items</p>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </section> -->

      <?php
         $query = "WITH RECURSIVE subcategories AS (
            SELECT id FROM tbl_category WHERE parent = ? AND type = 'sub'
            UNION ALL
            SELECT c.id FROM tbl_category c
            INNER JOIN subcategories s ON c.parent = s.id
            WHERE c.type = 'sub'
         )
         SELECT p.*
         FROM tbl_product p
         WHERE p.sub_cat IN (SELECT id FROM subcategories) AND status=1
         ORDER BY RAND() LIMIT 10";

         $electronicProducts = $auth->sqlSelect($query, "i", 1); // the numbers here are the ids of the primary cat e.g electronics is 1

         $phoneTabProducts = $auth->sqlSelect($query, "i", 3); // the numbers here are the ids of the primary cat e.g electronics is 1

         $fashionProducts = $auth->sqlSelect($query, "i", 7); // the numbers here are the ids of the primary cat e.g electronics is 1

      ?>

      <!-- Top selling products  -->
      <section class="electornics-product pt-0">
         <div class="container">
            <div class="row mt30">
               <div class="col-xl-4">
                  <div class="main-title text-center text-xl-start">
                     <h2>Top Selling Products</h2>
                  </div>
               </div>
               <div class="col-xl-8">
                  <div class="popular_listing_sliders ui_kit_tab style2">
                     <div class="nav nav-tabs mb30 justify-content-center justify-content-xl-end" role="tablist">
                        <button class="nav-link active" id="nav-telvisn-tab" data-bs-toggle="tab" data-bs-target="#nav-telvisn" role="tab" aria-controls="nav-telvisn" aria-selected="true">Electronics</button>
                        <button class="nav-link" id="nav-dgtcble-tab" data-bs-toggle="tab" data-bs-target="#nav-dgtcble" role="tab" aria-controls="nav-dgtcble" aria-selected="false">Phones & Tabs</button>
                        <button class="nav-link" id="nav-mdiastrmr-tab" data-bs-toggle="tab" data-bs-target="#nav-mdiastrmr" role="tab" aria-controls="nav-mdiastrmr" aria-selected="false">Fashion</button>
                     </div>
                  </div>
               </div>
            </div>
            <div class="row">
               <div class="col-lg-12">
                  <div class="popular_listing_sliders row ui_kit_tab style2">
                     <!-- Tab panes -->
                     <div class="tab-content col-lg-12" id="nav-tabContent2">
                        <div class="tab-pane fade show active" id="nav-telvisn" role="tabpanel" aria-labelledby="nav-telvisn-tab">
                           <div class="row">
                              <div class="col-lg-12">
                                 <div class="navi_pagi_bottom_center shop_item_5grid_slider px-2">
                                    <?php
                                      if($electronicProducts !== false) {
                                          while($product = $electronicProducts->fetch_assoc()) {
                                             $pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"],0)->fetch_assoc()["input_value"];
                                             $get_shop = $auth->getData('shop','tbl_product_shop',array('product'=>$product["product"]));
                                             $get_biz = $auth->getData('business','tbl_product_shop',array('product'=>$product["product"]));
                                             $p_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
                                             $p_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product["product"]));
                                             if ($p_reviews !== false) {
                                             $total = 0;
                                             $rt_cnt = count($p_reviews);
                                             foreach ($p_reviews as $rev) {
                                               $total += $rev["rating"];
                                               if ($rev["rating"] == 5) {
                                                 $five++;
                                               }
                                               if ($rev["rating"] == 4) {
                                                 $four++;
                                               }
                                               if ($rev["rating"] == 3) {
                                                 $three++;
                                               }
                                               if ($rev["rating"] == 2) {
                                                 $two++;
                                               }
                                               if ($rev["rating"] == 1) {
                                                 $one++;
                                               }
                                             }
                                             $p_rating = round($total/$rt_cnt);
                                             }
                                    ?>
                                    <div class="item">
                                       <div class="shop_item home6_style line_clip_less">
                                          <div class="thumb pb30">
                                             <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>">
                                                <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/product/'.$pimg); ?>" alt="<?php echo $product["name"]; ?>">
                                             </a>
                                             <div class="thumb_info home6_style">
                                                <input type="hidden" hidden class="input-id" sid="<?php echo str_replace('SHP-', '', $get_shop); ?>" pid="<?php echo str_replace('PID-','',$product["product"]); ?>">
                                                <ul class="mb0">
                                                   <li class="wish-btn"><a href="javascript:void(0)"><span class="flaticon-heart"></span></a></li>
                                                   <li ><a href="javascript:void(0)"><span class="flaticon-show"></span></a></li>
                                                   <li class="cart-btn"><a href="javascript:void(0)"><span class="fa fa-shopping-cart"></span></a></li>
                                                </ul>
                                             </div>
                                             <div class="shop_item_cart_btn d-grid" style="margin-bottom:-30px;">
                                                <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>" class="btn btn-blue">Buy Now</a>
                                             </div>
                                          </div>
                                          <div class="details">
                                             <div class="sub_title body-color mt15">
                                                <a href="<?php echo $auth->generate_url('business/'.$auth->getData('slug','tbl_business',array('business'=>$get_biz))); ?>">
                                                   <?php echo $auth->getData('name','tbl_business',array('business'=>$get_biz)); ?>
                                                </a>
                                             </div>
                                             <div class="title"><a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>"><?php echo $product["name"]; ?></a></div>
                                             <div class="review d-flex">
                                                <ul class="mb0 me-2">
                                                   <?php
                                                      for ($i=1; $i <= 5; $i++) {
                                                        if ($i <= $p_rating) {
                                                    ?>
                                                    <li class="list-inline-item"><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                                                    <?php
                                                        } else {
                                                    ?>
                                                    <li class="list-inline-item"><a href="javascript:void(0)"><i class="fal fa-star"></i></a></li>
                                                    <?php
                                                        }
                                                      }
                                                   ?>
                                                </ul>
                                                <div class="review_count"><?php echo $rt_cnt; ?>&nbsp;review(s)</div>
                                             </div>
                                             <div class="si_footer">
                                                <div class="price">
                                                   <?php echo $auth->naira($product["price"]); ?> 
                                                   <?php if ($product["old_price"] != 0) { ?>
                                                   <small><del><?php echo $auth->naira($product["old_price"]); ?></del></small>
                                                   <?php } ?>
                                                </div>
                                             </div>
                                          </div>
                                       </div>
                                    </div>
                                    <?php
                                          }
                                       }
                                     ?>
                                 </div>
                              </div>
                           </div>
                        </div>
                        <div class="tab-pane fade" id="nav-dgtcble" role="tabpanel" aria-labelledby="nav-dgtcble-tab">
                           <div class="row">
                              <div class="col-lg-12">
                                 <div class="navi_pagi_bottom_center shop_item_5grid_slider px-2">

                                 <?php
                                    if($phoneTabProducts !== false) {
                                       while($product = $phoneTabProducts->fetch_assoc()) {
                                          $pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"],0)->fetch_assoc()["input_value"];
                                          $get_shop = $auth->getData('shop','tbl_product_shop',array('product'=>$product["product"]));
                                          $get_biz = $auth->getData('business','tbl_product_shop',array('product'=>$product["product"]));
                                          $p_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
                                          $p_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product["product"]));
                                          if ($p_reviews !== false) {
                                          $total = 0;
                                          $rt_cnt = count($p_reviews);
                                          foreach ($p_reviews as $rev) {
                                             $total += $rev["rating"];
                                             if ($rev["rating"] == 5) {
                                                $five++;
                                             }
                                             if ($rev["rating"] == 4) {
                                                $four++;
                                             }
                                             if ($rev["rating"] == 3) {
                                                $three++;
                                             }
                                             if ($rev["rating"] == 2) {
                                                $two++;
                                             }
                                             if ($rev["rating"] == 1) {
                                                $one++;
                                             }
                                          }
                                          $p_rating = round($total/$rt_cnt);
                                          }
                                 ?>
                                 <div class="item">
                                    <div class="shop_item home6_style line_clip_less">
                                       <div class="thumb pb30">
                                          <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>">
                                             <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/product/'.$pimg); ?>" alt="<?php echo $product["name"]; ?>">
                                          </a>
                                          <div class="thumb_info home6_style">
                                             <input type="hidden" hidden class="input-id" sid="<?php echo str_replace('SHP-', '', $get_shop); ?>" pid="<?php echo str_replace('PID-','',$product["product"]); ?>">
                                             <ul class="mb0">
                                                <li class="wish-btn"><a href="javascript:void(0)"><span class="flaticon-heart"></span></a></li>
                                                <li ><a href="javascript:void(0)"><span class="flaticon-show"></span></a></li>
                                                <li class="cart-btn"><a href="javascript:void(0)"><span class="fa fa-shopping-cart"></span></a></li>
                                             </ul>
                                          </div>
                                          <div class="shop_item_cart_btn d-grid" style="margin-bottom:-30px;">
                                             <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>" class="btn btn-blue">Buy Now</a>
                                          </div>
                                       </div>
                                       <div class="details">
                                          <div class="sub_title body-color mt15">
                                             <a href="<?php echo $auth->generate_url('business/'.$auth->getData('slug','tbl_business',array('business'=>$get_biz))); ?>">
                                                <?php echo $auth->getData('name','tbl_business',array('business'=>$get_biz)); ?>
                                             </a>
                                          </div>
                                          <div class="title"><a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>"><?php echo $product["name"]; ?></a></div>
                                          <div class="review d-flex">
                                             <ul class="mb0 me-2">
                                                <?php
                                                   for ($i=1; $i <= 5; $i++) {
                                                      if ($i <= $p_rating) {
                                                   ?>
                                                   <li class="list-inline-item"><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                                                   <?php
                                                      } else {
                                                   ?>
                                                   <li class="list-inline-item"><a href="javascript:void(0)"><i class="fal fa-star"></i></a></li>
                                                   <?php
                                                      }
                                                   }
                                                ?>
                                             </ul>
                                             <div class="review_count"><?php echo $rt_cnt; ?>&nbsp;review(s)</div>
                                          </div>
                                          <div class="si_footer">
                                             <div class="price">
                                                <?php echo $auth->naira($product["price"]); ?> 
                                                <?php if ($product["old_price"] != 0) { ?>
                                                <small><del><?php echo $auth->naira($product["old_price"]); ?></del></small>
                                                <?php } ?>
                                             </div>
                                          </div>
                                       </div>
                                    </div>
                                 </div>
                                 <?php
                                       }
                                    }
                                    ?>

                                 </div>
                              </div>
                           </div>
                        </div>
                        <div class="tab-pane fade" id="nav-mdiastrmr" role="tabpanel" aria-labelledby="nav-mdiastrmr-tab">
                           <div class="row">
                              <div class="col-lg-12">
                                 <div class="navi_pagi_bottom_center shop_item_5grid_slider px-2">

                                 <?php
                                    if($fashionProducts !== false) {
                                       while($product = $fashionProducts->fetch_assoc()) {
                                          $pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"],0)->fetch_assoc()["input_value"];
                                          $get_shop = $auth->getData('shop','tbl_product_shop',array('product'=>$product["product"]));
                                          $get_biz = $auth->getData('business','tbl_product_shop',array('product'=>$product["product"]));
                                          $p_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
                                          $p_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product["product"]));
                                          if ($p_reviews !== false) {
                                          $total = 0;
                                          $rt_cnt = count($p_reviews);
                                          foreach ($p_reviews as $rev) {
                                             $total += $rev["rating"];
                                             if ($rev["rating"] == 5) {
                                                $five++;
                                             }
                                             if ($rev["rating"] == 4) {
                                                $four++;
                                             }
                                             if ($rev["rating"] == 3) {
                                                $three++;
                                             }
                                             if ($rev["rating"] == 2) {
                                                $two++;
                                             }
                                             if ($rev["rating"] == 1) {
                                                $one++;
                                             }
                                          }
                                          $p_rating = round($total/$rt_cnt);
                                          }
                                 ?>
                                 <div class="item">
                                    <div class="shop_item home6_style line_clip_less">
                                       <div class="thumb pb30">
                                          <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>">
                                             <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/product/'.$pimg); ?>" alt="<?php echo $product["name"]; ?>">
                                          </a>
                                          <div class="thumb_info home6_style">
                                             <input type="hidden" hidden class="input-id" sid="<?php echo str_replace('SHP-', '', $get_shop); ?>" pid="<?php echo str_replace('PID-','',$product["product"]); ?>">
                                             <ul class="mb0">
                                                <li class="wish-btn"><a href="javascript:void(0)"><span class="flaticon-heart"></span></a></li>
                                                <li ><a href="javascript:void(0)"><span class="flaticon-show"></span></a></li>
                                                <li class="cart-btn"><a href="javascript:void(0)"><span class="fa fa-shopping-cart"></span></a></li>
                                             </ul>
                                          </div>
                                          <div class="shop_item_cart_btn d-grid" style="margin-bottom:-30px;">
                                             <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>" class="btn btn-blue">Buy Now</a>
                                          </div>
                                       </div>
                                       <div class="details">
                                          <div class="sub_title body-color mt15">
                                             <a href="<?php echo $auth->generate_url('business/'.$auth->getData('slug','tbl_business',array('business'=>$get_biz))); ?>">
                                                <?php echo $auth->getData('name','tbl_business',array('business'=>$get_biz)); ?>
                                             </a>
                                          </div>
                                          <div class="title"><a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>"><?php echo $product["name"]; ?></a></div>
                                          <div class="review d-flex">
                                             <ul class="mb0 me-2">
                                                <?php
                                                   for ($i=1; $i <= 5; $i++) {
                                                      if ($i <= $p_rating) {
                                                   ?>
                                                   <li class="list-inline-item"><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                                                   <?php
                                                      } else {
                                                   ?>
                                                   <li class="list-inline-item"><a href="javascript:void(0)"><i class="fal fa-star"></i></a></li>
                                                   <?php
                                                      }
                                                   }
                                                ?>
                                             </ul>
                                             <div class="review_count"><?php echo $rt_cnt; ?>&nbsp;review(s)</div>
                                          </div>
                                          <div class="si_footer">
                                             <div class="price">
                                                <?php echo $auth->naira($product["price"]); ?> 
                                                <?php if ($product["old_price"] != 0) { ?>
                                                <small><del><?php echo $auth->naira($product["old_price"]); ?></del></small>
                                                <?php } ?>
                                             </div>
                                          </div>
                                       </div>
                                    </div>
                                 </div>
                                 <?php
                                       }
                                    }
                                    ?>
                                    
                                 </div>
                              </div>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </section>

<?php
   require_once'inc/footer.php';
?>