<?php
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
            <h2 class="breadcrumb_title">Help Centre</h2>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a>Help Centre</a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>
  
  <!-- UI Accordions, Tabs & other elements -->
  <section class="our-ui-elements pt70">
    <div class="container">
      <div class="row">
        <div class="col-lg-6 offset-lg-3">
          <div class="search_widgets text-center">
            <h3 class="title">Help and Customer Service</h3>
            <div class="ui_kit_input search posr mt20 ps-0 ps-lg-3">
              <form>
                <div class="form-group">
                  <input type="text" class="form-control" placeholder="Enter a question, topic or keyword">
                </div>
                <div class="help_search_btn">
                  <button type="submit" class="btn search-btn"><span class="flaticon-search"></span></button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="row mt50">
        
        <div class="col-md-6 col-xl-4">
          <div class="help_support_box">
            <h4 class="title">Your Order</h4>
            <ul class="mb0">
              <li><a href="#">How to Place an Order</a></li>
              <li><a href="#">Checking Your Order Status</a></li>
              <li><a href="#">Finding Your Order Number</a></li>
              <li><a href="#">Cancelling or Editing an Order</a></li>
              <li><a href="#">Contact Us</a></li>
              <li><a href="#">Pre-Orders</a></li>
            </ul>
          </div>
        </div>
        
      </div>
    </div>
  </section>

  <div class="bdrt1"></div>

<?php
  require_once'inc/footer.php';
?>