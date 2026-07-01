<?php
$title="Members Details";
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
$id = 'UID-'.$_GET['uid'];
$shops_id = 'SHP-'.@$_GET['shop'];
$user = $authed->getData(false,"tbl_user",'unique_id',$id);
$shops = $authed->getData(false,"tbl_shop",'shop',$shops_id);
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			<?php echo $user['last_name'].' '.$user['first_name'] ?>'s Profile
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('members') ?>">Members</a></li>
				<li class="breadcrumb-item active"><?php echo $user['last_name'] ?>'s Profile</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-xl-4 col-lg-5">
					<!-- Profile Image -->
					<div class="box bg-primary bg-deathstar-dark">
						<div class="box-body box-profile">
							<img class="rounded img-fluid mx-auto d-block max-w-150" src="<?php echo $setting->site_user_url.'/asset/img/user/'.$user['photo']; ?>" alt="User profile picture">
							<h2 class="profile-username text-center mb-0"><?php echo $user['last_name'].' '.$user['first_name'] ?></h2>
							<h4 class="text-center mt-0"><i class="fa fa-envelope-o mr-10"></i><?php echo $user['email'] ?></h4>
							<h4 class="text-center mt-0"><i class="fa fa-phone mr-10"></i><?php echo $user['phone'] ?></h4>
							<div class="row">
								<div class="col-12">
									<div class="media-list media-list-hover media-list-divided w-p100 mt-30">
										<?php foreach($authed->getData("table","tbl_shop where user='".$user['unique_id']."'",false,false) as $shop){ ?>
										<h4 class="media media-single p-15">
										<a href="<?php echo $setting->generate_url('users-profile/'.$_GET['uid'].'/'.str_replace('SHP-', '', $shop['shop'])) ?>" style="color: #fff;"><i class="fa fa-arrow-circle-o-right mr-10"></i><span class="title"><?php echo $shop['name'].' - '.$shop['town'] ?></span></a>
										</h4>
										<?php } ?>
									</div>
								</div>
							</div>
						</div>
						<!-- /.box-body -->
					</div>
					<!-- /.box -->
				</div>
				<!-- /.col -->
				<div class="col-xl-8 col-lg-7">
					<div class="box box-solid box-inverse box-dark">
						<div class="box-header with-border">
							<h3 class="box-title">Shop details</h3>
						</div>
						<!-- /.box-header -->
						<div class="box-body">
							<div class="row">
								<div class="col-7">
									<div class="form-group row">
										<label class="col-sm-3 col-form-label">Shop Name</label>
										<div class="col-sm-9">
											<div class="input-group">
												<!-- /btn-group -->
												<label class="form-control"><?php echo @$shops['name'] ?></label>
												<div class="input-group-prepend">
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
							<!-- /.row -->
						</div>
						<!-- /.box-body -->
					</div>
					
					<div class="box box-solid box-inverse box-dark">
						<div class="box-header with-border">
							<h3 class="box-title">Location Details</h3>
						</div>
						<!-- /.box-header -->
						<div class="box-body">
							<div class="row">
								<div class="col-12">
									<div class="form-group row">
										<label class="col-sm-2 col-form-label">State</label>
										<div class="col-sm-10">
											<label class="form-control select2 w-p100"><?php echo @$shops['state'] ?></label>
										</div>
									</div>
									<div class="form-group row">
										<label class="col-sm-2 col-form-label">LGA</label>
										<div class="col-sm-10">
											<label class="form-control select2 w-p100"><?php echo @$shops['lga'] ?></label>
										</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">City/Town</label>
									<div class="col-sm-10">
										<label class="form-control select2 w-p100"><?php echo @$shops['town'] ?></label>
									</div>
								</div>
							</div>
							<!-- /.col -->
						</div>
						<!-- /.row -->
					</div>
					<!-- /.box-body -->
				</div>
				<!-- /.box -->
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