<?php
$title = 'Signin';
require_once('../assets/auth/header_login.php');
?>
	<body class="hold-transition theme-yellow bg-img auth-refresh" style="background-image: url(<?php echo $auth->get_image('auth-bg','bk.jpg') ?>)" data-overlay="3">
		
		<div class="auth-2-outer row align-items-center h-p100 m-0">
			<div class="auth-2">
				<div class="auth-logo font-size-30">
					<img src="<?php echo $auth->site_logo() ?>">
					<h3>Administrator</h3>
				</div>
				<!-- /.login-logo -->
				<div class="auth-body">
					<p class="auth-msg text-black-50">Sign in to start your session</p>
					<form id="loginForm" method="post" class="form-element">
						<div class="form-group has-feedback">
							<input type="text" class="form-control" placeholder="Email" name="email" required>
							<span class="ion ion-email form-control-feedback text-dark"></span>
						</div>
						<div class="form-group has-feedback">
							<input type="password" class="form-control" placeholder="Password" name="secret" required autocomplete="current-password">
							<span class="ion ion-locked form-control-feedback text-dark"></span>
						</div>
						<div class="row">
							<div class="col-6">
								<div class="fog-pwd">
									<a href="javascript:void(0)"><i class="ion ion-locked"></i> Forgot pwd?</a><br>
								</div>
							</div>
							<!-- /.col -->
							<div class="col-12 text-center">
								<button type="submit" class="btn btn-rounded my-20 btn-success">SIGN IN</button>
							</div>
							<!-- /.col -->
						</div>
					</form>
					
				</div>
			</div>
			
		</div>
<?php
require_once('../assets/auth/footer_login.php');
?>
