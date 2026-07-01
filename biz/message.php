<?php
  require_once'inc/header.php';
?>
<div class="wrapper">

  <div class="preloader"></div>

  <?php
    $nav_messages = ' active';
    $sidebar_messages = ' -is-active';
    require_once'inc/nav.php';
  ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php require_once'inc/sidebar.php'; ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb50">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Messages</h2>
                <p class="para">Business messages & enquiries from your customers.</p>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-lg-6 col-xxl-4">
              <div class="message_container">
                <div class="inbox_user_list" id="user-list">
                  <div class="iu_heading">
                    <div class="candidate_revew_search_box">
                      <form class="row-cols-lg-auto g-3 align-items-center">
                        <button class="btn" type="submit"><span class="flaticon-magnifiying-glass"></span></button>
                        <input class="form-control" type="search" placeholder="Serach" aria-label="Search">
                      </form>
                    </div>
                  </div>
                  <ul>
                    <?php
                      $bizzz = $authed->getData(true,'tbl_business',array('user'=>$user_data["unique_id"]));
                      if ($bizzz !== false) {
                        $bizids = array();
                        foreach ($bizzz as $val) {
                          array_push($bizids, '"'.$val["business"].'"');
                        }
                        $customers = $authed->sqlSelect('SELECT * FROM tbl_chat WHERE business IN('.implode(',', $bizids).') AND status=1');
                        if ($customers !== false) {
                          while ($chat = $customers->fetch_assoc()) {
                            $last_seen = $authed->getData('last_seen','tbl_user',array('unique_id'=>$chat["user"]));
                    ?>
                    <li class="contact pt3 chat-head" id="<?php echo $chat["id"]; ?>">
                      <a href="#">
                        <div class="wrap">
                          <img class="img-fluid" onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/user/'.$authed->getData('photo','tbl_user',array('unique_id'=>$chat["user"]))); ?>" alt="customer photo"/>
                          <div class="child-wrap df">
                            <div class="meta">
                              <h5 class="name">
                                <?php echo $authed->getData('first_name','tbl_user',array('unique_id'=>$chat["user"])); ?> 
                                <?php echo $authed->getData('last_name','tbl_user',array('unique_id'=>$chat["user"])); ?>
                              </h5>
                              <p class="preview">
                                Customer:
                                <?php
                                  if ($authed->getData('acc_type','tbl_user',array('unique_id'=>$chat["user"])) == 'business') {
                                    echo 'Vendor';
                                  } else {
                                    echo 'Buyer';
                                  }
                                ?>
                              </p>
                            </div>
                            <div class="iul_notific">
                              <small class="body-color">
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
                              <div class="m_notif <?php echo $chat["id"]; ?> <?php echo $stt; ?>"><?php echo $chat["b_read"]; ?></div>
                            </div>
                          </div>
                        </div>
                      </a>
                    </li>
                    <?php
                          }
                        }
                      }
                    ?>
                  </ul>
                </div>
              </div>
            </div>
            <div class="col-lg-6 col-xxl-8">
              <div class="message_container mt30-md" id="chat-box">
                <?php
                  $_chatid = false;
                  if (isset($_GET) && isset($_GET['msg']) && !empty($_GET['msg'])) {
                    $_chatid = $_GET['msg'];
                  }
                  if ($_chatid !== false) {
                    $_uid = $authed->getData('user','tbl_chat',array('id'=>$_chatid));
                    $msg = $authed->getData('message','tbl_chat',array('id'=>$_chatid));
                ?>
                <div class="user_heading">
                  <div class="wrap">
                    <span class="contact-status online"></span>
                    <img width="50px" height="50px" class="img-fluid mr10" onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/user/'.$authed->getData('photo','tbl_user',array('unique_id'=>$_uid))); ?>" alt="customer photo"/>
                    <div class="meta">
                      <a class="text-thm3 tdu float-end fz14 close-chathead" href="#"><i class="fa fa-reply"></i> Go back</a>
                      <h5 class="name">
                        <?php echo $authed->getData('first_name','tbl_user',array('unique_id'=>$_uid)); ?> 
                        <?php echo $authed->getData('last_name','tbl_user',array('unique_id'=>$_uid)); ?>
                      </h5>
                      <p class="preview">
                        <?php
                          if(time() - $authed->getData('last_seen','tbl_user',array('unique_id'=>$_uid)) > 600) {
                            echo 'Offline';
                          } else if(time() - $authed->getData('last_seen','tbl_user',array('unique_id'=>$_uid)) > 300) {
                            echo 'Away';
                          } else {
                            echo 'Online';
                          }
                        ?>
                      </p>
                    </div>
                  </div>
                </div>
                <?php
                  if ($msg !== false) {
                    $msgs = json_decode($msg,true);
                ?>
                <div class="inbox_chatting_box">
                  <ul class="chatting_content">
                    <?php
                      foreach ($msgs as $when => $msg) {
                        if ($msg["from"] == 'user') {
                    ?>
                    <li class="sent">
                      <div class="df">
                        <img onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" class="img-fluid align-self-start me-3" src="<?php echo $setting->generate_url('asset/img/user/'.$authed->getData('photo','tbl_user',array('unique_id'=>$_uid))); ?>" height="50px" width="50px">
                        <h5 class="title">
                          <?php echo $authed->getData('first_name','tbl_user',array('unique_id'=>$_uid)); ?> 
                          <?php echo $authed->getData('last_name','tbl_user',array('unique_id'=>$_uid)); ?>
                          <small class="body-color ml15"><?php echo $authed->getDateTime($when,'unix'); ?></small>
                        </h5>
                      </div>
                      <p><?php echo htmlspecialchars($msg["message"], ENT_QUOTES, 'UTF-8'); ?></p>
                    </li>
                    <?php
                        } else {
                    ?>
                    <li class="reply first">
                      <div class="df justify-content-end">
                        <h5 class="title"><small class="body-color mr15"><?php echo $authed->getDateTime($when,'unix'); ?></small> You</h5>
                        <img class="img-fluid align-self-end ms-3" onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $authed->generate_url('asset/img/user/'.$user_data["photo"]); ?>" alt="admin photo" height="50px" width="50px">
                      </div>
                      <p><?php echo htmlspecialchars($msg["message"], ENT_QUOTES, 'UTF-8'); ?></p>
                    </li>
                    <?php
                        }
                      }
                    ?>
                  </ul>
                </div>
                <div class="mi_text">
                  <div class="message_input">
                    <form onsubmit="return false;" class="row-cols-lg-auto g-3 align-items-center">
                      <input class="form-control" type="text" placeholder="Type a Message" id="message" style="padding-right:100px!important;">
                      <button class="btn user-chat" img="<?php echo $user_data["photo"]; ?>" id="<?php echo $_chatid; ?>" type="button">Send</button>
                    </form>
                  </div>
                </div>
                <?php
                    }
                  }
                ?>
              </div>
            </div>
          </div>
        </div>

<?php
  require_once'inc/footer.php';
?>