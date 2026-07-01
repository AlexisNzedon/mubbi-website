<?php
  require_once'inc/header.php';
  
  // Check user's unpublish access, max images limit, and video upload access
  require_once'../asset/php/Subscription.php';
  $subscription_helper = new Subscription();
  $current_subscription = $subscription_helper->getUserActiveSubscription($user_data["unique_id"]);
  $has_unpublish_access = false;
  $has_video_upload = false;
  $max_images = 10; // Default
  
  if ($current_subscription !== false) {
    $has_unpublish_access = (int)$current_subscription['unpublish_access'] == 1;
    $has_video_upload = (int)$current_subscription['video_upload'] == 1;
    $max_images = isset($current_subscription['max_images']) ? (int)$current_subscription['max_images'] : 10;
  } else {
    // No active subscription, check default plan (Basic)
    $default_limits = $subscription_helper->getDefaultPlanLimits();
    $has_unpublish_access = isset($default_limits['unpublish_access']) ? (int)$default_limits['unpublish_access'] == 1 : false;
    $has_video_upload = isset($default_limits['video_upload']) ? (int)$default_limits['video_upload'] == 1 : false;
    $max_images = isset($default_limits['max_images']) ? (int)$default_limits['max_images'] : 3;
  }
?>
<script src="<?php echo $setting->file_url('asset/js/types.js'); ?>"></script>
<script src="<?php echo $setting->file_url('asset/js/video-handler.js'); ?>"></script>
<script>
  // Set max images limit from subscription plan
  var MAX_PRODUCT_IMAGES = <?php echo $max_images; ?>;
</script>
<div class="wrapper">

	<!-- <div class="preloader"></div> -->

  <style>
    #preview {display:none;position:fixed;top:50%;left:50%;transform:translate(-50%, -50%);z-index:1000;max-width:80%;max-height:80%;box-shadow:0 0 10px rgba(0, 0, 0, 0.5);}
    #overlay {display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0, 0, 0, 0.7);z-index:999;}
  </style>

  <img id="preview" src="">
  <div id="overlay"></div>

  <?php
    $nav_product = ' active';
    $sidebar_product = ' -is-active';
    require_once'inc/nav.php';

    $products = $authed->getData('table','tbl_product WHERE user="'.$user_data["unique_id"].'" AND status<>3 ORDER BY status DESC, created DESC');
    $cats = $authed->getData('table','tbl_category WHERE status=1 ORDER BY name ASC');
    $bizs = $authed->getData('table','tbl_business WHERE user="'.$user_data["unique_id"].'" AND status<>3 AND status<>4');
  ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php
        require_once'inc/sidebar.php';
      ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb30">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Products</h2>
                <p class="para">Upload products, Publish, Edit and Manage your inventory.</p>
              </div>
              <?php if (isset($_GET['error']) && isset($_GET['msg'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                  <?php echo htmlspecialchars(urldecode($_GET['msg'])); ?>
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
              <?php endif; ?>
              <?php if (isset($_GET['success']) && isset($_GET['msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                  <?php echo htmlspecialchars(urldecode($_GET['msg'])); ?>
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
              <?php endif; ?>
            </div>
          </div>
          
          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="ui_kit_tab"> 
                  <!-- nav Pills Nav List Start -->
                  <ul class="nav nav-pills" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                      <button class="nav-link active" id="product-tab" data-bs-toggle="pill" data-bs-target="#product" type="button" role="tab" aria-controls="product" aria-selected="true"><i class="fa fa-hamburger"></i>&nbsp; PRODUCT LIST</button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="add-tab" data-bs-toggle="pill" data-bs-target="#add" type="button" role="tab" aria-controls="add" aria-selected="false"><i class="fa fa-plus-circle"></i>&nbsp; ADD NEW PRODUCT</button>
                    </li>
                  </ul>
                  <div class="tab-content pb30" id="pills-tabContent">
                    <div class="tab-pane fade show active" id="product" role="tabpanel" aria-labelledby="product-tab">

                      <div class="faq_according text-start">
                        <div class="accordion" id="accordionExample">
                          <div class="card">
                            <div class="card-header" id="headingOne">
                              <h2 class="mb-0">
                                <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"><i class="fa fa-cog"></i> PRODUCT GUIDE</button>
                              </h2>
                            </div>
                            <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                              <div class="card-body">
                                <div class="ui_page_heading mb30">
                                  <h4 class="mb25 short_code_title">Action buttons</h4>
                                  <p>In the product table below, these buttons help you manage each product.</p>
                                  <ul class="order_list list-style-type-bullet">
                                    <li style="list-style-type:none;">
                                      <span style="font-size:20px;" class="flaticon-show"></span> &nbsp; <a>View product button: This button will take you to the product page, presenting your product as viewed by users.</a>
                                    </li>
                                    <li style="list-style-type:none;">
                                      <span style="font-size:20px;" class="fa fa-check"></span> &nbsp; <a>Publish product button: Click this button to publish your product after creating the product.</a>
                                    </li>
                                    <li style="list-style-type:none;">
                                      <span style="font-size:20px;" class="flaticon-close"></span> &nbsp; <a>Unpublish product button: Click this button to uppublish your product making your product unavailable to users.</a>
                                    </li>
                                    <li style="list-style-type:none;">
                                      <span style="font-size:20px;" class="flaticon-pencil"></span> &nbsp; <a>Edit product button: Click this button to change your product information.</a>
                                    </li>
                                    <li style="list-style-type:none;">
                                      <span style="font-size:20px;" class="flaticon-delete"></span> &nbsp; <a>Delete product button: Clicking this button will delete your product.</a>
                                    </li>
                                  </ul>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>

                      <div id="product-table" class="order_table table-responsive">
                        <table class="table">
                          <thead class="table-light">
                            <tr>
                              <th scope="col"></th>
                              <th scope="col">Name</th>
                              <th scope="col">Price</th>
                              <th scope="col">Qty</th>
                              <th scope="col">Desc</th>
                              <th scope="col">Shops</th>
                              <th scope="col">Status</th>
                              <th scope="col">Action</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php
                              if ($products !== false) {
                                $cnt = 0;
                                foreach ($products as $product) {
                                  $pro_st = '';
                                  $cnt++;
                                  $pshops = $authed->getData(true,'tbl_product_shop',array('product'=>$product["product"]));
                                  $pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"],0)->fetch_assoc()["input_value"];
                                  if ($product["status"] == 4) { $pro_st = 'style="background-color:#ecc8c5;"'; }
                            ?>
                            <tr <?php echo $pro_st; ?> id="rw<?php echo $cnt; ?>">
                              <td>
                                <div style="width:100px;height:100px;overflow:hidden;border:1px solid #ccc;border-radius:5px;padding:2px;">
                                  <img loading="lazy" onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/404.webp'); ?>'" name="<?php echo '/product/'.str_replace('PID-','',$product["product"]); ?>" class="viewImage" style="width:100%;height:100%;object-fit:contain;" src="<?php echo $authed->generate_url('asset/img/product/'.$pimg); ?>" alt="<?php echo $product["name"]; ?>">
                                </div>
                              </td>
                              <th scope="row"><?php echo $product["name"]; ?></th>
                              <td class="status text-center">
                                <?php echo $authed->naira($product["price"]); ?> <br>
                                <span class="style2" style="padding:2px 7px;border-radius:30px;white-space:nowrap;">
                                  Discount: <?php echo $product["old_price"]==0?'0%':$authed->priceDiscount($product["price"],$product["old_price"]); ?>
                                </span>
                                </td>
                              <td class="status">
                                <span class="style4" style="white-space:nowrap;">
                                  Stock <?php echo $product["quantity"]; ?>
                                </span>
                              </td>
                              <td><?php echo $product["description"]; ?></td>
                              <td>
                                <div class="ui_kit_button">
                                <?php
                                    if(count($pshops) > 0){
                                        foreach ($pshops as $pshop) {
                                          $cc = '';
                                          $shp = $auth->getData(false,'tbl_shop',array('shop'=>$pshop["shop"]));
                                          if ($pshop["status"] == 1) {$cc = 'checked="checked"';}
                                ?>
                                  <label>
                                    <span class="btn btn-outline-secondary" style="border:1px solid #aaa;white-space:nowrap;height:auto;width:auto;margin:2px 0;font-size:13px;padding:0 7px;">
                                    <input class="switch-shop" pid="<?php echo $product["product"]; ?>" sid="<?php echo $shp["shop"]; ?>" type="checkbox" <?php echo $cc; ?>>
                                      <?php echo $authed->getData('address','tbl_shop',array('shop'=>$shp["shop"])); ?>, 
                                      <?php echo $authed->getData('town','tbl_shop',array('shop'=>$shp["shop"])); ?>, 
                                      <?php echo $authed->getData('lga','tbl_shop',array('shop'=>$shp["shop"])); ?>
                                    </span>
                                  </label>
                                  <br>
                                    <?php } } ?>
                                </div>
                              </td>
                              <td class="status">
                                <?php if($product["status"] == 0){ ?>
                                <span class="style1">Pending</span>
                                <?php } if($product["status"] == 1){ ?>
                                <span class="style4">Active</span>
                                <?php } if($product["status"] == 2){ ?>
                                  <span class="style2">Inactive</span>
                                <?php } if($product["status"] == 4){ ?>
                                  <span class="style2">Blocked</span>
                                <?php } ?>
                              </td>
                              <td class="editing_list align-middle">
                                <ul>
                                  <?php if($product["status"] == 1){ ?>
                                    <li class="list-inline-item mb-1">
                                      <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="View Product" data-bs-original-title="View product" aria-label="View product" class="viewProduct" name="<?php echo '/product/'.$product["slug"]; ?>"><span class="flaticon-show"></span></a>
                                    </li>
                                    <?php if ($has_unpublish_access): ?>
                                    <li class="list-inline-item mb-1">
                                      <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Unpublish product" data-bs-original-title="Unpublish product" aria-label="Unpublish product" rw="rw<?php echo $cnt; ?>" name="<?php echo $product["product"]; ?>" class="unpublishProduct"><span class="flaticon-close"></span></a>
                                    </li>
                                    <?php else: ?>
                                    <li class="list-inline-item mb-1">
                                      <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Unpublish access not available on your plan. Upgrade to unpublish products." data-bs-original-title="Unpublish access not available" aria-label="Unpublish access not available" style="opacity: 0.5; cursor: not-allowed; pointer-events: none;"><span class="flaticon-close" style="color: #999;"></span></a>
                                    </li>
                                    <?php endif; ?>
                                  <?php } if($product["status"] == 2 || $product["status"] == 0){ ?>
                                  <li class="list-inline-item mb-1">
                                    <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Publish product" data-bs-original-title="Publish product" aria-label="Publish product" rw="rw<?php echo $cnt; ?>" name="<?php echo $product["product"]; ?>" class="publishProduct"><span style="font-size:20px;" class="fa fa-check"></span></a>
                                  </li>
                                  <li class="list-inline-item mb-1">
                                    <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete product" data-bs-original-title="Delete product" aria-label="Delete product" name="<?php echo $product["product"]; ?>" class="deleteProduct"><span class="flaticon-delete"></span></a>
                                  </li>
                                  <?php } ?>
                                  <?php if($product["status"] == 2){ ?>
                                  <li class="list-inline-item mb-1">
                                    <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit product" data-bs-original-title="Edit product" aria-label="Edit product" class="editProduct" name="<?php echo '/en/vendor/manage-product/'.str_replace('PID-','',$product["product"]); ?>"><span class="flaticon-pencil"></span></a>
                                  </li>
                                  <?php } if($product["status"] == 1){ ?>
                                  <li class="list-inline-item mb-1">
                                    <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Unpublish product to edit" data-bs-original-title="Unpublish product to edit" aria-label="Unpublish product to edit" style="opacity: 0.5; cursor: not-allowed; pointer-events: none;"><span class="flaticon-pencil" style="color: #999;"></span></a>
                                  </li>
                                  <?php } ?>
                                </ul>
                              </td>
                            </tr>
                            <?php
                                }
                              } else {
                            ?>
                            <tr>
                              <td colspan="8">
                                <div class="ui_kit_message_box">
                                  <div class="alert alert-dismissible fade show bgc-alice-blue" role="alert" style="height:auto;">
                                    No product found, click the [ Add New Product] button above to upload your products.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                                  </div>
                                </div>
                              </td>
                            </tr>
                            <?php } ?>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <div class="tab-pane fade" id="add" role="tabpanel" aria-labelledby="add-tab">
                      <div class="login_form">
                        <div class="ui_kit_message_box mb30">
                          <div class="alert bgc-alice-blue" style="height:auto!important;">
                            <p class="mb5">
                              Fill the form details below to upload your products.
                              <br>
                              Note: Special characters are not allowed.
                              <br>
                              Fields with <span class="text-thm3">*</span> are required.
                            </p>
                          </div>
                        </div>
                        <form id="newProduct">
                          <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                          <div class="row" id="proInputs">
                            <div class="col-12 col-lg-6 col-md-6">
                              <div class="ui_kit_select_search mb25">
                                <h5 class="short_code_title">Item Category <span class="text-thm3">*</span></h5>
                                <div class="search_select_box">
                                  <select id="pCat" name="cat" class="selectpicker" data-live-search="true" data-width="100%" required>
                                    <option value="">Select item category</option>
                                    <?php
                                        if ($cats !== false) {
                                          foreach ($cats as $cat) {
                                            if($cat["parent"] == 0){
                                              $subcats = $authed->getData('table','tbl_category WHERE parent='.$cat["id"].' AND type="sub" AND status=1');
                                              if($subcats !== false){
                                    ?>
                                    <optgroup label="<?php echo $cat["name"]; ?>">
                                      <?php
                                        foreach ($subcats as $subcat) {
                                          if ($subcat["inputs"] != '') {
                                      ?>
                                      <option ipts='<?php echo $subcat["inputs"]; ?>' value="<?php echo $subcat["id"]; ?>"><?php echo $subcat["name"]; ?></option>
                                      <?php
                                          }
                                        }
                                      ?>
                                    </optgroup>
                                    <?php
                                            }
                                          }
                                        }
                                      }
                                    ?>
                                  </select>
                                </div>
                              </div>
                            </div>

                            <div class="col-12 col-lg-6 col-md-6">
                              <div class="ui_kit_input mb25">
                                <h5 class="short_code_title">Item Name <span class="text-thm3">*</span></h5>
                                <div class="form-group">
                                  <input type="text" name="name" class="form-control" placeholder="Enter product name" required>
                                </div>
                              </div>
                            </div>
                          </div>

                          <div class="row">
                            <div class="col-12 col-lg-6 col-md-6">
                              <div class="ui_kit_select_search mb25">
                                <h5 class="short_code_title">Select Business <span class="text-thm3">*</span></h5>
                                <div class="search_select_box">
                                  <select id="pBiz" name="business" class="selectpicker" data-width="100%" required>
                                    <option value="">Select business</option>
                                    <?php
                                      if ($bizs !== false) {
                                        foreach ($bizs as $biz) {
                                          $shops_arr = array();
                                          $shops = $authed->getData('table','tbl_shop WHERE business="'.$biz["business"].'" AND status<>3 AND status<>4');
                                          if($shops !== false){
                                            foreach ($shops as $shop) {
                                              $shops_arr[] = array("id"=>$shop["shop"],"name"=>$shop["town"].' '.$shop["lga"].', '.$shop["state"]);
                                            }
                                          } else {
                                            continue;
                                          }
                                    ?>
                                    <option shops='<?php echo json_encode($shops_arr); ?>' value="<?php echo $biz["business"]; ?>"><?php echo $biz["name"]; ?></option>
                                    <?php
                                        }
                                      }
                                    ?>
                                  </select>
                                </div>
                              </div>
                            </div>

                            <div class="col-12 col-lg-6 col-md-6">
                              <div class="ui_kit_select_search mb25">
                                <h5 class="short_code_title">Select Shops <span class="text-thm3">*</span></h5>
                                <div class="search_select_box">
                                  <select id="pShop" name="shop[]" class="selectpicker" multiple title="Select shops" data-width="100%" required>
                                    <option value="">Select shops</option>
                                    <?php
                                      if ($bizs !== false) {
                                        foreach ($bizs as $biz) {
                                          $shops = $authed->getData('table','tbl_shop WHERE business="'.$biz["business"].'" AND status<>3 AND status<>4');
                                          if($shops !== false){
                                    ?>
                                    <optgroup label="<?php echo $biz["name"]; ?>">
                                      <?php
                                        foreach ($shops as $shop) {
                                      ?>
                                      <option value="<?php echo $shop["shop"]; ?>"><?php echo $shop["address"].' '.$shop["town"].' '.$shop["lga"].', '.$shop["state"]; ?></option>
                                      <?php } ?>
                                    </optgroup>
                                    <?php
                                          }
                                        }
                                      }
                                    ?>
                                  </select>
                                </div>
                              </div>
                            </div>

                            <div class="col-12 col-lg-6 col-md-6">
                              <div class="ui_kit_input mb25">
                                <h5 class="short_code_title">Item Price <span class="text-thm3">*</span></h5>
                                <div class="form-group">
                                  <input name="price" class="form-control input-price" value="1" required>
                                </div>
                              </div>
                            </div>

                            <div class="col-12 col-lg-6 col-md-6">
                              <div class="ui_kit_input mb25">
                                <h5 class="short_code_title">Item Quantity <span class="text-thm3">*</span></h5>
                                <div class="form-group">
                                  <input type="number" min="1" value="1" name="quantity" class="form-control number-only" placeholder="1" required>
                                </div>
                              </div>
                            </div>

                            <div class="col-12">
                              <div class="ui_kit_textarea form-group mb25">
                                <label class="form-label">Item Description</label>
                                <textarea name="description" class="form-control form-control-lg mb5" rows="4" placeholder="Provide a brief description about your product"></textarea>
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

                            <div class="col-12">
                              <div id="dropArea" class="drop-area">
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
                            <div class="col-12 mt-4">
                              <div class="accordion" id="videoAccordion">
                                <div class="card">
                                  <div class="card-header" id="headingVideo">
                                    <h2 class="mb-0">
                                      <button class="btn btn-link" type="button" data-bs-toggle="collapse" data-bs-target="#collapseVideo" aria-expanded="true" aria-controls="collapseVideo">
                                        <i class="fa fa-video"></i> Add Social Media Video
                                      </button>
                                    </h2>
                                  </div>
                                  <div id="collapseVideo" class="collapse" aria-labelledby="headingVideo" data-parent="#videoAccordion">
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
                                          <textarea id="videoLinksInput" class="form-control" rows="3" placeholder="Paste video URL here"></textarea>
                                          <br>
                                          <button id="addVideoLinks" type="button" class="btn btn-secondary"><i class="fa fa-plus"></i> Add Video Link</button>
                                        </div>
                                        <div id="videoPreview"></div>
                                        <input type="hidden" name="video_platform" id="videoPlatform">
                                        <input type="hidden" name="video_link" id="videoURL">
                                        <input type="hidden" name="original_video_link" id="originalVideoURL">
                                      </div>
                                    </div>
                                  </div>
                                </div>
                              </div>
                            </div>
                            <?php endif; ?>

                            <div class="col-12">
                              <div class="mb25 mt30">
                                <button type="submit" class="btn btn-log btn-thm">
                                  <i class="fa fa-check-circle"></i> UPLOAD PRODUCT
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
<script src="<?php echo $authed->generate_url('asset/js/jquery-mask.min.js'); ?>"></script>