<?php
$title = 'Admin Account Creation';
require_once('../assets/auth/header_login.php');
$adm = $auth->getData(false,'tbl_admin_owners','token',$_GET['token']);
if($adm == null){ ?>
<center>
<br><br><img src="<?php echo $auth->site_logo(); ?>"><br><br>
<div class="box">
	<div class="box-body box-profile">
		<div class="row">
			<div class="col-12">
				<div>
					<h2>Invalid Token, you will be redirected shortly.</h2>
				</div>
			</div>
		</div>
	</div>
</div>
</center>
<script>
	setTimeout(function () {
      location = '<?php echo $auth->generate_url('../') ?>'
  }, 3500);
</script>
<?php }else{ ?>
<div class="content-header">
	<h3>
	Create Account
	</h3>
	<ol class="breadcrumb">
		<img src="<?php echo $auth->site_logo(); ?>">
	</ol>
</div>
<!-- Main content -->
<section class="content">
	<div class="row">
		<div class="col-12 col-lg-5 col-xl-4">
			<!-- Profile Image -->
			<div class="box">
				<div class="box-body box-profile">
					<div class="row">
						<div class="col-12">
							<div>
								<p>Name :<span class="text-gray pl-10"><?php echo $adm['fullname'] ?></span></p>
								<p>Email :<span class="text-gray pl-10"><?php echo $adm['owner_email'] ?></span> </p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="col-12 col-lg-7 col-xl-8">
			<div class="box p-15">
				<form class="form-horizontal form-element col-12" id="createAcc">
					<input type="text" name="token" value="<?php echo $_GET['token'] ?>" hidden>
					<div class="form-group row">
						<label for="inputName" class="col-sm-2 control-label">Username</label>
						<div class="col-sm-10">
							<input type="text" class="form-control" id="inputName" name="nickname" value="<?php echo ($adm['user'] == null) ? '' : $adm['user'] ?>" required>
						</div>
					</div>
					<div class="form-group row">
						<label for="passFor" class="col-sm-2 control-label">Password</label>
						<div class="col-sm-10 input-group">
							<input type="password" class="form-control pass" id="passFor" name="secret" required>
							<button class="btn btn-outline-primary show-pass" type="button"><i class="fa fa-eye"></i></button>
						</div>
					</div>
					<div class="form-group row">
						<label for="cpassFor" class="col-sm-2 control-label">Retype Password</label>
						<div class="col-sm-10 input-group">
							<input type="password" class="form-control pass" id="cpassFor" name="c_secret" required>
							<button class="btn btn-outline-primary show-pass" type="button"><i class="fa fa-eye"></i></button>
						</div>
					</div>
					
					<div class="form-group row">
						<div class="ml-auto col-sm-10">
							<button type="submit" class="btn btn-rounded btn-success">Create Account</button>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>
	<!-- /.row -->
</section>
<!-- /.content -->
<?php } ?>
<?php
require_once('../assets/auth/footer_login.php');
?>