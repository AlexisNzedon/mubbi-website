<?php
$title = 'Transactions';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			Transactions Table
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#">Transactions</a></li>
				<li class="breadcrumb-item active">Transactions Table</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-lg-12 col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">Latest Transactions</h4>
						</div>
						<div class="box-body">
							<div class="table-responsive">
								<table class="table no-margin table-hover">
									<thead>
										<tr class="bg-dark">
											<th class="text-warning">Transaction Hash</th>
											<th class="text-warning">BTC</th>
											<th class="text-warning">Time</th>
											<th class="text-warning">Miner Preference</th>
											<th class="text-warning">Status</th>
										</tr>
									</thead>
									<tbody>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													7d2c7b06afa0
												</a>
												...
											</td>
											<td>1.0126281 BTC</td>
											<td>
												<time class="timeago" datetime="2018-02-01T13:38:01Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
											</td>
											<td>medium</td>
											<td><span class="label label-success">Confirmed</span></td>
										</tr>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													5de67405bfc6
												</a>
												...
											</td>
											<td>0.10522881 BTC</td>
											<td>
												<time class="timeago" datetime="2018-02-01T13:38:01Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
											</td>
											<td>high</td>
											<td><span class="label label-warning">Unconfirmed</span></td>
										</tr>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													583de1b0cec
												</a>
												...
											</td>
											<td>0.40622033 BTC</td>
											<td>
												<time class="timeago" datetime="2018-02-01T13:38:01Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
											</td>
											<td>high</td>
											<td><span class="label label-success">Confirmed</span></td>
										</tr>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													5493bcfa5f7f
												</a>
												...
											</td>
											<td>4.43670578 BTC</td>
											<td>
												<time class="timeago" datetime="2018-02-01T13:38:00Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
											</td>
											<td>high</td>
											<td><span class="label label-danger">Canceled</span></td>
										</tr>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													4d66087926b5
												</a>
												...
											</td>
											<td>22.01099978 BTC</td>
											<td>
												<time class="timeago" datetime="2018-02-01T13:38:00Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
											</td>
											<td>high</td>
											<td><span class="label label-danger">Canceled</span></td>
										</tr>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													60935e53c894
												</a>
												...
											</td>
											<td>0.0024534 BTC</td>
											<td>
												<time class="timeago" datetime="2018-02-01T13:38:00Z" title="2018-02-01 13:38 GMT">2 minutes ago</time>
											</td>
											<td>high</td>
											<td><span class="label label-warning">Unconfirmed</span></td>
										</tr>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													b1236b76cf5e
												</a>
												...
											</td>
											<td>0.00518486 BTC</td>
											<td>
												<time class="timeago" datetime="2018-02-01T13:37:59Z" title="2018-02-01 13:37 GMT">2 minutes ago</time>
											</td>
											<td>medium</td>
											<td><span class="label label-success">Confirmed</span></td>
										</tr>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													d0125cb78c078
												</a>
												...
											</td>
											<td>0.08039395 BTC</td>
											<td>
												<time class="timeago" datetime="2018-02-01T13:37:59Z" title="2018-02-01 13:37 GMT">2 minutes ago</time>
											</td>
											<td>high</td>
											<td><span class="label label-success">Confirmed</span></td>
										</tr>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													b6b591254835c
												</a>
												...
											</td>
											<td>55.99698306 BTC</td>
											<td>
												<time class="timeago" datetime="2018-02-01T13:37:58Z" title="2018-02-01 13:37 GMT">2 minutes ago</time>
											</td>
											<td>high</td>
											<td><span class="label label-success">Confirmed</span></td>
										</tr>
										<tr>
											<td>
												<a href="#" class="text-warning hover-warning">
													d261fb1d717d
												</a>
												...
											</td>
											<td>0.0281818 BTC</td>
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