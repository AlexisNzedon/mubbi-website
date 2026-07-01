<?php
   // Load required classes for SEO before header
   require_once'asset/php/Auth.php';
   require_once'asset/php/SEO.php';
   $seo_helper_temp = new SEO();
   
   // Get category slug from URL - check both 'category' and 'slug' parameters
   $slug = isset($_GET['category']) ? $_GET['category'] : (isset($_GET['slug']) ? $_GET['slug'] : '');
   
   // Fetch category data for SEO
   $temp_auth = new Auth();
   $category_data = $temp_auth->getData(false,'tbl_category',array('slug'=>$slug));
   
   // If category exists, prepare SEO data
   if ($category_data !== false) {
       $category_name = htmlspecialchars($category_data['name'], ENT_QUOTES, 'UTF-8');
       $category_description = !empty($category_data['description']) ? strip_tags($category_data['description']) : 'Shop ' . $category_name . ' on Mubbi - Find quality products from trusted sellers';
       $category_description = mb_substr($category_description, 0, 160);
       
       // Get product count
       $product_count_query = "SELECT COUNT(*) as count FROM tbl_product p 
                               JOIN tbl_product_shop ps ON p.product = ps.product 
                               JOIN tbl_business b ON ps.business = b.business 
                               WHERE p.sub_cat = ? AND p.status = 1 AND b.status = 1";
       $count_result = $temp_auth->sqlSelect($product_count_query, "i", $category_data['id']);
       $product_count = $count_result ? $count_result->fetch_assoc()['count'] : 0;
       
       // Generate breadcrumbs
       $breadcrumb_items = [
           ['name' => 'Home', 'url' => ''],
           ['name' => $category_name, 'url' => 'category/' . $slug]
       ];
       $breadcrumb_data = $seo_helper_temp->generateBreadcrumbStructuredData($breadcrumb_items);
       
       $seo_data = [
           'title' => $category_name . ' - Shop ' . $category_name . ' on Mubbi',
           'description' => $category_description,
           'keywords' => $category_name . ', buy online, products, Mubbi, ecommerce',
           'image' => $seo_helper_temp->generate_url('asset/img/Mubbi.jpg'),
           'url' => $seo_helper_temp->generate_url('category/' . $slug),
           'canonical' => $seo_helper_temp->generate_url('category/' . $slug),
           'type' => 'website',
           'noindex' => false,
           'structured_data' => [
               $seo_helper_temp->generateCollectionPageStructuredData($category_data, $product_count),
               $breadcrumb_data
           ]
       ];
   } else {
       // Default SEO data if category not found - still provide basic SEO
       $seo_data = [
           'title' => 'Category - Browse Products on Mubbi',
           'description' => 'Browse and shop from various categories on Mubbi - Your Digital Marketplace',
           'keywords' => 'categories, products, shop, Mubbi, ecommerce',
           'image' => $seo_helper_temp->generate_url('asset/img/Mubbi.jpg'),
           'url' => $seo_helper_temp->generate_url('category-list'),
           'canonical' => $seo_helper_temp->generate_url('category-list'),
           'type' => 'website',
           'noindex' => false
       ];
   }

   require_once'inc/header.php';
?>
<script type="text/javascript" src="<?php echo $setting->generate_url('asset/js/types.js'); ?>"></script>
<div class="wrapper">
   <!-- <div class="preloader"></div> -->

   <?php
      require_once'inc/nav.php';

      $page_title = "Category Search";

      // Slug is already set in SEO section above, but ensure it's available here too
      if (!isset($slug)) {
          $slug = isset($_GET['category']) ? $_GET['category'] : (isset($_GET['slug']) ? $_GET['slug'] : '');
      }
      $limit = 10;
      $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
      $offset = ($page - 1) * $limit;
      $query = "WITH RECURSIVE category_tree AS (
        SELECT id FROM tbl_category WHERE slug = ?
        UNION ALL
        SELECT c.id FROM tbl_category c
        INNER JOIN category_tree ct ON c.parent = ct.id
      )
      SELECT DISTINCT b.business, b.name
      FROM tbl_product p
      JOIN tbl_product_shop ps ON p.product = ps.product
      JOIN tbl_business b ON ps.business = b.business
      WHERE p.sub_cat IN (SELECT id FROM category_tree)
      AND b.status=1
      LIMIT ? OFFSET ?";

      $results = $auth->sqlSelect($query, "sii", $slug, $limit, $offset);
      $businesses = [];
      while ($row = $results->fetch_assoc()) {
          $businesses[] = $row;
      }

      // Get total count for pagination
      $countQuery = "WITH RECURSIVE category_tree AS (
        SELECT id FROM tbl_category WHERE slug = ?
        UNION ALL
        SELECT c.id FROM tbl_category c
        INNER JOIN category_tree ct ON c.parent = ct.id
      )
      SELECT COUNT(DISTINCT b.business) AS total
      FROM tbl_product p
      JOIN tbl_product_shop ps ON p.product = ps.product
      JOIN tbl_business b ON ps.business = b.business
      WHERE p.sub_cat IN (SELECT id FROM category_tree)
      AND b.status=1";

      $countResult = $auth->sqlSelect($countQuery, "s", $slug);
      $totalRows = $countResult->fetch_assoc()['total'];
      $totalPages = ceil($totalRows / $limit);

      // this will check all lvls cats
      $query = "WITH RECURSIVE category_tree AS (
          SELECT id, parent, type FROM tbl_category WHERE slug = ?
          UNION ALL
          SELECT c.id, c.parent, c.type FROM tbl_category c
          INNER JOIN category_tree ct ON c.id = ct.parent
      )
      SELECT id, type FROM category_tree ORDER BY FIELD(type, 'cat', 'sub', 'subsub')";

      $allresult = $auth->sqlSelect($query, "s", $slug);

      $searchedCategoryId = null;
      $parentCategoryId = null;
      $primaryCategoryId = null;

      while ($row = $allresult->fetch_assoc()) {
          if ($row['type'] === 'cat') {
              $primaryCategoryId = $row['id'];  // Primary category
          } elseif ($row['type'] === 'sub') {
              $parentCategoryId = $row['id'];  // Sub category
          } elseif ($row['type'] === 'subsub') {
              $searchedCategoryId = $row['id']; // Subsub category
          }
      }

      // If the searched category is primary or sub, assign it correctly
      // if (!$searchedCategoryId) {
      //     $searchedCategoryId = $parentCategoryId ?? $primaryCategoryId;
      //     $parentCategoryId = $primaryCategoryId; // Parent is primary if searched is sub
      // }

      $cat = $auth->getData(false,'tbl_category',array('id'=>$primaryCategoryId));
      $subcat = $auth->getData(false,'tbl_category',array('id'=>$parentCategoryId));
      $subsubcat = $auth->getData(false,'tbl_category',array('id'=>$searchedCategoryId));
      
      // above only checks for cat and subcat because its stored in sub_cat in product tb but subsub cat goes in product details,
      // so if subsub cat is set, below takes over as above will be empty
      if ($subsubcat !== false) {
        $query = "SELECT DISTINCT b.business, b.name
          FROM tbl_product_details pd
          JOIN tbl_product p ON pd.product_id = p.product
          JOIN tbl_product_shop ps ON p.product = ps.product
          JOIN tbl_business b ON ps.business = b.business
          WHERE LOWER(pd.input_name) = 'type' 
          AND pd.input_value = (SELECT name FROM tbl_category WHERE slug = ?)
          LIMIT ? OFFSET ?";

        $results = $auth->sqlSelect($query, "sii", $slug, $limit, $offset);
        $businesses = [];
        while ($row = $results->fetch_assoc()) {
            $businesses[] = $row;
        }

        // do the pagination below here
        // Get total count for pagination
        $countQuery = "SELECT COUNT(DISTINCT b.business) AS total
        FROM tbl_product_details pd
        JOIN tbl_product p ON pd.product_id = p.product
        JOIN tbl_product_shop ps ON p.product = ps.product
        JOIN tbl_business b ON ps.business = b.business
        WHERE LOWER(pd.input_name) = 'type' 
        AND pd.input_value = (SELECT name FROM tbl_category WHERE slug = ?)";

        $countResult = $auth->sqlSelect($countQuery, "s", $slug);
        $totalRows = $countResult->fetch_assoc()['total'];
        $totalPages = ceil($totalRows / $limit);
      }

      $page_nav_cat = $primaryCategoryId;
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
              <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('category/'.$cat["slug"]); ?>"><?php echo $cat["name"]; ?></a></li>
              <?php if(isset($subcat) && $subcat !== false){ ?>
              <li class="breadcrumb-item" aria-current="page"><a href="<?php echo $auth->generate_url('category/'.$subcat["slug"]); ?>"><?php echo $subcat["name"]; ?></a></li>
              <?php } ?>
              <?php if(isset($subsubcat) && $subsubcat !== false){ ?>
              <li class="breadcrumb-item" aria-current="page"><a href="<?php echo $auth->generate_url('category/'.$subsubcat["slug"]); ?>"><?php echo $subsubcat["name"]; ?></a></li>
              <?php } ?>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Listing Grid View -->
  <section class="our-listing pt10">
    <div class="container">
      <div class="row">
        <div class="col-lg-3 col-xl-2 d-none d-lg-block">
          <div class="sidebar_accordion_widget">
            <div class="faq_according text-start">
              <div class="accordion" id="accordionExample">
                <div class="card">
                  <div class="card-header active" id="headingZero">
                    <h4>
                      <button class="btn btn-link" type="button" data-bs-toggle="collapse" data-bs-target="#collapseZero" aria-expanded="true" aria-controls="collapseZero">Category</button>
                    </h4>
                  </div>
                  <div id="collapseZero" class="collapse show" aria-labelledby="headingZero" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="left_sidebar_department_widgets">
                        <ul class="list-unstyled ps-0">
                           <li><a href="<?php echo $auth->generate_url('category/'.$cat["slug"]); ?>" class="parent_list"><?php echo $cat["name"]; ?></a></li>
                           <?php
                              $side_subs = $auth->getData(true,'tbl_category',array('parent'=>$cat["id"]));
                              if($side_subs !== false){
                                foreach ($side_subs as $sub) {
                                   $side_subsubs = $auth->getData(true,'tbl_category',array('parent'=>$sub["id"]));
                           ?>
                           <li class="mb-1"><a href="<?php echo $auth->generate_url('category/'.$sub["slug"]); ?>" class="btn parent_list before_none"><?php echo $sub["name"]; ?></a>
                           <?php if ($side_subsubs !== false) { ?>
                            <div>
                              <ul class="list-unstyled pb-2">
                                 <?php
                                    foreach ($side_subsubs as $subsub) { ?>
                                <li><a href="<?php echo $auth->generate_url('category/'.$subsub["slug"]); ?>" class="child_list"><?php echo $subsub["name"] ?></a></li>
                                <?php } ?>
                              </ul>
                            </div>
                           <?php } ?>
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
                <div class="card" hidden>
                  <div class="card-header" id="headingOne">
                    <h4>
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">Filter by Brands</button>
                    </h4>
                  </div>
                  <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="sidebar_search_widget">
                        <div class="blog_search_widget">
                          <div class="input-group">
                            <input type="text" class="form-control mb15" placeholder="Find a Brand" aria-label="Recipient's username">
                          </div>
                        </div>
                      </div>
                      <div class="sidebar_widget_checkbox">
                        <div class="ui_kit_checkbox pb30">
                          <label class="custom_checkbox">Apple <span class="float-end">87</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox" checked="checked">Asus <span class="float-end">92</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">Acer <span class="float-end">123</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">Dell <span class="float-end">49</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox mb5">Lenovo <span class="float-end">12</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <a href="#" class="shop_btn">Show More</a>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="card" hidden>
                  <div class="card-header" id="headingTwo">
                    <h4>
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="true" aria-controls="collapseTwo">Price</button>
                    </h4>
                  </div>
                  <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="sidebar_widget_checkbox">
                        <div class="zmart_custom_range_slider mb-4 mt10">
                          <input type="text" class="amount mt-0" placeholder="$20"> 
                          <input type="text" class="amount2 mt-0" placeholder="$70987">
                          <div class="slider-range mt-3 ms-2"></div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="card" hidden>
                  <div class="card-header" id="headingThree">
                    <h4>
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="true" aria-controls="collapseThree">CPU Manufacturer</button>
                    </h4>
                  </div>
                  <div id="collapseThree" class="collapse" aria-labelledby="headingThree" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="sidebar_widget_checkbox">
                        <div class="ui_kit_checkbox pb30">
                          <label class="custom_checkbox">AMD <span class="float-end">87</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox" checked="checked">Apple <span class="float-end">92</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">Intel <span class="float-end">123</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">NVIDIA <span class="float-end">49</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox mb5">Qualcomm <span class="float-end">12</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <a href="#" class="shop_btn">Show More</a>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="card" hidden>
                  <div class="card-header" id="headingFour">
                    <h4>
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="true" aria-controls="collapseFour">Memory Capacity</button>
                    </h4>
                  </div>
                  <div id="collapseFour" class="collapse" aria-labelledby="headingFour" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="sidebar_widget_checkbox">
                        <div class="ui_kit_checkbox pb30">
                          <label class="custom_checkbox">16 GB <span class="float-end">87</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox" checked="checked">32 GB <span class="float-end">92</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">64 GB <span class="float-end">123</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">128 GB <span class="float-end">49</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox mb5">1 TB <span class="float-end">12</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <a href="#" class="shop_btn">Show More</a>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="card" hidden>
                  <div class="card-header" id="headingFive">
                    <h4>
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive" aria-expanded="true" aria-controls="collapseFive">Screen Size</button>
                    </h4>
                  </div>
                  <div id="collapseFive" class="collapse" aria-labelledby="headingFive" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="sidebar_widget_checkbox">
                        <div class="ui_kit_checkbox pb30">
                          <label class="custom_checkbox">17 Inches & Above <span class="float-end">87</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox" checked="checked">16 to 16.9 Inches <span class="float-end">92</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">15 to 15.9 Inches <span class="float-end">123</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">14 to 14.9 Inches <span class="float-end">49</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox mb5">13 to 13.9 Inches <span class="float-end">12</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <a href="#" class="shop_btn">Show More</a>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="card" hidden>
                  <div class="card-header" id="headingSix">
                    <h4>
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSix" aria-expanded="true" aria-controls="collapseSix">Display Resolution</button>
                    </h4>
                  </div>
                  <div id="collapseSix" class="collapse" aria-labelledby="headingSix" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="sidebar_widget_checkbox">
                        <div class="ui_kit_checkbox pb30">
                          <label class="custom_checkbox">1024 x 600 pixel <span class="float-end">87</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox" checked="checked">1024 x 768 pixel <span class="float-end">92</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">1280 x 720 pixel <span class="float-end">123</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">1280 x 800 pixel <span class="float-end">49</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox mb5">1366 x 768 pixel <span class="float-end">12</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <a href="#" class="shop_btn">Show More</a>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="card" hidden>
                  <div class="card-header" id="headingSeven">
                    <h4>
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSeven" aria-expanded="true" aria-controls="collapseSeven">Color</button>
                    </h4>
                  </div>
                  <div id="collapseSeven" class="collapse" aria-labelledby="headingSeven" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="color_chose_list_sscs_page shop_single_natabmenu sidebar_widget_checkbox color_style color_switch">
                        <div class="align-items-center">
                          <div class="nav nav-pills" id="v-pills-tab2" role="tablist" aria-orientation="vertical">
                            <button class="nav-link p-0 active me-2" id="v-pills-color7-tab" data-bs-toggle="pill" data-bs-target="#v-pills-color7" type="button" role="tab" aria-controls="v-pills-color7" aria-selected="true">
                              <span class="custom_selectable_radio_btn d-flex">
                                <span>
                                  <input id="radio-7" class="radio-custom dark_bg" name="radio-group" type="radio" checked>
                                  <label for="radio-7" class="radio-custom-label dark_bg"></label>
                                </span>
                              </span>
                            </button>
                            <button class="nav-link p-0 me-2" id="v-pills-color8-tab" data-bs-toggle="pill" data-bs-target="#v-pills-color8" type="button" role="tab" aria-controls="v-pills-color8" aria-selected="false">
                              <span class="custom_selectable_radio_btn">
                                <span>
                                  <input id="radio-8" class="radio-custom violet_bg"name="radio-group" type="radio">
                                  <label for="radio-8" class="radio-custom-label violet_bg"></label>
                                </span>
                              </span>
                            </button>
                            <button class="nav-link p-0 me-2" id="v-pills-color9-tab" data-bs-toggle="pill" data-bs-target="#v-pills-color9" type="button" role="tab" aria-controls="v-pills-color9" aria-selected="false">
                              <span class="custom_selectable_radio_btn">
                                <span>
                                  <input id="radio-9" class="radio-custom light_blue_bg" name="radio-group" type="radio">
                                  <label for="radio-9" class="radio-custom-label light_blue_bg"></label>
                                </span>
                              </span>
                            </button>
                            <button class="nav-link p-0 me-2" id="v-pills-color10-tab" data-bs-toggle="pill" data-bs-target="#v-pills-color10" type="button" role="tab" aria-controls="v-pills-color10" aria-selected="false">
                              <div class="custom_selectable_radio_btn">
                                <div>
                                  <input id="radio-10" class="radio-custom yellow_bg" name="radio-group" type="radio">
                                  <label for="radio-10" class="radio-custom-label yellow_bg"></label>
                                </div>
                              </div>
                            </button>
                            <button class="nav-link p-0 me-2" id="v-pills-color11-tab" data-bs-toggle="pill" data-bs-target="#v-pills-color11" type="button" role="tab" aria-controls="v-pills-color11" aria-selected="false">
                              <span class="custom_selectable_radio_btn">
                                <span>
                                  <input id="radio-11" class="radio-custom gray_bg" name="radio-group" type="radio">
                                  <label for="radio-11" class="radio-custom-label gray_bg"></label>
                                </span>
                              </span>
                            </button>
                            <button class="nav-link p-0" id="v-pills-color12-tab" data-bs-toggle="pill" data-bs-target="#v-pills-color12" type="button" role="tab" aria-controls="v-pills-color12" aria-selected="false">
                              <span class="custom_selectable_radio_btn">
                                <span>
                                  <input id="radio-12" class="radio-custom" name="radio-group" type="radio">
                                  <label for="radio-12" class="radio-custom-label"></label>
                                </span>
                              </span>
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="card" hidden>
                  <div class="card-header" id="headingEight">
                    <h4>
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEight" aria-expanded="true" aria-controls="collapseEight">Customer Rating</button>
                    </h4>
                  </div>
                  <div id="collapseEight" class="collapse" aria-labelledby="headingEight" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="sidebar_widget_checkbox">
                        <div class="ui_kit_radiobox2 pb30">
                          <div class="radiobox_style2">
                            <input type="radio" id="test1" name="radio-group">
                            <label class="d-flex justify-content-between" for="test1">
                              <span>
                                <div class="sspd_postdate me-2">
                                  <div class="sspd_review">
                                    <ul class="mb0">
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star heading-color"></i></a></li>
                                      <li class="list-inline-item"><span class="heading-color">& up</span></li>
                                    </ul>
                                  </div>
                                </div>
                              </span>
                              <span class="count">87</span>
                            </label>
                          </div>
                          <div class="radiobox_style2">
                            <input type="radio" id="test2" name="radio-group">
                            <label class="d-flex justify-content-between" for="test2">
                              <span>
                                <div class="sspd_postdate me-2">
                                  <div class="sspd_review">
                                    <ul class="mb0">
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star heading-color"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star heading-color"></i></a></li>
                                      <li class="list-inline-item"><span class="heading-color">& up</span></li>
                                    </ul>
                                  </div>
                                </div>
                              </span>
                              <span class="count">92</span>
                            </label>
                          </div>
                          <div class="radiobox_style2">
                            <input type="radio" id="test3" name="radio-group">
                            <label class="d-flex justify-content-between" for="test3">
                              <span>
                                <div class="sspd_postdate me-2">
                                  <div class="sspd_review">
                                    <ul class="mb0">
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star heading-color"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star heading-color"></i></a></li>
                                      <li class="list-inline-item"><span class="heading-color">& up</span></li>
                                    </ul>
                                  </div>
                                </div>
                              </span>
                              <span class="count">123</span>
                            </label>
                          </div>
                          <div class="radiobox_style2">
                            <input type="radio" id="test4" name="radio-group">
                            <label class="d-flex justify-content-between" for="test4">
                              <span>
                                <div class="sspd_postdate me-2">
                                  <div class="sspd_review">
                                    <ul class="mb0">
                                      <li class="list-inline-item"><a href="#"><i class="fas fa-star"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star heading-color"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star heading-color"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star heading-color"></i></a></li>
                                      <li class="list-inline-item"><a href="#"><i class="fal fa-star heading-color"></i></a></li>
                                      <li class="list-inline-item"><span class="heading-color">& up</span></li>
                                    </ul>
                                  </div>
                                </div>
                              </span>
                              <span class="count">49</span>
                            </label>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="card" hidden>
                  <div class="card-header" id="headingNine">
                    <h4>
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNine" aria-expanded="true" aria-controls="collapseNine">Condition</button>
                    </h4>
                  </div>
                  <div id="collapseNine" class="collapse" aria-labelledby="headingNine" data-parent="#accordionExample">
                    <div class="card-body">
                      <div class="sidebar_widget_checkbox">
                        <div class="ui_kit_checkbox pb30">
                          <label class="custom_checkbox">New <span class="float-end">87</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox" checked="checked">Used <span class="float-end">92</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                          <label class="custom_checkbox">Renewed <span class="float-end">123</span>
                            <input type="checkbox">
                            <span class="checkmark"></span>
                          </label>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-9 col-xl-10 pl50 pl15-md">
          <div class="row">
            <div class="col-lg-12">
              <div class="main-title pb10">
                <h2 class="title"><?php echo $page_title; ?></h2>
                <p>Shop <?php echo strtolower($page_title) ?>, other accessories and more.</p>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-lg-7">
              <div class="filter_components">
                <ul class="mb0 align-items-center text-center text-lg-start">
                  <li class="list-inline-item me-2 mb-3"><p class="pagination_page_count">Showing 1 - <?php echo $totalRows<$limit?$totalRows:$limit; ?> of <?php echo $totalRows; ?> results</p></li>
                </ul>
              </div>
            </div>
          </div>
          <div class="row">
            <?php
              if (count($businesses) > 0) {
                foreach ($businesses as $biz_info) {
                  $biz = $auth->getData(false,'tbl_business',array('business'=>$biz_info["business"],'status'=>1));
                  if ($biz === false) {
                    continue;
                  }
                  $biz_shops = $auth->getData(true,'tbl_shop',array('business'=>$biz["business"]));
                  $b_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
                  $b_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$biz["business"]));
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
                <a href="<?php echo $auth->generate_url('business/'.$biz["slug"]); ?>">
                  <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/business/'.$biz['logo']); ?>" alt="Business Image">
                </a>
               </div>
               <div class="details">
                 <h5 class="title"><?php echo $biz["name"]; ?></h5>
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
                      <?php if($biz["description"] != ''){  ?>
                         <li class="mb-2"><span class="fa fa-cog"></span>&nbsp; 
                            <a href="<?php echo $auth->generate_url('business/'.$biz["slug"]); ?>">
                               <?php echo $auth->truncateString($biz["description"]); ?>
                            </a>
                         </li>
                      <?php } ?>
                      <?php if($biz_shops !== false){ ?>
                      <li style="overflow:hidden;max-height:120px;">
                         <span class="fa fa-location-dot"></span>&nbsp; 
                         <a href="<?php echo $auth->generate_url('business/'.$biz["slug"]); ?>">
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
                   <a class="btn btn-gray" href="<?php echo $auth->generate_url('business/'.$biz["slug"]); ?>">Visit Store</a>
                 </div>
               </div>
              </div>
            </div>
            <?php
                }
              } else {
            ?>
            <div class="ui_kit_message_box">
                <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> No businesses were found for this category.
                   <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                </div>
             </div>
            <?php } ?>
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
                  <a class="page-link" href="<?php echo $auth->generate_url("category/$slug/".($page-1)); ?>"> <span class="fas fa-angle-left"></span></a>
                </li>
                <?php
                  }
                  for ($i = 1; $i <= $totalPages; $i++) {
                ?>
                <li class="page-item <?php echo $i==$page?"active":''; ?>"><a class="page-link" href="<?php echo $auth->generate_url("category/$slug/$i"); ?>"><?php echo $i; ?></a></li>
                <?php
                  }
                  if ($page < $totalPages) {
                ?>
                <li class="page-item">
                  <a class="page-link" href="<?php echo $auth->generate_url("category/$slug/".($page+1)); ?>"><span class="fas fa-angle-right"></span></a>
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