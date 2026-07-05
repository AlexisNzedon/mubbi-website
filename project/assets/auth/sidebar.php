<!-- Left side column. contains the logo and sidebar -->
<aside class="main-sidebar">
	<!-- sidebar-->
	<section class="sidebar position-relative">
		
		<div class="user-profile">
			<div class="ulogo">
				<a href="index">
					<!-- logo for regular state and mobile devices -->
					<h3><b>Mubbi</b> Admin</h3>
				</a>
			</div>
			<div class="profile-pic">
				<img src="<?php echo $setting->get_image('avatar',$authed->userData()['avatar']) ?>" alt="user">
				<h5 class="mt-15"><?php echo $authed->userData()['user'] ?></h5>
			</div>
		</div>
		<div class="multinav">
			<div class="multinav-scroll" style="height: 100%;">
				<!-- sidebar menu-->
				<ul class="sidebar-menu" data-widget="tree">
					<li class="header nav-small-cap">PERSONAL</li>
					<li>
						<a href="<?php echo $setting->generate_url('Dashboard') ?>">
							<i class="ti-dashboard"></i>
							<span>Dashboard</span>
						</a>
					</li>
					<li class="treeview">
						<a href="#">
							<i class="ti-bar-chart"></i>
							<span>Site Settings</span>
							<span class="pull-right-container">
								<i class="fa fa-angle-right pull-right"></i>
							</span>
						</a>
						<ul class="treeview-menu">
							<!-- <li><a href="<?php echo $setting->generate_url('site-details') ?>"><i class="ti-more"></i>Update Site Logo</a></li> -->
							<li><a href="<?php echo $setting->generate_url('category') ?>"><i class="ti-more"></i>Create Category</a></li>
							<li><a href="<?php echo $setting->generate_url('category-list') ?>"><i class="ti-more"></i>Category List</a></li>
							<li><a href="<?php echo $setting->generate_url('subscription-plans') ?>"><i class="ti-more"></i>Subscription Plans</a></li>
							<li><a href="<?php echo $setting->generate_url('user-subscriptions') ?>"><i class="ti-more"></i>User Subscriptions</a></li>
							<li><a href="<?php echo $setting->generate_url('app-settings') ?>"><i class="ti-more"></i>App Settings</a></li>
							<li><a href="<?php echo $setting->generate_url('ad-settings') ?>"><i class="ti-more"></i>AdMob Settings</a></li>
							<li><a href="<?php echo $setting->generate_url('ai-settings') ?>"><i class="ti-more"></i>AI Assistant Settings</a></li>
							<li><a href="<?php echo $setting->generate_url('version-manager') ?>"><i class="ti-more"></i>Version Manager</a></li>
						</ul>
					</li>
					<li class="treeview">
						<a href="#">
							<i class="ti-pie-chart"></i>
							<span>Business</span>
							<span class="pull-right-container">
								<i class="fa fa-angle-right pull-right"></i>
							</span>
						</a>
						<ul class="treeview-menu">
							<li><a href="<?php echo $setting->generate_url('business-lists') ?>"><i class="ti-more"></i>Business Listing</a></li>
							<li><a href="<?php echo $setting->generate_url('business-verification-settings') ?>"><i class="ti-more"></i>Verification Settings</a></li>
							<li><a href="<?php echo $setting->generate_url('business-verification-requests') ?>"><i class="ti-more"></i>Verification Requests</a></li>
						</ul>
					</li>
					<li class="treeview">
						<a href="#">
							<i class="ti-user"></i>
							<span>Members</span>
							<span class="pull-right-container">
								<i class="fa fa-angle-right pull-right"></i>
							</span>
						</a>
						<ul class="treeview-menu">
							<!-- <li><a href="<?php echo $setting->generate_url('affiliate') ?>"><i class="ti-more"></i>Affililates</a></li> -->
							<li><a href="<?php echo $setting->generate_url('members') ?>"><i class="ti-more"></i>Members</a></li>
							<li><a href="<?php echo $setting->generate_url('shops-owners') ?>"><i class="ti-more"></i>Shop Owners</a></li>
							<li><a href="<?php echo $setting->generate_url('marketer-management') ?>"><i class="ti-more"></i>Marketers</a></li>
						</ul>
					</li>
					<?php /* Transactions hidden until wired to tbl_order / Paystack */ ?>
					<li>
						<a href="<?php echo $setting->generate_url('app_contact') ?>">
							<i class="ti-user"></i>
							<span>Administrators</span>
						</a>
					</li>
					<li>
						<a href="<?php echo $setting->generate_url('advert-management') ?>">
							<i class="ti-image"></i>
							<span>Advert Management</span>
						</a>
					</li>
					<li class="treeview">
						<a href="#">
							<i class="mdi mdi-email"></i>
							<span>Notification</span>
							<span class="pull-right-container">
								<i class="fa fa-angle-right pull-right"></i>
							</span>
						</a>
						<ul class="treeview-menu">
							<li><a href="<?php echo $setting->generate_url('Inbox') ?>"><i class="ti-more"></i>Inbox</a></li>
							<li><a href="<?php echo $setting->generate_url('support') ?>"><i class="ti-more"></i>Support Ticket</a></li>
							<li><a href="<?php echo $setting->generate_url('bulk-email') ?>"><i class="ti-more"></i>Bulk Email & Export</a></li>
							<li><a href="<?php echo $setting->generate_url('notification-management') ?>"><i class="ti-more"></i>Notification Management</a></li>
							<li><a href="<?php echo $setting->generate_url('send-notification') ?>"><i class="ti-more"></i>Send Notification</a></li>
							<li><a href="<?php echo $setting->generate_url('message-board-management') ?>"><i class="ti-more"></i>Message Board</a></li>
							<li><a href="<?php echo $setting->generate_url('create-message-board') ?>"><i class="ti-more"></i>Create Message Board</a></li>
						</ul>
					</li>
				</ul>
			</div>
		</div>
	</section>
</aside>
