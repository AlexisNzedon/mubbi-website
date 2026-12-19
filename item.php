<?php
  $blug = $_GET["blug"];
  $plug = $_GET["plug"];
  $slug = $blug."/".$plug;

  // Load required classes for SEO before header
  require_once'asset/php/Auth.php';
  require_once'asset/php/SEO.php';
  $seo_helper_temp = new SEO();

  /** Load both legacy product attributes and the normalized v2 image/spec tables. */
  if (!function_exists('mubbi_item_product_info')) {
    function mubbi_item_product_info($auth, string $productId): array {
      $info = [];
      $legacyRows = $auth->getData(true, 'tbl_product_details', ['product_id' => $productId]);
      if (is_array($legacyRows)) {
        foreach ($legacyRows as $row) {
          if (isset($row['input_name'], $row['input_value']) && $row['input_value'] !== 'null') {
            $info[$row['input_name']] = $row['input_value'];
          }
        }
      }

      try {
        $images = $auth->sqlSelect(
          'SELECT sort_order, file_name FROM tbl_product_image WHERE product=? ORDER BY sort_order ASC',
          's',
          $productId
        );
        if ($images) {
          while ($image = $images->fetch_assoc()) {
            $slot = (int) ($image['sort_order'] ?? 0);
            if (!empty($image['file_name']) && !in_array(strtolower(basename($image['file_name'])), ['mubbi.jpg', 'logo.jpg', 'logo.webp', 'banner.jpg', 'banner.webp'], true)) {
              $info[$slot] = $image['file_name'];
            }
          }
        }
      } catch (Throwable $e) {
        // Older installations may not have the normalized image table yet.
      }

      try {
        $specs = $auth->sqlSelect(
          'SELECT spec_label, spec_value FROM tbl_product_spec WHERE product=? ORDER BY sort_order ASC',
          's',
          $productId
        );
        if ($specs) {
          while ($spec = $specs->fetch_assoc()) {
            $label = trim((string) ($spec['spec_label'] ?? ''));
            $value = trim((string) ($spec['spec_value'] ?? ''));
            if ($label !== '' && $value !== '' && !array_key_exists($label, $info)) {
              $info[$label] = $value;
            }
          }
        }
      } catch (Throwable $e) {
        // Older installations may not have normalized product specs yet.
      }

      if (empty($info[0])) $info[0] = 'Mubbi.jpg';
      return $info;
    }
  }
  
  // Fetch product data for SEO
  $temp_auth = new Auth();
  $pageProduct = $temp_auth->getData(false,'tbl_product',array('slug'=>$slug));
  
  if ($pageProduct === false || $pageProduct["status"] != 1) {
      require'404.php';
      die();
  }
  
  $product_id = $pageProduct["product"];
  $_biz_id = $temp_auth->getData('business','tbl_product_shop',array('product'=>$pageProduct["product"]));
  $pageBiz = $temp_auth->getData(false,'tbl_business',array('business'=>$_biz_id));
  $pageSubCat = $temp_auth->getData(false,'tbl_category',array('id'=>$pageProduct["sub_cat"]));
  $pageCat = $temp_auth->getData(false,'tbl_category',array('id'=>$pageSubCat["parent"]));
  $item_reviews = $temp_auth->getData(true,'tbl_reviews',array('review_id'=>$product_id));
  
  // Get product image
  $infoArr = mubbi_item_product_info($temp_auth, $product_id);
  $product_image = !empty($infoArr[0]) ? $seo_helper_temp->generate_url('asset/img/product/'.$infoArr[0]) : $seo_helper_temp->generate_url('asset/img/Mubbi.jpg');
  
  // Prepare SEO data
  $product_title = htmlspecialchars($pageProduct["name"], ENT_QUOTES, 'UTF-8');
  $category_name = htmlspecialchars($pageCat["name"], ENT_QUOTES, 'UTF-8');
  $product_description = !empty($pageProduct["description"]) ? strip_tags($pageProduct["description"]) : $product_title;
  $product_description = mb_substr($product_description, 0, 160);
  
  $seo_data = [
      'title' => $product_title . ' - ' . $category_name . ' | Mubbi',
      'description' => $product_description,
      'keywords' => $product_title . ', ' . $category_name . ', ' . $pageSubCat["name"] . ', buy online, Mubbi',
      'image' => $product_image,
      'url' => $seo_helper_temp->generate_url('product/' . $pageProduct["slug"]),
      'canonical' => $seo_helper_temp->generate_url('product/' . $pageProduct["slug"]),
      'type' => 'product',
      'noindex' => false,
      'structured_data' => $seo_helper_temp->generateProductStructuredData($pageProduct, $pageCat, $pageBiz, $item_reviews)
  ];

  require_once'inc/header.php';
?>
<script type="text/javascript" src="<?php echo $setting->generate_url('asset/js/types.js'); ?>"></script>
<div class="wrapper overflow-hidden">
	<div class="preloader"></div>
  
  <?php
      require_once'inc/nav.php';
      require_once'inc/nav-cat.php';
   ?>

  <?php
    $pageProduct = $auth->getData(false,'tbl_product',array('slug'=>$slug));
    if ($pageProduct === false || $pageProduct["status"] != 1) {
        require'404.php';
        die();
    }
    $product_id = $pageProduct["product"];
    $_biz_id = $auth->getData('business','tbl_product_shop',array('product'=>$pageProduct["product"]));
    $pageBiz = $auth->getData(false,'tbl_business',array('business'=>$_biz_id));
    $_buid = $pageBiz["user"];
    $pageSubCat = $auth->getData(false,'tbl_category',array('id'=>$pageProduct["sub_cat"]));
    $infoArr = mubbi_item_product_info($auth, $product_id);
    $pageCat = $auth->getData(false,'tbl_category',array('id'=>$pageSubCat["parent"]));
    $colors = false;
    if (array_key_exists('color', $infoArr)) {
        $colors = explode(',', $infoArr["color"]);
    }
    $sizes = false;
    if (array_key_exists('siz', $infoArr)) {
        $sizes = explode(',', $infoArr["siz"]);
    }
    $p_rating_stars = $p_rating = $r_cnt = $ones = $twos = $threes = $fours = $fives = 0;
    $item_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product_id));
    if ($item_reviews !== false) {
      $total = 0;
      $r_cnt = count($item_reviews);
      foreach ($item_reviews as $rev) {
        $total += $rev["rating"];
        if ($rev["rating"] == 5) {
          $fives++;
        }
        if ($rev["rating"] == 4) {
          $fours++;
        }
        if ($rev["rating"] == 3) {
          $threes++;
        }
        if ($rev["rating"] == 2) {
          $twos++;
        }
        if ($rev["rating"] == 1) {
          $ones++;
        }
      }
      $p_rating = round($total/$r_cnt,2);
      $p_rating_stars = round($total/$r_cnt);
    }

    // Initialize the session array if not set
    if (!isset($_SESSION['viewed_products'])) {
        $_SESSION['viewed_products'] = [];
    }
    // Only update views if this product hasn't been viewed in this session
    if (!in_array($product_id, $_SESSION['viewed_products'])) {
        // Update the views in the database
        $auth->sqlUpdate("UPDATE tbl_product SET views = views + 1 WHERE product = ?", "s", $product_id);
        // Mark this product as viewed in the session
        $_SESSION['viewed_products'][] = $product_id;
    }
  ?>
  
  <!-- Inner Page Breadcrumb -->
  <section class="inner_page_breadcrumb">
    <div class="container">
      <div class="row">
        <div class="col-xl-6">
          <div class="breadcrumb_content">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('category/'.$pageCat["slug"]); ?>"><?php echo $pageCat["name"]; ?></a></li>
              <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('category/'.$pageSubCat["slug"]); ?>"><?php echo $pageSubCat["name"]; ?></a></li>
              <li class="breadcrumb-item active" aria-current="page"><a href="#"><?php echo $pageProduct["name"]; ?></a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <input type="hidden" hidden id="guestProId" value="<?php echo str_replace('PID-','',$product_id) ?>">

	<!-- Shop Single Content -->
	<section class="shop-single-content pb80 pt0 ovh">
		<div class="container">
      <div class="row">
        <div class="col-xl-7">
          <div class="column">
            
            <div class="shop_single_natabmenu">
              <div class="d-block">
                <div class="tab-content" id="v-pills-tabContent">
                  <div class="tab-pane fade show active" id="v-pills-0" role="tabpanel" aria-labelledby="v-pills-0-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[0]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_01" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[0]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[0]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php if (array_key_exists(1, $infoArr)) { ?>
                  <div class="tab-pane fade" id="v-pills-1" role="tabpanel" aria-labelledby="v-pills-1-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[1]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_02" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[1]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[1]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php } ?>
                  <?php if(array_key_exists(2, $infoArr)){ ?>
                  <div class="tab-pane fade" id="v-pills-2" role="tabpanel" aria-labelledby="v-pills-2-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[2]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_03" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[2]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[2]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php } if(array_key_exists(3, $infoArr)){ ?>
                    <div class="tab-pane fade" id="v-pills-3" role="tabpanel" aria-labelledby="v-pills-3-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[3]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_04" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[3]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[3]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php } if(array_key_exists(4, $infoArr)){ ?>
                    <div class="tab-pane fade" id="v-pills-4" role="tabpanel" aria-labelledby="v-pills-4-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[4]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_05" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[4]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[4]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php } if(array_key_exists(5, $infoArr)){ ?>
                    <div class="tab-pane fade" id="v-pills-5" role="tabpanel" aria-labelledby="v-pills-5-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[5]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_06" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[5]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[5]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php } if(array_key_exists(6, $infoArr)){ ?>
                    <div class="tab-pane fade" id="v-pills-6" role="tabpanel" aria-labelledby="v-pills-6-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[6]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_07" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[6]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[6]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php } if(array_key_exists(7, $infoArr)){ ?>
                    <div class="tab-pane fade" id="v-pills-7" role="tabpanel" aria-labelledby="v-pills-7-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[7]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_08" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[7]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[7]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php } if(array_key_exists(8, $infoArr)){ ?>
                    <div class="tab-pane fade" id="v-pills-8" role="tabpanel" aria-labelledby="v-pills-8-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[8]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_09" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[8]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[8]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php } if(array_key_exists(9, $infoArr)){ ?>
                    <div class="tab-pane fade" id="v-pills-9" role="tabpanel" aria-labelledby="v-pills-9-tab">
                    <div class="shop_single_navmenu_content mb-3 text-center">
                      <a class="product_popup popup-img" href="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[9]) ?>"><span class="flaticon-full-screen"></span></a>
                      <div class="zoomimg_wrapper">
                        <a href="<?php echo $setting->generate_url('product/'.$pageProduct["slug"]); ?>">
                          <img class="zoom-img" id="zoom_10" src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[9]) ?>" data-zoom-image="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[9]) ?>" width="510" alt="<?php echo htmlspecialchars($pageProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"/>
                        </a>
                      </div>
                    </div>
                  </div>
                  <?php } ?>

                  <?php // Add video embed tab if available
                    if (array_key_exists('embed_video_link', $infoArr) && !empty($infoArr['embed_video_link'])) {
                  ?>
                  <div class="tab-pane fade" id="v-pills-video" role="tabpanel" aria-labelledby="v-pills-video-tab">
                  <div class="shop_single_navmenu_content mb-3 text-center">
                    <div class="video-embed-wrapper" style="max-width:100%;overflow:hidden;">
                    <?php echo $infoArr['embed_video_link']; ?>
                    </div>
                  </div>
                  </div>
                  <?php } ?>

                </div>
                <div class="nav d-flex nav-pills me-3 mb-3" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                  <button class="nav-link me-1 mb-1 active" id="v-pills-0-tab" data-bs-toggle="pill" data-bs-target="#v-pills-0" type="button" role="tab" aria-controls="v-pills-0" aria-selected="true"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[0]) ?>" alt=""></button>
                  <?php if (array_key_exists(1, $infoArr)) { ?><button class="nav-link me-1 mb-1" id="v-pills-1-tab" data-bs-toggle="pill" data-bs-target="#v-pills-1" type="button" role="tab" aria-controls="v-pills-1" aria-selected="false"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[1]) ?>" alt=""></button><?php } ?>
                  <?php if(array_key_exists(2, $infoArr)){ ?>
                  <button class="nav-link me-1 mb-1" id="v-pills-2-tab" data-bs-toggle="pill" data-bs-target="#v-pills-2" type="button" role="tab" aria-controls="v-pills-2" aria-selected="false"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[2]) ?>" alt=""></button>
                  <?php }if(array_key_exists(3, $infoArr)){ ?>
                  <button class="nav-link me-1 mb-1" id="v-pills-3-tab" data-bs-toggle="pill" data-bs-target="#v-pills-3" type="button" role="tab" aria-controls="v-pills-3" aria-selected="false"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[3]) ?>" alt=""></button>
                  <?php }if(array_key_exists(4, $infoArr)){ ?>
                  <button class="nav-link me-1 mb-1" id="v-pills-4-tab" data-bs-toggle="pill" data-bs-target="#v-pills-4" type="button" role="tab" aria-controls="v-pills-4" aria-selected="false"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[4]) ?>" alt=""></button>
                  <?php }if(array_key_exists(5, $infoArr)){ ?>
                  <button class="nav-link me-1 mb-1" id="v-pills-5-tab" data-bs-toggle="pill" data-bs-target="#v-pills-5" type="button" role="tab" aria-controls="v-pills-5" aria-selected="false"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[5]) ?>" alt=""></button>
                  <?php }if(array_key_exists(6, $infoArr)){ ?>
                  <button class="nav-link me-1 mb-1" id="v-pills-6-tab" data-bs-toggle="pill" data-bs-target="#v-pills-6" type="button" role="tab" aria-controls="v-pills-6" aria-selected="false"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[6]) ?>" alt=""></button>
                  <?php }if(array_key_exists(7, $infoArr)){ ?>
                  <button class="nav-link me-1 mb-1" id="v-pills-7-tab" data-bs-toggle="pill" data-bs-target="#v-pills-7" type="button" role="tab" aria-controls="v-pills-7" aria-selected="false"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[7]) ?>" alt=""></button>
                  <?php }if(array_key_exists(8, $infoArr)){ ?>
                  <button class="nav-link me-1 mb-1" id="v-pills-8-tab" data-bs-toggle="pill" data-bs-target="#v-pills-8" type="button" role="tab" aria-controls="v-pills-8" aria-selected="false"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[8]) ?>" alt=""></button>
                  <?php } if(array_key_exists(9, $infoArr)){ ?>
                  <button class="nav-link me-1 mb-1" id="v-pills-9-tab" data-bs-toggle="pill" data-bs-target="#v-pills-9" type="button" role="tab" aria-controls="v-pills-9" aria-selected="false"><img src="<?php echo $setting->generate_url('asset/img/product/'.$infoArr[9]) ?>" alt=""></button>
                  <?php } ?>

                  <?php // Add video tab button if video embed exists
                    if (array_key_exists('embed_video_link', $infoArr) && !empty($infoArr['embed_video_link'])) {
                  ?>
                  <button class="nav-link me-1 mb-1 align-center" id="v-pills-video-tab" data-bs-toggle="pill" data-bs-target="#v-pills-video" type="button" role="tab" aria-controls="v-pills-video" aria-selected="false">
                  <span style="display:inline-block;width:60px;height:60px;background:#000;color:#fff;line-height:60px;text-align:center;border-radius:8px;font-size:28px;">
                    <i class="fab fa-play"></i>
                  </span>
                  </button>
                  <?php } ?>

                </div>
              </div>
            </div>
            
            <!-- Mobile Version -->
            <div class="shop_single_product_details ps-0 mt-4 d-block d-xl-none">
              <ul class="d-flex">
              <li class="border-right me-3 fz14" style="white-space:nowrap;"><?= $pageProduct['views']; ?> view(s)</li>
                <li class="mx-3" style="white-space:nowrap;">
                  <div class="sspd_review" style="margin-top:0!important;">
                    <ul class="mb0">
                      <?php
                        for ($i=1; $i <= 5; $i++) {
                          if ($i <= $p_rating_stars) {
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
                </li>
                <li class="border-right me-3 fz14" style="white-space:nowrap;"><?php echo $r_cnt; ?> review(s)</li>
                <?php if($pageProduct["quantity"] > 5){ ?>
                <li class="color-light-green fz14" style="white-space:nowrap;"><?php echo $pageProduct["quantity"]; ?> in stock</li>
                <?php } else { ?>
                  <li class="color-red fz14" style="white-space:nowrap;"><?php echo $pageProduct["quantity"]; ?> in stock</li>
                <?php } ?>
              </ul>
              <h4 class="title mb15"><?php echo $pageProduct["name"]; ?></h4>
              <hr>
              <div class="sspd_price mt-4 mb25">
                <?php echo $auth->naira($pageProduct["price"]); ?> 
                <?php if ($pageProduct["old_price"] != 0) { ?>
                <small><del class="mr10"><?php echo $auth->naira($pageProduct["old_price"]); ?></del></small>
                <?php } ?>
              </div>
              <?php if($colors !== false){ ?>
              <div class="color_chose_list_sscs_page shop_single_natabmenu sidebar_widget_checkbox color_style color_switch">
                <div class="tab-content m-auto">
                  <div class="tab-pane fade show active" role="tabpanel">
                    <h6 class="title mb-2">Color:</h6>
                  </div>
                  <?php foreach($colors as $color){ ?>
                  <div class="tab-pane fade" id="v-pills-color-mobile<?php echo $color; ?>" role="tabpanel" aria-labelledby="v-pills-color-mobile<?php echo $color; ?>-tab">
                    <h6 class="title mb-2">Color: <span class="fw400"><?php echo $color; ?></span></h6>
                  </div>
                  <?php } ?>
                </div>
                <div class="align-items-center">
                  <div class="nav nav-pills me-0 me-md-3" id="v-pills-tab1" role="tablist" aria-orientation="vertical">
                    <?php foreach($colors as $color){ ?>
                    <button class="nav-link p-0 me-2" id="v-pills-color-mobile<?php echo $color; ?>-tab" data-bs-toggle="pill" data-bs-target="#v-pills-color-mobile<?php echo $color; ?>" type="button" role="tab" aria-controls="v-pills-color-mobile<?php echo $color; ?>" aria-selected="false">
                      <div class="custom_selectable_radio_btn d-flex mobile-version">
                        <div>
                          <input id="radio-mobile-<?php echo $color; ?>" class="radio-custom <?php echo $color; ?>" name="icolor" type="radio" value="<?php echo $color; ?>">
                          <label for="radio-mobile-<?php echo $color; ?>" class="radio-custom-label <?php echo $color; ?>" style="background-color:<?php echo $color; ?>;"></label>
                        </div>
                      </div>
                    </button>
                    <?php } ?>
                  </div>
                </div>
              </div>
              <?php } if ($sizes !== false) { ?>
              <div class="cloth_size_list_sscs_page">
                <div class="tab-content m-auto">
                  <div class="tab-pane fade show active">
                    <h6 class="title mb-2">Size: </h6>
                  </div>
                </div>
                <div class="d-block d-sm-flex align-items-start">
                  <div class="nav nav-pills me-0 me-md-3" role="tablist" aria-orientation="vertical">
                    <?php foreach($sizes as $size){ ?>
                    <button class="nav-link me-2 isize" data-bs-toggle="pill" type="button" role="tab" aria-selected="false" title="<?php echo $size; ?>"><?php echo $size; ?></button>
                    <?php } ?>
                  </div>
                </div>
              </div>
              <?php } ?>
              <hr class="mt30">
              <div class="mb-0">
                <?php
                  if($pageProduct["quantity"] > 0) {
                    if ($pageBiz !== false && $pageBiz["cart"] == 0) {
                ?>
                <ul class="cart_btn_widget shop_single3_style db-767 d-flex mb-0">
                  <li class="me-3 mb-2">
                    <div class="cart_btn home_page_sidebar">
                      <div class="quantity-block home_page_sidebar">
                        <button class="quantity-arrow-minus2 inner_page"> <span class="fa fa-minus"></span> </button>
                        <input class="quantity-num2 shop_single_page_sidebar guestQty" type="number" min="1" max="<?php echo $pageProduct["quantity"]; ?>" value="1">
                        <button class="quantity-arrow-plus2 shop_single_page_sidebar"> <span class="fa fa-times"></span> </button>
                      </div>
                    </div>
                  </li>
                  <li class="me-0 me-sm-3 mb-3"><a href="javascript:void(0)" class="btn btn-thm bdrs60 cartIt">Add to cart</a></li>
                </ul>
                <?php
                  } else {
                ?>
                <ul class="cart_btns ui_kit_button mb25">
                  <li><button style="width:100%;" type="button" class="btn btn-thm" data-bs-toggle="modal" data-bs-target="#contactSellerModal"><i class="fas fa-phone"></i>&nbsp;Contact Seller</button></li>
                </ul>
                <?php
                  }
                  } else {
                ?>
                <h4 class="text-center text-thm3"><i class="fab fa-warning"></i> OUT OF STOCK</h4>
                <hr>
                <?php } ?>
                <ul class="shop_single_wishlist_area db-400 d-flex align-items-center mb-3">
                  <li class="pe-2 ms-2 ms-sm-0"><a href="#" class="saveIt"><span class="flaticon-heart me-2"></span>Wishlist</a></li>
                  <li class="pe-2 ms-2"><a href="javascript:void(0)" onclick="insertCurrentUrl()" data-bs-toggle="modal" data-bs-target="#contactSellerModal"><i class="fas fa-phone me-2"></i>Contact seller</a></li>
                </ul>
                <hr>
                <ul class="sspd_sku mb20">
                  <li><a href="javascript:void(0)">Brand: <?php if (array_key_exists('brand',$infoArr)) { echo $infoArr["brand"]; } ?></a></li>
                  <li><a href="<?php echo $setting->generate_url('category/'.$pageCat["slug"].'/'); ?>">Category: <?php echo $pageCat["name"]; ?></a></li>
                  <!-- <li><a href="#">Tags: apple, technologies, macbook</a></li> -->
                  <li class="d-flex mt-3"><a href="#">Share: </a>
                    <span class="social_icons" style="display:inline-block;margin-top:3px!important;">
                      <ul class="mb0">
                        <li class="list-inline-item"><a href="#"><i style="font-size:18px;" class="fab fa-facebook"></i></a></li>
                        <li class="list-inline-item"><a href="#"><i style="font-size:18px;" class="fab fa-twitter"></i></a></li>
                        <li class="list-inline-item"><a href="#"><i style="font-size:18px;" class="fab fa-instagram"></i></a></li>
                        <li class="list-inline-item"><a href="#"><i style="font-size:18px;" class="fab fa-linkedin-in"></i></a></li>
                      </ul>
                    </span>
                  </li>
                </ul>
              </div>
              <hr>
              <div class="vendor_iconbox style2 d-flex mb-1">
                <span class="icon fz30 heading-color"><span class="flaticon-shop"></span></span>
                <div class="details ms-3 mt-0">
                  <?php
                    // this will get the first shop it saw and get the business.
                    if ($pageBiz !== false && $pageBiz["status"] == 1) {
                      $get_shop = $auth->getData(true,'tbl_product_shop',array('product'=>$pageProduct["product"]));
                      if ($get_shop !== false && count($get_shop) > 0) {
                  ?>
                  <p class="heading-color">Sold & Shipped by </p>
                  <h5>
                      <a href="<?php echo $auth->generate_url('business/'.$auth->getData('slug','tbl_business',array('business'=>$pageBiz["business"]))); ?>" class="fw500 heading-color fz16"><?php echo strtoupper($auth->getData('name','tbl_business',array('business'=>$pageBiz["business"]))); ?></a>
                    <hr>
                    Shop(s):
                    <select class="mt-2 item-shop-change" name="shop" style="max-width:120px;display:inline-block;">
                      <?php
                        $shop_locs = array();
                        foreach ($get_shop as $key => $proshoparr) {
                          $each_shop = $auth->getData(false,'tbl_shop',array('shop'=>$proshoparr["shop"]));
                          $sql = $auth->getData(true,'tbl_shipment',array('shop'=>$proshoparr["shop"],'status'=>1));
                          if ($sql !== false) {
                            foreach ($sql as $row) {
                               $shop_locs[] = $row["state"];
                            }
                          }
                          if ($proshoparr["status"] == 1) {
                      ?>
                      <option locs='<?php echo json_encode($shop_locs); ?>' price="<?php echo $auth->naira($auth->getData('price','tbl_shipment',array('shop'=>$each_shop["shop"]))); ?>" eta="<?php echo $auth->getData('eta','tbl_shipment',array('shop'=>$each_shop["shop"])); ?>" value="<?php echo str_replace('SHP-','',$each_shop["shop"]); ?>"><?php echo $each_shop["state"].', '.$each_shop["lga"]; ?></option>
                      <?php
                          }
                        }
                      ?>
                    </select>
                    <hr>
                  <?php
                    }
                  ?>
                  </h5>
                  <?php } else { // biz not found ?>
                    <p class="text-thm3">Business was taken offline.</p>
                  <?php } ?>
                </div>
              </div>
              <div class="vendor_iconbox style2 d-flex mb-1 mt-4">
                <span class="icon fz30 heading-color"><span class="flaticon-truck"></span></span>
                <div class="details ms-3 mt-0">
                  <p class="heading-color">
                    <?php
                      if($auth->getData('free_shipping','tbl_shop',array('shop'=>$get_shop[0]["shop"])) == 1){
                    ?>
                    <span class="text-thm3">Free shipping, </span>
                    <?php } ?>
                    Delivery time of this item depends on the Business and shipping location selected.
                  </p>
                  <input type="hidden" hidden id="guestShopId" value="<?php echo str_replace('SHP-','',$get_shop[0]["shop"]); ?>">
                  <input type="hidden" hidden id="destination" value="maybe assign it to session">
                </div>
              </div>
              <hr>
              <div class="shop_single_siderbar_mini_content mt-4 text-center mb0">
                <a href="<?php echo $auth->generate_url('business/'.$auth->getData('slug','tbl_business',array('business'=>$pageBiz["business"]))); ?>"><h4 class="mb0"><i class="fab fa-link"></i> Visit Seller Page</h4></a>
              </div>
              <hr>
            </div>

            <div class="shortcode_widget_accprdons shop_single_accordion px-0 mt-5">
              <div class="faq_according text-start">
                <div class="accordion" id="accordionExample">

                  <div class="card">
                    <div class="card-header" id="headingOne">
                      <h2 class="mb-0">
                        <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">More Information</button>
                      </h2>
                    </div>
                    <div id="collapseOne" class="collapse show ps-1" aria-labelledby="headingOne" data-parent="#accordionExample">
                      <div class="card-body">
                        <?php echo $pageProduct["description"]; ?>
                      </div>
                    </div>
                  </div>

                  <div class="card">
                    <div class="card-header" id="headingTwo">
                      <h2 class="mb-0">
                        <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">Details & Specs</button>
                      </h2>
                    </div>
                    <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionExample">
                      <div class="card-body">
                        <div class="shop_single_table table-responsive">
                          <table class="table table-striped table-borderless">
                            <?php if(array_key_exists('brand', $infoArr)){ ?>
                            <thead>
                              <tr>
                                <th scope="col">Brand</th>
                                <th class="ps-2" scope="col"><?php echo ucwords($infoArr["brand"]); ?></th>
                              </tr>
                            </thead>
                            <?php } ?>
                            <tbody>
                              <?php
                                foreach ($infoArr as $key => $value){
                                  if ($key == 'brand') {continue;}
                                  if ($key == 'video_platform') {continue;}
                                  if ($key == 'original_video_link') {continue;}
                                  if ($key == 'embed_video_link') {continue; }
                                  if (is_int($key)) {continue;}
                              ?>
                              <tr>
                                <th scope="row">
                                  <?php
                                    $placeh = $auth->getData('placeholder','tbl_product_details',array('product_id'=>$product_id,'input_name'=>$key));
                                    if (empty($placeh)) {
                                      echo ucwords($key);
                                    } else {
                                      echo ucwords($placeh);
                                    }
                                  ?>
                                </th>
                                <td><?php echo ucwords($value) ?></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                              </tr>
                              <?php } ?>
                            </tbody>
                          </table>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div class="card mb-0">
                    <div class="card-header" id="headingSeven">
                      <h2 class="mb-0">
                        <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSeven" aria-expanded="false" aria-controls="collapseSeven">Customer Reviews</button>
                      </h2>
                    </div>
                    <div id="collapseSeven" class="collapse" aria-labelledby="headingSeven" data-parent="#accordionExample">
                      <div class="card-body">
                        <div class="row">
                          <div class="col-lg-10 col-xl-7">
                            <div class="review_average mb30">
                              <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                  <div class="title"><?php echo $p_rating; ?></div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                  <div class="sspd_postdate">
                                    <div class="sspd_review">
                                      <ul class="mb0">
                                        <?php
                                          for ($i=1; $i <= 5; $i++) {
                                            if ($i <= $p_rating_stars) {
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
                                  <div class="total_review"><?php echo $r_cnt; ?> review(s)</div>
                                </div>
                              </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb10">
                              <div class="me-1">5&nbsp;star</div>
                              <div class="progress-bar mx-3">
                                <div class="progress-bar__bg"></div>
                                <div class="progress-bar__bar" style="width:<?php echo ($fives/($r_cnt ?: 1))*100; ?>%;"></div>
                              </div>
                              <div class="heading-color"><?php echo ($fives/($r_cnt ?: 1))*100; ?>%</div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb10">
                              <div class="me-1">4&nbsp;star</div>
                              <div class="progress-bar mx-3">
                                <div class="progress-bar__bg"></div>
                                <div class="progress-bar__bar" style="width:<?php echo ($fours/($r_cnt ?: 1))*100; ?>%;"></div>
                              </div>
                              <div class="heading-color"><?php echo ($fours/($r_cnt ?: 1))*100; ?>%</div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb10">
                              <div class="me-1">3&nbsp;star</div>
                              <div class="progress-bar mx-3">
                                <div class="progress-bar__bg"></div>
                                <div class="progress-bar__bar" style="width:<?php echo ($threes/($r_cnt ?: 1))*100; ?>%;"></div>
                              </div>
                              <div class="heading-color"><?php echo ($threes/($r_cnt ?: 1))*100; ?>%</div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb10">
                              <div class="me-1">2&nbsp;star</div>
                              <div class="progress-bar mx-3">
                                <div class="progress-bar__bg"></div>
                                <div class="progress-bar__bar" style="width:<?php echo ($twos/($r_cnt ?: 1))*100; ?>%;"></div>
                              </div>
                              <div class="heading-color"><?php echo ($twos/($r_cnt ?: 1))*100; ?>%</div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb30">
                              <div class="me-1">1&nbsp;star</div>
                              <div class="progress-bar mx-3">
                                <div class="progress-bar__bg"></div>
                                <div class="progress-bar__bar" style="width:<?php echo ($ones/($r_cnt ?: 1))*100; ?>%;"></div>
                              </div>
                              <div class="heading-color"><?php echo ($ones/($r_cnt ?: 1))*100; ?>%</div>
                            </div>
                          </div>
                          <div class="col-lg-12">
                            <div class="product_single_content mb30">
                              <div class="mbp_pagination_comments">
                                <h5 class="mb30"><?php echo $r_cnt; ?> Review For This Product</h5>
                                <?php
                                  if ($item_reviews !== false) {
                                    foreach ($item_reviews as $review) {
                                      $_user = $auth->getData(false,'tbl_user',array('unique_id'=>$review["user"]));
                                ?>
                                <div class="mbp_first d-flex align-items-center mb20">
                                  <div class="flex-shrink-0"> <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $auth->generate_url('asset/img/user/'.$_user["photo"]); ?>" class="mr-3" alt="user photo"> </div>
                                  <div class="flex-grow-1 ms-4">
                                    <div class="d-block d-md-flex">
                                      <div class="sspd_postdate me-2 mb10-sm">
                                        <div class="sspd_review">
                                          <ul class="mb0">
                                            <?php
                                              for ($i=1; $i <= 5; $i++) {
                                                if ($i <= $review["rating"]) {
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
                                    </div>
                                    <h5 class="sub_title"><?php echo $review["title"]; ?></h5>
                                    <div class="review_post_meta">
                                      by 
                                      <?php echo $_user["first_name"].' '.$_user["last_name"]; ?> - 
                                      <?php echo $auth->getDate($review["date_created"],'unix').' '.$auth->getTime($review["date_created"],'unix'); ?>
                                    </div>
                                  </div>
                                </div>
                                <div class="review_content_para mb30 bb1">
                                  <p class="mt15 mb30">
                                    <?php echo $review["review"]; ?>
                                  </p>
                                </div>
                                <?php
                                    }
                                  }
                                ?>

                              </div>
                            </div>
                            <div class="bsp_reveiw_wrt mb-0">
                              <?php
                                if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
                              ?>
                              <form class="comments_form" id="reviewForm">
                                <div class="row">
                                  <div class="col-md-12">
                                    <h4 class="title mb20">Add a Review</h4>
                                    <p class="heading-color">Your email address will not be published.</p>
                                    <h5 class="text-center mb20">Rate This Product</h5>
                                    <div class="sspd_postdate vendor_single mb20 text-center">
                                      <div class="sspd_review">
                                        <ul class="mb0">
                                          <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="1" href="javascript:void(0)"><i id="i-star1" class="fa fa-star"></i></a></li>
                                          <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="2" href="javascript:void(0)"><i id="i-star2" class="fal fa-star"></i></a></li>
                                          <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="3" href="javascript:void(0)"><i id="i-star3" class="fal fa-star"></i></a></li>
                                          <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="4" href="javascript:void(0)"><i id="i-star4" class="fal fa-star"></i></a></li>
                                          <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="5" href="javascript:void(0)"><i id="i-star5" class="fal fa-star"></i></a></li>
                                        </ul>
                                        <input type="hidden" hidden name="rating" id="rating-input" value="1" required>
                                        <input type="hidden" hidden name="type" value="product" required>
                                        <input type="hidden" hidden name="id" value="<?php echo $product_id; ?>" required>
                                      </div>
                                    </div>
                                    <div class="form-group">
                                      <label class="heading-color mb10">Review Title</label>
                                      <input type="text" class="form-control" name="title" required>
                                    </div>
                                    
                                    <div class="form-group">
                                      <label class="heading-color mb10">Write your review</label>
                                      <textarea name="review" id="review-msg" class="form-control" rows="4" required></textarea>
                                    </div>
                                  </div>
                                  <div class="col-md-12">
                                    <button type="submit" class="btn btn-thm" style="width:auto;">Submit Review</button>
                                  </div>
                                </div>
                              </form>
                              <?php
                                } else {
                              ?>
                              <div class="ui_kit_message_box">
                                <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> You need to be logged in to message this business. 
                                  <a href="javascript:void(0)" class="btn btn-thm btn-sm contact-login-btn" data-bs-dismiss="modal" style="padding: 3px 8px; font-size: 12px;">Login to message</a>
                                </div>
                              </div>
                              <?php } ?>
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
				</div>

        <!-- Desktop Version -->
        <div class="col-xl-4 offset-xl-1 d-none d-xl-block z0">
          <div class="column">
  					<div class="shop_single_product_details sidebar mb-3 mb-xl-0" style="padding:25px 15px!important">
              <ul class="d-flex">
                <li class="border-right me-3 fz14" style="white-space:nowrap;"><?= $pageProduct['views']; ?> view(s)</li>
                <li class="me-3" style="white-space:nowrap;">
                  <div class="sspd_review">
                    <ul class="mb0">
                      <?php
                        for ($i=1; $i <= 5; $i++) {
                          if ($i <= $p_rating_stars) {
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
                </li>
                <li class="border-right me-3 fz14" style="white-space:nowrap;"><?php echo $r_cnt; ?> review(s)</li>
                <?php if($pageProduct["quantity"] > 5){ ?>
                <li class="color-light-green fz14" style="white-space:nowrap;"><?php echo $pageProduct["quantity"]; ?> in stock</li>
                <?php } else { ?>
                  <li class="color-red fz14" style="white-space:nowrap;"><?php echo $pageProduct["quantity"]; ?> in stock</li>
                <?php } ?>
              </ul>
  						<h4 class="title mb15"><?php echo $pageProduct["name"]; ?></h4>
              <hr>
  						<div class="sspd_price mb25 mt20">
                <?php echo $auth->naira($pageProduct["price"]); ?> 
                <?php if ($pageProduct["old_price"] != 0) { ?>
                <small><del class="mr10"><?php echo $auth->naira($pageProduct["old_price"]); ?></del></small>
                <?php } ?>
              </div>
              <?php if($colors !== false){ ?>
              <div class="color_chose_list_sscs_page shop_single_natabmenu sidebar_widget_checkbox color_style color_switch">
                <div class="tab-content m-auto">
                  <div class="tab-pane fade show active" role="tabpanel">
                    <h6 class="title mb-2">Color:</h6>
                  </div>
                  <?php foreach($colors as $color){ ?>
                  <div class="tab-pane fade" id="v-pills-color-desktop<?php echo $color; ?>" role="tabpanel" aria-labelledby="v-pills-color-desktop<?php echo $color; ?>-tab">
                    <h6 class="title mb-2">Color: <span class="fw400"><?php echo $color; ?></span></h6>
                  </div>
                  <?php } ?>
                </div>
                <div class="align-items-center">
                  <div class="nav nav-pills me-0 me-md-3" id="v-pills-tab2" role="tablist" aria-orientation="vertical">
                    <?php foreach($colors as $color){ ?>
                    <button class="nav-link p-0 me-2" id="v-pills-color-desktop<?php echo $color; ?>-tab" data-bs-toggle="pill" data-bs-target="#v-pills-color-desktop<?php echo $color; ?>" type="button" role="tab" aria-controls="v-pills-color-desktop<?php echo $color; ?>" aria-selected="false">
                      <div class="custom_selectable_radio_btn d-flex desktop-version">
                        <div>
                          <input id="radio-desktop-<?php echo $color; ?>" class="radio-custom <?php echo $color; ?>" name="icolor" type="radio" value="<?php echo $color; ?>">
                          <label for="radio-desktop-<?php echo $color; ?>" class="radio-custom-label <?php echo $color; ?>" style="background-color:<?php echo $color; ?>;"></label>
                        </div>
                      </div>
                    </button>
                    <?php } ?>
                  </div>
                </div>
              </div>
              <?php } if ($sizes !== false) { ?>
              <div class="cloth_size_list_sscs_page">
                <div class="tab-content m-auto">
                  <div class="tab-pane fade show active">
                    <h6 class="title mb-2">Size: </h6>
                  </div>
                </div>
                <div class="d-block d-sm-flex align-items-start">
                  <div class="nav nav-pills me-0 me-md-3" role="tablist" aria-orientation="vertical">
                    <?php foreach($sizes as $size){ ?>
                    <button class="nav-link me-2 isize" data-bs-toggle="pill" type="button" role="tab" aria-selected="false" title="<?php echo $size; ?>"><?php echo $size; ?></button>
                    <?php } ?>
                  </div>
                </div>
              </div>
              <?php } ?>
              <hr class="mt30">

              <?php
                if($pageProduct["quantity"] > 0) {
                  if ($pageBiz !== false && $pageBiz["cart"] == 0) {
                ?>
  						<ul class="cart_btns ui_kit_button mb15 d-flex justify-content-between">
                <li>
                  <div class="cart_btn home_page_sidebar">
                    <div class="quantity-block home_page_sidebar">
                      <button class="quantity-arrow-minus2 inner_page"> <span class="fa fa-minus"></span> </button>
                      <input class="quantity-num2 shop_single_page_sidebar guestQty" type="number" min="1" max="<?php echo $pageProduct["quantity"]; ?>" value="1">
                      <button class="quantity-arrow-plus2 shop_single_page_sidebar"> <span class="fa fa-times"></span> </button>
                    </div>
                  </div>
                </li>
                <li><button type="button" class="btn btn-thm cartIt">Add to cart</button></li>
  						</ul>
              <?php
                  } else {
                ?>
                <ul class="cart_btns ui_kit_button mb25">
                  <li><button style="width:100%;" type="button" onclick="insertCurrentUrl()" class="btn btn-thm" data-bs-toggle="modal" data-bs-target="#contactSellerModal"><i class="fas fa-phone"></i>&nbsp;Contact Seller</button></li>
                </ul>
                <?php
                  }
                  } else {
                ?>
                <h4 class="text-center text-thm3"><i class="fab fa-warning"></i> OUT OF STOCK</h4>
                <hr>
                <?php } ?>
                <ul class="shop_single_wishlist_area d-block d-sm-flex align-items-center">
                  <li class="pe-2 ms-2 ms-sm-0"><a href="#" class="saveIt"><span class="flaticon-heart me-2"></span>Wishlist</a></li>
                  <li class="pe-2 ms-2"><a href="javascript:void(0)" onclick="insertCurrentUrl()" data-bs-toggle="modal" data-bs-target="#contactSellerModal"><i class="fas fa-phone me-2"></i>Contact seller</a></li>
                </ul>
                <hr>
                <ul class="sspd_sku mb20">
                  <li><a href="javascript:void(0)">Brand: <?php if (array_key_exists('brand',$infoArr)) { echo $infoArr["brand"]; } ?></a></li>
                  <li><a href="<?php echo $setting->generate_url('category/'.$pageCat["slug"].'/'); ?>">Category: <?php echo $pageCat["name"]; ?></a></li>
                  <!-- <li><a href="#">Tags: apple, technologies, macbook</a></li> -->
                  <li class="d-flex mt-3"><a href="#">Share: </a>
                    <span class="social_icons" style="display:inline-block;margin-top:3px!important;">
                      <ul class="mb0">
                        <li class="list-inline-item"><a href="#"><i style="font-size:18px;" class="fab fa-facebook"></i></a></li>
                        <li class="list-inline-item"><a href="#"><i style="font-size:18px;" class="fab fa-twitter"></i></a></li>
                        <li class="list-inline-item"><a href="#"><i style="font-size:18px;" class="fab fa-instagram"></i></a></li>
                        <li class="list-inline-item"><a href="#"><i style="font-size:18px;" class="fab fa-linkedin-in"></i></a></li>
                      </ul>
                    </span>
                  </li>
                </ul>
                <hr>
                <div class="vendor_iconbox style2 d-block d-sm-flex mb-1 mt-4">
                  <span class="icon fz30 heading-color"><span class="flaticon-shop"></span></span>
                  <div class="details ms-0 ms-sm-3 mt-2 mt-sm-0">
                    <p class="heading-color">Sold & Shipped by</p>
                    <h5>
                      <?php
                        if ($pageBiz !== false && $pageBiz["status"] == 1) {
                          echo '<a href="'.$auth->generate_url('business/'.$auth->getData('slug','tbl_business',array('business'=>$pageBiz["business"]))).'">'.strtoupper($auth->getData('name','tbl_business',array('business'=>$pageBiz["business"]))).'</a>';
                          // this will get the first shop it saw and get the business.
                          $get_shop = $auth->getData(true,'tbl_product_shop',array('product'=>$pageProduct["product"]));
                          if ($get_shop !== false && count($get_shop) > 0) {
                      ?>
                      <hr>
                      Shop(s):
                      <select class="mt-2 item-shop-change" name="shop" style="max-width:120px;display:inline-block;">
                        <?php
                          $shop_locs1 = array();
                          foreach ($get_shop as $key => $proshoparr) {
                            $each_shop = $auth->getData(false,'tbl_shop',array('shop'=>$proshoparr["shop"]));
                            $sql = $auth->getData(true,'tbl_shipment',array('shop'=>$proshoparr["shop"],'status'=>1));
                            if ($sql !== false) {
                              foreach ($sql as $row) {
                                 $shop_locs1[] = $row["state"];
                              }
                            }
                            if ($proshoparr["status"] == 1) {
                        ?>
                        <option locs='<?php echo json_encode($shop_locs1); ?>' price="<?php echo $auth->naira($auth->getData('price','tbl_shipment',array('shop'=>$each_shop["shop"]))); ?>" eta="<?php echo $auth->getData('eta','tbl_shipment',array('shop'=>$each_shop["shop"])); ?>" value="<?php echo str_replace('SHP-','',$each_shop["shop"]); ?>"><?php echo $each_shop["state"].', '.$each_shop["lga"]; ?></option>
                        <?php
                            }
                          }
                        ?>
                      </select>
                      <hr>
                      <?php
                        }
                      ?>
                    <?php } else { // biz not found ?>
                      <p class="text-thm3">Business was taken offline.</p>
                    <?php } ?>
                    </h5>
                  </div>
                </div>
                
                <div class="vendor_iconbox style2 d-block d-sm-flex mb-1 mt-2">
                  <span class="icon fz30 heading-color"><span class="flaticon-truck"></span></span>
                  <div class="details ms-0 ms-sm-3 mt-2 mt-sm-0">
                    <p class="heading-color">
                      <?php
                        if($auth->getData('free_shipping','tbl_shop',array('shop'=>$get_shop[0]["shop"])) == 1){
                      ?>
                      <span class="text-thm3">Free shipping, </span>
                      <?php } ?>
                      Delivery time of this item depends on the Business and shipping location selected.
                    </p>
                  </div>
                </div>
                <hr>
                <p class="heading-color">No shipment to your location? use the <span class="fw500">message seller</span> button above or click <span class="fw500">visit seller page</span> button below.</p>
                <hr>
                <div class="shop_single_siderbar_mini_content mt-4 text-center mb0">
                  <a href="<?php echo $auth->generate_url('business/'.$auth->getData('slug','tbl_business',array('business'=>$pageBiz["business"]))); ?>"><h4 class="mb0"><i class="fab fa-link"></i> Visit Seller Page</h4></a>
                </div>
  					</div>
          </div>
				</div>
			</div>
      <?php
        $sub_cat = $pageProduct['sub_cat']; // Get subcategory from product page
        $current_product = $pageProduct['product']; // Get current product ID
        
        $query = "SELECT p.product
          FROM tbl_product p
          JOIN tbl_product_shop ps ON p.product = ps.product
          WHERE p.sub_cat = ? 
          AND ps.business = (SELECT business FROM tbl_product_shop WHERE product = ? LIMIT 1) 
          AND p.product <> ?
          ORDER BY RAND()
          LIMIT 10";
        
        $similarProducts = $auth->sqlSelect($query, "iss", $sub_cat, $current_product, $current_product);

        if ($similarProducts->num_rows > 0) {
      ?>
      <div class="row mt50">
        <div class="col-lg-12">
          <div class="main-title">
            <h2 class="title">You may also like</h2>
          </div>
          <div class="navi_pagi_top_right related_product_slider slider_dib_sm shop_item_6grid_slider owl-theme owl-carousel">
            <?php
              while ($product_id = $similarProducts->fetch_assoc()) {
                $product = $auth->getData(false,'tbl_product',array('product'=>$product_id["product"],'status'=>1));
                if ($product === false) {
                  continue;
                }
                $subCat = $auth->getData(false,'tbl_category',array('id'=>$product["sub_cat"]));
                $cat = $auth->getData(false,'tbl_category',array('id'=>$subCat["parent"]));
                $pimg = mubbi_product_cover_filename($auth, $product["product"], $product);
                $get_shop = $auth->getData('shop','tbl_product_shop',array('product'=>$product["product"]));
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
              <div class="shop_item small_style bdrtrb1 px-2 px-sm-3">
                <div class="thumb pb30">
                  <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>">
                    <img class="w100" onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/product/'.$pimg); ?>" alt="<?php echo $product["name"]; ?>">
                  </a>
                  <div class="thumb_info">
                    <input type="hidden" hidden class="input-id" sid="<?php echo str_replace('SHP-', '', $get_shop); ?>" pid="<?php echo str_replace('PID-','',$product["product"]) ?>">
                    <ul class="mb0">
                      <li class="wish-btn"><a href="javascript:void(0)"><span class="flaticon-heart"></span></a></li>
                      <li><a href="javascript:void(0)"><span class="flaticon-show"></span></a></li>
                      <li class="cart-btn"><a href="javascript:void(0)"><span class="fa fa-shopping-cart"></span></a></li>
                    </ul>
                  </div>
                  <div class="shop_item_cart_btn d-grid" style="margin-bottom:-30px;">
                    <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>" class="btn btn-thm">Buy Now</a>
                  </div>
                </div>
                <div class="details">
                  <div class="sub_title mt15">
                    <?php echo $auth->getData('name','tbl_category',array('id'=>$product["sub_cat"])); ?>
                  </div>
                  <div class="title"><a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>"><?php echo $product["name"]; ?></a></div>
                  <div class="review d-flex db-400">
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
                    <div class="review_count"><a href="#"><?php echo $rt_cnt; ?>&nbsp;review(s)</a></div>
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
            <?php } ?>
          </div>
        </div>
      </div>
      <?php
        }
      ?>
		</div>
	</section>

<?php
   require_once'inc/footer.php';
?>

<!-- Contact Seller Modal -->
<div class="sign_up_modal modal fade" id="contactSellerModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Contact Seller</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pb20">
        <div class="seller_contact_info mb20">
          <h6 class="mb10">Seller Contact Information</h6>
          <div class="contact_numbers">
            <?php if(!empty($pageBiz["phone"])) { ?>
              <p><i class="fas fa-phone me-2"></i><a href="tel:<?php echo $pageBiz["phone"]; ?>"><?php echo $pageBiz["phone"]; ?></a></p>
            <?php } ?>
            <?php if(!empty($pageBiz["phone2"])) { ?>
              <p><i class="fas fa-phone me-2"></i><a href="tel:<?php echo $pageBiz["phone2"]; ?>"><?php echo $pageBiz["phone2"]; ?></a></p>
            <?php } ?>
          </div>
        </div>
        <hr>
        <div class="message_container mt20" id="chat-box">
          <?php
            if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
          ?>
          <div class="user_heading">
            <div class="wrap">
              <span class="contact-status online"></span>
              <img width="50px" height="50px" class="img-fluid mr10" onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/business/'.$pageBiz["logo"]); ?>" alt="Business logo"/>
              <div class="meta">
                <h5 class="name"><?php echo $pageBiz["name"]; ?></h5>
                <p class="preview">
                  <?php
                    if(time() - $auth->getData('last_seen','tbl_user',array('unique_id'=>$_buid)) > 600) {
                      echo 'Offline';
                    } else if(time() - $auth->getData('last_seen','tbl_user',array('unique_id'=>$_buid)) > 300) {
                      echo 'Away';
                    } else {
                      echo 'Online';
                    }
                  ?>
                </p>
              </div>
            </div>
          </div>
          <div class="inbox_chatting_box">
            <ul class="chatting_content">
              <?php
                $_bmsg = $auth->sqlSelect('SELECT * FROM tbl_chat WHERE user=? AND business=?','ss',$user_data["unique_id"],$pageBiz["business"]);
                if($_bmsg && $_bmsg->num_rows > 0) {
                  $row = $_bmsg->fetch_assoc();
                  $msg_data = json_decode($row["message"],true);
                  foreach ($msg_data as $when => $msg) {
                    if ($msg["from"] == 'business') {
              ?>
              <li class="sent">
                <div class="df">
                  <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" class="img-fluid align-self-start me-3" src="<?php echo $setting->generate_url('asset/img/business/'.$pageBiz["logo"]); ?>" alt="Business logo" height="50px" width="50px">
                  <h5 class="title"><?php echo $pageBiz["name"]; ?> <small class="body-color ml15"><?php echo $auth->getDateTime($when,'unix'); ?></small></h5>
                </div>
                <p><?php echo htmlspecialchars($msg["message"], ENT_QUOTES, 'UTF-8'); ?></p>
              </li>
              <?php
                  } else {
              ?>
              <li class="reply first">
                <div class="df justify-content-end">
                  <h5 class="title"><small class="body-color mr15"><?php echo $auth->getDateTime($when,'unix'); ?></small> You</h5>
                  <img class="img-fluid align-self-end ms-3" onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $auth->generate_url('asset/img/user/'.$user_data["photo"]); ?>" alt="user photo" height="50px" width="50px">
                </div>
                <p><?php echo htmlspecialchars($msg["message"], ENT_QUOTES, 'UTF-8'); ?></p>
              </li>
              <?php
                    }
                  }
                }
              ?>
            </ul>
          </div>
          <div class="mi_text">
            <div class="message_input">
              <form onsubmit="return false;" class="row-cols-lg-auto g-3 align-items-center">
                <textarea class="form-control" name="<?php echo $pageBiz["business"]; ?>" placeholder="Type a Message" rows="4" id="message" style="padding-right:100px!important;"></textarea>
                <button class="btn biz-chat" img="<?php echo $user_data["photo"]; ?>" id="<?php echo $pageBiz["business"]; ?>" type="button">Send</button>
              </form>
            </div>
          </div>
          <?php } else { ?>
          <div class="ui_kit_message_box">
            <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> You need to be logged in to message this business. 
              <a href="javascript:void(0)" class="btn btn-thm btn-sm contact-login-btn" data-bs-dismiss="modal" style="padding: 3px 8px; font-size: 12px;">Login to message</a>
            </div>
          </div>
          <?php } ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Add this script at the bottom of the file
document.addEventListener('DOMContentLoaded', function() {
    // Get the contact seller modal element
    const contactSellerModal = document.getElementById('contactSellerModal');
    
    // Add event listener to all contact-login-btn elements
    document.querySelectorAll('.contact-login-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            // Wait for contact modal to finish closing
            contactSellerModal.addEventListener('hidden.bs.modal', function handler() {
                // Remove the event listener to prevent multiple triggers
                contactSellerModal.removeEventListener('hidden.bs.modal', handler);
                // Trigger the signin sidebar after modal is hidden
                document.querySelector('.signin-filter-btn').click();
            }, { once: true }); // Use once:true to automatically remove listener after first trigger
        });
    });
});

function insertCurrentUrl() {
  setTimeout(() => {
    const messageInput = document.getElementById('message');
    if (messageInput) {
      const currentUrl = window.location.href;
      messageInput.value = "I'm interested in this product: " + currentUrl + " \n";
      messageInput.focus();
    }
  }, 500); // Small delay to ensure modal is open
}
</script>
</div>
</body>
</html>
