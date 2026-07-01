<?php
$title = "Support Ticket";
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
		  <div class="container-full">
			<!-- Content Header (Page header) -->	
			<div class="content-header">
				<h3>
					Chat App
			  	</h3>
			  	<ol class="breadcrumb">
					<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
					<li class="breadcrumb-item"><a href="#">Notifications</a></li>
	        		<li class="breadcrumb-item active">Support Ticketss</li>
			  	</ol>
			</div> 
			  

			<!-- Main content -->
			<section class="content">
				<div class="row">
					<div class="col-lg-3 col-md-4">
						<div class="box bg-lightest">
							<div class="box-header with-border p-0 pt-10">
								<div class="form-element lookup">
									<input class="form-control p-20 w-p100" type="text" placeholder="Search Contact">
								</div>
							</div>
							<div class="box-body p-0" id="user-list">
							  <div id="chat-contact" class="media-list media-list-hover media-list-divided">
							  	<?php
								  	$customers = $authed->sqlSelect('SELECT * FROM tbl_support order by status Asc');
								  	if ($customers !== false) {
								  	  while ($chat = $customers->fetch_assoc()) {
								  	    $user = $authed->getData(false,'tbl_user',"unique_id", $chat['user']);
								  	    $last_seen = $authed->getData('last_seen','tbl_user',"unique_id", $chat['user']);
							  	?>
								<div class="media media-single chat-head" id="<?php echo $chat["id"]; ?>" style="cursor: pointer;">
								  <a href="#" class="avatar avatar-lg status-success">
									<img class="img-fluid" onerror="this.onerror=null; this.src='<?php echo $authed->site_user_url.'/asset/img/avatar.webp'; ?>'" src="<?php echo $setting->site_user_url.'/asset/img/user/'.$user['photo']; ?>" alt="user photo"/>
								  </a>

								  <div class="media-body">
									<h6><a href="#"><?php echo $user['first_name'].' '.$user['last_name'] ?></a></h6>
									<p class="preview">
		                                Acount Type:
		                                <?php
		                                  if ($user['acc_type'] == 'business') {
		                                    echo 'Vendor';
		                                  } else {
		                                    echo 'Buyer';
		                                  }
		                                ?>
		                              </p>
		                              <div class="iul_notific">
										<small class="text-green">
											<?php
											  echo $authed->timeAgo($last_seen);
											  $stt = 'online';
											  if (time() - $last_seen > 600) {
											    $stt = 'busy';
											  } else if (time() - $last_seen > 300) {
											    $stt = 'away';
											  }
											?>
										</small>
										<div class="m_notif <?php echo $chat["id"]; ?> <?php echo $stt; ?>"><?php echo $chat["is_new"]; ?></div>
									  </div>
									</div>
								</div>
							<?php }} ?>
							  </div>
							</div>
						</div>
					</div>
					<div class="col-lg-9 col-md-8">
						<div class="box direct-chat" id="chat-box">
							<?php
							  $_chatid = false;
							  if (isset($_GET) && isset($_GET['msg']) && !empty($_GET['msg'])) {
							    $_chatid = $_GET['msg'];
							  }
							  if ($_chatid !== false) {
							    $_uid = $authed->getData("user",'tbl_support',"id",$_chatid);
							    $user = $authed->getData(false,'tbl_user',"unique_id",$_uid);
							    $msg = $authed->getData('message','tbl_support','id',$_chatid);
							?>
							<div class="box-header with-border">
								<a class="text-thm3 tdu float-right fz14 close-chathead" href="#"><i class="fa fa-reply"></i> Go back</a>
								<div class="avatar avatar-lg">
								  	<img class="img-fluid" onerror="this.onerror=null; this.src='<?php echo $authed->site_user_url.'/asset/img/avatar.webp'; ?>'" src="<?php echo $setting->site_user_url.'/asset/img/user/'.$user['photo']; ?>" alt="user photo"/>
								  </div>
								<h4 class="box-title"><?php echo $user['first_name'].' '.$user['last_name']; ?></h4>
							</div>
							<?php
			                  if ($msg !== false) {
			                    $msgs = json_decode($msg,true);
			                ?>
							<div class="box-body inbox_chatting_box">
							  <div id="chat-app" class="direct-chat-messages chat-app chatting_content">
								<?php
			                      foreach ($msgs as $when => $msg) {
			                        if ($msg["from"] == 'user') {
			                    ?>
									<div class="direct-chat-msg mb-30">
									  <div class="direct-chat-text">
									  	<p><?php echo $authed->XSS($msg["message"]); ?></p>
									  	<div class="df">
									  	  <h5 class="title">
									  	    <small class="body-color ml15"><?php echo $authed->getDateTime($when,'unix'); ?></small>
									  	  </h5>
									  	</div>
									  </div>
									</div>
								<?php }else{ ?>
									<div class="direct-chat-msg right mb-30">
									  <div class="clearfix mb-15"></div>
									  <div class="direct-chat-text">
									  	<p><?php echo $authed->XSS($msg["message"]); ?></p>
									  </div>
									</div>
								<?php } } ?>
							  </div>
							</div>
							<div class="box-footer">
							  <form onsubmit="return false;" id="replyForm">
								<div class="input-group">
									<input type="text" name="message" placeholder="Type Message ..." class="form-control" id="message">
									<div class="input-group-addon">
										<div class="align-self-end gap-items">
										<button class="btn support-chat" type="submit" img="<?php echo $user["photo"]; ?>" id="<?php echo $_chatid; ?>" type="button"><i class="fa fa-paper-plane"></i></button>
									</div>
								  </div>
								</div>
							  </form>
							</div>
						<?php } } ?>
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