<?php
$title = 'Reports Transactions';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
	  <div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
				Transactions page
		  	</h3>
		  	<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#"> Reports</a></li>
				<li class="breadcrumb-item active">Transactions page</li>
		  	</ol>
		</div>

		<!-- Main content -->
		<section class="content">
		  <div class="row">
			<div class="col-lg-6 col-12">
			  <div class="box">
				<div class="box-header with-border">
				  <h4 class="box-title">Recent Blocks</h4>
				  <ul class="box-controls pull-right">
					<li><a class="box-btn-close" href="#"></a></li>
					<li><a class="box-btn-slide" href="#"></a></li>	
					<li><a class="box-btn-fullscreen" href="#"></a></li>
				  </ul>
				</div>
				<div class="box-body">
					<div class="table-responsive">
						<table class="table table-bordered no-margin">
						  <thead>
							<tr>
							  <th>Id</th>
							  <th>Time</th>
							  <th>Transactions</th>
							  <th>Sent</th>
							  <th>Fees</th>
							  <th>Block Size</th>
							</tr>
						  </thead>
						  <tbody>
							<tr>
							  <td>
								<a href="#" class="hover-warning">550171</a>
							  </td>
							  <td>59&nbsp;seconds ago</td>
							  <td>2,122</td>
							  <td>22,819.638 BTC</td>
							  <td>1.496 BTC</td>
							  <td>975,573</td>
							</tr>

							<tr>
							  <td>
								<a href="#" class="hover-warning">550172</a>
							  </td>
							  <td>10&nbsp;minutes ago</td>
							  <td>1,837</td>
							  <td>8,410.154 BTC</td>
							  <td>0.982 BTC</td>
							  <td>950,027</td>
							</tr>

							<tr>
							  <td>
								<a href="#" class="hover-warning">550173</a>
							  </td>
							  <td>13&nbsp;minutes ago</td>
							  <td>1,280</td>
							  <td>15,541.708 BTC</td>
							  <td>1.855 BTC</td>
							  <td>974,440</td>
							</tr>

							<tr>
							  <td>
								<a href="#" class="hover-warning">550174</a>
							  </td>
							  <td>21&nbsp;minutes ago</td>
							  <td>1,731</td>
							  <td>18,009.855 BTC</td>
							  <td>1.963 BTC</td>
							  <td>975,484</td>
							</tr>

							<tr>
							  <td>
								<a href="#" class="hover-warning">550175</a>
							  </td>
							  <td>31&nbsp;minutes ago</td>
							  <td>1,390</td>
							  <td>9,166.284 BTC</td>
							  <td>1.923 BTC</td>
							  <td>984,979</td>
							</tr>
						  </tbody>
						</table>
					</div>
				</div>
				<!-- /.box-body -->
			  </div>
			  <!-- /.box -->
			</div>

			<div class="col-lg-6 col-12">
			  <div class="box">
				<div class="box-header with-border">
				  <h4 class="box-title">Top Blocks</h4>
				  <ul class="box-controls pull-right">
				  	<li><a class="box-btn-close" href="#"></a></li>
				  	<li><a class="box-btn-slide" href="#"></a></li>	
				  	<li><a class="box-btn-fullscreen" href="#"></a></li>
				  </ul>
				</div>
				<div class="box-body">
					<div class="table-responsive">
						<table class="table table-bordered table-striped no-margin">
						  <thead>
							<tr>
							  <th>Id</th>
							  <th>Time</th>
							  <th>Transactions</th>
							  <th>Sent</th>
							  <th>Fees</th>
							  <th>Block Size</th>
							</tr>
						  </thead>
						  <tbody>
							<tr>
							  <td>
								<a href="#" class="hover-warning">550171</a>
							  </td>
							  <td>59&nbsp;seconds ago</td>
							  <td>2,122</td>
							  <td>22,819.638 BTC</td>
							  <td>1.496 BTC</td>
							  <td>975,573</td>
							</tr>

							<tr>
							  <td>
								<a href="#" class="hover-warning">550172</a>
							  </td>
							  <td>10&nbsp;minutes ago</td>
							  <td>1,837</td>
							  <td>8,410.154 BTC</td>
							  <td>0.982 BTC</td>
							  <td>950,027</td>
							</tr>

							<tr>
							  <td>
								<a href="#" class="hover-warning">550173</a>
							  </td>
							  <td>13&nbsp;minutes ago</td>
							  <td>1,280</td>
							  <td>15,541.708 BTC</td>
							  <td>1.855 BTC</td>
							  <td>974,440</td>
							</tr>

							<tr>
							  <td>
								<a href="#" class="hover-warning">550174</a>
							  </td>
							  <td>21&nbsp;minutes ago</td>
							  <td>1,731</td>
							  <td>18,009.855 BTC</td>
							  <td>1.963 BTC</td>
							  <td>975,484</td>
							</tr>

							<tr>
							  <td>
								<a href="#" class="hover-warning">550175</a>
							  </td>
							  <td>31&nbsp;minutes ago</td>
							  <td>1,390</td>
							  <td>9,166.284 BTC</td>
							  <td>1.923 BTC</td>
							  <td>984,979</td>
							</tr>
						  </tbody>
						</table>
					</div>
				</div>
				<!-- /.box-body -->
			  </div>
			  <!-- /.box -->
			</div>

			<div class="col-12">
				  <div class="box">
					<div class="box-header with-border">
					  <h4 class="box-title">Latest Transactions</h4>
					  <ul class="box-controls pull-right">
				  		<li><a class="box-btn-close" href="#"></a></li>
				  		<li><a class="box-btn-slide" href="#"></a></li>	
				  		<li><a class="box-btn-fullscreen" href="#"></a></li>
				  	  </ul>
					</div>
					<div class="box-body">
						<div class="table-responsive">
							<table class="table table-bordered no-margin">
							  <thead>					
								<tr>
								  <th>Transaction Hash</th>
								  <th>BTC</th>
								  <th>Time</th>
								  <th>Miner Preference</th>
								  <th>Status</th>
								</tr>
							  </thead>
							  <tbody>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  9d2c7b06bfa0
									</a>
									...
								  </td>
								  <td>1.2126281 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:38:01Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
								  </td>
								  <td>medium</td>
								  <td><span class="label label-success">Confirmed</span></td>
								</tr>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  5de67415bfc6
									</a>
									...
								  </td>
								  <td>0.20522881 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:38:01Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
								  </td>
								  <td>high</td>
								  <td><span class="label label-warning">Unconfirmed</span></td>
								</tr>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  733de15b3cec
									</a>
									...
								  </td>
								  <td>2.02622033 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:38:01Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
								  </td>
								  <td>high</td>
								  <td><span class="label label-success">Confirmed</span></td>
								</tr>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  6793bcfa4f7f
									</a>
									...
								  </td>
								  <td>2.43220578 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:38:00Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
								  </td>
								  <td>high</td>
								  <td><span class="label label-danger">Canceled</span></td>
								</tr>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  2c66087936b5
									</a>
									...
								  </td>
								  <td>14.01099978 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:38:00Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
								  </td>
								  <td>high</td>
								  <td><span class="label label-danger">Canceled</span></td>
								</tr>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  51935e53c294
									</a>
									...
								  </td>
								  <td>0.3024534 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:38:00Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
								  </td>
								  <td>high</td>
								  <td><span class="label label-warning">Unconfirmed</span></td>
								</tr>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  a3976b73cf5e
									</a>
									...
								  </td>
								  <td>0.20518486 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:37:59Z" title="2018-02-01 13:37 GMT">2 minutes ago</time>
								  </td>
								  <td>medium</td>
								  <td><span class="label label-success">Confirmed</span></td>
								</tr>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  g011cb48c078
									</a>
									...
								  </td>
								  <td>2.08039395 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:37:59Z" title="2018-02-01 13:37 GMT">2 minutes ago</time>
								  </td>
								  <td>high</td>
								  <td><span class="label label-success">Confirmed</span></td>
								</tr>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  c6b59368635c
									</a>
									...
								  </td>
								  <td>42.99698306 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:37:58Z" title="2018-02-01 13:37 GMT">2 minutes ago</time>
								  </td>
								  <td>high</td>
								  <td><span class="label label-success">Confirmed</span></td>
								</tr>
								<tr>
								  <td>
									<a href="#" class="hover-warning">
									  a261fc1d717d
									</a>
									...
								  </td>
								  <td>1.0281818 BTC</td>
								  <td>
									<time class="timeago" datetime="2018-02-01T13:37:58Z" title="2018-02-01 13:37 GMT">2 minutes ago</time>
								  </td>
								  <td>high</td>
								  <td><span class="label label-danger">Canceled</span></td>
								</tr>
							  </tbody>
							</table>
						</div>
					</div>
					<!-- /.box-body -->
				  </div>
				  <!-- /.box -->  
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