<?php
   $slug = isset($_GET['id']) ? $_GET['id'] : '';
   $search_query = isset($_GET['q']) ? urldecode($_GET['q']) : '';
   
   // Load required classes for SEO before header
   require_once'asset/php/Auth.php';
   require_once'asset/php/SEO.php';
   $seo_helper_temp = new SEO();
   
   // Fetch business data for SEO
   $temp_auth = new Auth();
   $biz = $temp_auth->getData(false,'tbl_business',array('slug'=>$slug));
   
   if ($biz === false || $biz["status"] != 1) {
       // Business not found, will show 404 after header
       $seo_data = [];
   } else {
       $biz_id = $biz['business'];
       $business_name = htmlspecialchars($biz['name'], ENT_QUOTES, 'UTF-8');
       $business_description = !empty($biz['description']) ? strip_tags($biz['description']) : $business_name . ' - Shop on Mubbi';
       $business_description = mb_substr($business_description, 0, 160);
       
       // Get shops for address
       $_shops = $temp_auth->sqlSelect('SELECT * FROM tbl_shop WHERE business=? AND status=? LIMIT 1', 'si', $biz_id, 1);
       $shops_data = [];
       if ($_shops && $_shops->num_rows > 0) {
           $shops_data[] = $_shops->fetch_assoc();
       }
       
       // Get business banner/image
       $business_image = !empty($biz['banner']) ? $seo_helper_temp->generate_url('asset/img/business/'.$biz['banner']) : $seo_helper_temp->generate_url('asset/img/Mubbi.jpg');
       
       // Generate LocalBusiness structured data
       $local_business_data = $seo_helper_temp->generateLocalBusinessStructuredData($biz, $shops_data);
       
       // Generate breadcrumbs
       $breadcrumb_items = [
           ['name' => 'Home', 'url' => ''],
           ['name' => 'Businesses', 'url' => 'business-list'],
           ['name' => $business_name, 'url' => 'business/' . $slug]
       ];
       $breadcrumb_data = $seo_helper_temp->generateBreadcrumbStructuredData($breadcrumb_items);
       
       $seo_data = [
           'title' => $business_name . ' - Shop on Mubbi',
           'description' => $business_description,
           'keywords' => $business_name . ', shop, business, Mubbi, buy online, seller',
           'image' => $business_image,
           'url' => $seo_helper_temp->generate_url('business/' . $slug),
           'canonical' => $seo_helper_temp->generate_url('business/' . $slug),
           'type' => 'website',
           'noindex' => false,
           'structured_data' => [
               $local_business_data,
               $breadcrumb_data
           ]
       ];
   }

   require_once'inc/header.php';
?>
<script type="text/javascript" src="<?php echo $setting->generate_url('asset/js/types.js'); ?>"></script>
<div class="wrapper">
   <div class="preloader"></div>

   <?php
      require_once'inc/nav.php';
      require_once'inc/nav-cat.php';

      $biz = $auth->getData(false,'tbl_business',array('slug'=>$auth->XSS($slug)));
      $_buid = $biz["user"];
      $biz_id = $biz['business'];
      $_shops = $auth->sqlSelect('SELECT shop FROM tbl_shop WHERE business=? AND status=?', 'si', $biz_id,1);
      $shops = array();
      if ($_shops && $_shops->num_rows > 0) {
         while ($row = $_shops->fetch_assoc()) {
             $shops[] = '"'.$row["shop"].'"';
         }
      }
      if ($biz === false || $biz["status"] != 1) {
         require'404.php';
         die();
      }
      $b_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
      $b_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$biz_id));
     if ($b_reviews !== false) {
     $total = 0;
     $rt_cnt = count($b_reviews);
     foreach ($b_reviews as $rev) {
       $total += $rev["rating"];
       if ($rev["rating"] == 5) {
         $five++;
       }
       if ($rev["rating"] == 4) {
         $four++;
       }
       if ($rev["rating"] == 3) {
         $three++;
       }
       if ($rev["rating"] == 2) {
         $two++;
       }
       if ($rev["rating"] == 1) {
         $one++;
       }
     }
     $b_rating = round($total/$rt_cnt);
     }
   ?>
  
  <!-- Inner Page Breadcrumb -->
  <section class="inner_page_breadcrumb">
    <div class="container">
      <div class="row">
        <div class="col-xl-6">
          <div class="breadcrumb_content">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('business-list'); ?>">Business</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a href="javascript:void(0)"><?php echo $biz["name"]; ?></a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Listing Grid View -->
  <section class="our-listing pt10">
    <div class="container">
      <div class="row">
        <div class="col-lg-12">
          <div class="vendor_single_page_banne" styl="background-image:url(<?php echo $auth->generate_url('asset/img/business/'.$biz["banner"]); ?>),url(<?php echo $auth->generate_url('asset/img/business/banner.png'); ?>)!important;">
            <div class="details">
              <div class="vendor_acc_info d-block d-sm-flex justify-content-between align-items-center">
                <div class="d-flex mb-3 mb-sm-0" style="opacity:0.8;background-color:#444;border-radius:5px;padding:25px 10px;">
                  <div class="flex-shrink-0">
                    <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/business/logo.jpg'); ?>'" style="width:100px;height:100px;border-radius:50%;" class="vendor_avatar" src="<?php echo $auth->generate_url('asset/img/business/'.$biz["logo"]); ?>" alt="Business logo">
                  </div>
                  <div class="flex-grow-1 ms-3">
                    <h4 class="title mt10"><?php echo $biz["name"]; ?></h4>
                    <div class="sspd_postdate me-2 mb10-sm">
                      <div class="sspd_review">
                        <ul class="mb0">
                          <?php
                            for ($i=1; $i <= 5; $i++) {
                              if ($i <= $b_rating) {
                          ?>
                          <li class="list-inline-item"><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                          <?php
                              } else {
                          ?>
                          <li class="list-inline-item"><a href="javascript:void(0)"><i class="fal fa-star"></i></a></li>
                          <?php
                              }
                            }
                         ?>
                          <li class="list-inline-item"><span class="text-white fz14"><?php echo $rt_cnt; ?>&nbsp;review(s)</span></li>
                        </ul>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="input-group mt15" style="max-width: 300px;">
                  <input type="text" class="form-control" id="biz-search" placeholder="Search products in this business..." value="<?php echo htmlspecialchars($search_query); ?>">
                  <button class="btn btn-thm" onclick="searchBusiness()"><i class="fa fa-search"></i></button>
                </div>
                <script>
                  function searchBusiness() {
                    const query = document.getElementById('biz-search').value.trim();
                    const currentUrl = new URL(window.location.href);
                    const baseUrl = currentUrl.pathname.split('/1/')[0]; // Get base URL without query
                    
                    if (query !== '') {
                      window.location.href = baseUrl + '/1/' + encodeURIComponent(query);
                    } else {
                      window.location.href = baseUrl;
                    }
                  }
                  // Also trigger search on Enter key
                  document.getElementById('biz-search').addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                      searchBusiness();
                    }
                  });
                </script>
                <!-- this will be for when the seller uploads new product -->
                <!-- <a href="javascript:void(0)" class="btn btn-lg btn-thm buy_btn">Follow</a> -->
              </div>
            </div>
          </div>          
        </div>
      </div>
      <div class="row mt60">
        <div class="col-lg-12">
          <div class="ui_kit_tab style2">
            <!-- nav tab Nav List Start -->
            <ul class="nav nav-tabs mb15" id="myTab" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active" id="products-tab" data-bs-toggle="tab" data-bs-target="#products" type="button" role="tab" aria-controls="products" aria-selected="true">Products</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="about-tab" data-bs-toggle="tab" data-bs-target="#about" type="button" role="tab" aria-controls="about" aria-selected="false">Message Seller</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="review-tab" data-bs-toggle="tab" data-bs-target="#review" type="button" role="tab" aria-controls="review" aria-selected="false">Reviews</button>
              </li>
            </ul>
            <!-- nav tab Nav List End -->
            <!-- nav tab contents Start -->
            <?php if (!empty($search_query)) { ?>
              <div class="col-lg-12 mb25">
                <div class="alert alert-info">
                  <span>Showing results for: "<?php echo htmlspecialchars(str_replace('_',' ', $search_query)); ?>"</span>
                  <a href="<?php echo $auth->generate_url('business/'.$biz["slug"]); ?>" class="float-end">Clear filter</a>
                </div>
              </div>
              <?php } ?>
            <div class="tab-content pt20 row" id="myTabContent">
              <div class="tab-pane fade show active col-lg-12" id="products" role="tabpanel" aria-labelledby="products-tab">
                <div class="main-title">
                  <h2 class="title">
                  <?php if (empty($search_query)) { ?>
                    Top Selling
                    <?php } ?>
                  </h2>
                </div>
                <?php
                 if (count($shops) > 0) {
                   if (!empty($search_query)) {
                        $words = explode(" ", trim(str_replace('_',' ', $search_query)));
                        $whereClause = [];
                        $params = [];
                        $format = "";

                        foreach ($words as $word) {
                            $whereClause[] = "(p.name LIKE ? OR p.description LIKE ? OR p.keywords LIKE ? OR pd.input_value LIKE ?)";
                            for ($i = 0; $i < 4; $i++) {
                                $params[] = "%$word%";
                                $format .= "s";
                            }
                        }

                        $products = $auth->sqlSelect(
                            'SELECT DISTINCT ps.product 
                            FROM tbl_product_shop ps 
                            JOIN tbl_product p ON ps.product = p.product 
                            LEFT JOIN tbl_product_details pd ON p.product = pd.product_id
                            WHERE ps.shop IN('.implode(',', $shops).') 
                            AND ps.status=1 
                            AND ' . implode(" AND ", $whereClause) . '
                            ORDER BY ps.id DESC LIMIT 10', 
                            $format, 
                            ...$params
                        );
                    } else {
                        $products = $auth->sqlSelect('SELECT DISTINCT product FROM tbl_product_shop WHERE shop IN('.implode(',', $shops).') AND status=1 ORDER BY id DESC LIMIT 10');
                    }
                    if ($products && $products->num_rows > 0) {
                ?>
                <div class="navi_pagi_top_right shop_item_5grid_slider owl-theme owl-carousel">
                  <?php
                    while ($product_id = $products->fetch_assoc()) {
                      $product = $auth->getData(false,'tbl_product',array('product'=>$product_id["product"],'status'=>1));
                      if ($product === false) {
                        continue;
                      }
                      $subCat = $auth->getData(false,'tbl_category',array('id'=>$product["sub_cat"]));
                      $cat = $auth->getData(false,'tbl_category',array('id'=>$subCat["parent"]));
                      $pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"],0)->fetch_assoc()["input_value"];
                      $get_shop = $auth->getData('shop','tbl_product_shop',array('product'=>$product["product"]));
                      $p_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
                     $p_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product["product"]));
                     if ($p_reviews !== false) {
                     $total = 0;
                     $rt_cnt = count($p_reviews);
                     foreach ($p_reviews as $rev) {
                       $total += $rev["rating"];
                       if ($rev["rating"] == 5) {
                         $five++;
                       }
                       if ($rev["rating"] == 4) {
                         $four++;
                       }
                       if ($rev["rating"] == 3) {
                         $three++;
                       }
                       if ($rev["rating"] == 2) {
                         $two++;
                       }
                       if ($rev["rating"] == 1) {
                         $one++;
                       }
                     }
                     $p_rating = round($total/$rt_cnt);
                     }
                  ?>
                  <div class="item">
                    <div class="shop_item small_style bdr1">
                      <div class="thumb pb30">
                        <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>">
                          <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/product/'.$pimg); ?>" alt="<?php echo $product["name"]; ?>">
                        </a>
                        <div class="thumb_info">
                          <input type="hidden" hidden class="input-id" sid="<?php echo str_replace('SHP-', '', $get_shop); ?>" pid="<?php echo str_replace('PID-','',$product["product"]) ?>">
                          <ul class="mb0">
                            <li class="wish-btn"><a href="javascript:void(0)"><span class="flaticon-heart"></span></a></li>
                            <li><a href="javascript:void(0)"><span class="flaticon-show"></span></a></li>
                            <li class="cart-btn"><a href="javascript:void(0)"><span class="fa fa-shopping-cart"></span></a></li>
                          </ul>
                        </div>
                        <div class="shop_item_cart_btn d-grid" style="margin-bottom:-30px;">
                          <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>" class="btn btn-thm">Buy Now</a>
                        </div>
                      </div>
                      <div class="details">
                        <!-- <div class="sub_title mt15">
                           <?php echo $auth->getData('name','tbl_category',array('id'=>$product["sub_cat"])); ?>
                        </div> -->
                        <div class="title"><a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>"><?php echo $product["name"]; ?></a></div>
                        <div class="review d-flex">
                          <ul class="mb0 me-2">
                            <?php
                              for ($i=1; $i <= 5; $i++) {
                                if ($i <= $p_rating) {
                            ?>
                            <li class="list-inline-item"><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                            <?php
                                } else {
                            ?>
                            <li class="list-inline-item"><a href="javascript:void(0)"><i class="fal fa-star"></i></a></li>
                            <?php
                                }
                              }
                           ?>
                          </ul>
                          <div class="review_count"><a href="javascript:void(0)"><?php echo $rt_cnt; ?>&nbsp;review(s)</a></div>
                        </div>
                        <div class="si_footer">
                          <div class="price">
                              <?php echo $auth->naira($product["price"]); ?> 
                              <?php if ($product["old_price"] != 0) { ?>
                              <small><del><?php echo $auth->naira($product["old_price"]); ?></del></small>
                              <?php } ?>
                           </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <?php
                     }
                  ?>
                </div>
                  <?php
                     } else {
                  ?>
                  <div class="ui_kit_message_box">
                     <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> No products were found for this business.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                     </div>
                  </div>
                  <?php
                        }
                     } else {
                  ?>
                  <div class="ui_kit_message_box">
                     <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> No products were found for this business.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                     </div>
                  </div>
                  <?php } ?>
              </div>

              <div class="tab-pane fade col-xl-12" id="about" role="tabpanel" aria-labelledby="about-tab">
                <div class="vendor_about">
                  <h4 class="title">About Business</h4>
                  <p class="para mb30">
                    <?php echo $biz["description"]; ?>
                  </p>
                </div>
                <div class="vendor_about">
                  <h4 class="title">Message Business</h4>
                  <div class="message_container mt30-md" id="chat-box">
                    <?php
                      if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
                        $_bmsg = $auth->sqlSelect('SELECT * FROM tbl_chat WHERE user=? AND business=?','ss',$user_data["unique_id"],$biz_id);
                    ?>
                    <div class="user_heading">
                      <div class="wrap">
                        <span class="contact-status online"></span>
                        <img width="50px" height="50px" class="img-fluid mr10" onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/business/'.$auth->getData('logo','tbl_business',array('logo'=>$biz_id))); ?>" alt="Business logo"/>
                        <div class="meta">
                          <h5 class="name">
                            <?php echo $auth->getData('name','tbl_business',array('business'=>$biz_id)); ?>
                          </h5>
                          <p class="preview">
                            <?php
                              if(time() - $auth->getData('last_seen','tbl_user',array('unique_id'=>$_buid)) > 600) {
                                echo 'Offline';
                              } else if(time() - $auth->getData('last_seen','tbl_user',array('unique_id'=>$_buid)) > 300) {
                                echo 'Away';
                              } else {
                                echo 'Online';
                              }
                            ?>
                          </p>
                        </div>
                      </div>
                    </div>
                    <div class="inbox_chatting_box">
                      <ul class="chatting_content">
                        <?php
                          if($_bmsg && $_bmsg->num_rows > 0) {
                            $row = $_bmsg->fetch_assoc();
                            $msg_data = json_decode($row["message"],true);
                            foreach ($msg_data as $when => $msg) {
                              if ($msg["from"] == 'business') {
                        ?>
                        <li class="sent">
                          <div class="df">
                            <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" class="img-fluid align-self-start me-3" src="<?php echo $setting->generate_url('asset/img/user/'.$auth->getData('logo','tbl_business',array('business'=>$biz_id))); ?>" alt="Business logo" height="50px" width="50px">
                            <h5 class="title"><?php echo $biz["name"]; ?> <small class="body-color ml15"><?php echo $auth->getDateTime($when,'unix'); ?></small></h5>
                          </div>
                          <p><?php echo htmlspecialchars($msg["message"], ENT_QUOTES, 'UTF-8'); ?></p>
                        </li>
                        <?php
                            } else {
                        ?>
                        <li class="reply first">
                          <div class="df justify-content-end">
                            <h5 class="title"><small class="body-color mr15"><?php echo $auth->getDateTime($when,'unix'); ?></small> You</h5>
                            <img class="img-fluid align-self-end ms-3" onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $auth->generate_url('asset/img/user/'.$user_data["photo"]); ?>" alt="user photo" height="50px" width="50px">
                          </div>
                          <p><?php echo htmlspecialchars($msg["message"], ENT_QUOTES, 'UTF-8'); ?></p>
                        </li>
                        <?php
                              }
                            }
                          }
                        ?>
                      </ul>
                    </div>
                    <div class="mi_text">
                      <div class="message_input">
                        <form onsubmit="return false;" class="row-cols-lg-auto g-3 align-items-center">
                          <input class="form-control" type="text" name="<?php echo $biz_id; ?>" placeholder="Type a Message" id="message" style="padding-right:100px!important;">
                          <button class="btn biz-chat" img="<?php echo $user_data["photo"]; ?>" id="<?php echo $biz_id; ?>" type="button">Send</button>
                        </form>
                      </div>
                    </div>
                    <?php
                      } else {
                    ?>
                    <div class="ui_kit_message_box">
                      <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> You need to be logged in to message this business. 
                        <a href="javascript:void(0)" class="btn btn-thm btn-sm signin-filter-btn" style="padding: 3px 8px; font-size: 12px;">Login to message</a>
                         <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                      </div>
                    </div>
                    <?php } ?>
                  </div>
                </div>
              </div>
              <?php
                $r_cnt = $ones = $twos = $threes = $fours = $fives = 0;
                $b_rating = $b_rating_stars = 5;
                $reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$biz["business"]));
                if ($reviews !== false) {
                  $total = 0;
                  $r_cnt = count($reviews);
                  foreach ($reviews as $rev) {
                    $total += $rev["rating"];
                    if ($rev["rating"] == 5) {
                      $fives++;
                    }
                    if ($rev["rating"] == 4) {
                      $fours++;
                    }
                    if ($rev["rating"] == 3) {
                      $threes++;
                    }
                    if ($rev["rating"] == 2) {
                      $twos++;
                    }
                    if ($rev["rating"] == 1) {
                      $ones++;
                    }
                  }
                  $b_rating = round($total/$r_cnt,2);
                  $b_rating_stars = round($total/$r_cnt);
                }
              ?>
              <div class="tab-pane fade col-xl-12" id="review" role="tabpanel" aria-labelledby="review-tab">
                <div class="row">
                  <div class="col-lg-6 col-xl-4">
                    <div class="review_average mb30">
                      <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                          <div class="title"><?php echo $b_rating; ?></div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                          <div class="sspd_postdate">
                            <div class="sspd_review">
                              <ul class="mb0">
                                <?php
                                  for ($i=1; $i <= 5; $i++) {
                                    if ($i <= $b_rating_stars) {
                                ?>
                                <li class="list-inline-item"><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                                <?php
                                    } else {
                                ?>
                                <li class="list-inline-item"><a href="javascript:void(0)"><i class="fal fa-star"></i></a></li>
                                <?php
                                    }
                                  }
                                ?>
                              </ul>
                            </div>
                          </div>
                          <div class="total_review"><?php echo $r_cnt; ?> review(s)</div>
                        </div>
                      </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb10">
                      <div class="me-1">5&nbsp;star</div>
                      <div class="progress-bar mx-3">
                        <div class="progress-bar__bg"></div>
                        <div class="progress-bar__bar" style="width:<?php echo ($fives/($r_cnt ?: 1))*100; ?>%;"></div>
                      </div>
                      <div class="heading-color"><?php echo ($fives/($r_cnt ?: 1))*100; ?>%</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb10">
                      <div class="me-1">4&nbsp;star</div>
                      <div class="progress-bar mx-3">
                        <div class="progress-bar__bg"></div>
                        <div class="progress-bar__bar" style="width:<?php echo ($fours/($r_cnt ?: 1))*100; ?>%;"></div>
                      </div>
                      <div class="heading-color"><?php echo ($fours/($r_cnt ?: 1))*100; ?>%</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb10">
                      <div class="me-1">3&nbsp;star</div>
                      <div class="progress-bar mx-3">
                        <div class="progress-bar__bg"></div>
                        <div class="progress-bar__bar" style="width:<?php echo ($threes/($r_cnt ?: 1))*100; ?>%;"></div>
                      </div>
                      <div class="heading-color"><?php echo ($threes/($r_cnt ?: 1))*100; ?>%</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb10">
                      <div class="me-1">2&nbsp;star</div>
                      <div class="progress-bar mx-3">
                        <div class="progress-bar__bg"></div>
                        <div class="progress-bar__bar" style="width:<?php echo ($twos/($r_cnt ?: 1))*100; ?>%;"></div>
                      </div>
                      <div class="heading-color"><?php echo ($twos/($r_cnt ?: 1))*100; ?>%</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center single_line_review pr30 pr0-lg mb30">
                      <div class="me-1">1&nbsp;star</div>
                      <div class="progress-bar mx-3">
                        <div class="progress-bar__bg"></div>
                        <div class="progress-bar__bar" style="width:<?php echo ($ones/($r_cnt ?: 1))*100; ?>%;"></div>
                      </div>
                      <div class="heading-color"><?php echo ($ones/($r_cnt ?: 1))*100; ?>%</div>
                    </div>
                  </div>
                  <div class="col-xl-8">
                    <div class="product_single_content mb30">
                      <div class="mbp_pagination_comments">
                        <h5 class="mb30"><?php echo $r_cnt; ?> Review(s) For This Product</h5>
                        <?php
                          if ($reviews !== false) {
                            foreach ($reviews as $review) {
                              $_user = $auth->getData(false,'tbl_user',array('unique_id'=>$review["user"]));
                        ?>
                        <div class="mbp_first d-flex align-items-center mb20">
                          <div class="flex-shrink-0"> <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" src="<?php echo $auth->generate_url('asset/img/user/'.$_user["photo"]); ?>" class="mr-3" alt="user photo"> </div>
                          <div class="flex-grow-1 ms-4">
                            <div class="d-block d-md-flex">
                              <div class="sspd_postdate me-2 mb10-sm">
                                <div class="sspd_review">
                                  <ul class="mb0">
                                    <?php
                                      for ($i=1; $i <= 5; $i++) {
                                        if ($i <= $review["rating"]) {
                                    ?>
                                    <li class="list-inline-item"><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                                    <?php
                                        } else {
                                    ?>
                                    <li class="list-inline-item"><a href="javascript:void(0)"><i class="fal fa-star"></i></a></li>
                                    <?php
                                        }
                                      }
                                    ?>
                                  </ul>
                                </div>
                              </div>
                            </div>
                            <h5 class="sub_title"><?php echo $review["title"]; ?></h5>
                            <div class="review_post_meta">
                              by 
                              <?php echo $_user["first_name"].' '.$_user["last_name"]; ?> - 
                              <?php echo $auth->getDate($review["date_created"],'unix').' '.$auth->getTime($review["date_created"],'unix'); ?>
                            </div>
                          </div>
                        </div>
                        <div class="review_content_para mb30 bb1">
                          <p class="mt15 mb30">
                            <?php echo $review["review"]; ?>
                          </p>
                        </div>
                        <?php
                            }
                          }
                        ?>
                      </div>
                    </div>
                    <div class="bsp_reveiw_wrt">
                      <?php
                        if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
                      ?>
                      <form class="comments_form" id="reviewForm">
                        <div class="row">
                          <div class="col-md-12">
                            <h4 class="title mb20">Add a Review</h4>
                            <p class="heading-color">Your email address will not be published.</p>
                            <h5 class="text-center mb20">Rate This Product</h5>
                            <div class="sspd_postdate vendor_single mb20 text-center">
                              <div class="sspd_review">
                                <ul class="mb0">
                                  <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="1" href="javascript:void(0)"><i id="i-star1" class="fa fa-star"></i></a></li>
                                  <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="2" href="javascript:void(0)"><i id="i-star2" class="fal fa-star"></i></a></li>
                                  <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="3" href="javascript:void(0)"><i id="i-star3" class="fal fa-star"></i></a></li>
                                  <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="4" href="javascript:void(0)"><i id="i-star4" class="fal fa-star"></i></a></li>
                                  <li class="list-inline-item"><a style="font-size:30px;" class="rbiz" value="5" href="javascript:void(0)"><i id="i-star5" class="fal fa-star"></i></a></li>
                                </ul>
                                <input type="hidden" hidden name="rating" id="rating-input" value="1" required>
                                <input type="hidden" hidden name="type" value="business" required>
                                <input type="hidden" hidden name="id" value="<?php echo $biz["business"]; ?>" required>
                              </div>
                            </div>

                            <div class="form-group">
                              <label class="heading-color mb10">Review Title</label>
                              <input type="text" class="form-control" name="title" required>
                            </div>
                            
                            <div class="form-group">
                              <label class="heading-color mb10">Write your review</label>
                              <textarea name="review" id="review-msg" class="form-control" rows="4" required></textarea>
                            </div>
                          </div>
                          <div class="col-md-12">
                            <button type="submit" class="btn btn-thm" style="width:auto;">Submit Review</button>
                          </div>
                        </div>
                      </form>
                      <?php
                        } else {
                      ?>
                      <div class="ui_kit_message_box">
                        <div class="bgc-alice-blue p20" role="alert">
                          <i class="fa fa-warning"></i> You need to be logged in to publish a review. <a href="javascript:void(0)" class="btn btn-thm btn-sm signin-filter-btn" style="padding: 3px 8px; font-size: 12px;">Login to review</a>
                        </div>
                      </div>
                      <?php } ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- nav tab contents End -->
          </div>
        </div>
      </div>

      <div class="row mt40">
        <div class="col-12">
          <div class="filter_components" hidden>
            <ul class="mb0 align-items-center text-center text-md-start">
              <li class="d-block d-sm-inline-block me-2 mb-2"><a class="all-filter-btn flter_btn" href="javascript:void(0)"><span class="flaticon-sort me-2"></span>All Filter</a></li>
              <li class="d-block d-sm-inline-block me-2 mb-2">
                <div class="custom_dropdown_widget">
                  <div class="drop_btn">Price</div>
                  <div class="drop_content pb20">
                    <div class="zmart_custom_range_slider mt30">
                      <input class="mb5" data-addui='slider' data-min='20' data-formatter='usd' data-fontsize='14' data-step='0.02' data-range='true' data-timeout='70987' value='20.50,70987.00'/>
                    </div>
                    <div class="enable_disable_btns d-grid">
                      <a class="btn btn1 btn-thm mb10" href="javascript:void(0)">View Result</a>
                      <a class="btn btn2" href="javascript:void(0)">Cancel</a>
                    </div>
                  </div>
                </div>
              </li>
              <li class="d-block d-sm-inline-block me-2 mb-2">
                <div class="custom_dropdown_widget">
                  <div class="drop_btn2">Brand</div>
                  <div class="drop_content2 pb20 text-start">
                    <div class="blog_search_widget mb15">
                      <div class="input-group">
                        <input type="text" class="form-control mb15" placeholder="Search" aria-label="Recipient's username">
                      </div>
                    </div>
                    <div class="sidebar_widget_checkbox">
                      <div class="ui_kit_checkbox mb15">
                        <label class="custom_checkbox">Apple <span class="float-end">87</span>
                          <input type="checkbox">
                          <span class="checkmark"></span>
                        </label>
                        <label class="custom_checkbox" checked="checked">Asus <span class="float-end">92</span>
                          <input type="checkbox">
                          <span class="checkmark"></span>
                        </label>
                        <label class="custom_checkbox">Acer <span class="float-end">123</span>
                          <input type="checkbox">
                          <span class="checkmark"></span>
                        </label>
                        <label class="custom_checkbox">Dell <span class="float-end">49</span>
                          <input type="checkbox">
                          <span class="checkmark"></span>
                        </label>
                        <label class="custom_checkbox">Lenovo <span class="float-end">12</span>
                          <input type="checkbox">
                          <span class="checkmark"></span>
                        </label>
                        <a href="javascript:void(0)" class="shop_btn">Show More</a>
                      </div>
                    </div>
                    <div class="enable_disable_btns d-grid mt25">
                      <a class="btn btn1 btn-thm mb10" href="javascript:void(0)">View Result</a>
                      <a class="btn btn2" href="javascript:void(0)">Cancel</a>
                    </div>
                  </div>
                </div>
              </li>
              <li class="d-block d-sm-inline-block me-0 mb-2">
                <div class="custom_dropdown_widget">
                  <div class="drop_btn3">Color</div>
                  <div class="drop_content3 pb20">
                    <div class="sidebar_widget_checkbox color_style mb15">
                      <div class="ui_kit_checkbox d-flex align-items-center mb0">
                        <label class="custom_checkbox me-2 mb15" checked="checked">
                          <input type="checkbox">
                          <span class="checkmark"></span>
                        </label>
                        <label class="custom_checkbox me-2 mb15">
                          <input type="checkbox">
                          <span class="checkmark style2"></span>
                        </label>
                        <label class="custom_checkbox me-2 mb15">
                          <input type="checkbox">
                          <span class="checkmark style3"></span>
                        </label>
                        <label class="custom_checkbox me-2 mb15">
                          <input type="checkbox">
                          <span class="checkmark style4"></span>
                        </label>
                        <label class="custom_checkbox me-2 mb15">
                          <input type="checkbox">
                          <span class="checkmark style5"></span>
                        </label>
                        <label class="custom_checkbox mb15">
                          <input type="checkbox">
                          <span class="checkmark style6"></span>
                        </label>
                      </div>
                    </div>
                    <div class="enable_disable_btns d-grid mt50">
                      <a class="btn btn1 btn-thm mb10" href="javascript:void(0)">View Result</a>
                      <a class="btn btn2" href="javascript:void(0)">Cancel</a>
                    </div>
                  </div>
                </div>
              </li>
            </ul>
          </div>
        </div>
        
        <div class="row mt15">
         <?php
            if (count($shops) > 0) {
               $products = $auth->sqlSelect('SELECT DISTINCT product FROM tbl_product_shop WHERE shop IN('.implode(',', $shops).') AND status=1 ORDER BY RAND()');
               if ($products && $products->num_rows > 0) {
                  while ($product_id = $products->fetch_assoc()) {
                     $product = $auth->getData(false,'tbl_product',array('product'=>$product_id["product"],'status'=>1));
                     if ($product === false) {
                       continue;
                     }
                     $subCat = $auth->getData(false,'tbl_category',array('id'=>$product["sub_cat"]));
                     $cat = $auth->getData(false,'tbl_category',array('id'=>$subCat["parent"]));
                     $pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"],0)->fetch_assoc()["input_value"];
                     $get_shop = $auth->getData('shop','tbl_product_shop',array('product'=>$product["product"]));
                     $p_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
                     $p_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product["product"]));
                     if ($p_reviews !== false) {
                     $total = 0;
                     $rt_cnt = count($p_reviews);
                     foreach ($p_reviews as $rev) {
                       $total += $rev["rating"];
                       if ($rev["rating"] == 5) {
                         $five++;
                       }
                       if ($rev["rating"] == 4) {
                         $four++;
                       }
                       if ($rev["rating"] == 3) {
                         $three++;
                       }
                       if ($rev["rating"] == 2) {
                         $two++;
                       }
                       if ($rev["rating"] == 1) {
                         $one++;
                       }
                     }
                     $p_rating = round($total/$rt_cnt);
                     }
         ?>
         <div class="col-sm-6 col-lg-4 col-xl-3 p0 pl15-520">
           <div class="shop_item bdr1">
             <div class="thumb pb30">
               <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>">
                 <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/product/'.$pimg); ?>" alt="<?php echo $product["name"]; ?>">
               </a>
               <div class="thumb_info">
                <input type="hidden" hidden class="input-id" sid="<?php echo str_replace('SHP-', '', $get_shop); ?>" pid="<?php echo str_replace('PID-','',$product["product"]) ?>">
                 <ul class="mb0">
                   <li class="wish-btn"><a href="javascript:void(0)"><span class="flaticon-heart"></span></a></li>
                   <li><a href="javascript:void(0)"><span class="flaticon-show"></span></a></li>
                   <li class="cart-btn"><a href="javascript:void(0)"><span class="fa fa-shopping-cart"></span></a></li>
                 </ul>
               </div>
               <div class="shop_item_cart_btn d-grid" style="margin-bottom:-30px;">
                 <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>" class="btn btn-thm">Buy Now</a>
               </div>
             </div>
             <div class="details">
               <!-- <div class="sub_title mt15">
                  <?php echo $auth->getData('name','tbl_category',array('id'=>$product["sub_cat"])); ?>
               </div> -->
               <div class="title"><a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>"><?php echo $product["name"]; ?></a></div>
               <div class="review d-flex">
                 <ul class="mb0 me-2">
                   <?php
                      for ($i=1; $i <= 5; $i++) {
                        if ($i <= $p_rating) {
                    ?>
                    <li class="list-inline-item"><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                    <?php
                        } else {
                    ?>
                    <li class="list-inline-item"><a href="javascript:void(0)"><i class="fal fa-star"></i></a></li>
                    <?php
                        }
                      }
                   ?>
                 </ul>
                 <div class="review_count"><a href="javascript:void(0)"><?php echo $rt_cnt; ?>&nbsp;review(s)</a></div>
               </div>
               <div class="si_footer">
                 <div class="price">
                     <?php echo $auth->naira($product["price"]); ?> 
                     <?php if ($product["old_price"] != 0) { ?>
                     <small><del><?php echo $auth->naira($product["old_price"]); ?></del></small>
                     <?php } ?>
                  </div>
               </div>
             </div>
           </div>
         </div>
         <?php
            }
            } else {
         ?>
         <div class="ui_kit_message_box">
            <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> No products were found for this business.
               <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
            </div>
         </div>
         <?php
               }
            } else {
         ?>
         <div class="ui_kit_message_box">
            <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> No products were found for this business.
               <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
            </div>
         </div>
         <?php } ?>
          
        </div>
        <!-- <div class="row">
          <div class="col-lg-12">
            <div class="mbp_pagination mt30 text-center">
              <ul class="page_navigation">
                <li class="page-item">
                  <a class="page-link" href="javascript:void(0)" tabindex="-1" aria-disabled="true"> <span class="fas fa-angle-left"></span></a>
                </li>
                <li class="page-item"><a class="page-link" href="javascript:void(0)">1</a></li>
                <li class="page-item active" aria-current="page">
                  <a class="page-link" href="javascript:void(0)">2 <span class="sr-only">(current)</span></a>
                </li>
                <li class="page-item"><a class="page-link" href="javascript:void(0)">3</a></li>
                <li class="page-item"><a class="page-link" href="javascript:void(0)">4</a></li>
                <li class="page-item"><a class="page-link" href="javascript:void(0)">5</a></li>
                <li class="page-item"><a class="page-link" href="javascript:void(0)">...</a></li>
                <li class="page-item"><a class="page-link" href="javascript:void(0)">20</a></li>
                <li class="page-item">
                  <a class="page-link" href="javascript:void(0)"><span class="fas fa-angle-right"></span></a>
                </li>
              </ul>
              <p class="mt20 pagination_page_count text-center">1 – 20 of 300+ properties found</p>
            </div>
          </div>
        </div> -->
      </div>

    </div>
  </section>

<?php
   require_once'inc/footer.php';
?>