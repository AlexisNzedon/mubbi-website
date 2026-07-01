<?php
$title="Members Details";
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
$id = 'BUS-'.$_GET['bus'];
$bus = $authed->getData(false,"tbl_business",'business',$id);
$user = $authed->getData(false,"tbl_user",'unique_id',$bus['user']);
$shops_id = 'BUS-'.@$_GET['bus'];
if (!isset($_GET['page']) || empty($_GET['page'])){ $page = 1;} else { $page = $_GET['page']; }
$pagination = $authed->paginate($page,12,'tbl_product',"WHERE (status=1 or status=4) and user='{$bus['user']}'",$authed->generate_url("business-details/".$_GET['bus'].'/'),'DISTINCT id,product,user,sub_cat,name,price,old_price,quantity,description,keywords,status,created,updated');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			<?php echo $bus['name'] ?> Details
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('business-lists') ?>">Business Lists</a></li>
				<li class="breadcrumb-item active"><?php echo $bus['name'] ?> Details</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-xl-4 col-lg-5">
					<!-- Profile Image -->
					<div class="box bg-primary bg-deathstar-dark">
						<div class="box-body box-profile">
							<img class="rounded img-fluid mx-auto d-block max-w-150" src="<?php echo $setting->site_user_url.'/asset/img/business/'.$bus['logo']; ?>" alt="User profile picture">
							<h2 class="profile-username text-center mb-0"><?php echo $bus['name'] ?></h2>
							<h4 class="text-center mt-0"><a href="<?php echo $setting->generate_url('users-profile/'.str_replace("UID-","",$user['unique_id'])) ?>" style="color: #fff;">Owner: <?php echo $user['last_name'].' '.$user['first_name'] ?></a></h4>
							<h4 class="text-center mt-0"><i class="fa fa-envelope-o mr-10"></i><?php echo $bus['email'] ?></h4>
							<h4 class="text-center mt-0"><i class="fa fa-phone mr-10"></i><?php echo $bus['phone'] ?></h4>
							<?php
							$bvLib = dirname(__DIR__, 2) . '/android-user-v2/lib/business_verification_helpers.php';
							if (is_file($bvLib)) {
								require_once $bvLib;
								mubbi_bv_ensure_schema($authed);
								$bvVerified = mubbi_biz_verified_from_row($bus);
								$bvStatus = mubbi_bv_status_payload($authed, $bus['business']);
							?>
							<h4 class="text-center mt-0">
								Verification:
								<?php echo $bvVerified ? '<span class="badge badge-success">Verified</span>' : '<span class="badge badge-secondary">Not verified</span>'; ?>
								<?php if (!empty($bvStatus['request']['status'])): ?>
									<br><small>Request: <?php echo htmlspecialchars($bvStatus['request']['status']); ?></small>
								<?php endif; ?>
							</h4>
							<p class="text-center"><a href="<?php echo $setting->generate_url('business-verification-requests'); ?>" class="text-white"><u>Manage requests</u></a></p>
							<?php } ?>
							<div class="row">
								<div class="col-12">
									<div class="media-list media-list-hover media-list-divided w-p100 mt-30">
										<label>Shops:</label>
										<?php $shops = $authed->getData("table","tbl_shop where business='".$bus['business']."'",false,false); if($shops){foreach($shops as $shop){ $stat = ($shop['status'] == 1) ? "<span class='fa fa-check-square-o text-success'></span>" : "<span class='fa fa-ban text-danger'></span>"; ?>
											<h4 class="media media-single p-15">
												<a href="<?php echo $setting->generate_url('business-details/'.$_GET['bus'].'/1') ?>" style="color: #fff;">
													<?php echo $stat ?> <span class="title"><?php echo $shop['town'].' - '.$shop['lga'].' - '.$shop['state'] ?></span>
												</a>
												<?php if($shop['status'] == 1){ ?>
													<button class="btn btn-danger fa fa-ban" onclick="update('tbl_shop', 'shop', '<?php echo $shop['shop'] ?>', 'status', 4, 'ban shop', '.media-list')"> Ban</button>
												<?php }else{ ?>
													<button class="btn btn-success fa fa-check-square-o" onclick="update('tbl_shop', 'shop', '<?php echo $shop['shop'] ?>', 'status', 1, 'enable shop', '.media-list')"> Enable</button>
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
				<div class="col-xl-8 col-lg-7">
					<div class="row">
						<?php

						?>
						<div class="col-lg-12 col-12">
							<div class="row" id="searchResult">
								<?php
									if ($pagination !== false) {
										foreach ($pagination["content"] as $item) {
											$sub = $authed->getData(false,'tbl_category','id',$item['sub_cat']);
											$cat = $authed->getData(false,'tbl_category','id',$sub['parent']);
											$prod_details = $authed->getData('tableAll','tbl_product_details where product_id="'.$item['product'].'" and input_name="0"',false,false);
											$prod_shop = $authed->getData(false, "tbl_product_shop", "product", $item['product']);
											$shops = $authed->getData(false, "tbl_shop", "business", $bus['business']);
								?>
								<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
									<div class="box box-body bg-hexagons-dark pull-up">
										<div class="flexbox align-items-center">
											<?php if($item['status'] == 1){ ?>
											<label class="label label-success">Active</label>
											<?php }else{ ?>
												<label class="label label-danger">Banned</label>
											<?php } ?>
											<label class="toggler toggler-yellow">
												<?php if($item['status'] == 1){ ?>
													<button class="btn btn-danger fa fa-ban" onclick="update('tbl_product', 'product', '<?php echo $item['product'] ?>', 'status', 4, 'ban <?php echo $item['name'] ?> product', '#searchResult')"> Ban</button>
												<?php }else{ ?>
													<button class="btn btn-success fa fa-check-square-o" onclick="update('tbl_product', 'product', '<?php echo $item['product'] ?>', 'status', 1, 'enable <?php echo $item['name'] ?> product', '#searchResult')"> Enable</button>
												<?php }?>
											</label>
										</div>
										<div class="media align-items-center p-0">
											<div class="text-center">
												<img class="rounded my-10" width="180" src="<?php echo $authed->get_user_image('product',$prod_details['input_value']) ?>" alt="">
											</div>
											<div>
												<h3 class="no-margin text-bold"><?php echo $item['name'] ?></h3>
												<span><b>Shop:</b> <?php echo $authed->getData('last_name','tbl_user','unique_id',$item['user']).' '.$authed->getData('first_name','tbl_user','unique_id',$item['user']) ?></span><br>
												<span><b>Location:</b> <?php echo $shop['address'].'<br>'.$shop['town'].', '.$shop['lga'].', '.$shop['state'] ?></span>
											</div>
										</div>
										<div class="flexbox align-items-center mt-25">
											<div>
												<p class="no-margin font-weight-600"><span class="text-warning">Category</span></p>
												<p class="no-margin"><?php echo $cat['name'].' ~ <b>'.$sub['name'].'</b>'; ?></p>
											</div>
											<div class="text-right">
												<p class="no-margin font-weight-600"><span class="text-warning">Registered on</span></p>
												<p class="no-margin"><b><?php echo $authed->getDate($item['created'],'unix') ?></b></p>
											</div>
										</div>
									</div>
								</div>
								<?php } } ?>
								
							</div>
							<?php echo $pagination!== false?$pagination["links"]:'<div class="alert alert-warning"><i class="fa fa-exclamation"></i> No Product records found.</div>'; ?>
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