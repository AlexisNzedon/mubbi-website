<?php
  $kw = urlencode($_GET['kw']);
  $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
  require_once'inc/header.php';
?>
<div class="wrapper">
   <div class="preloader"></div>

   <?php
      require_once'inc/nav.php';

      require_once'inc/nav-cat.php';
   ?>
  
  <!-- Inner Page Breadcrumb -->
  <section class="inner_page_breadcrumb">
    <div class="container">
      <div class="row">
        <div class="col-xl-6">
          <div class="breadcrumb_content">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item"><a>Search</a></li>
              <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('search/'.$kw); ?>"><?php echo ucwords($kw); ?></a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="our-listing pt10">
    <div class="container">
      <div class="row">
        <div class="col-lg-12">
          <div class="main-title bb1 pb10">
            <h2 class="title">You searched for: <?php echo ucwords(str_replace('_', ' ', $kw)); ?></h2>
            <p>Showing results for your search below...</p>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-6 col-md-7 col-lg-6">
          <div class="filter_components" >
            <ul class="mb0 align-items-center text-start">
              <li class="d-md-inline-block me-2 mb-4">
                <div class="custom_dropdown_widget">
                  <div class="drop_btn2"><span class="flaticon-pin me-2"></span>Location <i class="fa fa-angle-down"></i></div>
                  <div class="drop_content2 pb20 text-start">
                    <div class="blog_search_widget mb15">
                      <div class="input-group">
                      <input type="text" id="location-search" class="form-control mb15" placeholder="Search" aria-label="Search">
                      </div>
                    </div>
                    <div id="location-results" class="sidebar_widget_checkbox" style="max-height: 30vh; overflow-y: auto;">
                      <div class="ui_kit_checkbox mb15">
                      <label class="custom_checkbox">Anambra <span class="float-end">1</span>
                        <input type="checkbox">
                        <span class="checkmark"></span>
                      </label>
                      </div>
                    </div>
                    <script>
                      let statesCache = null;
                      let locationSearchTimeout;

                      function renderStates(states) {
                        let html = '';
                        states.forEach(function(state) {
                          html += `
                            <div class="ui_kit_checkbox mb15">
                              <label class="custom_checkbox">${state.name}
                                <input type="checkbox" value="${state.name}">
                                <span class="checkmark"></span>
                              </label>
                            </div>
                          `;
                        });
                        document.getElementById('location-results').innerHTML = html;
                      }

                      function fetchStatesAndRender(callback) {
                        if (statesCache) {
                          callback(statesCache);
                          return;
                        }
                        fetch('https://nigerian-states-and-lga.vercel.app')
                          .then(response => response.json())
                          .then(states => {
                            statesCache = states;
                            callback(statesCache);
                          });
                      }

                      document.getElementById('location-search').addEventListener('input', function() {
                        clearTimeout(locationSearchTimeout);
                        const query = this.value.trim().toLowerCase();
                        locationSearchTimeout = setTimeout(function() {
                          fetchStatesAndRender(function(states) {
                            if (query.length === 0) {
                              renderStates(states);
                            } else {
                              let filtered = states.filter(state => state.name.toLowerCase().includes(query));
                              if (filtered.length > 0) {
                                renderStates(filtered);
                              } else {
                                document.getElementById('location-results').innerHTML = '<div class="mb15">No locations found.</div>';
                              }
                            }
                          });
                        }, 500);
                      });

                      // Initial load: show all states
                      window.addEventListener('DOMContentLoaded', function() {
                        fetchStatesAndRender(renderStates);
                      });
                    </script>
                    <div class="enable_disable_btns d-grid mt25">
                      <a class="btn btn1 btn-thm mb10" href="javascript:void(0)">Apply filter</a>
                    </div>
                  </div>
                </div>
              </li>
            </ul>
          </div>
        </div>
        
        <div class="row">
          <?php
            $businesses = $auth->searchBusinesses($kw,$page,10);
            
            if ($businesses["results"] !== false) {
              
              foreach ($businesses["results"] as $business) {
                $bid = $business["business"];
                
                $biz = $auth->getData(false,'tbl_business',array('business'=>$bid,'status'=>1));
                if ($biz === false) {
                  continue;
                }
                  $biz_shops = $auth->getData(true,'tbl_shop',array('business'=>$biz["business"]));
                  $b_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
                  $b_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$biz["business"]));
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
          <div class="col-md-6 col-xl-3 col-lg-4 pl15-520">
            <div class="vendor_grid">
               <div class="thumb">
                <a href="<?php echo $auth->generate_url('business/'.$biz["slug"].'/1/'.urlencode($kw)); ?>">
                  <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/business/'.$biz['logo']); ?>" alt="Business Image">
                </a>
               </div>
               <div class="details">
                 <h5 class="title"><?php echo $biz["name"]; ?></h5>
                 <div class="flex-grow-1 mb15">
                   <div class="d-block d-md-flex">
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
                         </ul>
                       </div>
                     </div>
                     <h6 class="sub_title"><?php echo $rt_cnt; ?>&nbsp;review(s)</h6>
                   </div>
                 </div>
                 <div class="vendor_address mb10">
                   <ul class="mb0">
                      <?php if($biz["description"] != ''){  ?>
                         <li class="mb-2"><span class="fa fa-cog"></span>&nbsp; 
                            <a href="<?php echo $auth->generate_url('business/'.$biz["slug"].'/1/'.urlencode($kw)); ?>">
                               <?php echo $auth->truncateString($biz["description"]); ?>
                            </a>
                         </li>
                      <?php } ?>
                      <?php if($biz_shops !== false){ ?>
                      <li style="overflow:hidden;max-height:120px;">
                         <span class="fa fa-location-dot"></span>&nbsp; 
                         <a href="<?php echo $auth->generate_url('business/'.$biz["slug"].'/1/'.urlencode($kw)); ?>">
                            <?php
                               foreach ($biz_shops as $_shp) {
                                  echo '<span style="border:1px solid #eaeaea;border-radius:30px;padding:2px 5px;margin:2px;font-size:14px;">'.$_shp["lga"].' '.$_shp["state"].'</span>';
                               }
                            ?>
                         </a>
                      </li>
                      <?php } ?>
                   </ul>
                </div>
                <div class="d-grid">
                  <a class="btn btn-gray" href="<?php echo $auth->generate_url('business/'.$biz["slug"].'/1/'.urlencode($kw)); ?>">Visit Store</a>
                </div>
               </div>
            </div>
          </div>
          <?php
              }
            } else {
              echo '<p class="text-center fz16">No results were found.</p>';
            }
          ?>
        </div>
        <div class="row">
          <div class="col-lg-12">
            <?php
              if ($businesses['total_pages'] > 0) {
            ?>
            <div class="mbp_pagination mt30 text-center">
              <ul class="page_navigation">
                <?php
                  if ($page > 1) {
                ?>
                <li class="page-item">
                  <a class="page-link" href="<?php echo $auth->generate_url("search/$kw/".($page-1)); ?>"> <span class="fas fa-angle-left"></span></a>
                </li>
                <?php
                  }
                  for ($i = 1; $i <= $businesses['total_pages']; $i++) {
                ?>
                <li class="page-item <?php echo $i==$page?"active":''; ?>"><a class="page-link" href="<?php echo $auth->generate_url("search/$kw/$i"); ?>"><?php echo $i; ?></a></li>
                <?php
                  }
                  if ($page < $businesses["total_pages"]) {
                ?>
                <li class="page-item">
                  <a class="page-link" href="<?php echo $auth->generate_url("search/$kw/".($page+1)); ?>"><span class="fas fa-angle-right"></span></a>
                </li>
                <?php } ?>
              </ul>
              <p class="mt20 pagination_page_count text-center">1 – <?php echo $businesses["total"]<$businesses["limit"]?$businesses["total"]:$businesses["limit"]; ?> of <?php echo $businesses["total"]; ?> results found</p>
            </div>
            <?php
              }
            ?>
          </div>
        </div>
      </div>
    </div>
  </section>

<?php
   require_once'inc/footer.php';
?>