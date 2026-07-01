<?php
$title="Members Details";
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
$id = 'UID-'.$_GET['uid'];
$bus_id = 'BUS-'.@$_GET['bus'];
$user = $authed->getData(false,"tbl_user",'unique_id',$id);
$bus = $authed->getData(false,"tbl_business",'business',$bus_id);
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			<?php echo $user['last_name'].' '.$user['first_name'] ?>'s Details
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('members') ?>">Members</a></li>
				<li class="breadcrumb-item active"><?php echo $user['last_name'].' '.$user['first_name'] ?>'s Details</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-xl-4 col-lg-5">
					<!-- Profile Image -->
					<div class="box bg-primary bg-deathstar-dark">
						<div class="box-body box-profile">
							<div class="flexbox align-items-center">
								<?php if($user['account_status'] == 1){ ?>
								<label class="label label-success">Active</label>
								<?php }else{ ?>
									<label class="label label-danger">Banned</label>
								<?php } ?>
								<label class="toggler toggler-yellow">
									<?php if($user['account_status'] == 1){ ?>
										<button class="btn btn-danger fa fa-ban" onclick="update('tbl_user', 'unique_id', '<?php echo $user['unique_id'] ?>', 'account_status', 4, 'ban user', '.align-items-center')"> Ban</button>
									<?php }else{ ?>
										<button class="btn btn-success fa fa-check-square-o" onclick="update('tbl_user', 'unique_id', '<?php echo $user['unique_id'] ?>', 'account_status', 1, 'enable user', '.align-items-center')"> Enable</button>
									<?php }?>
								</label>
							</div>
							<img class="rounded img-fluid mx-auto d-block max-w-150" src="<?php echo $setting->site_user_url.'/asset/img/user/'.$user['photo']; ?>" alt="User profile picture">
							<h2 class="profile-username text-center mb-0"><?php echo $user['last_name'].' '.$user['first_name'] ?></h2>
							<h4 class="text-center mt-0"><i class="fa fa-envelope-o mr-10"></i><?php echo $user['email'] ?></h4>
							<h4 class="text-center mt-0"><i class="fa fa-phone mr-10"></i><?php echo $user['phone'] ?></h4>
							<div class="row">
								<div class="col-12">
									<div class="media-list media-list-hover media-list-divided w-p100 mt-30">
										<label>Business:</label>
										<?php $business = $authed->getData("table","tbl_business where user='".$user['unique_id']."'",false,false); if($business){foreach($business as $bus){ $stat = ($bus['status'] == 1) ? "<span class='fa fa-check-square-o text-success'></span>" : "<span class='fa fa-ban text-danger'></span>"; ?>
										<h4 class="media media-single p-15">
										<a href="<?php echo $setting->generate_url('business-details/'.str_replace('BUS-', '', $bus['business'])) ?>" style="color: #fff;">
											<?php echo $stat ?> <span class="title"><?php echo $bus['name'] ?></span>
										</a>
										<?php if($bus['status'] == 1){ ?>
										<button class="btn btn-danger fa fa-ban" onclick="update('tbl_business', 'business', '<?php echo $bus['business'] ?>', 'status', 4, 'ban business', '.media-list')"> Ban</button>
										<?php }else{ ?>
										<button class="btn btn-success fa fa-check-square-o" onclick="update('tbl_business', 'business', '<?php echo $bus['business'] ?>', 'status', 1, 'enable business', '.media-list')"> Enable</button>
										<?php } ?>
										</h4>
										<?php }} ?>
									</div>
								</div>
							</div>
						</div>
						<!-- /.box-body -->
					</div>
					<!-- /.box -->
				</div>
				<!-- /.col -->
				<d class="col-xl-8 col-lg-7">
					<div class="box box-solid box-inverse box-dark">
						<div class="box-header with-border">
							<h3 class="box-title">User Details</h3>
						</div>
						<!-- /.box-header -->
						<div class="box-body">
							<div class="row">
								<div class="col-12">
									<form id="update-profile">
										<input type="hidden" name="uid" value="<?php echo $user['unique_id'] ?>">
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">Last Names</label>
											<div class="col-sm-10">
												<input type="text" name="lname" value="<?php echo $user['last_name'] ?>" class="form-control w-p100">
											</div>
										</div>
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">First Names</label>
											<div class="col-sm-10">
												<input type="text" name="fname" value="<?php echo $user['first_name'] ?>" class="form-control w-p100">
											</div>
										</div>
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">Other Names</label>
											<div class="col-sm-10">
												<input type="text" name="other_name" value="<?php echo $user['other_names'] ?>" class="form-control w-p100">
											</div>
										</div>
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">Phone Number</label>
											<div class="col-sm-10">
												<input type="tel" name="phone" class="form-control select2 w-p100" value="<?php echo $user['phone'] ?>">
											</div>
										</div>
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">Date of Birth</label>
											<div class="col-sm-10">
												<input type="date" name="dob" value="<?php echo $user['dob'] ?>" class="form-control w-p100">
											</div>
										</div>
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">Gender</label>
											<div class="col-sm-10">
												<select name="gender" class="form-control select2 w-p100">
													<option selected disabled value="<?php echo $user['gender']?>"><?php echo ($user['gender'] == "m") ? "Male" : "Female";?></option>
													<option value="m">Male</option>
													<option value="f">Female</option>
												</select>
											</div>
										</div>
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">State</label>
											<div class="col-sm-10">
												<label class="form-control select2 w-p100" style="cursor: not-allowed"><?php echo $user['state'] ?></label>
											</div>
										</div>
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">LGA</label>
											<div class="col-sm-10">
												<label class="form-control select2 w-p100" style="cursor: not-allowed"><?php echo $user['lga'] ?></label>
											</div>
										</div>
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">Address</label>
											<div class="col-sm-10">
												<label class="form-control select2 w-p100" style="cursor: not-allowed"><?php echo $user['address'] ?></label>
											</div>
										</div>
										<div class="form-group row">
											<label class="col-sm-2 col-form-label">Date Registered</label>
											<div class="col-sm-10">
												<label class="form-control select2 w-p100" style="cursor: not-allowed"><?php echo $authed->getDate($user['date_created'],'unix') ?></label>
											</div>
										</div>
										<div class="form-group">
											<button class="btn btn-outline-success" type="submit">Update Account</button>
										</div>
									</form>
								</div>
								<!-- /.col -->
							</div>
							<!-- /.row -->
						</div>
						<!-- /.box-body -->
					</div>
					<div class="row">
						<div class="col-sm-6">
							<div class="box box-solid box-primary">
								<div class="box-header with-border">
									<h3 class="box-title">Update Email</h3>
								</div>
								<!-- /.box-header -->
								<div class="box-body">
									<div class="row">
										<form id="update-email">
											<input type="hidden" name="uid" value="<?php echo $user['unique_id'] ?>">
											<div class="col-12">
												<div class="form-group row">
													<label class="col-sm-2 col-form-label">User Email</label>
													<div class="col-sm-10">
														<input type="email" name="email" value="<?php echo $user['email'] ?>" class="form-control w-p100">
													</div>
												</div>
											</div>
											<div class="form-group">
												<button class="btn btn-outline-primary" type="submit">Update Email</button>
											</div>
										</form>
										<!-- /.col -->
									</div>
									<!-- /.row -->
								</div>
								<!-- /.box-body -->
							</div>
						</div>
						<div class="col-sm-6">
							<div class="box box-solid box-success">
								<div class="box-header with-border">
									<h3 class="box-title">Update Password</h3>
								</div>
								<!-- /.box-header -->
								<div class="box-body">
									<div class="row">
										<form id="update-password">
											<input type="hidden" name="uid" value="<?php echo $user['unique_id'] ?>">
											<div class="col-12">
												<div class="form-group row">
													<label class="col-sm-2 col-form-label">New Password</label>
													<div class="col-sm-10">
														<input type="password" name="pass" class="form-control w-p100">
													</div>
												</div>
												<div class="form-group row">
													<label class="col-sm-2 col-form-label">Confirm Password</label>
													<div class="col-sm-10">
														<input type="text" name="cpass" class="form-control w-p100">
													</div>
												</div>
												<div class="form-group">
													<button class="btn btn-outline-success" type="submit">Update Account</button>
												</div>
											</div>
											<!-- /.col -->
										</form>
									</div>
									<!-- /.row -->
								</div>
								<!-- /.box-body -->
							</div>
						</div>
					</div>
				</div>
				<!-- /.col -->
			</div>
		</section>
		<!-- /.content -->
	</div>
</div>
<!-- /.content-wrapper -->
<?php
require_once('../assets/auth/footer.php');
?>