<?php
  require_once'inc/header.php';
?>
<div class="wrapper">

	<div class="preloader"></div>

  <?php
    $nav_shop = ' active';
    $sidebar_shop = ' -is-active';
    require_once'inc/nav.php';

    $bizs = $authed->getData('table','tbl_business WHERE user="'.$user_data["unique_id"].'" AND status<>3 AND status<>4');
  ?>

  <!-- Body Ovelay Behind Sidebar -->
  <div class="hiddenbar-body-ovelay" style="z-index:100!important;"></div>

  <!-- Shop Hiddn SideBar -->
  <div class="newshop-hidden-sbar" style="z-index:101!important;">
     <div class="hsidebar-header">
        <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
        <h4 class="title">Create New Shop</h4>
     </div>
     <div class="hsidebar-content">
        <div class="log_reg_form sidebar_area" style="padding:20px;">
           <div class="login_form">
              <form id="newShop">
                <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                <p class="mb20">
                  Note: Special characters are not allowed.
                  <br>
                  Fields with <span class="text-thm3">*</span> are required.
                </p>
                <div class="ui_kit_select_search mb15">
                  <h5 class="short_code_title">Business <span class="text-thm3">*</span></h5>
                  <div class="search_select_box">
                    <select class="selectpicker" name="biz" data-width="100%" required>
                      <option value="">Select business</option>
                      <?php
                        if ($bizs !== false) {
                          foreach ($bizs as $biz) {
                      ?>
                      <option value="<?php echo $biz["business"]; ?>"><?php echo $biz["name"]; ?></option>
                      <?php
                          }
                        }
                      ?>
                    </select>
                  </div>
                </div>

                <div class="ui_kit_select_search mb15">
                  <h5 class="short_code_title">State <span class="text-thm3">*</span></h5>
                  <div class="search_select_box">
                    <select id="pState0" name="state" class="selectpicker" data-width="100%" required>
                      <option value="">Select state</option>
                      <?php
                        $state_city = json_decode($authed->cities,true);
                        foreach ($state_city as $state => $city) {
                      ?>
                      <option data-tokens="<?php echo $state; ?>" value="<?php echo $state; ?>"><?php echo $state; ?></option>
                      <?php } ?>
                    </select>
                  </div>
                </div>

                <div class="ui_kit_select_search mb15">
                  <h5 class="short_code_title">City <span class="text-thm3">*</span></h5>
                  <div class="search_select_box">
                    <select id="pCity0" name="lga" class="selectpicker" data-width="100%" required>
                      <option value="">Select L.G.A</option>
                    </select>
                  </div>
                </div>

                 <div class="form-group mb5">
                    <label class="form-label">Town <span class="text-thm3">*</span></label>
                    <input type="text" name="town" class="form-control" placeholder="Enter town" required>
                 </div>

                 <!-- <div class="form-group mb5">
                    <label class="form-label">Phone number <span class="text-thm3">*</span></label>
                    <input type="text" name="phone" class="form-control number-only" placeholder="Enter phone number">
                 </div> -->

                 <div class="ui_kit_textarea form-group mb5">
                    <label class="form-label">Address <span class="text-thm3">*</span></label>
                    <textarea name="address" class="form-control form-control-lg mb5" rows="3" placeholder="Enter full address of this shop" required></textarea>
                 </div>

                 <button type="submit" class="btn btn-log btn-thm mt20"><i class="fa fa-plus-circle"></i>&nbsp; Create Shop</button>
              </form>
           </div>
        </div>
     </div>
  </div>
  <!--End Shop Hiddn SideBar -->

  <!-- Shop Hiddn SideBar -->
  <div class="editshop-hidden-sbar" style="z-index:101!important;">
     <div class="hsidebar-header">
        <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
        <h4 class="title">Edit Shop</h4>
     </div>
     <div class="hsidebar-content">
        <div class="log_reg_form sidebar_area" style="padding:20px;">
           <div class="login_form">
              <form id="editShop">
                <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                <input type="hidden" hidden style="display:none;" name="shop">
                <p class="mb20">
                  Note: Special characters are not allowed.
                  <br>
                  Fields with <span class="text-thm3">*</span> are required.
                </p>
                
                <div class="ui_kit_select_search mb15">
                  <h5 class="short_code_title">State <span class="text-thm3">*</span></h5>
                  <div class="search_select_box">
                    <select id="pState1" name="state" class="selectpicker" data-width="100%" required>
                      <option value="">Select state</option>
                      <?php
                        $state_city = json_decode($authed->cities,true);
                        foreach ($state_city as $state => $city) {
                      ?>
                      <option data-tokens="<?php echo $state; ?>" value="<?php echo $state; ?>"><?php echo $state; ?></option>
                      <?php } ?>                       
                    </select>
                  </div>
                </div>

                <div class="ui_kit_select_search mb15">
                  <h5 class="short_code_title">City <span class="text-thm3">*</span></h5>
                  <div class="search_select_box">
                    <select id="pCity1" name="lga" class="selectpicker" data-width="100%" required>
                      <option value="">Select L.G.A</option>
                    </select>
                  </div>
                </div>

                 <div class="form-group mb5">
                    <label class="form-label">Town <span class="text-thm3">*</span></label>
                    <input type="text" name="town" class="form-control" placeholder="Enter town" required>
                 </div>

                 <div class="form-group mb5">
                    <label class="form-label">Phone number <span class="text-thm3">*</span></label>
                    <input type="text" name="phone" class="form-control number-only" placeholder="Enter phone number" required>
                 </div>

                 <div class="ui_kit_textarea form-group mb5">
                    <label class="form-label">Address <span class="text-thm3">*</span></label>
                    <textarea name="address" class="form-control form-control-lg mb5" rows="3" placeholder="Enter full address of this shop" required></textarea>
                 </div>
                 <button type="submit" class="btn btn-log btn-thm mt20"><i class="fa fa-check-circle"></i>&nbsp; Save Changes</button>
              </form>
           </div>
        </div>
     </div>
  </div>
  <!--End Shop Hiddn SideBar -->

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php require_once'inc/sidebar.php'; ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb30">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Manage Shops</h2>
                <p class="para">Create, Edit, Publish and Manage your Business Locations[Shops].</p>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="row d-block d-sm-flex justify-content-center justify-content-sm-between">
                  <div class="col-12">
                    <div class="dashboard_page_add_listing text-center text-sm-end mb30 mb15-520">
                      <a href="#" class="btn btn-order btn-lg btn-thm newshop-filter-btn"><i class="fas fa-plus-circle"></i>&nbsp; Add New</a>
                    </div>
                  </div>

                  <div class="faq_according text-start">
                    <div class="accordion" id="accordionExample">
                      <div class="card">
                        <div class="card-header" id="headingOne">
                          <h2 class="mb-0">
                            <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"><i class="fa fa-cog"></i> SHOP GUIDE</button>
                          </h2>
                        </div>
                        <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                          <div class="card-body">
                            <div class="ui_page_heading mb30">
                              <h4 class="mb25 short_code_title">Action buttons</h4>
                              <p>In the shop table below, these buttons help you manage each shop.</p>
                              <ul class="order_list list-style-type-bullet">
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="fa fa-check"></span> &nbsp; <a>Publish shop button: Click this button to publish your shop after creating the shop. This action makes your business appear for users searching for those locations.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="flaticon-close"></span> &nbsp; <a>Unpublish shop button: Click this button to uppublish your shop making your business unavailable to users in the location.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="flaticon-pencil"></span> &nbsp; <a>Edit shop button: Click this button to change your shop information.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="flaticon-delete"></span> &nbsp; <a>Delete shop button: Clicking this button will delete your shop.</a>
                                </li>
                              </ul>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                </div>
                <div id="shop-table" class="order_table table-responsive">
                  <table class="table">
                    <thead class="table-light">
                      <tr>
                        <th scope="col">Business</th>
                        <th scope="col">Location</th>
                        <th scope="col">Address</th>
                        <!-- <th scope="col">Phone</th> -->
                        <th scope="col">Pay on delivery</th>
                        <th scope="col">Free shipping</th>
                        <th scope="col">Payment</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                        $shops = $authed->getData('table','tbl_shop WHERE user="'.$user_data["unique_id"].'" AND status<>3 AND status<>4 ORDER BY id DESC');
                        if ($shops !== false) {
                          foreach ($shops as $shop) {
                            $biz_id = $shop["business"];
                            if($authed->getData('user','tbl_business',array('business'=>$biz_id)) == $user_data["unique_id"]){
                              $payment_method = $shop["payment_method"];
                              $p_chk = $f_chk = '';
                              if ($shop["pay_on_delivery"] == 1) {$p_chk = 'checked';}
                              if ($shop["free_shipping"] == 1) {$f_chk = 'checked';}
                      ?>
                      <tr>
                        <th scope="row"><?php echo $authed->getData('name','tbl_business',array('business'=>$biz_id)); ?></th>
                        <td><?php echo $shop["town"] ?>, <?php echo $shop["lga"] ?>, <?php echo $shop["state"] ?>.</td>
                        <td><?php echo $shop["address"]; ?></td>
                        <!-- <td class="status"><?php //echo $shop["phone"]==''?'<span class="style2">None</span>':$shop["phone"]; ?></td> -->
                        <td class="status">
                          <div class="ui_kit_whitchbox checker<?php echo $shop["id"]; ?>">
                            <div class="form-check form-switch">
                              <input class="form-check-input switch-pay-on-delivery" id="<?php echo $shop["id"]; ?>" value="<?php echo $shop["pay_on_delivery"]; ?>" name="<?php echo str_replace('SHP-','',$shop["shop"]); ?>" <?php echo $p_chk; ?> type="checkbox">
                            </div>
                          </div>
                        </td>
                        <td>
                          <div class="ui_kit_whitchbox checker<?php echo $shop["id"]; ?>">
                            <div class="form-check form-switch">
                              <input class="form-check-input switch-free-shipping" id="<?php echo $shop["id"]; ?>" value="<?php echo $shop["free_shipping"]; ?>" name="<?php echo str_replace('SHP-','',$shop["shop"]); ?>" <?php echo $f_chk; ?> type="checkbox">
                            </div>
                          </div>
                        </td>
                        <td class="status">
                          <?php
                            if ($shop["payment_method"] == '') {
                              $biz_method = $authed->getData('payment_method','tbl_business',array('business'=>$shop["business"]));
                              if ($biz_method != '') {
                          ?>
                          <span style="display:inline-block;" class="style1 text-center">
                            <?php echo $authed->getData('bank','tbl_payment_methods',array('method'=>$biz_method)); ?>
                            <br>
                            <?php echo $authed->getData('account_number','tbl_payment_methods',array('method'=>$biz_method)); ?>
                          </span>
                          <?php
                              } else {
                          ?>
                          <span class="style2">None</span>
                          <?php } } else { ?>
                          <span style="display:inline-block;" class="style1 text-center">
                            <?php echo $authed->getData('bank','tbl_payment_methods',array('method'=>$shop["payment_method"])); ?>
                            <br>
                            <?php echo $authed->getData('account_number','tbl_payment_methods',array('method'=>$shop["payment_method"])); ?>
                          </span>
                          <?php } ?>
                        </td>
                        <td class="status">
                          <?php if($shop["status"] == 0){ ?>
                          <span class="style1">Pending</span>
                          <?php } if($shop["status"] == 1){ ?>
                          <span class="style4">Active</span>
                          <?php } if($shop["status"] == 2){ ?>
                            <span class="style2">Inactive</span>
                          <?php } ?>
                        </td>
                        <td class="editing_list align-middle">
                          <ul>
                            <?php if($shop["status"] == 2 || $shop["status"] == 0){ ?>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Publish shop" data-bs-original-title="Publish shop" aria-label="Publish shop" name="<?php echo $shop["shop"]; ?>" class="publishShop"><span style="font-size:20px;" class="fa fa-check"></span></a>
                            </li>
                            <?php } if($shop["status"] == 1){ ?>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Unpublish shop" data-bs-original-title="Unpublish shop" aria-label="Unpublish shop" name="<?php echo $shop["shop"]; ?>" class="unpublishShop"><span class="flaticon-close"></span></a>
                            </li>
                            <?php } ?>
                            <?php if($shop["status"] == 0 || $shop["status"] == 1 || $shop["status"] == 2){ ?>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit shop" data-bs-original-title="Edit shop" aria-label="Edit shop" class="editshop-filter-btn edit-shop" table="tbl_shop" col="shop" uid="<?php echo $shop["shop"]; ?>"><span class="flaticon-pencil"></span></a>
                            </li>
                            <?php } if($shop["status"] == 2 || $shop["status"] == 0){ ?>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete shop" data-bs-original-title="Delete shop" aria-label="Delete shop" name="<?php echo $shop["shop"]; ?>" class="deleteShop"><span class="flaticon-delete"></span></a>
                            </li>
                            <?php } ?>
                          </ul>
                        </td>
                      </tr>
                      <?php
                            }
                          }
                        } else {
                      ?>
                      <tr>
                        <td colspan="7">
                          <div class="ui_kit_message_box">
                            <div class="alert alert-dismissible fade show bgc-alice-blue" role="alert">
                              No Shop found, click the [ Add New ] button above to create a shop and start setting up your products.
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
            </div>
          </div>
        </div>

<?php
  require_once'inc/footer.php';
?>