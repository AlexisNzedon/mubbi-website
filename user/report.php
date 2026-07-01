<?php
  require_once'inc/header.php';
  $sidebar_rpt = 'active';
  require_once'../inc/nav.php';
  require_once'../inc/nav-cat.php';
?>
  <!-- Our Dashbord -->
  <section class="our-dashbord dashbord pb80">
    <div class="container">
      <div class="row">
        <div class="col-lg-3 col-xl-2 dn-md">
          <?php require_once'inc/sidebar.php'; ?>
        </div>
        <div class="col-lg-9 col-xl-10">
          <?php require_once'inc/sidebar-mobile.php'; ?>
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
                        $customers = $authed->sqlSelect('SELECT * FROM tbl_dispute WHERE user="'.$user_data['unique_id'].'" AND status=1');
                        if ($customers !== false) {
                          while ($chat = $customers->fetch_assoc()) {
                            $biz = $authed->getData(false,'tbl_business',array('business'=>$chat["business"]));
                            $last_seen = $authed->getData('last_seen','tbl_user',array('unique_id'=>$biz["user"]));
                    ?>
                    <li class="contact pt3 chat-head" id="<?php echo $chat["id"]; ?>">
                      <a href="#">
                        <div class="wrap">
                          <img class="img-fluid" onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/business/'.$authed->getData('logo','tbl_business',array('business'=>$biz["business"]))); ?>" alt="business photo"/>
                          <div class="child-wrap df">
                            <div class="meta">
                              <h5 class="name">
                                <?php echo $biz['name']; ?>
                              </h5>
                              <p class="preview">
                                Seller:
                                <?php
                                  if ($authed->getData('acc_type','tbl_user',array('unique_id'=>$biz["user"])) == 'business') {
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
                    $_bid = $authed->getData("business",'tbl_dispute',array('id'=>$_chatid));
                    $_uid = $authed->getData("user",'tbl_business',array('business'=>$_bid));
                    $msg = $authed->getData('message','tbl_dispute',array('id'=>$_chatid));
                ?>
                <div class="user_heading">
                  <div class="wrap">
                    <span class="contact-status online"></span>
                    <img width="50px" height="50px" class="img-fluid mr10" onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/business/'.$authed->getData('logo','tbl_business',array('business'=>$_bid))); ?>" alt="business logo"/>
                    <div class="meta">
                      <a class="text-thm3 tdu float-end fz14 close-chathead" href="#"><i class="fa fa-reply"></i> Go back</a>
                      <h5 class="name">
                        <?php echo $authed->getData('name','tbl_business',array('business'=>$_bid)); ?>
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
                        if ($msg["from"] == 'business') {
                    ?>
                    <li class="sent">
                      <div class="df">
                        <img onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" class="img-fluid align-self-start me-3" src="<?php echo $setting->generate_url('asset/img/business/'.$authed->getData('logo','tbl_business',array('business'=>$_bid))); ?>" height="50px" width="50px">
                        <h5 class="title">
                          <?php echo $authed->getData('name','tbl_business',array('business'=>$_bid)); ?>
                          <small class="body-color ml15"><?php echo $authed->getDateTime($when,'unix'); ?></small>
                        </h5>
                      </div>
                      <p><?php echo $authed->XSS($msg["message"]); ?></p>
                    </li>
                    <?php
                        } else {
                    ?>
                    <li class="reply first">
                      <div class="df justify-content-end">
                        <h5 class="title"><small class="body-color mr15"><?php echo $authed->getDateTime($when,'unix'); ?></small> You</h5>
                        <img class="img-fluid align-self-end ms-3" onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $authed->generate_url('asset/img/user/'.$user_data["photo"]); ?>" alt="my photo" height="50px" width="50px">
                      </div>
                      <p><?php echo $authed->XSS($msg["message"]); ?></p>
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
                      <button class="btn biz-chat-dispute" img="<?php echo $user_data["photo"]; ?>" id="<?php echo $_bid; ?>" type="button">Send</button>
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
      </div>
    </div>
  </section>
  
  <?php require_once'inc/footer.php'; ?>