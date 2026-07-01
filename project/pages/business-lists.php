<?php
$title = 'Business Lists';
require_once('../assets/auth/header.php');
if (!isset($_GET['page']) || empty($_GET['page'])){ $page = 1; } else { $page = $_GET['page']; }
require_once('../assets/auth/sidebar.php');
	$pagination = $authed->paginate($page,9,'tbl_business','WHERE status=1 or status=4',$authed->generate_url("business-lists/"),'DISTINCT id,business,user,name,phone,email,logo,slug,description,status,created,updated');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			Business Listing
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#"> Listing</a></li>
				<li class="breadcrumb-item active">Business</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box bg-light">
						<div class="box-body p-0">
							<div class="row align-items-center">
								<div class="col-lg-3">
									<div class="input-group">
										<input class="form-control text-dark p-20 bg-white" type="text" data-ref="input-search" placeholder="Search Business Names or Owner Names......." id="search" name="search">
										<div class="input-group-prepend" id="searchBus">
											<button class="btn btn-danger" type="button"><i class="ion ion-search"></i> Search</button>
										</div>
									</div>
								</div>
								
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="row">
				<div class="col-lg-12 col-12">
					<div class="row ico-filter" data-ref="ico-filter" id="searchResult">
						<?php
							if ($pagination !== false) {
								foreach ($pagination["content"] as $bus) {
									$user = $authed->getData(false,"tbl_user","unique_id",$bus['user']);
						?>
						<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
							<div class="box box-body bg-hexagons-dark pull-up">
								<div class="flexbox align-items-center">
									<?php if($bus['status'] == 1){ ?>
									<label class="label label-success">Active</label>
									<?php }else{ ?>
										<label class="label label-danger">Banned</label>
									<?php } ?>
									<label class="toggler toggler-yellow">
										<?php if($bus['status'] == 1){ ?>
											<button class="btn btn-danger fa fa-ban" onclick="update('tbl_business', 'business', '<?php echo $bus['business'] ?>', 'status', 4, 'ban <?php echo $bus['name'] ?> business', '.ico-filter')"> Ban</button>
										<?php }else{ ?>
											<button class="btn btn-success fa fa-check-square-o" onclick="update('tbl_business', 'business', '<?php echo $bus['business'] ?>', 'status', 1, 'enable <?php echo $bus['name'] ?> business', '.ico-filter')"> Enable</button>
										<?php }?>
									</label>
								</div>
								<a href="<?php echo $setting->generate_url('business-details/'.str_replace('BUS-', '', $bus['business'])) ?>">
									<div class="media align-items-center p-0">
										<div class="text-center">
											<img class="rounded my-10" width="180" src="<?php echo $authed->get_user_image('business',$bus['logo']) ?>" alt="">
										</div>
										<div>
											<h3 class="no-margin text-bold"><?php echo $bus['name'] ?></h3>
											<span><b>Owner:</b> <?php echo $user['last_name'].' '.$user['first_name'] ?></span><br>
										</div>
									</div>
									<div class="flexbox align-items-center mt-25">
										<div>
											<p class="no-margin font-weight-600"><span class="text-warning"><?php echo $authed->countRows("SELECT * from tbl_shop where business='".$bus['business']."'") ?></span></p>
											<p class="no-margin">No of Shops</p>
										</div>
										<div class="text-right">
											<p class="no-margin font-weight-600"><span class="text-warning">Registered on</span></p>
											<p class="no-margin"><b><?php echo $authed->getDate($bus['created'],'unix') ?></b></p>
										</div>
									</div>
								</a>
							</div>
						</div>
						<?php } } ?>
						
					</div>
					<?php echo $pagination!== false?$pagination["links"]:'<div class="alert alert-warning"><i class="fa fa-exclamation"></i> No Product records found.</div>'; ?>
				</div>
			</div>
		</section>
		<!-- /.content -->
		
	</div>
</div>
<!-- /.content-wrapper -->
<?php
require_once('../assets/auth/footer.php');
?>