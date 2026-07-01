<?php
   require_once'asset/php/SEO.php';
   $seo_helper_temp = new SEO();
   
   $seo_data = [
       'title' => 'About Us - Mubbi',
       'description' => 'Learn about Mubbi - Your Digital Marketplace connecting sellers and buyers. Our mission to create a seamless online shopping experience.',
       'keywords' => 'about Mubbi, about us, digital marketplace, online shopping platform',
       'url' => $seo_helper_temp->generate_url('about-us'),
       'canonical' => $seo_helper_temp->generate_url('about-us'),
       'type' => 'website',
       'noindex' => false
   ];

require_once'inc/header.php';
?>
<div class="wrapper">
  <div class="preloader"></div>
  <?php
  require_once'inc/nav.php';
  ?>
  
  <!-- Inner Page Breadcrumb -->
  <section class="inner_page_breadcrumb style2">
    <div class="container">
      <div class="row">
        <div class="col-xl-6">
          <div class="breadcrumb_content">
            <h2 class="breadcrumb_title">About Us: Mission & Vision</h2>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a>About Us</a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>
  
  <!-- About Us & Team -->
  <section class="our-team pt0 pb40">
    <div class="container">
      <div class="row">
        <div class="col-xl-10 m-auto pt30">
          <div class="main-title">
            <h2>About Mubbi</h2>
          </div>
          <div class="about_us_content mb30 mt15">
            <h4 class="title">Mubbi is an online market designed to connect communities without delimitation to any particular market sector.</h4>
            <p>At Mubbi, we create pathways to connect millions of buyers and sellers, no matter the kind of products/services offered. We are enabled by the community and powered by technology.</p>
            <p>Mubbi provides a complete e-commerce platform that enables users carryout commerce activities. Among other features, this platform includes a range of tools for traders to build and customize their physical stores to online stores/e-shop, manage products, inventory, payments, fulfillment, business operations, marketing and advertising, and engage with existing and potential customers; making it easy for everyone to do business anywhere.</p>
            <p>Our all-in-one approach takes care of all commerce intermediary processes from marketing of products/services, payments, secure transactions and delivery. It is an efficient platform for entry by sellers, regardless of size or geographic location to grow their business and reach new customers. For buyers, it is a platform to explore unparalleled selection at great value, with the unique inventory provided.</p>
          </div>
          <div class="row mb45">
            <div class="col-lg-6">
              <div class="aboutus_mission_vision">
                <h4 class="title">Our Mission</h4>
                <p>To ameliorate traditional practices in commerce, trade and exchange through setup of e-shops/e-offices where business owners and traders can market their products to larger audiences, as well as buy and sell anywhere, for greater productivity.</p>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="aboutus_mission_vision">
                <h4 class="title">Our Vision</h4>
                <p>We envision a healthy ecosystem spanning for decades of harmonious coexistence with our customers and clients alike, in mutual growth.</p>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-10 m-auto pt60 bdrt1">
          <div class="main-title">
            <h2>We Reached So Far</h2>
          </div>
          <div class="row mb30">
            <div class="col-sm-6 col-lg-3 text-center">
              <div class="funfact_one">
                <div class="details">
                  <ul>
                    <li class="list-inline-item"><div class="timer">120</div></li>
                    <li class="list-inline-item"><span>+</span></li>
                  </ul>
                  <h5>Businesses around the country</h5>
                </div>
              </div>
            </div>
            <div class="col-sm-6 col-lg-3 text-center">
              <div class="funfact_one">
                <div class="details">
                  <ul>
                    <li class="list-inline-item"><div class="timer">5</div></li>
                    <li class="list-inline-item"><span>K</span></li>
                  </ul>
                  <h5>Products sold till date</h5>
                </div>
              </div>
            </div>
            <div class="col-sm-6 col-lg-3 text-center">
              <div class="funfact_one">
                <div class="details">
                  <ul>
                    <li class="list-inline-item"><div class="timer">20</div></li>
                    <li class="list-inline-item"><span>K</span></li>
                  </ul>
                  <h5>Registered users</h5>
                </div>
              </div>
            </div>
            <div class="col-sm-6 col-lg-3 text-center">
              <div class="funfact_one">
                <div class="details">
                  <ul>
                    <li class="list-inline-item"><div class="timer">300</div></li>
                    <li class="list-inline-item"><span>+</span></li>
                  </ul>
                  <h5>Shops available for shopping</h5>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- <div class="col-xl-10 m-auto pt60 bdrt1">
          <div class="main-title">
            <h2>Meet Our Leaders</h2>
          </div>
          <div class="row">
            
            <div class="col-lg-3"></div>
            <div class="col-sm-6 col-lg-6">
              <div class="team_member">
                <div class="thumb">
                  <img class="img-fluid" src="<?php echo $auth->generate_url('asset/images/team/1.jpg'); ?>" alt="1.jpg">
                  <div class="overylay">
                    <ul class="social_icon text-center">
                      <li class="list-inline-item"><a href="#"><i class="fab fa-facebook"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-twitter"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-instagram"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-linkedin-in"></i></a></li>
                    </ul>
                  </div>
                </div>
                <div class="details text-center">
                  <h4>Mr. Collins</h4>
                  <p>CEO Founder</p>
                </div>
              </div>
            </div>
            
            <div class="col-lg-3"></div>
            <div class="col-sm-6 col-lg-3">
              <div class="team_member">
                <div class="thumb">
                  <img class="img-fluid" src="<?php echo $auth->generate_url('asset/images/team/2.jpg'); ?>" alt="2.jpg">
                  <div class="overylay">
                    <ul class="social_icon text-center">
                      <li class="list-inline-item"><a href="#"><i class="fab fa-facebook"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-twitter"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-instagram"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-linkedin-in"></i></a></li>
                    </ul>
                  </div>
                </div>
                <div class="details text-center">
                  <h4>Mr. Ugo</h4>
                  <p>CEO Founder</p>
                </div>
              </div>
            </div>
            <div class="col-sm-6 col-lg-3">
              <div class="team_member">
                <div class="thumb">
                  <img class="img-fluid" src="<?php echo $auth->generate_url('asset/images/team/3.jpg'); ?>" alt="3.jpg">
                  <div class="overylay">
                    <ul class="social_icon text-center">
                      <li class="list-inline-item"><a href="#"><i class="fab fa-facebook"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-twitter"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-instagram"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-linkedin-in"></i></a></li>
                    </ul>
                  </div>
                </div>
                <div class="details text-center">
                  <h4>Mr. John</h4>
                  <p>CEO Founder</p>
                </div>
              </div>
            </div>
            <div class="col-sm-6 col-lg-3">
              <div class="team_member">
                <div class="thumb">
                  <img class="img-fluid" src="<?php echo $auth->generate_url('asset/images/team/4.jpg'); ?>" alt="4.jpg">
                  <div class="overylay">
                    <ul class="social_icon text-center">
                      <li class="list-inline-item"><a href="#"><i class="fab fa-facebook"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-twitter"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-instagram"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-linkedin-in"></i></a></li>
                    </ul>
                  </div>
                </div>
                <div class="details text-center">
                  <h4>Mr. Alex</h4>
                  <p>CEO Founder</p>
                </div>
              </div>
            </div>
            <div class="col-sm-6 col-lg-3">
              <div class="team_member">
                <div class="thumb">
                  <img class="img-fluid" src="<?php echo $auth->generate_url('asset/images/team/4.jpg'); ?>" alt="4.jpg">
                  <div class="overylay">
                    <ul class="social_icon text-center">
                      <li class="list-inline-item"><a href="#"><i class="fab fa-facebook"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-twitter"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-instagram"></i></a></li>
                      <li class="list-inline-item"><a href="#"><i class="fab fa-linkedin-in"></i></a></li>
                    </ul>
                  </div>
                </div>
                <div class="details text-center">
                  <h4>Mr. Wisdom</h4>
                  <p>CEO Founder</p>
                </div>
              </div>
            </div>
          </div>
        </div> -->
      </div>
      
      <div class="row mt60">
        <div class="col-xl-10 m-auto pt60 bdrt1">
          <div class="main-title">
            <h2>Why Use Our Services</h2>
          </div>
        </div>
        <div class="col-xl-10 m-auto">
          <div class="row">
            <div class="col-sm-6 col-md-4">
              <div class="icon_boxes about_style text-center">
                <div class="icon">
                  <span class="flaticon-shield"></span>
                </div>
                <div class="details">
                  <h4 class="title">Trusted Security</h4>
                  <br>
                  <p class="para">Our services are highly secured.</p>
                </div>
              </div>
            </div>
            <div class="col-sm-6 col-md-4">
              <div class="icon_boxes about_style text-center">
                <div class="icon">
                  <span class="flaticon-headphones"></span>
                </div>
                <div class="details">
                  <h4 class="title">Online Support</h4>
                  <br>
                  <p class="para">12 hours a day, 6 days a week</p>
                </div>
              </div>
            </div>
            <div class="col-sm-6 col-md-4">
              <div class="icon_boxes about_style text-center">
                <div class="icon">
                  <span class="flaticon-credit-card"></span>
                </div>
                <div class="details">
                  <h4 class="title">Flexible Payment</h4>
                  <br>
                  <p class="para">Pay with Multiple Payment Methods</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  
  <!-- Our Testimonials -->
  <section class="our-testimonial bgc-gmart-gray" hidden>
    <div class="container">
      <div class="row justify-content-center">
        <div class="col">
          <div class="main-title text-center">
            <p>The review are in</p>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-12">
          <div class="zmart_testimonial_slider swiper mySwiper">
            <div class="swiper-wrapper">
              <div class="swiper-slide">
                <div class="zmart_testimonial1">
                  <div class="review mb30 text-center">
                    <ul>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                    </ul>
                  </div>
                  <div class="testimonial_contents text-center">
                    <p class="main_title">Sallum dictum felis eu pede mollis pretium. Integer tincidunt. Cras dapibus. Vivamus elementum semper nisi. Aenean vulputate eleifend tellus. Aenean leo ligula, porttitor eu lorem dolor ipsum.</p>
                    <p class="author">Ali Tufan</p>
                    <p class="author_post">Fashion Designer</p>
                  </div>
                </div>
              </div>
              <div class="swiper-slide">
                <div class="zmart_testimonial1">
                  <div class="review mb30 text-center">
                    <ul>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                    </ul>
                  </div>
                  <div class="testimonial_contents text-center">
                    <p class="main_title">Sallum dictum felis eu pede mollis pretium. Integer tincidunt. Cras dapibus. Vivamus elementum semper nisi. Aenean vulputate eleifend tellus. Aenean leo ligula, porttitor eu lorem dolor ipsum.</p>
                    <p class="author">Ali Tufan</p>
                    <p class="author_post">Fashion Designer</p>
                  </div>
                </div>
              </div>
              <div class="swiper-slide">
                <div class="zmart_testimonial1">
                  <div class="review mb30 text-center">
                    <ul>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                      <li class="list-inline-item"><a href="#"><span class="fas fa-star"></span></a></li>
                    </ul>
                  </div>
                  <div class="testimonial_contents text-center">
                    <p class="main_title">Sallum dictum felis eu pede mollis pretium. Integer tincidunt. Cras dapibus. Vivamus elementum semper nisi. Aenean vulputate eleifend tellus. Aenean leo ligula, porttitor eu lorem dolor ipsum.</p>
                    <p class="author">Ali Tufan</p>
                    <p class="author_post">Fashion Designer</p>
                  </div>
                </div>
              </div>
            </div>
            <div class="swiper-button-next"><span class="fas fa-chevron-right"></span></div>
            <div class="swiper-button-prev"><span class="fas fa-chevron-left"></span></div>
            <div class="zmart_testimonial_slider d-flex justify-content-center">
              <div class="slideactive">1</div>
              <!-- <div class="slidetotal">3</div> -->
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <div class="bdrt1"></div>
  <?php
  require_once'inc/footer.php';
  ?>