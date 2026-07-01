<?php
  require_once'inc/header.php';
?>
<div class="wrapper">

  <div class="preloader"></div>

  <?php
    $nav_address = ' active';
    $sidebar_address = ' -is-active';
    require_once'inc/nav.php';
  ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php require_once'inc/sidebar.php'; ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb30">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Manage Address</h2>
                <p class="para">Manage your shipping and billing addresses.</p>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-lg-12">
              <div class="dashboard_setting_box">
                <div class="ui_kit_tab style2">
                  <div class="row">
            <div class="col-xl-10">
              <div class="account_user_deails pl40 pl0-lg">
                <div class="row" id="address-list">
                  <div class="col-lg-12">
                    <h2 class="title mb30">Address <span class="float-end btn btn-order btn-lg btn-thm1" style="font-size: 18px;cursor: pointer;" data-bs-toggle="modal" data-bs-target="#newAddressModal"><i class="fas fa-plus-circle"></i>&nbsp; Create New Address</span></h2>
                  </div>
                  <?php $i=0; $sql = $authed->getData("table","tbl_address where user='".$_SESSION["loggedUser"]['userID']."' and status!=2");if($sql){foreach($sql as $addr){ $i++; ?>
                    <div class="col-lg-6" style="margin-bottom: 10px;">
                      <div class="dboard_address mb30-md">
                        <h4 class="title mb15">
                          Address <?php echo $i ?>
                          <span class="float-end descrip-filter-btn" onclick="editAddr('<?php echo $i ?>','<?php echo $addr['info'] ?>','<?php echo $addr['address'] ?>','<?php echo $addr['id'] ?>','<?php echo $addr['state'] ?>','<?php echo $addr['lga'] ?>')">Edit</span>
                        </h4>
                        <p><span><?php echo $addr['info'] ?></span></p>
                        <p><span><?php echo $addr['address'] ?></span></p>
                        <p><span><?php echo $addr['lga'] ?></span></p>
                        <p><span><?php echo $addr['state'] ?></span></p>
                        <h4 class="title mb15">
                          <button class="descrip-filter-btn btn dbxshad btn-lg btn-thm circle" onclick="editAddr('<?php echo $i ?>','<?php echo $addr['info'] ?>','<?php echo $addr['address'] ?>','<?php echo $addr['id'] ?>','<?php echo $addr['state'] ?>','<?php echo $addr['lga'] ?>')"><i class="fas fa-edit"></i>&nbsp; Edit Address</button>
                          <button class="float-end btn dbxshad btn-lg btn-thm3 circle delete-address" name="<?php echo $addr['id'] ?>"><i class="fas fa-trash"></i>&nbsp; Delete</button>
                        </h4>
                      </div>
                    </div>
                  <?php }} ?>
                </div>
              </div>
            </div>
          </div>

          <div class="descrip-hidden-sbar">
            <div class="hsidebar-header">
              <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
              <h4 class="title">Editing Address <span id="no"></span></h4>
            </div>
            <div class="hsidebar-content">
              <div class="content_sidebar_contents_details">
                <h4 class="title"></h4>
                <form id="editAddressForm">
                  <input type="text" name="id" id="addr_id" hidden>
                  <div class="ui_kit_select_search mb15">
                    <h5 class="short_code_title">More Information</h5>
                    <div class="search_select_box">
                      <textarea id="info" name="info" class="form-control" rows="5" style="resize: none;"></textarea>
                    </div>
                  </div>
                  <div class="ui_kit_select_search mb15">
                    <h5 class="short_code_title">Address Details <span class="text-thm3">*</span></h5>
                    <div class="search_select_box">
                      <textarea id="address" name="address" class="form-control" rows="5" style="resize: none;" required></textarea>
                    </div>
                  </div>
                  
                  <div class="ui_kit_select_search mb15">
                    <h5 class="short_code_title">State <span class="text-thm3">*</span></h5>
                    <div class="search_select_box">
                      <select name="state" class="form-control" required id="pState0">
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
                      <select id="pCity0" name="lga" class="selectpicker" data-live-search="true" data-width="100%" required>
                        <option value="">Select city</option>
                      </select>
                    </div>
                  </div>
                  <button class="btn btn-primary edit-addres">Update Address</button>
                </form>
              </div>
            </div>
          </div>

                </div>
              </div>
            </div>
          </div>
        </div>

<!-- New Address Modal -->
<div class="modal fade" id="newAddressModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add New Address</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="newAddressForm">
          <div class="ui_kit_select_search mb15">
            <h5 class="short_code_title">More Information</h5>
            <div class="search_select_box">
              <textarea name="info" class="form-control" rows="5" style="resize: none;"></textarea>
            </div>
          </div>
          <div class="ui_kit_select_search mb15">
            <h5 class="short_code_title">Address Details <span class="text-thm3">*</span></h5>
            <div class="search_select_box">
              <textarea name="address" class="form-control" rows="5" style="resize: none;" required></textarea>
            </div>
          </div>
          
          <div class="ui_kit_select_search mb15">
            <h5 class="short_code_title">State <span class="text-thm3">*</span></h5>
            <div class="search_select_box">
              <select name="state" class="form-control" required id="pState1">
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
              <select id="pCity1" name="lga" class="selectpicker" data-live-search="true" data-width="100%" required>
                <option value="">Select city</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Address</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
  require_once'inc/footer.php';
?>

<script>
$(document).ready(function() {
  // Reinitialize selectpicker when modal is shown
  $('#newAddressModal').on('shown.bs.modal', function () {
    // Reinitialize selectpicker for city dropdown
    if ($('#pCity1').length) {
      $('#pCity1').selectpicker('refresh');
    }
  });
  
  // Reset form when modal is hidden
  $('#newAddressModal').on('hidden.bs.modal', function () {
    document.getElementById('newAddressForm').reset();
    // Reset selectpickers
    if ($('#pState1').length) {
      $('#pState1').val('').trigger('change');
    }
    if ($('#pCity1').length) {
      $('#pCity1').selectpicker('val', '');
      $('#pCity1').selectpicker('refresh');
    }
  });
});
</script>