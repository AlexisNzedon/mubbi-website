<?php
  require_once'inc/header.php';
?>
<div class="wrapper">

	<div class="preloader"></div>

  <?php
    $nav_business = ' active';
    $sidebar_business = ' -is-active';
    require_once'inc/nav.php';
  ?>

  <!-- Body Ovelay Behind Sidebar -->
  <div class="hiddenbar-body-ovelay" style="z-index:100!important;"></div>

  <style>
    .char-counter {
      font-size: 14px;
      margin-top: 5px;
      color: #555;
    }
  </style>

  <!-- Shop Hiddn SideBar -->
  <div class="newbiz-hidden-sbar" style="z-index:101!important;">
     <div class="hsidebar-header">
        <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
        <h4 class="title">Create New Business</h4>
     </div>
     <div class="hsidebar-content">
        <div class="log_reg_form sidebar_area" style="padding:20px;">
           <div class="login_form">
              <form id="newBiz">
                <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                <p class="mb20">
                  Note: Special characters are not allowed.
                  <br>
                  Fields with <span class="text-thm3">*</span> are required.
                </p>
                 <div class="form-group mb5">
                    <label class="form-label">Business name <span class="text-thm3">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Enter business name" required>
                 </div>

                 <div class="form-group mb5">
                    <label class="form-label">Business phone <span class="text-thm3">*</span></label>
                    <input type="text" name="phone" class="form-control number-only" placeholder="Enter phone number" required>
                 </div>
                 <div class="form-group mb5">
                    <label class="form-label">Additional phone</label>
                    <input type="text" name="phone2" class="form-control number-only" placeholder="Additional phone number">
                 </div>
                 <div class="form-group mb5">
                    <label class="form-label">Business e-mail</label>
                    <input type="email" name="email" class="form-control" placeholder="Enter business e-mail">
                 </div>
                 <div class="ui_kit_textarea form-group mb5">
                    <label class="form-label">Description (max 144 characters)</label>
                    <textarea name="desc" class="form-control form-control-lg mb5" id="descinput" maxlength="144" rows="3" oninput="updateCounter()" placeholder="Write a short description about your business"></textarea>
                    <div id="counter" class="char-counter">144 characters remaining</div>
                 </div>
                 <hr>
                 <div class="ui_kit_whitchbox">
                    <div class="form-check form-switch" data-bs-toggle="tooltip" data-bs-placement="top" title="When enabled, customers will only be able to contact your business instead of adding item to cart.">
                      <input class="form-check-input" type="checkbox" id="add_to_cart" value="1" name="add_to_cart">
                      <label class="form-check-label" for="add_to_cart">Disable add to cart button.</label>
                    </div>
                 </div>
                 <hr>

                 <button type="submit" class="btn btn-log btn-thm mt20"><i class="fa fa-plus-circle"></i>&nbsp; Create Business</button>
              </form>
           </div>
        </div>
     </div>
  </div>
  <!--End Shop Hiddn SideBar -->

  <!-- Shop Hiddn SideBar -->
  <div class="editbiz-hidden-sbar" style="z-index:101!important;">
     <div class="hsidebar-header">
        <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
        <h4 class="title">Edit Business</h4>
     </div>
     <div class="hsidebar-content">
        <div class="log_reg_form sidebar_area" style="padding:20px;">
           <div class="login_form">
              <form id="editBiz">
                <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
                <input type="hidden" hidden style="display:none;" name="biz">
                <p class="mb20">
                  Note: Special characters are not allowed.
                  <br>
                  Fields with <span class="text-thm3">*</span> are required.
                </p>
                
                <div class="form-group mb5">
                    <label class="form-label">Business name <span class="text-thm3">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Enter business name" required>
                 </div>

                 <div class="form-group mb5">
                    <label class="form-label">Business phone <span class="text-thm3">*</span></label>
                    <input type="text" name="phone" class="form-control number-only" placeholder="Enter phone number" required>
                 </div>
                 <div class="form-group mb5">
                    <label class="form-label">Additional phone</label>
                    <input type="text" name="phone2" class="form-control number-only" placeholder="Additional phone number">
                 </div>
                 <div class="form-group mb5">
                    <label class="form-label">Business e-mail</label>
                    <input type="email" name="email" class="form-control" placeholder="Enter business e-mail">
                 </div>
                 <div class="ui_kit_textarea form-group mb5">
                    <label class="form-label">Description (max 144 characters)</label>
                    <textarea name="desc" class="form-control form-control-lg mb5" id="descinput2" maxlength="144" rows="3" oninput="updateCounter2()" placeholder="Write a short description about your business"></textarea>
                    <div id="counter2" class="char-counter">144 characters remaining</div>
                 </div>
                 <hr>
                 <div class="ui_kit_whitchbox">
                    <div class="form-check form-switch" data-bs-toggle="tooltip" data-bs-placement="top" title="When enabled, customers will only be able to contact your business instead of adding item to cart.">
                      <input class="form-check-input" type="checkbox" id="add_to_cart2" value="1" name="add_to_cart">
                      <label class="form-check-label" for="add_to_cart2">Disable add to cart button.</label>
                    </div>
                 </div>
                 <hr>
                <button type="submit" class="btn btn-log btn-thm mt20"><i class="fa fa-check-circle"></i>&nbsp; Save Changes</button>
              </form>
           </div>
        </div>
     </div>
  </div>
  <!--End Shop Hiddn SideBar -->

  <script>
    function updateCounter() {
      const textarea = document.getElementById('descinput');
      const counter = document.getElementById('counter');
      const maxLength = 144;
      const currentLength = textarea.value.length;
      counter.textContent = `${maxLength - currentLength} characters remaining`;
    }
    function updateCounter2() {
      const textarea = document.getElementById('descinput2');
      const counter = document.getElementById('counter2');
      const maxLength = 144;
      const currentLength = textarea.value.length;
      counter.textContent = `${maxLength - currentLength} characters remaining`;
    }
  </script>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">

      <?php require_once'inc/sidebar.php'; ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb30">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Manage Business</h2>
                <p class="para">Create, Edit, Publish and Manage your Business</p>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="row d-block d-sm-flex justify-content-center justify-content-sm-between">
                  <div class="col-sm-6 col-lg-6"></div>
                  <div class="col-sm-6 col-lg-4">
                    <div class="dashboard_page_add_listing text-center text-sm-end mb30 mb15-520">
                      <a href="#" class="btn btn-order btn-lg btn-thm newbiz-filter-btn"><i class="fas fa-plus-circle"></i>&nbsp; Add New</a>
                    </div>
                  </div>

                  <div class="faq_according text-start">
                    <div class="accordion" id="accordionExample">
                      <div class="card">
                        <div class="card-header" id="headingOne">
                          <h2 class="mb-0">
                            <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"><i class="fa fa-cog"></i> BUSINESS GUIDE</button>
                          </h2>
                        </div>
                        <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                          <div class="card-body">
                            <div class="ui_page_heading mb30">
                              <h4 class="mb25 short_code_title">Action buttons</h4>
                              <p>In the business table below, these buttons help you manage each business.</p>
                              <ul class="order_list list-style-type-bullet">
                                <li>
                                  <a>Change business banner: Click on the business image to change the banner.<b>700 x 200</b> is the recommended banner dimension. We will resize your image if needed.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="fa fa-check"></span> &nbsp; <a>Publish business button: Click this button to publish your business after creating the business. This action makes your business accessible to users.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="flaticon-close"></span> &nbsp; <a>Unpublish business button: Click this button to uppublish your business making it inaccessible to users.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="flaticon-show"></span> &nbsp; <a>View business button: This button will take you to your business page, presenting your business in the way users view it.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="flaticon-pencil"></span> &nbsp; <a>Edit business button: Click this button to change your business information.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="flaticon-delete"></span> &nbsp; <a>Delete business button: Clicking this button will delete your business.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="fa fa-link"></span> &nbsp; <a>Edit business link button: Click the edit link button to edit your business link.</a>
                                </li>
                                <li style="list-style-type:none;">
                                  <span style="font-size:20px;" class="fa fa-copy"></span> &nbsp; <a>Copy business link button: Click the copy button to copy your business link to your device clipboard for sharing.</a>
                                </li>
                              </ul>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                </div>
                <div id="biz-table" class="order_table table-responsive">
                  <table class="table">
                    <thead class="table-light">
                      <tr>
                        <th scope="col">Logo</th>
                        <!-- <th scope="col">Banner</th> -->
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Note</th>
                        <th scope="col">Payment</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <input type="file" id="biz-logo" hidden style="display:none;">
                      <input type="file" id="biz-banner" hidden style="display:none;">
                      <?php
                        $bizs = $authed->getData('table','tbl_business WHERE user="'.$user_data["unique_id"].'" AND status<>3 AND status<>4 ORDER BY id DESC');
                        if ($bizs !== false) {
                          $counter = 0;
                          foreach ($bizs as $biz) {
                            $counter++;
                      ?>
                      <tr>
                        <td>
                          <div style="width:100px;height:100px;overflow:hidden;border:1px solid #ccc;border-radius:5px;padding:2px;">
                            <img onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/404.webp'); ?>'" id="<?php echo str_replace('BUS-','',$biz["business"]); ?>" class="bizLogo" style="width:100%;height:100%;object-fit:cover;" src="<?php echo $auth->generate_url('asset/img/business/'.$biz["logo"]); ?>" alt="business logo">
                          </div>
                        </td>
                        <!-- <td>
                          <div style="width:calc(700px / 5);height:calc(200px / 5);overflow:hidden;border:1px solid #ccc;border-radius:5px;padding:2px;">
                            <img onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/700x200.webp'); ?>'" id="<?php echo str_replace('BUS-','',$biz["business"]); ?>" class="bizBanner" style="width:100%;height:100%;object-fit:cover;" src="<?php echo $auth->generate_url('asset/img/business/'.$biz["banner"]); ?>" alt="business banner">
                          </div>
                        </td> -->
                        <th scope="row"><?php echo $biz["name"]; ?></th>
                        <td><?php echo $biz["email"]==''?'None':$biz["email"]; ?></td>
                        <td>
                          <?php echo $biz["phone"]==''?'None':$biz["phone"]; ?> <br>
                          <?php echo $biz["phone2"]==''?'None':$biz["phone2"]; ?> <br>
                        </td>
                        <td><?php echo $biz["description"]==''?'None':$biz["description"]; ?></td>
                        <td class="status">
                          <?php if ($biz["payment_method"] == '') { ?>
                          <span class="style2">None</span>
                          <?php } else { ?>
                          <span style="display:inline-block;" class="style1 text-center">
                            <?php echo $authed->getData('bank','tbl_payment_methods',array('method'=>$biz["payment_method"])); ?>
                            <br>
                            <?php echo $authed->getData('account_number','tbl_payment_methods',array('method'=>$biz["payment_method"])); ?>
                          </span>
                          <?php } ?>
                        </td>
                        <td class="status">
                          <?php if($biz["status"] == 0){ ?>
                          <span class="style1">Pending</span>
                          <?php } if($biz["status"] == 1){ ?>
                          <span class="style4">Active</span>
                          <?php } if($biz["status"] == 2){ ?>
                            <span class="style2">Inactive</span>
                          <?php } if($biz['cart'] == 1){ ?>
                          <br><br>
                          <span class="style3" style="white-space:nowrap;">Cart Disabled</span>
                          <?php }?>
                        </td>
                        <td class="editing_list align-middle">
                          <ul>
                            <?php if($biz["status"] == 2 || $biz["status"] == 0){ ?>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Publish business" data-bs-original-title="Publish business" aria-label="Publish business" name="<?php echo $biz["business"]; ?>" class="publishBiz"><span style="font-size:20px;" class="fa fa-check"></span></a>
                            </li>
                            <?php } if($biz["status"] == 1){ ?>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="View business" data-bs-original-title="View business" aria-label="View business" class="viewBiz" name="<?php echo '/business/'.$biz["slug"]; ?>"><span class="flaticon-show"></span></a>
                            </li>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Unpublish business" data-bs-original-title="Unpublish business" aria-label="Unpublish business" name="<?php echo $biz["business"]; ?>" class="unpublishBiz"><span class="flaticon-close"></span></a>
                            </li>
                            <?php } ?>
                            <?php if($biz["status"] == 1 || $biz["status"] == 2 || $biz["status"] == 0){ ?>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit business" data-bs-original-title="Edit business" aria-label="Edit business" class="editbiz-filter-btn edit-biz" table="tbl_business" col="business" uid="<?php echo $biz["business"]; ?>"><span class="flaticon-pencil"></span></a>
                            </li>
                            <?php } ?>
                            <?php if($biz["status"] == 1){ ?>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit business link" data-bs-original-title="Edit business link" aria-label="Edit business link" class="bizLink" id="<?php echo $biz["business"]; ?>" slug="<?php echo $biz["slug"]; ?>"><span style="font-size:18px;" class="fa fa-link"></span></a>
                            </li>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Copy business link" data-bs-original-title="Copy business link" aria-label="Copy business link" slug="<?php echo $biz["slug"]; ?>" class="copy-biz-link" id="<?php echo $biz["business"]; ?>" slug="<?php echo $biz["slug"]; ?>"><span style="font-size:18px;" class="fa fa-copy"></span></a>
                            </li>
                            <?php } if($biz["status"] == 2 || $biz["status"] == 0){ ?>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete business" data-bs-original-title="Delete business" aria-label="Delete business" name="<?php echo $biz["business"]; ?>" class="deleteBiz"><span class="flaticon-delete"></span></a>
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
                        <td colspan="7">
                          <div class="ui_kit_message_box">
                            <div class="alert alert-dismissible fade show bgc-alice-blue" role="alert" style="height:auto;">
                              No Business found, click the [ Add New ] button above to create a business and start setting up your shop.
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