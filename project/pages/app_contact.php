<?php
$title='Administrators';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
  
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper"> 
	   
	  <div class="container-full">
		<!-- Content Header (Page header) -->	
		<div class="content-header">
			<h3>
				Mubbi Administrators
		  	</h3>
		  	<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#">Empolyees</a></li>
        		<li class="breadcrumb-item active">Administrator</li>
		  	</ol>
		</div> 
		  
		<section class="content">
			<div class="row">
				<div class="col-md-12">
				  <div class="box">
					<div class="box-header with-border">
					  <h4 class="box-title">Adiministrators</h4>
					</div>
						<button type="button" class="btn btn-success" data-toggle="modal" data-target="#add-contact">Add New Admin</button>
					<div class="box-body">
					  <div class="table-responsive">
						<table id="employeelist" class="table table-hover no-wrap" data-page-size="10">
							<thead>
								<tr>
									<th>No</th>
									<th>Name</th>
									<th>Email</th>
									<th>Access Level</th>
									<th>Created By</th>
									<th>Account Status</th>
									<th>Creation date</th>
									<th>Joining date</th>
									<th>Action</th>
								</tr>
							</thead>
							<tbody>
								<?php
								$i=0;$adms = $authed->getData('table','tbl_admin_owners where lvl < 5 and owner_id !="'.$_SESSION['admID'].'"',false, false); if($adms){foreach($adms as $adm){ $i++;
									if($adm['lvl'] === '5'){$lvl = 'Full Access';$colorLvl='success';}else if($adm['lvl']==='3'){$lvl='2nd Level';$colorLvl='primary';}else{$lvl='1st Level';$colorLvl='warning';}
									if($adm['status'] ==='0'){$stat = 'Pending Registration';$color='primary';}else if($adm['status']==='1'){$stat='Active';$color='success';}else if($adm['status']==='2'){$stat='Account Disabled';$color='warning';}else{$stat='Account Deleted';$color='danger';}?>
									<tr>
										<td><?php echo $i ?></td>
										<td><?php echo $adm['fullname'] ?></td>
										<td><?php echo $adm['owner_email'] ?></td>
										<td><span class="label label-<?php echo $colorLvl ?>"><?php echo $lvl ?></span></td>
										<td><?php echo ($adm['created_by'] != null) ? $authed->getData('fullname','tbl_admin_owners','owner_id',$adm['created_by']) : 'System' ?></td>
										<td><span class="label label-<?php echo $color ?>"><?php echo $stat ?></span></td>
										<td><?php echo $auth->getDate($adm['created_at'],'unix') ?></td>
										<td><?php echo ($adm['joined_at'] != null) ? $auth->getDate($adm['joined_at'],'unix') : "<span class='label label-primary'>Pending</span>"; ?></td>
										<td>
											<?php if($authed->getData(false,'tbl_admin_owners','owner_id',$_SESSION['admID'])['lvl'] === '5'){ ?>
												<button type="button" class="btn btn-primary" data-toggle="tooltip" data-original-title="True Delete" title="Permenant Delete"><i class="ti-trash" aria-hidden="true"></i></button>
											<?php } ?>
											<button type="button" class="btn btn-danger" data-toggle="tooltip" data-original-title="Delete" onclick="update('tbl_admin_owners', 'owner_id', '<?php echo $adm['owner_id'] ?>', 'status', 3, 'delete <?php echo $adm['fullname'] ?> account', '#employeelist')"><i class="ti-trash" aria-hidden="true"></i></button>
											<?php if($adm['status'] === '1'){ ?>
												<button type="button" class="btn btn-warning" data-toggle="tooltip" data-original-title="Disable" onclick="update('tbl_admin_owners', 'owner_id', '<?php echo $adm['owner_id'] ?>', 'status', 2, 'deactivate <?php echo $adm['fullname'] ?> account', '#employeelist')"><i class="fa fa-ban" aria-hidden="true"></i></button>
											<?php }else{ ?>
												<button type="button" class="btn btn-success" data-toggle="tooltip" data-original-title="Activate" onclick="update('tbl_admin_owners', 'owner_id', '<?php echo $adm['owner_id'] ?>', 'status', 1, 'Activate <?php echo $adm['fullname'] ?> account', '#employeelist')"><i class="ti-check" aria-hidden="true"></i></button>
											<?php } ?>
										</td>
									</tr>
								<?php }} ?>
							</tbody>
						</table>
						<div id="add-contact" class="modal fade in" tabindex="-1" role="dialog" aria-labelledby="myModalLabel2" aria-hidden="true">
							<div class="modal-dialog">
								<div class="modal-content">
									<div class="modal-header">
										<h4 class="modal-title" id="myModalLabel2">Add New Contact</h4>
										<button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
									</div>
									<div class="modal-body">
										<form class="form-horizontal form-element" id="createADM">												
											<div class="col-md-12 m-b-20">
												<div class="form-group">
													<input type="text" class="form-control" placeholder="Type name" required name="name" autocomplete="name">
												</div>
												<div class="form-group">
													<input type="email" class="form-control" placeholder="Email" name="email" required autocomplete="email">
												</div>
												<div class="form-group">
													<select class="form-control" required name="lvl">
														<option selected disabled>Admin Access Level</option>
														<option>1</option>
														<option>2</option>
														<option>3</option>
														<option>4</option>
													</select>
												</div>
											</div>
											<button type="submit" class="btn btn-success">Create Admin</button>
										</form>
									</div>
									<div class="modal-footer">
										<button type="button" class="btn btn-default float-right" id="close" data-dismiss="modal">Cancel</button>
									</div>
								</div>
								<!-- /.modal-content -->
							</div>
						</div>
					  </div>
					</div>
					<!-- /.box-body -->
				  </div>
				  <!-- /. box -->
				</div>
			  </div>
		</section>							
	</div>
  </div>
  <!-- /.content-wrapper -->
	 <?php
require_once('../assets/auth/footer.php');
?>