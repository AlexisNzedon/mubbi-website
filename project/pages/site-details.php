<?php
$title = 'Site Settings';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			Site Settings
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item" aria-current="page">Site Settings</li>
				<li class="breadcrumb-item active">Site Settings</li>
			</ol>
		</div>
		
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">Upload new Logo</h4>
						</div>
						<div class="box-body">
							<form id="sub-form">
								<div class="row">
									<div class="col-md-12 col-12">
										<div class="form-group">
											<label>Select New Logo</label>
											<input type="file" name="logo" class="form-control" accept=".jpg,.png,.jpeg,.wpeg">
										</div>
									</div>
									<!-- /.col -->
								</div>
								<button type="submit" class="btn btn-success">Upload</button>
								<!-- /.row -->
							</form>
						</div>
					</div>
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
<!-- Modal -->
<div class="modal center-modal fade" id="modal-center" tabindex="-1">
	<form id="edit-make-form">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Edit Sub-Category</h5>
					<button type="button" class="close" data-dismiss="modal">
					<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<input type="text" name="sub_id" id="sub_id" hidden>
					<div class="row">
						<div class="col-md-6 col-12">
							<div class="form-group">
								<label>Categories</label>
								<select class="form-control" id="cat" name="cat">
									<option value="<?php echo $sub['cat_id'] ?>" selected><?php echo $lib->getAField($setting->cat_tb, 'cat_id',$sub['cat_id'],'category') ?></option>
									<?php if($sub['cat_id'] == 2){ ?>
									<option value="1">Vehicles</option>
									<?php }else{ ?>
									<option value="2">Parts and Accessories</option>
									<?php } ?>
								</select>
							</div>
						</div>
						<div class="col-md-6 col-12">
							<div class="form-group">
								<label>Sub-Category Name</label>
								<input type="text" name="sub" id="sub" class="form-control select2 w-p100" placeholder="ex: Engine" required>
							</div>
						</div>
						<!-- /.col -->
					</div>
					<button type="submit" class="btn btn-success">Submit</button>
					<!-- /.row -->
				</div>
				<div class="modal-footer modal-footer-uniform">
					<button type="button" id="close" class="btn btn-rounded btn-secondary" data-dismiss="modal">Close</button>
					<button type="submit" class="btn btn-rounded btn-primary float-right">Save changes</button>
				</div>
			</div>
		</div>
	</form>
</div>
<!-- /.modal -->