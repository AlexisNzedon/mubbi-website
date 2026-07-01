<?php
   // Load required classes for SEO before header
   require_once'asset/php/Auth.php';
   require_once'asset/php/SEO.php';
   $seo_helper_temp = new SEO();
   
   // Get business count for SEO
   $temp_auth = new Auth();
   $business_count_query = "SELECT COUNT(*) as count FROM tbl_business WHERE status=1";
   $count_result = $temp_auth->sqlSelect($business_count_query);
   $business_count = $count_result ? $count_result->fetch_assoc()['count'] : 0;
   
   // Generate breadcrumbs
   $breadcrumb_items = [
       ['name' => 'Home', 'url' => ''],
       ['name' => 'Businesses', 'url' => 'business-list']
   ];
   $breadcrumb_data = $seo_helper_temp->generateBreadcrumbStructuredData($breadcrumb_items);
   
   // Generate CollectionPage structured data for business listing
   $site_url = $seo_helper_temp->site_url();
   $business_list_url = $seo_helper_temp->generate_url('business-list');
   $collection_data = [
       '@context' => 'https://schema.org',
       '@type' => 'CollectionPage',
       'name' => 'Business List',
       'description' => 'Browse all businesses on Mubbi marketplace',
       'url' => $business_list_url,
       'mainEntity' => [
           '@type' => 'ItemList',
           'numberOfItems' => $business_count
       ]
   ];
   
   $seo_data = [
       'title' => 'Business List - Browse All Businesses on Mubbi',
       'description' => 'Browse and discover all businesses on Mubbi. Find trusted sellers and shop from verified businesses. ' . ($business_count > 0 ? "Currently featuring {$business_count} active businesses." : ''),
       'keywords' => 'businesses, sellers, shops, Mubbi, marketplace, business directory, online stores',
       'image' => $seo_helper_temp->generate_url('asset/img/Mubbi.jpg'),
       'url' => $seo_helper_temp->generate_url('business-list'),
       'canonical' => $seo_helper_temp->generate_url('business-list'),
       'type' => 'website',
       'noindex' => false,
       'structured_data' => [
           $collection_data,
           $breadcrumb_data
       ]
   ];

   require_once'inc/header.php';
?>
<script type="text/javascript" src="<?php echo $setting->generate_url('asset/js/types.js'); ?>"></script>
<div class="wrapper"> 
   <!-- <div class="preloader"></div> -->

   <?php
      require_once'inc/nav.php';
      require_once'inc/nav-cat.php';
   ?>
  
  <!-- Inner Page Breadcrumb -->
  <section class="inner_page_breadcrumb">
    <div class="container">
      <div class="row">
        <div class="col-xl-6">
          <div class="breadcrumb_content">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a href="#">All Businesses</a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

   <!-- Main Blog Post Content -->
   <section class="blog_post_container pt30 pb80">
      <div class="container">
         <div class="row">
            <div class="col-lg-3 col-xl-2"></div>
           <div class="col-lg-9 col-xl-10 pl50 pl10-414">
             <div class="main-title">
               <h2 class="title">Business List</h2>
               <p>Browse full list of all businesses on our platform.</p>
             </div>
           </div>
         </div>
         <div class="row mt50">
           <div class="col-lg-3 col-xl-2">
             <div class="sidebar_accordion_widget" hidden>
               <div class="faq_according text-start">
                 <div class="accordion" id="accordionExample">
                   <div class="card">
                     <div class="card-header" id="headingOne">
                       <h4>
                         <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">Filter by Category</button>
                       </h4>
                     </div>
                     <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                       <div class="card-body">
                         <div class="sidebar_search_widget">
                           <div class="blog_search_widget">
                             <div class="input-group">
                               <input type="text" class="form-control mb15" placeholder="Search" aria-label="Recipient's username">
                             </div>
                           </div>
                         </div>
                         <div class="sidebar_widget_checkbox">
                           <div class="ui_kit_checkbox mb5">
                             <label class="custom_checkbox">Today’s Hot Deals <span class="float-end">87</span>
                               <input type="checkbox">
                               <span class="checkmark"></span>
                             </label>
                             <label class="custom_checkbox" checked="checked">Home & Kitchen <span class="float-end">92</span>
                               <input type="checkbox">
                               <span class="checkmark"></span>
                             </label>
                             <label class="custom_checkbox">Home & Furniture <span class="float-end">123</span>
                               <input type="checkbox">
                               <span class="checkmark"></span>
                             </label>
                             <label class="custom_checkbox">Electronics <span class="float-end">49</span>
                               <input type="checkbox">
                               <span class="checkmark"></span>
                             </label>
                             <label class="custom_checkbox">Clothing & Accessories <span class="float-end">12</span>
                               <input type="checkbox">
                               <span class="checkmark"></span>
                             </label>
                             <a href="#" class="shop_btn">Show More</a>
                           </div>
                         </div>
                       </div>
                     </div>
                   </div>
                   <div class="card">
                     <div class="card-header" id="headingTwo">
                       <h4 class="mb-3">
                         <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">Filter by Location</button>
                       </h4>
                     </div>
                     <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionExample">
                       <div class="card-body">
                         <div class="sidebar_location_filter">
                           <div class="form-group">
                             <div class="checkout_country_form actegory">
                               <select class="selectpicker show-tick">
                                 <option>Country</option>
                                 <option value="Turkey">Turkey</option>
                                 <option value="United Kingdom">United Kingdom</option>
                                 <option value="United States">United States</option>
                                 <option value="Ukraine">Ukraine</option>
                                 <option value="Uruguay">Uruguay</option>
                                 <option value="UK">UK</option>
                                 <option value="Uzbekistan">Uzbekistan</option>
                               </select>
                             </div>
                           </div>
                           <div class="form-group">
                             <div class="checkout_country_form">
                               <select class="selectpicker show-tick">
                                 <option>State</option>
                                 <option value="Istanbul">Istanbul</option>
                                 <option value="London">London</option>
                                 <option value="NewYork">New York</option>
                                 <option value="Paris">Paris</option>
                                 <option value="Dubai">Dubai</option>
                                 <option value="Rome">Rome</option>
                                 <option value="Singapore">Singapore</option>
                               </select>
                             </div>
                           </div>
                           <div class="form-group">
                             <div class="checkout_country_form">
                               <select class="selectpicker show-tick">
                                 <option>City</option>
                                 <option value="Istanbul">Istanbul</option>
                                 <option value="London">London</option>
                                 <option value="NewYork">New York</option>
                                 <option value="Paris">Paris</option>
                                 <option value="Dubai">Dubai</option>
                                 <option value="Rome">Rome</option>
                                 <option value="Singapore">Singapore</option>
                               </select>
                             </div>
                           </div>
                           <div class="form-group">
                             <div class="location_zip">
                               <input class="form-control form_control" type="text" placeholder="Zip">
                             </div>
                           </div>
                         </div>
                       </div>
                     </div>
                   </div>
                 </div>
               </div>
             </div>
           </div>
            <div class="col-lg-9 col-xl-10 pl50 pl15-lg">
             <!-- <div class="row">
               <div class="col-md-6">
                 <div class="vendor_grid_preview mb20">
                   <p class="pagination_page_count">Showing 1–20 of 175 results</p>
                 </div>
               </div>
               <div class="col-md-6">
                 <div class="page_control_shorting mb20 text-center text-md-end">
                   <select class="selectpicker show-tick">
                     <option>Default sorting</option>
                     <option>Most Recent</option>
                     <option>Recent</option>
                     <option>Best Selling</option>
                     <option>Old Review</option>
                   </select>
                 </div>
               </div>
             </div> -->
             <div class="row">

               <?php
                $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
                $limit = 10; // Number of businesses per page
                $offset = ($page - 1) * $limit;

                // Step 2: Get total number of businesses
                $countQuery = "SELECT COUNT(*) as total FROM tbl_business WHERE status=1";
                $countResult = $auth->sqlSelect($countQuery);
                $total = $countResult->fetch_assoc()['total'];
                $totalPages = ceil($total / $limit);

                // Step 3: Get paginated businesses
                $query = "SELECT * FROM tbl_business WHERE status=1 ORDER BY name ASC LIMIT ? OFFSET ?";
                $results = $auth->sqlSelect($query, "ii", $limit, $offset);

                if ($results->num_rows > 0) {
                  while ($business = $results->fetch_assoc()) {
                    $biz_shops = $auth->getData(true,'tbl_shop',array('business'=>$business["business"]));
                    $b_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
                    $b_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$business["business"]));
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
               <div class="col-md-6 col-xl-4">
                 <div class="vendor_grid">
                   <div class="thumb">
                    <a href="<?php echo $auth->generate_url('business/'.$business["slug"]); ?>">
                      <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/business/'.$business['logo']); ?>" alt="Business Image">
                    </a>
                   </div>
                   <div class="details">
                     <h5 class="title"><?php echo $business["name"]; ?></h5>
                     <div class="flex-grow-1 mb15">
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
                          <?php if($business["description"] != ''){  ?>
                             <li class="mb-2"><span class="fa fa-cog"></span>&nbsp; 
                                <a href="<?php echo $auth->generate_url('business/'.$business["slug"]); ?>">
                                   <?php echo $auth->truncateString($business["description"]); ?>
                                </a>
                             </li>
                          <?php } ?>
                          <?php if($biz_shops !== false){ ?>
                          <li style="overflow:hidden;max-height:120px;">
                             <span class="fa fa-location-dot"></span>&nbsp; 
                             <a href="<?php echo $auth->generate_url('business/'.$business["slug"]); ?>">
                                <?php
                                   foreach ($biz_shops as $_shp) {
                                      echo '<span style="border:1px solid #eaeaea;border-radius:30px;padding:2px 5px;margin:2px;font-size:14px;">'.$_shp["lga"].' '.$_shp["state"].'</span>';
                                   }
                                ?>
                             </a>
                          </li>
                          <?php } ?>
                       </ul>
                    </div>
                     <div class="d-grid">
                       <a class="btn btn-white" href="<?php echo $auth->generate_url('business/'.$business["slug"]); ?>">Visit Store</a>
                     </div>
                   </div>
                 </div>
               </div>
               <?php
                     }
                  }
               ?>
             </div>
             <div class="row">
                <div class="col-lg-12">
                  <?php
                    if ($totalPages > 0) {
                  ?>
                  <div class="mbp_pagination mt30 text-center">
                    <ul class="page_navigation">
                      <?php
                        if ($page > 1) {
                      ?>
                      <li class="page-item">
                        <a class="page-link" href="<?php echo $auth->generate_url("business-list/".($page-1)); ?>"> <span class="fas fa-angle-left"></span></a>
                      </li>
                      <?php
                        }
                        for ($i = 1; $i <= $totalPages; $i++) {
                      ?>
                      <li class="page-item <?php echo $i==$page?"active":''; ?>"><a class="page-link" href="<?php echo $auth->generate_url("business-list/$i"); ?>"><?php echo $i; ?></a></li>
                      <?php
                        }
                        if ($page < $totalPages) {
                      ?>
                      <li class="page-item">
                        <a class="page-link" href="<?php echo $auth->generate_url("business-list/".($page+1)); ?>"><span class="fas fa-angle-right"></span></a>
                      </li>
                      <?php } ?>
                    </ul>
                  </div>
                  <?php
                    }
                  ?>
                </div>
             </div>
            </div>
         </div>
      </div>
   </section>

<?php
   require_once'inc/footer.php';
?>