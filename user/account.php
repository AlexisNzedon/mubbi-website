<?php
	require_once'inc/header.php';
	$prefs = $authed->getData(false,'tbl_preference',array('user'=>$user_data["unique_id"]));
	$sidebar_acc = 'active';
	require_once'../inc/nav.php';
	require_once'../inc/nav-cat.php';
?>
	<!-- Our Dashbord -->
	<section class="our-dashbord dashbord">
		<div class="container">
			<div class="row">
				<div class="col-lg-3 col-xl-2 dn-md">
					<?php require_once'inc/sidebar.php'; ?>
				</div>
				<div class="col-lg-9 col-xl-9">
					<?php require_once'inc/sidebar-mobile.php'; ?>
					<div class="row">
						<div class="col-xl-12">
							<div class="account_user_deails pl40 pl0-md">
								<h2 class="title mb30">Account Details</h2>
								<div class="ui_kit_tab style2">
									<!-- nav tab Nav List Start -->
									<ul class="nav nav-tabs mb15" id="myTab" role="tablist">
										<li class="nav-item" role="presentation">
											<button class="nav-link active" id="t20-tab" data-bs-toggle="tab" data-bs-target="#t20" type="button" role="tab" aria-controls="t20" aria-selected="true">Profile İnformation</button>
										</li>
										<li class="nav-item" role="presentation">
											<button class="nav-link" id="baby-tab" data-bs-toggle="tab" data-bs-target="#baby" type="button" role="tab" aria-controls="baby" aria-selected="false">Password</button>
										</li>
										<li class="nav-item" role="presentation">
											<button class="nav-link" id="furniture-tab" data-bs-toggle="tab" data-bs-target="#furniture" type="button" role="tab" aria-controls="furniture" aria-selected="false">Become A Seller</button>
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
										<div class="tab-pane fade show active col-lg-12" id="t20" role="tabpanel" aria-labelledby="t20-tab">
											<div class="account_details_page form_grid">
												<form class="contact_form" method="post" novalidate id="accountForm">
													<div class="row">
														<p class="mb20">
										                  Note: Special characters are not allowed.
										                  <br>
										                  Fields with <span class="text-thm3">*</span> are required.
										                </p>
														<div class="col-md-6">
															<div class="form-group mb-4">
																<label class="form-label">First Name <span class="text-thm3">*</span></label>
																<input class="form-control" type="text" name="fName" value="<?php echo $user_data['first_name'] ?>" required>
															</div>
														</div>
														<div class="col-md-6">
															<div class="form-group mb-4">
																<label class="form-label">Last Name <span class="text-thm3">*</span></label>
																<input class="form-control" type="text" name="lName" value="<?php echo $user_data['last_name'] ?>" required>
															</div>
														</div>
														<div class="col-md-6">
															<div class="form-group mb-4">
																<label class="form-label">Email</label>
																<input class="form-control email" readonly type="email" name="email" value="<?php echo $user_data['email'] ?>">
															</div>
														</div>
														<div class="col-md-6">
															<div class="form-group mb-4">
																<label class="form-label">Phone Number <span class="text-thm3">*</span></label>
																<input class="form-control" type="number" name="phone" value="<?php echo $user_data['phone'] ?>" required>
															</div>
														</div>
														<div class="col-sm-12">
															<div class="form-group d-flex mb0">
																<button type="submit" class="btn btn-thm me-3">Update</button>
																<button type="button" class="btn btn-white">Cancel</button>
															</div>
														</div>
													</div>
												</form>
											</div>
										</div>
										<div class="tab-pane fade col-xl-6" id="baby" role="tabpanel" aria-labelledby="baby-tab">
											<div class="account_details_page form_grid">
												<form class="contact_form" method="post" id="updatePass">
													<div class="row">
														<div class="col-md-12">
															<div class="form-group mb-4">
																<label class="form-label">Current password</label>
																<input class="form-control" type="password" placeholder="Your Password" name="pass" required>
															</div>
														</div>
														<div class="col-md-12">
															<div class="form-group mb-4">
																<label class="form-label">New password</label>
																<input class="form-control" type="password" placeholder="Your Password" name="npass" required>
															</div>
														</div>
														<div class="col-md-12">
															<div class="form-group mb-4">
																<label class="form-label">Confirm New Password</label>
																<input class="form-control email" type="password" placeholder="Your Password" name="cnpass" required>
															</div>
														</div>
														<div class="col-sm-12">
															<div class="form-group d-flex mb0">
																<button type="submit" class="btn btn-thm me-3">Update</button>
																<button type="button" class="btn btn-white">Cancel</button>
															</div>
														</div>
													</div>
												</form>
											</div>
										</div>
										<div class="tab-pane fade col-xl-8" id="furniture" role="tabpanel" aria-labelledby="furniture-tab">
											<div class="account_details_page mb20 d-flex justify-content-between bb1">
												<div class="second_step_setup pb10">
													<h3><b>Become a Seller</b></h3>
													<p>You cannot revert your account after  conversion</p>
												</div>
												<div class="switch shortcode_widget_switch">
													<div class="ui_kit_whitchbox">
														<div class="form-check form-switch mb10">
															<input class="form-check-input" type="checkbox" id="sellerBtn">
															<label class="form-check-label" for="sellerBtn"></label>
														</div>
													</div>
												</div>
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
			</div>
		</div>
	</section>
	
	<!-- Our Footer -->
	<?php require_once'inc/footer.php'; ?>