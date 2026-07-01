<?php
   require_once'inc/header.php';
?>
<script type="text/javascript" src="<?php echo $setting->generate_url('asset/js/types.js'); ?>"></script>
<div class="wrapper">
	<div class="preloader"></div>

	<?php
		require_once'inc/nav.php';
	?>
  
  <!-- Inner Page Breadcrumb -->
  <section class="inner_page_breadcrumb">
    <div class="container">
      <div class="row">
        <div class="col-xl-6">
          <div class="breadcrumb_content">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a href="#">All Category</a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Listing Grid View -->
  <section class="our-listing explore-popular-category pt10">
    <div class="container">
      <div class="row">
        <div class="col-lg-12">
          <div class="main-title pb10">
            <h2 class="title">Shop By Category</h2>
            <p>Find popular businesses by browsing through all categories</p>
          </div>
        </div>
      </div>
      <div class="row">
      	<?php
    			$cats = $auth->getData(true,'tbl_category',array('parent'=>0));
    			if ($cats !== false) {
    				foreach ($cats as $cat) {
    					$subs = $auth->getData(true,'tbl_category',array('parent'=>$cat["id"]));
      	?>
      	<div class="col-md-6 col-xl-4">
          <div class="category_list_box">
            <h5 class="title"><a href="<?php echo $auth->generate_url('category/'.$cat["slug"]); ?>"><?php echo $cat["name"] ?></a></h5>
            <?php if($subs !== false){ ?>
            <ul class="mb5">
	        	<?php foreach($subs as $sub){ ?>
				<li><a href="<?php echo $auth->generate_url('category/'.$sub["slug"]); ?>"><?php echo $sub["name"]; ?></a></li>
				<?php } ?>
            </ul>
            <!-- <a class="shop_btn" href="page-shop-list-v4.html">View More</a> -->
            <div class="thumb"><img style="height:100px;width:auto;" src="<?php echo $auth->generate_url('asset/img/category/'.$cat["img"]); ?>" alt="<?php echo $cat["name"]; ?>"></div>
	        <?php } else { ?>
	        	<p>No sub items found for this category.</p>
	        <?php } ?>
          </div>
        </div>
        <?php
        		}
        	} else {
        ?>
        <div class="ui_kit_message_box">
              <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> No categories uploaded yet.
                 <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
              </div>
           </div>
	    <?php } ?>
      </div>
    </div>
  </section>

<?php
   require_once'inc/footer.php';
?>