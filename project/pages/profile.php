<?php
$title="Profile Details";
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
$adm = $authed->userData();
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			Profile
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('shop-lists')?>"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item active">Profile</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12 col-lg-5 col-xl-4">
					<div class="box box-inverse bg-img" style="background-image: url(../images/gallery/full/1.jpg);" data-overlay="2">
						<div class="flexbox px-20 pt-20">
							<label class="toggler toggler-danger text-white">
								<input type="checkbox">
								<i class="fa fa-heart"></i>
							</label>
						</div>
						<div class="box-body text-center pb-50 profile_pic">
							<img class="avatar avatar-xxl avatar-bordered profile_pic" src="<?php echo $setting->get_image('avatar',$adm['avatar']) ?>" alt="" onclick="$('#profile_pic').click()" style="cursor: pointer;">
							<input type="file" name="profile_pic" id="profile_pic" hidden>
							<h4 class="mt-2 mb-0"><a class="hover-primary text-white" href="#"><?php echo $adm['fullname'] ?></a></h4>
						</div>
						<ul class="box-body flexbox flex-justified text-center" data-overlay="4">
							<li>
								<span class="opacity-60">Position</span><br>
								<span class="font-size-20">Administrator</span>
							</li>
							<li>
								<span class="opacity-60">Last Login</span><br>
								<span class="font-size-20">Today</span>
							</li>
							
						</ul>
					</div>
					<!-- Profile Image -->
					<div class="box">
						<div class="box-body box-profile">
							<div class="row">
								<div class="col-12">
									<div>
										<p>Email :<span class="text-gray pl-10"><?php echo $adm['owner_email'] ?></span> </p>
										<p>Phone :<span class="text-gray pl-10"><?php echo $adm['user'] ?></span></p>
									</div>
								</div>
								
								
							</div>
						</div>
						<!-- /.box-body -->
					</div>
				</div>
				<div class="col-12 col-lg-7 col-xl-8">
					
					<div class="nav-tabs-custom box-profile">
						<ul class="nav nav-tabs">
							<li><a class="active" href="#settings" data-toggle="tab">Account Settings</a></li>
							<li><a href="#security" data-toggle="tab">Security</a></li>
						</ul>
						<div class="tab-content">
							<div class="tab-pane active" id="settings">
								<div class="box p-15">
									<form class="form-horizontal form-element col-12" id="changeAcc">
										<div class="form-group row">
											<label for="inputName" class="col-sm-2 control-label">Name</label>
											<div class="col-sm-10">
												<input type="text" class="form-control" id="inputName" name="full_name" value="<?php echo $authed->userData()['fullname'] ?>" readonly>
											</div>
										</div>
										<div class="form-group row">
											<label for="inputEmail" class="col-sm-2 control-label">Email</label>
											<div class="col-sm-10">
												<input type="email" class="form-control" id="inputEmail" name="email" value="<?php echo $authed->userData()['owner_email'] ?>" readonly>
											</div>
										</div>
										<div class="form-group row">
											<label for="inputPhone" class="col-sm-2 control-label">Username</label>
											<div class="col-sm-10">
												<input type="text" class="form-control" id="inputPhone" name="user" value="<?php echo $authed->userData()['user'] ?>">
											</div>
										</div>
										<div class="form-group row">
											<div class="ml-auto col-sm-10">
												<button type="submit" class="btn btn-rounded btn-success">Submit Changes</button>
											</div>
										</div>
									</form>
								</div>
							</div>
							<!-- /.tab-pane -->
							<div class="tab-pane" id="security">
								<div class="box p-15">
									<form class="form-horizontal form-element col-12" id="changePass">
										<div class="form-group row">
											<label for="old_pass" class="col-sm-2 control-label">Old Password</label>
											<div class="col-sm-10">
												<input type="password" class="form-control" id="old_pass" name="old_pass" placeholder="**************">
											</div>
										</div>
										<div class="form-group row">
											<label for="new_pass" class="col-sm-2 control-label">New Password</label>
											<div class="col-sm-10">
												<input type="password" class="form-control" id="new_pass" name="new_pass" placeholder="*********************">
											</div>
										</div>
										<div class="form-group row">
											<label for="cpass" class="col-sm-2 control-label">Retype New Password</label>
											<div class="col-sm-10">
												<input type="password" class="form-control" id="cpass" name="cpass" placeholder="********************">
											</div>
										</div>
										<div class="form-group row">
											<div class="ml-auto col-sm-10">
												<button type="submit" class="btn btn-rounded btn-primary">Change Password</button>
											</div>
										</div>
									</form>
								</div>
							</div>
							<!-- /.tab-pane -->
						</div>
						<!-- /.tab-content -->
					</div>
					<!-- /.nav-tabs-custom -->
				</div>
			</div>
			<!-- /.row -->
		</section>
		<!-- /.content -->
	</div>
</div>
<!-- /.content-wrapper -->
<?php
require_once('../assets/auth/footer.php');
?>