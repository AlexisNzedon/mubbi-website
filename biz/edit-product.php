<?php
  $product_id = 'PID-'.$_GET['id'];

  require_once'inc/header.php';
  
  // Get user's max images limit and video upload access
  require_once'../asset/php/Subscription.php';
  $subscription_helper = new Subscription();
  $current_subscription = $subscription_helper->getUserActiveSubscription($user_data["unique_id"]);
  $has_video_upload = false;
  $max_images = 10; // Default
  
  if ($current_subscription !== false) {
    $has_video_upload = (int)$current_subscription['video_upload'] == 1;
    $max_images = isset($current_subscription['max_images']) ? (int)$current_subscription['max_images'] : 10;
  } else {
    // No active subscription, check default plan (Basic)
    $default_limits = $subscription_helper->getDefaultPlanLimits();
    $has_video_upload = isset($default_limits['video_upload']) ? (int)$default_limits['video_upload'] == 1 : false;
    $max_images = isset($default_limits['max_images']) ? (int)$default_limits['max_images'] : 3;
  }
?>
<script src="<?php echo $setting->file_url('asset/js/types.js'); ?>"></script>
<script src="<?php echo $setting->file_url('asset/js/edit-video-handler.js'); ?>"></script>
<script>
  // Set max images limit from subscription plan
  var MAX_PRODUCT_IMAGES = <?php echo $max_images; ?>;
</script>

<div class="wrapper">

	<div class="preloader"></div>

  <?php
    $nav_product = ' active';
    $sidebar_product = ' -is-active';
    require_once'inc/nav.php';

    $biz_id = $authed->getData('business','tbl_product_shop',array('product'=>$product_id));
    $pageProduct = $auth->getData(false,'tbl_product',array('product'=>$auth->XSS($product_id)));
    $pageSubCat = $auth->getData(false,'tbl_category',array('id'=>$pageProduct["sub_cat"]));
    $pageCat = $auth->getData(false,'tbl_category',array('id'=>$pageSubCat["parent"]));
    // Only allow editing if product is unpublished (status == 2)
    if ($pageProduct === false || $pageProduct["status"] != 2 || $biz_id === false) {
      if ($pageProduct !== false && $pageProduct["status"] == 1) {
        // Product is published, show error message
        header("Location: " . $auth->generate_url('en/vendor/manage-product') . "?error=1&msg=" . urlencode("You can only edit a product when it is unpublished. Please unpublish the product first."));
        exit;
      }
      require'../404.php';
      die();
    }
    $biz_info = $authed->getData(false,'tbl_business',array('business'=>$biz_id));

    $pshops = $authed->getData(true,'tbl_product_shop',array('product'=>$product_id));
    $shop_arr = array();
    if($pshops !== false && count($pshops) > 0){
      foreach ($pshops as $pshop) {
        if ($pshop["status"] == 1) {
          $shop_arr[] = $pshop["shop"];
        }
      }
    }

    $pageProductInfo = $auth->getData(true,'tbl_product_details',array('product_id'=>$product_id));
    $infoArr = $imgArr = array();
    for ($i=0; $i < count($pageProductInfo); $i++) {
        if ($pageProductInfo[$i]["input_value"] != "null") {
            $infoArr[$pageProductInfo[$i]["input_name"]] = $pageProductInfo[$i]["input_value"];
        }
    }

    $input_arr = $infoArr;
    for ($i=0; $i < 9; $i++) { 
      unset($input_arr[$i]);
    }

    $imgcnt = count(array_filter(array_keys($infoArr),'is_int'));
    for ($i=0; $i < $imgcnt; $i++) {
        $imgArr[] = $infoArr[$i];
    }
  ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php
        require_once'inc/sidebar.php';
      ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray" style="padding-top:30px;">
          
          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="ui_kit_tab"> 
                  <!-- nav Pills Nav List Start -->
                  <ul class="nav nav-pills">
                    <li class="nav-item">
                      <button class="nav-link" onclick="window.location.href='<?php echo $authed->generate_url('en/vendor/manage-product'); ?>'"><i class="fa fa-reply"></i>&nbsp; PRODUCT LIST</button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link active"><i class="fa fa-edit"></i>&nbsp; EDIT PRODUCT INFO</button>
                    </li>
                  </ul>
                  <div class="tab-content pb30" id="pills-tabContent">

                    <div class="tab-pane fade show active" id="add" role="tabpanel" aria-labelledby="add-tab">
                      <div class="login_form">
                        <div class="ui_kit_message_box mb30">
                          <div class="alert bgc-alice-blue" style="height:auto!important;">
                            <p class="mb5">
                              Fill the form details below to change your products information.
                              <br>
                              Note: Special characters are not allowed.
                              <br>
                              Fields with <span class="text-thm3">*</span> are required.
                            </p>
                          </div>
                        </div>
                        <style>
                          #dropArea {border: 2px dashed #ccc;padding:25px 5px;text-align: center;cursor: pointer;border-radius:5px;}
                          .drop-text {font-size: 16px;}
                          #imagePreview {display: flex;flex-wrap: wrap;}
                          .previewImage {position: relative;width: 100px;height: 100px;margin: 5px;border: 1px solid #ccc;overflow: hidden;}
                          .previewImage img {width: 100%;height: 100%;object-fit: cover;}
                          .deleteButton {position: absolute;top:1px;right:1px;background-color: rgba(255, 255, 255, 0.8);border-radius:3px!important;padding:0px 5px;}
                        </style>
                        <form id="editProduct">
                          <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                          <input hidden type="hidden" style="display:none;" name="oldimages" value='<?php echo json_encode($imgArr); ?>'>
                          <input hidden type="hidden" style="display:none;" name="product" value='<?php echo $product_id; ?>'>
                          <input hidden type="hidden" style="display:none;" name="cat" value="<?php echo $pageSubCat["id"]; ?>">
                          <input hidden type="hidden" style="display:none;" id="postCat" value='<?php echo $pageSubCat["inputs"]; ?>'>
                          <input hidden type="hidden" style="display:none;" id="postInputs" value='<?php echo json_encode($input_arr); ?>'>
                          <div class="row" id="proInputs">
                            <div class="col-12 pb40">
                              <div id="dropArea" class="drop-area" data='<?php echo json_encode($imgArr); ?>'>
                                <span class="drop-text">
                                  Drag and drop images here or click here to upload
                                  <br>
                                  First image will be use as the featured image
                                  <br>
                                  Each image size must be less than 5MB
                                </span>
                                <br><br>
                                <button id="inputBTN" class="btn btn-secondary"><i class="fa fa-plus"></i> choose images</button>
                                <input type="file" name="images[]" style="display:none;" id="fileInput" multiple accept="image/*">
                                <br><br>
                                <div id="imagePreview"></div>
                              </div>
                            </div>

                            <style>
                              #videoDropArea {border: 2px dashed #ccc;padding:25px 5px;text-align: center;cursor: pointer;border-radius:5px;margin-top:20px;}
                              #videoPreview {display: flex;flex-wrap: wrap;gap:10px;margin-top:15px;}
                              .videoPreviewItem {position: relative;width: 100%;padding:10px;border: 1px solid #ccc;border-radius:5px;}
                              .videoPreviewItem iframe {width: 100%;height: 400px;border:none;}
                              .videoDeleteButton {position: absolute;top:5px;right:5px;background-color: rgba(255, 255, 255, 0.8);border-radius:3px!important;padding:0px 5px;}
                              .videoLinkInfo {margin-top: 10px;padding: 5px;background: #f8f9fa;border-radius: 5px;}
                              .invalidVideoLink {color: red;font-size: 14px;margin-top: 5px;}
                            </style>
                            
                            <?php if ($has_video_upload): ?>
                            <div class="col-12 mb25">
                              <div class="accordion" id="videoAccordion">
                                <div class="card">
                                  <div class="card-header" id="headingVideo">
                                    <h2 class="mb-0">
                                      <button class="btn btn-link <?php echo (isset($infoArr['embed_video_link']) && !empty($infoArr['embed_video_link'])) ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseVideo" aria-expanded="<?php echo (isset($infoArr['embed_video_link']) && !empty($infoArr['embed_video_link'])) ? 'true' : 'false'; ?>" aria-controls="collapseVideo">
                                        <i class="fa fa-video"></i> Add Social Media Video
                                      </button>
                                    </h2>
                                  </div>
                                  <div id="collapseVideo" class="collapse <?php echo (isset($infoArr['embed_video_link']) && !empty($infoArr['embed_video_link'])) ? 'show' : ''; ?>" aria-labelledby="headingVideo" data-parent="#videoAccordion">
                                    <div class="card-body">
                                      <div id="videoDropArea">
                                        <div class="initial-state">
                                          <span>
                                            Paste social media video link here
                                            <br>
                                            Only one video allowed per product
                                            <br>
                                            Supported platforms: YouTube, Instagram, TikTok
                                          </span>
                                          <br><br>
                                          <textarea id="videoLinksInput" class="form-control" rows="3" placeholder="Paste video URL here"><?php echo isset($infoArr['original_video_link']) ? $infoArr['original_video_link'] : ''; ?></textarea>
                                          <br>
                                          <button id="addVideoLinks" type="button" class="btn btn-secondary"><i class="fa fa-plus"></i> Add Video Link</button>
                                        </div>
                                        <div id="videoPreview">
                                          <?php if(isset($infoArr['embed_video_link']) && !empty($infoArr['embed_video_link'])): ?>
                                          <div class="videoPreviewItem">
                                            <button type="button" class="btn btn-danger videoDeleteButton"><i class="fa fa-times"></i></button>
                                            <iframe src="<?php echo $infoArr['embed_video_link']; ?>" allowfullscreen></iframe>
                                            <div class="videoLinkInfo">
                                              <strong>Original URL:</strong> <?php echo $infoArr['original_video_link']; ?>
                                            </div>
                                          </div>
                                          <?php endif; ?>
                                        </div>
                                        <input type="hidden" name="video_platform" id="videoPlatform" value="<?php echo isset($infoArr['video_platform']) ? $infoArr['video_platform'] : ''; ?>">
                                        <input type="hidden" name="video_link" id="videoURL" value='<?php echo isset($infoArr['embed_video_link']) ? $infoArr['embed_video_link'] : ''; ?>'>
                                        <input type="hidden" name="original_video_link" id="originalVideoURL" value="<?php echo isset($infoArr['original_video_link']) ? $infoArr['original_video_link'] : ''; ?>">
                                      </div>
                                    </div>
                                  </div>
                                </div>
                              </div>
                            </div>
                            <?php endif; ?>

                            <div class="col-12 col-lg-6 col-md-6">
                              <div class="ui_kit_select_search mb25">
                                <h5 class="short_code_title">Product Category <span class="text-thm3">*</span></h5>
                                <div class="search_select_box">
                                  <select disabled class="selectpicker" data-live-search="true" data-width="100%" required>
                                    <option value=""><?php echo $pageSubCat["name"]; ?></option>
                                  </select>
                                </div>
                              </div>
                            </div>

                            <div class="col-12 col-lg-6 col-md-6">
                              <div class="ui_kit_input mb25">
                                <h5 class="short_code_title">Product Name <span class="text-thm3">*</span></h5>
                                <div class="form-group">
                                  <input type="text" name="name" class="form-control" placeholder="Enter product name" value="<?php echo $pageProduct["name"]; ?>" required>
                                </div>
                              </div>
                            </div>
                          </div>

                          <div class="row">
                            <div class="col-12">
                              <div class="ui_kit_select_search mb25">
                                <h5 class="short_code_title">Select Shops <span class="text-thm3">*</span></h5>
                                <div class="search_select_box">
                                  <select name="shop[]" class="selectpicker" multiple title="Select shops" data-width="100%" required>
                                    <option value="">Select shops</option>
                                    <?php
                                      $shops = $authed->getData('table','tbl_shop WHERE business="'.$biz_id.'" AND status<>3 AND status<>4');
                                      if($shops !== false){
                                    ?>
                                    <optgroup label="<?php echo $biz_info["name"]; ?>">
                                      <?php
                                        foreach ($shops as $shop) {
                                          $sel = '';
                                          if(in_array($shop["shop"], $shop_arr)){
                                            $sel = 'selected';
                                          }
                                      ?>
                                      <option <?php echo $sel; ?> value="<?php echo $shop["shop"]; ?>"><?php echo $shop["town"].' '.$shop["lga"]; ?></option>
                                      <?php } ?>
                                    </optgroup>
                                    <?php
                                      }
                                    ?>
                                  </select>
                                </div>
                              </div>
                            </div>
                            <?php
                                $price = $pageProduct["price"];
                                $old_price = 0;
                                if ($pageProduct["old_price"] != 0) {
                                    $old_price = $pageProduct["price"];
                                    $price = $pageProduct["old_price"];
                                }
                            ?>
                            <div class="col-12 col-lg-5 col-md-5 col-sm-5">
                              <div class="ui_kit_input mb25">
                                <h5 class="short_code_title">Original Price <span class="text-thm3">*</span></h5>
                                <div class="form-group">
                                  <input name="price" class="form-control input-price" value="<?php echo $price; ?>" required>
                                </div>
                              </div>
                            </div>

                            <div class="col-12 col-lg-4 col-md-4 col-sm-4">
                              <div class="ui_kit_input mb25">
                                <h5 class="short_code_title">New Price [Discounted price]</h5>
                                <div class="form-group">
                                  <input name="newprice" class="form-control input-price" value="<?php echo $old_price; ?>">
                                </div>
                              </div>
                            </div>

                            <div class="col-12 col-lg-3 col-md-3 col-sm-3">
                              <div class="ui_kit_input mb25">
                                <h5 class="short_code_title">Quantity <span class="text-thm3">*</span></h5>
                                <div class="form-group">
                                  <input type="number" min="1" value="<?php echo $pageProduct["quantity"]; ?>" name="quantity" class="form-control number-only" placeholder="1" required>
                                </div>
                              </div>
                            </div>

                            <div class="col-12">
                              <div class="ui_kit_textarea form-group mb25">
                                <label class="form-label">Product Description</label>
                                <textarea name="description" class="form-control form-control-lg mb5" rows="4" placeholder="Provide a brief description about your product"><?php echo $pageProduct["description"]; ?></textarea>
                              </div>
                            </div>

                            <div class="col-12">
                              <div class="ui_kit_button mb25">
                                <button type="submit" style="width:100%;" class="btn btn-lg btn-thm4">
                                  <i class="fa fa-check-circle"></i> SAVE CHANGES
                                </button>
                              </div>
                            </div>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

<?php
  require_once'inc/footer.php';
?>
<script src="../../../asset/js/jquery-mask.min.js"></script>