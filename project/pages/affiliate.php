<?php
$title = 'Afflilate Members';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			Afflilate Members
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#">Members</a></li>
				<li class="breadcrumb-item active">Afflilate Lists</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<?php
					$affs = $authed->getData('table','tbl_affiliate',false,false);
					if ($affs !== false) {foreach ($affs as $aff) {
						if($aff['status'] == 0){
							$stat = '<span class="label label-warning">Pending</span>';
						}else if($aff['status'] == 1){
							$stat = '<span class="label label-success">Active</span>';
						}else{
							$stat = '<span class="label label-danger">Disabled</span>';
						}
				?>
				<div class="col-12 col-md-6 col-lg-4 col-xl-3">
					<div class="box box-body pull-up">
						<div class="pt-3">
							<img class="rounded my-10" src="<?php echo $authed->get_aff_image('profile',$aff['profile_img']) ?>" alt="">
							<h3 class="m-0"><a href="<?php echo $setting->generate_url('marketer-profile/'.str_replace('AFF-', '', $aff['user_id'])) ?>"><?php echo $aff['user_fname'].' '.$aff['user_lname'] ?></a></h3>
							<span><?php echo $aff['user_email'] ?></span><br>
							<span><?php echo $aff['user_phone'] ?></span>
							<p><b>Date Registered: </b><?php echo $setting->getDate($aff['created_at'],'unix') ?></p>
							<p><b>Account Status: </b><?php echo $stat; ?></p>
							<div class="bt-1 py-10 mt-10">
								<?php if($aff['status'] == 1){ ?>
								<button class="btn btn-danger" onclick="update('tbl_affiliate', 'user_id', '<?php echo $aff['user_id'] ?>', 'status', 2, 'deactivate <?php echo $aff['user_fname'].' '.$aff['user_lname'] ?> account', '.content')"><span class="fa fa-ban"></span> Deactivate</button>
								<?php }else{ ?>
								<button class="btn btn-success" onclick="update('tbl_affiliate', 'user_id', '<?php echo $aff['user_id'] ?>', 'status', 1, 'activate <?php echo $aff['user_fname'].' '.$aff['user_lname'] ?> account', '.content')"><span class="fa fa-check-circle"></span> Activate</button>
								<?php } ?>
							</div>
						</div>
					</div>
				</div>
				<?php }} ?>
			</div>
		</section>
		<!-- /.content -->
		
	</div>
</div>
<!-- /.content-wrapper -->
<?php
require_once('../assets/auth/footer.php');
?>