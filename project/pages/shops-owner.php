<?php
$title = 'Shop Owners';
require_once('../assets/auth/header.php');
if (!isset($_GET['page']) || empty($_GET['page'])){ $page = 1; } else { $page = (int) $_GET['page']; }
require_once('../assets/auth/sidebar.php');

$search = isset($_GET['search']) ? trim($authed->XSS($_GET['search'])) : '';
$con = "WHERE unique_id IN (SELECT user FROM tbl_shop)";
if ($search !== '') {
	$search_esc = $authed->connect()->real_escape_string($search);
	$con .= " AND (LOWER(first_name) LIKE '%".$search_esc."%' OR LOWER(last_name) LIKE '%".$search_esc."%' OR LOWER(other_names) LIKE '%".$search_esc."%' OR LOWER(email) LIKE '%".$search_esc."%' OR phone LIKE '%".$search_esc."%')";
}
$query_string = ($search !== '') ? ('?search='.urlencode($search)) : '';
$base_url = $authed->generate_url("shops-owners/");
$form_action_url = $authed->generate_url("shops-owners");
$pagination = $authed->paginate($page, 40, 'tbl_user', $con, $base_url, 'DISTINCT unique_id,first_name,last_name,other_names,email,phone,gender,dob,state,lga,address,photo,referer,account_status,date_created', $query_string);
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			Shop Owners
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#">Members</a></li>
				<li class="breadcrumb-item active">Shop Owners</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box bg-light">
						<div class="box-body p-0">
							<div class="row align-items-center">
								<div class="col-lg-4">
									<form method="get" action="<?php echo $form_action_url; ?>" class="input-group">
										<input type="hidden" name="page" value="1">
										<input class="form-control text-dark p-20 bg-white" type="text" name="search" placeholder="Search by name, email or phone..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" id="search">
										<div class="input-group-prepend" id="searchShopOwners">
											<button class="btn btn-danger" type="submit"><i class="ion ion-search"></i> Search</button>
										</div>
									</form>
								</div>
								<?php if ($search !== '') { ?>
								<div class="col-lg-2">
									<a href="<?php echo $form_action_url; ?>" class="btn btn-default">Clear search</a>
								</div>
								<?php } ?>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="row">
				<?php
					if ($pagination !== false) { foreach ($pagination["content"] as $user) {
						if($user['account_status'] == 0){
							$stat = '<span class="label label-warning">Pending</span>';
						}else if($user['account_status'] == 1){
							$stat = '<span class="label label-success">Active</span>';
						}else{
							$stat = '<span class="label label-danger">Disabled</span>';
						}
				?>
				<div class="col-12 col-md-6 col-lg-4 col-xl-3">
					<div class="box box-body pull-up">
						<div class="pt-3">
							<img class="rounded my-10" src="<?php echo $authed->get_user_image('user',$user['photo']) ?>" alt="">
							<h3 class="m-0"><a href="<?php echo $setting->generate_url('users-profile/'.str_replace('UID-', '', $user['unique_id'])) ?>"><?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?></a></h3>
							<span><?php echo htmlspecialchars($user['email']); ?></span><br>
							<span><?php echo htmlspecialchars($user['phone']); ?></span>
							<p><b>Date Registered: </b><?php echo $setting->getDate($user['date_created'],'unix') ?></p>
							<p><b>Account Status: </b><?php echo $stat; ?></p>
							<div class="bt-1 py-10 mt-10">
								<?php if($user['account_status'] == 1){ ?>
								<button class="btn btn-danger" onclick="update('tbl_user', 'unique_id', '<?php echo $authed->connect()->real_escape_string($user['unique_id']); ?>', 'account_status', 2, 'deactivate <?php echo htmlspecialchars($user['first_name'].' '.$user['last_name'], ENT_QUOTES, 'UTF-8'); ?> account', '.content')"><span class="fa fa-ban"></span> Deactivate</button>
								<?php }else{ ?>
								<button class="btn btn-success" onclick="update('tbl_user', 'unique_id', '<?php echo $authed->connect()->real_escape_string($user['unique_id']); ?>', 'account_status', 1, 'activate <?php echo htmlspecialchars($user['first_name'].' '.$user['last_name'], ENT_QUOTES, 'UTF-8'); ?> account', '.content')"><span class="fa fa-check-circle"></span> Activate</button>
								<?php } ?>
							</div>
						</div>
					</div>
				</div>
				<?php }} ?>
			</div>
			<?php echo $pagination !== false ? $pagination["links"] : '<div class="alert alert-warning"><i class="fa fa-exclamation"></i> No shop owners found.</div>'; ?>
		</section>
		<!-- /.content -->
		
	</div>
</div>
<!-- /.content-wrapper -->
<?php
require_once('../assets/auth/footer.php');
?>
