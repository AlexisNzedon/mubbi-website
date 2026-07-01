<?php
$title = 'Product Lists';
require_once('../assets/auth/header.php');
if (!isset($_GET['page']) || empty($_GET['page'])){ $page = 1; } else { $page = $_GET['page']; }
require_once('../assets/auth/sidebar.php');
	$pagination = $authed->paginate($page,12,'tbl_product','WHERE status=1 or status=4',$authed->generate_url("item-lists/"),'DISTINCT id,product,user,shops,business,sub_cat,name,price,old_price,quantity,description,state,lga,town,keywords,status,created,updated');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			Product Listing
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#"> Listing</a></li>
				<li class="breadcrumb-item active">Products</li>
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
										<input class="form-control text-dark p-20 bg-white" type="text" data-ref="input-search" placeholder="Search Items" id="search" name="search">
										<div class="input-group-prepend" id="searchBtn">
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
					<div class="row rehresf" id="searchResult">
						<!-- <h1>This loop will be coming from search result, only after searching will this div appear</h1>
						<?php
							if ($pagination !== false) {
								foreach ($pagination["content"] as $item) {
									$sub = $authed->getData(false,'tbl_category','id',$item['sub_cat']);
									$cat = $authed->getData(false,'tbl_category','id',$sub['parent']);
									$prod_details = $authed->getData('tableAll','tbl_product_details where product_id="'.$item['product'].'" and input_name="0"',false,false);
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
										<button class="btn btn-danger fa fa-ban" onclick="update('tbl_product', 'product', '<?php echo $item['product'] ?>', 'status', 4, 'ban <?php echo $item['name'] ?> product', '.rehresf')"> Ban</button>
										<?php }else{ ?>
										<button class="btn btn-success fa fa-check-square-o" onclick="update('tbl_product', 'product', '<?php echo $item['product'] ?>', 'status', 1, 'enable <?php echo $item['name'] ?> product', '.rehresf')"> Enable</button>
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
										<span><b>Location:</b> <?php echo $item['town'].', '.$item['lga'].', '.$item['state'] ?></span>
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
						 -->
					</div>
					<?php //echo $pagination!== false?$pagination["links"]:'<div class="alert alert-warning"><i class="fa fa-exclamation"></i> No Product records found.</div>'; ?>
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