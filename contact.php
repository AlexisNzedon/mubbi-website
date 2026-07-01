<?php
   require_once'asset/php/SEO.php';
   $seo_helper_temp = new SEO();
   
   $seo_data = [
       'title' => 'Contact Us - Mubbi',
       'description' => 'Get in touch with Mubbi. Contact our support team for assistance with your orders, business inquiries, or general questions.',
       'keywords' => 'contact Mubbi, support, customer service, help',
       'url' => $seo_helper_temp->generate_url('contact-us'),
       'canonical' => $seo_helper_temp->generate_url('contact-us'),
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
            <h2 class="breadcrumb_title">Send Us A Message</h2>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a>Contact Us</a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Our Contact -->
  <section class="our-contact p0" hidden>
    <div class="container-fluid">
      <div class="row">
        <div class="h600" id="map-canvas"></div>
      </div>
    </div>
  </section>

  <!-- Our Contact -->
  <section class="our-contact pt55 pb30">
    <div class="container">
      <div class="row">
        <div class="col-lg-6">
          <div class="contact_page_content">
            <div class="main-title">
              <h2 class="mtitle">Get In Touch With Us Today</h2>
              <p>We would love to hear from you, send us a message if you have any questions and we will get back to you as soon as we can.</p>
            </div>
            <div class="contact_icon_box mt30">
              <div class="contact_iconbox d-flex mb30">
                <div class="icon"><span class="flaticon-phone-call"></span></div>
                <div class="details ms-4">
                  <h4 class="title">Monday - Saturday : 8am - 8pm</h4>
                  <a href="tel:07077222747">+(234) 070 7722 2747</a>
                </div>
              </div>
              <div class="contact_iconbox d-flex">
                <div class="icon"><span class="flaticon-email"></span></div>
                <div class="details ms-4">
                  <h4 class="title">Need help with your account?</h4>
                  <a href="mailto:contact@mubbi.com.ng">contact@mubbi.com.ng</a>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="form_grid">
            <div class="wrapper">
              <form class="contact_form" id="contactForm">
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group mb-4">
                      <label class="form-label">Name</label>
                      <input class="form-control" name="name" type="text" placeholder="Your name">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group mb-4">
                      <label class="form-label">Email</label>
                      <input class="form-control email" name="email" type="email" placeholder="Your e-mail address">
                    </div>
                  </div>
                  <div class="col-md-12">
                    <div class="form-group mb-4">
                      <label class="form-label">Subject</label>
                      <input class="form-control" name="subject" type="text" placeholder="Your topic">
                    </div>
                  </div>
                  <div class="col-sm-12">
                    <div class="form-group mb-4">
                      <label class="form-label">Message</label>
                      <textarea name="message" class="form-control" rows="8" placeholder="Write your message here"></textarea>
                    </div>
                    <div class="form-group mb0">
                      <button type="button" class="btn btn-thm">Send Message</button>
                    </div>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="row mt60 pt55 bdrt1" hidden>
        <div class="col-lg-6">
          <div class="main-title">
            <!-- <h2 class="mtitle">Visit Any Of Our Offices Across The Country</h2> -->
            <!-- <p>We welcome and look forward to your visit at any of our offices.</p> -->
          </div>
        </div>
        <div class="col-lg-6">
          <div class="row">
            <div class="col-md-12">
              <div class="location_lists">
                <div class="wrapper">
                  <h4 class="title">Head Office</h4>
                  <ul>
                    <li><a href="#">No. 24, EZENWAKA ESTATES ADJACENT CIHCOTEL HOTEL AWKA</a></li>
                    <li><a href="#">ANAMBRA STATE, NIGERIA.</a></li>
                    <li><a href="tel:07077222747">+(234) 070 7722 2747</a></li>
                    <li><a href="mailto:contact@mubbi.com.ng">contact@mubbi.com.ng</a></li>
                  </ul>
                  <!-- <a href="#" class="locate_map_btn">See Map</a> -->
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <div class="bdrt1"></div>
  
  <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAAz77U5XQuEME6TpftaMdX0bBelQxXRlM&callback=initMap" async defer></script>
  <script>
    function initMap() {
        // Coordinates for the specific location
        var location = { lat: 6.219625325653941, lng: 7.067600144710876 };

        // Create a map centered at the location
        var map = new google.maps.Map(document.getElementById('map-canvas'), {
            zoom: 15,
            center: location
        });

        // Add a marker at the location
        var marker = new google.maps.Marker({
            position: location,
            map: map,
            animation: google.maps.Animation.DROP,
            title: 'No. 24, EZENWAKA ESTATES ADJACENT CIHCOTEL HOTEL AWKA ANAMBRA STATE, NIGERIA.'
        });
    }
  </script>
<?php
  require_once'inc/footer.php';
?>