<?php
  require_once'inc/header.php';
?>
<div class="wrapper">

  <div class="preloader"></div>

  <?php
    $nav_settings = ' active';
    $sidebar_settings = ' -is-active';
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
                <h2>Profile Settings</h2>
                <p class="para">Manage your account, profile information, preferences and settings.</p>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-lg-12">
              <div class="dashboard_setting_box">
                <div class="ui_kit_tab style2">
                  <!-- nav tab Nav List Start -->
                  <ul class="nav nav-tabs mb15" id="myTab" role="tablist">
                    <li class="nav-item" role="presentation">
                      <button class="nav-link active" id="editprofile-tab" data-bs-toggle="tab" data-bs-target="#editprofile" type="button" role="tab" aria-controls="editprofile" aria-selected="true">Edit Profile</button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab" aria-controls="password" aria-selected="false">Password</button>
                    </li>
                    <li class="nav-item" role="presentation" hidden>
                      <button class="nav-link" id="socialprofile-tab" data-bs-toggle="tab" data-bs-target="#socialprofile" type="button" role="tab" aria-controls="socialprofile" aria-selected="false">Social Profiles</button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="notify-tab" data-bs-toggle="tab" data-bs-target="#notify" type="button" role="tab" aria-controls="notify" aria-selected="false">Notifications</button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="closeaccount-tab" data-bs-toggle="tab" data-bs-target="#closeaccount" type="button" role="tab" aria-controls="closeaccount" aria-selected="false">Close Account</button>
                    </li>
                  </ul>
                  <!-- nav tab Nav List End -->
                  <!-- nav tab contents Start -->
                  <div class="tab-content pt20 row" id="myTabContent">
                    <div class="tab-pane fade show active col-lg-12" id="editprofile" role="tabpanel" aria-labelledby="editprofile-tab">
                      <div class="account_details_page form_grid">
                        <input type="file" hidden style="display:none;" id="profile-photo">
                        <form id="profileInfo" class="contact_form">
                          <div class="row">
                            <div class="col-lg-12">
                              <div id="photo-div" class="d-flex align-items-center bb1 mb30 pb30">
                                <div class="flex-shrink-0">
                                  <img id="photo-show" onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" style="height:100px;width:100px;" src="<?php echo $setting->generate_url('asset/img/user/'.$user_data["photo"]); ?>" alt="user image">
                                </div>
                                <div class="flex-grow-1 ms-4 editing_list">
                                  <h5 class="mb0">Your Avatar</h5>
                                  <p class="fz14 heading-color">Upload a PNG or JPG no bigger than 5mb</p>
                                  <ul>
                                    <li class="list-inline-item mb-1" id="click-photo">
                                      <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Upload photo" data-bs-original-title="Upload photo" aria-label="Upload photo"><span class="flaticon-cloud-computing"></span></a>
                                    </li>
                                    <?php if($user_data["photo"] != 'avatar.webp'){ ?>
                                    <li class="list-inline-item mb-1" id="delete-photo">
                                      <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete photo" data-bs-original-title="Delete photo" aria-label="Delete photo"><span class="flaticon-delete"></span></a>
                                    </li>
                                    <?php } ?>
                                  </ul>
                                </div>
                              </div>
                            </div>
                            <div class="col-md-12">

                              <div class="ui_kit_message_box mb30">
                                <div class="alert bgc-alice-blue" style="height:auto!important;">
                                  <p class="mb5">
                                    Note: Special characters are not allowed.
                                    <br>
                                    Fields with <span class="text-thm3">*</span> are required.
                                  </p>
                                </div>
                              </div>

                              <div class="form-group mb-4">
                                <label class="form-label">Email</label>
                                <input class="form-control email" disabled value="<?php echo $user_data["email"]; ?>">
                              </div>
                            </div>
                            <div class="col-md-6">
                              <div class="form-group mb-4">
                                <label class="form-label">First Name <span class="text-thm3">*</span></label>
                                <input name="first" class="form-control" type="text" placeholder="First name" value="<?php echo $user_data["first_name"]; ?>" required>
                              </div>
                            </div>
                            <div class="col-md-6">
                              <div class="form-group mb-4">
                                <label class="form-label">Last Name <span class="text-thm3">*</span></label>
                                <input name="last" class="form-control" type="text" placeholder="Last name" value="<?php echo $user_data["last_name"]; ?>" required>
                              </div>
                            </div>
                            <div class="col-md-6">
                              <div class="form-group mb-4">
                                <label class="form-label">Other Names</label>
                                <input name="other" class="form-control" type="text" placeholder="Other names" value="<?php echo $user_data["other_names"]; ?>">
                              </div>
                            </div>
                            <div class="col-md-6">
                              <div class="form-group mb-4">
                                <label class="form-label">Phone Number <span class="text-thm3">*</span></label>
                                <input name="phone" class="form-control number-only" type="text" placeholder="Phone number" value="<?php echo $user_data["phone"]; ?>" required>
                              </div>
                            </div>
                            <div class="col-md-3">
                              <div class="ui_kit_select_search mb-4">
                                <h5 class="short_code_title">State <span class="text-thm3">*</span></h5>
                                <div class="search_select_box">
                                  <select id="pState0" name="state" class="selectpicker" data-live-search="true" required>
                                    <option value="">Select state</option>
                                    <?php
                                      $state_city = json_decode($authed->cities,true);
                                      foreach ($state_city as $state => $city) {
                                        $sta = '';
                                        if ($state == $user_data["state"]) {
                                          $sta = "selected";
                                        }
                                    ?>
                                    <option <?php echo $sta; ?> value="<?php echo $state; ?>"><?php echo $state; ?></option>
                                    <?php } ?>                       
                                  </select>
                                </div>
                              </div>
                            </div>
                            <div class="col-md-3">
                              <div class="ui_kit_select_search mb-4">
                                <h5 class="short_code_title">City <span class="text-thm3">*</span></h5>
                                <div class="search_select_box">
                                  <select id="pCity0" name="lga" class="selectpicker" required>
                                    <option value="">Select city</option>
                                    <?php
                                      if ($user_data["lga"] != '') {
                                        echo '<option selected>'.$user_data["lga"].'</option>';
                                      }
                                    ?>
                                  </select>
                                </div>
                              </div>
                            </div>
                            <div class="col-md-3">
                              <div class="ui_kit_select_search mb-4">
                                <h5 class="short_code_title">Gender</h5>
                                <div class="search_select_box">
                                  <?php
                                    $m = $f = $o = '';
                                    $gender = isset($user_data["gender"]) && $user_data["gender"] !== null ? strtolower($user_data["gender"]) : '';
                                    switch ($gender) {
                                      case 'm':
                                        $m = "selected";
                                        break;
                                      case 'f':
                                        $f = "selected";
                                        break;
                                      case 'o':
                                        $o = "selected";
                                        break;
                                      default:
                                        break;
                                    }
                                  ?>
                                  <select id="gender" name="gender" class="selectpicker">
                                    <option value="">Select gender</option>
                                    <option <?php echo $m; ?> value="m">Male</option>
                                    <option <?php echo $f; ?> value="f">Female</option>
                                    <option <?php echo $o; ?> value="o">Others</option>
                                  </select>
                                </div>
                              </div>
                            </div>
                            <div class="col-md-3">
                              <div class="form-group mb-4">
                                <label class="form-label">Birth date</label>
                                <input type="date" max="2009-01-01" name="dob" class="form-control" value="<?php echo $user_data["dob"]; ?>" required>
                              </div>
                            </div>
                            <div class="col-md-12">
                              <div class="form-group mb-4">
                                <label class="form-label">Address <span class="text-thm3">*</span></label>
                                <input class="form-control" name="address" type="text" placeholder="Enter address" value="<?php echo $user_data["address"]; ?>" required>
                              </div>
                            </div>
                            <div class="col-sm-12">
                              <div class="form-group d-grid d-sm-flex mb0">
                                <button style="width:200px;" type="submit" class="style2 btn btn-thm me-3 mb15-520">Update Profile &nbsp;<i class="fa fa-check-circle"></i></button>
                              </div>
                            </div>
                          </div>
                        </form>
                      </div>
                    </div>
                    <div class="tab-pane fade col-xl-6" id="password" role="tabpanel" aria-labelledby="password-tab">
                      <div class="account_details_page form_grid">
                        <form class="contact_form" id="changePasswordForm">
                          <div class="row">
                            <div class="col-md-12">
                              <label class="form-label">Current password <span class="text-thm3">*</span></label>
                              <div class="form-group input-group mb-4">
                                <input type="password" name="pass" class="form-control pass" placeholder="******" required>
                                <button style="height:55px;" class="btn btn-thm show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
                              </div>
                            </div>
                            <div class="col-md-12">
                              <label class="form-label">New password <span class="text-thm3">*</span></label>
                              <div class="form-group input-group mb-4">
                                <input type="password" name="newpass" class="form-control pass" placeholder="******" required>
                                <button style="height:55px;" class="btn btn-thm show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
                              </div>
                            </div>
                            <div class="col-md-12">
                              <label class="form-label">Confirm New password <span class="text-thm3">*</span></label>
                              <div class="form-group input-group mb-4">
                                <input type="password" name="cnewpass" class="form-control pass" placeholder="******" required>
                                <button style="height:55px;" class="btn btn-thm show-pass" type="button"><i class="fa fa-eye fa-lg"></i></button>
                              </div>
                            </div>
                            <div class="col-sm-12">
                              <div class="form-group d-grid d-sm-flex mb0">
                                <button type="submit" class="style2 btn btn-thm me-3 mb15-520">Update Password &nbsp;<i class="fa fa-check-circle"></i></button>
                              </div>
                            </div>
                          </div>
                        </form>
                      </div>
                    </div>
                    <?php
                      $prefs = $authed->getData(false,'tbl_preference',array('user'=>$user_data["unique_id"]));
                    ?>
                    <div class="tab-pane fade col-xl-8" id="socialprofile" role="tabpanel" aria-labelledby="socialprofile-tab" hidden>
                      <div class="account_details_page form_grid">
                        <form class="contact_form" id="socialForm">
                          <div class="row">
                            <div class="col-md-6">
                              <div class="form-group mb-4">
                                <label class="form-label">Facebook</label>
                                <input class="form-control" type="text" placeholder="Facebook handle" name="facebook" value="<?php echo $prefs["facebook"]; ?>">
                              </div>
                            </div>
                            <div class="col-md-6">
                              <div class="form-group mb-4">
                                <label class="form-label">Twitter</label>
                                <input class="form-control" type="text" placeholder="Twitter handle" name="twitter" value="<?php echo $prefs["twitter"]; ?>">
                              </div>
                            </div>
                            <div class="col-md-6">
                              <div class="form-group mb-4">
                                <label class="form-label">Intagram</label>
                                <input class="form-control" type="text" placeholder="Intagram handle" name="instagram" value="<?php echo $prefs["instagram"]; ?>">
                              </div>
                            </div>
                            <div class="col-md-6">
                              <div class="form-group mb30">
                                <label class="form-label">Tiktok</label>
                                <input class="form-control" type="text" placeholder="Tiktok handle" name="tiktok" value="<?php echo $prefs["tiktok"]; ?>">
                              </div>
                            </div>
                            <div class="col-sm-12">
                              <div class="form-group d-grid d-sm-flex mb0">
                                <button type="submit" class="style2 btn btn-thm me-3 mb15-520">Update Social Handles &nbsp;<i class="fa fa-check-circle"></i></button>
                              </div>
                            </div>
                          </div>
                        </form>
                      </div>
                    </div>
                    <div class="tab-pane fade col-xl-8" id="notify" role="tabpanel" aria-labelledby="notify-tab">
                      <div class="account_details_page form_grid">
                        <form class="contact_form" id="userPrefForm">
                          <div class="row">
                            <div class="col-md-8">
                              <?php
                                $login = $orders = $offer = $news = '';
                                if ($prefs["login"] == 1) {$login = 'checked';}
                                if ($prefs["orders"] == 1) {$orders = 'checked';}
                                if ($prefs["offer"] == 1) {$offer = 'checked';}
                                if ($prefs["newsletter"] == 1) {$news = 'checked';}
                              ?>
                              <div class="ui_kit_whitchbox">
                                <div class="form-check form-switch mb20">
                                  <input class="form-check-input" type="checkbox" id="login_optin" value="1" name="login_optin" <?php echo $login; ?>>
                                  <label class="form-check-label" for="login_optin">Receive login notifications</label>
                                </div>
                              
                                <div class="form-check form-switch mb20">
                                  <input class="form-check-input" type="checkbox" id="order_optin" value="1" name="order_optin" <?php echo $orders; ?>>
                                  <label class="form-check-label" for="order_optin">Receive order notifications</label>
                                </div>
                              
                                <div class="form-check form-switch mb20">
                                  <input class="form-check-input" type="checkbox" id="offer_optin" value="1" name="offer_optin" <?php echo $offer; ?>>
                                  <label class="form-check-label" for="offer_optin">Receive offers from our partners</label>
                                </div>
                              
                                <div class="form-check form-switch mb30">
                                  <input class="form-check-input" type="checkbox" id="news_optin" value="1" name="news_optin" <?php echo $news; ?>>
                                  <label class="form-check-label" for="news_optin">Sign up for our newsletter</label>
                                </div>
                              </div>
                              
                              <em>You may unsubscribe at any moment. For that purpose, please find our contact info in the legal notice.</em>
                              <div class="save_button mt20">
                                  <button type="submit" style="width:167px;" class="btn btn-log btn-thm">Save &nbsp;<i class="fa fa-check-circle"></i></button>
                              </div>
                            </div>
                          </div>
                        </form>
                      </div>
                    </div>
                    <div class="tab-pane fade col-xl-8" id="closeaccount" role="tabpanel" aria-labelledby="closeaccount-tab">
                      <div class="account_details_page form_grid">
                        <form class="contact_form" id="closeAccount">
                          <div class="row">
                            <div class="col-md-10">
                              <p class="fz15 heading-color">Warning: If you close your account, you will be unsubscribed from all notifications, and will lose access forever.</p>
                            </div>
                            <div class="col-md-8">
                              <div class="form-group mb30">
                                <label class="form-label">Enter Password <span class="text-thm3">*</span></label>
                                <input class="form-control" type="password" placeholder="Enter Password" name="pass" required>
                              </div>
                            </div>
                            <div class="col-sm-12">
                              <div class="form-group d-grid d-sm-flex mb0">
                                <button type="submit" class="style2 btn btn-thm me-3 mb15-520">Close Account</button>
                              </div>
                            </div>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>
                  <!-- nav tab contents End -->
                </div>
              </div>
            </div>
          </div>
        </div>

<?php
  require_once'inc/footer.php';
?>