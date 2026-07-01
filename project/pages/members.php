<?php
$title = 'Users';
require_once('../assets/auth/header.php');
if (!isset($_GET['page']) || empty($_GET['page'])){ $page = 1; } else { $page = $_GET['page']; }
require_once('../assets/auth/sidebar.php');
	$pagination = $authed->paginate($page,40,'tbl_user','',$authed->generate_url("members/"),'DISTINCT unique_id,first_name,last_name,other_names,email,phone,gender,dob,state,lga,address,photo,referer,account_status,date_created');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			Members
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#">Members</a></li>
				<li class="breadcrumb-item active">Users Lists</li>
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
										<input class="form-control text-dark p-20 bg-white" type="text" placeholder="Search by name, email or phone..." id="search" name="search">
										<div class="input-group-prepend" id="searchMembers">
											<button class="btn btn-danger" type="button"><i class="ion ion-search"></i> Search</button>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="row member-cards" id="searchResult">
				<?php
					if ($pagination !== false) { foreach ($pagination["content"] as $user) {
						$bus = $authed->getData(false,"tbl_business","user",$user['unique_id']);
						if($user['account_status'] == 0){
							$stat = '<span class="label label-warning">Pending</span>';
						}else if($user['account_status'] == 1){
							$stat = '<span class="label label-success">Active</span>';
						}else{
							$stat = '<span class="label label-danger">Disabled</span>';
						}

						if($bus){
							$biz_name = $bus['name'];
							$shops = $authed->countRows("SELECT * from tbl_shop where business='".$bus['business']."'");
						}else{
							$biz_name = 'No Business';
							$shops = 0;
						}
				?>
				<div class="col-12 col-md-6 col-lg-4 col-xl-3">
					<div class="box box-body pull-up">
						<div class="pt-3">
							<img class="rounded my-10" src="<?php echo $authed->get_user_image('user',$user['photo']) ?>" alt="">
							<h3 class="m-0"><a href="<?php echo $setting->generate_url('users-profile/'.str_replace('UID-', '', $user['unique_id'])) ?>"><?php echo $user['first_name'].' '.$user['last_name'] ?></a></h3>
							<span><?php echo $user['email'] ?></span><br>
							<span><?php echo $user['phone'] ?></span><br>
							<span><b>Business Name: </b><?php echo $biz_name ?></span><br>
							<span><b>Shops Owned: </b><?php echo $shops ?></span>
							<p><b>Date Registered: </b><?php echo $setting->getDate($user['date_created'],'unix') ?></p>
							<p><b>Account Status: </b><?php echo $stat; ?></p>
							<div class="bt-1 py-10 mt-10">
								<?php if($user['account_status'] == 1){ ?>
								<button class="btn btn-danger" onclick="update('tbl_user', 'unique_id', '<?php echo $user['unique_id'] ?>', 'account_status', 2, 'deactivate <?php echo $user['first_name'].' '.$user['last_name'] ?> account', '.content')"><span class="fa fa-ban"></span> Deactivate</button>
								<?php }else{ ?>
								<button class="btn btn-success" onclick="update('tbl_user', 'unique_id', '<?php echo $user['unique_id'] ?>', 'account_status', 1, 'activate <?php echo $user['first_name'].' '.$user['last_name'] ?> account', '.content')"><span class="fa fa-check-circle"></span> Activate</button>
								<?php } ?>
							</div>
						</div>
					</div>
				</div>
				<?php }} ?>
			</div>
			<div class="row">
				<div class="col-12" id="membersPagination">
			<?php echo $pagination!== false?$pagination["links"]:'<div class="alert alert-warning"><i class="fa fa-exclamation"></i> No members found.</div>'; ?>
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