	<!-- Custom Shop Category List Menu -->
	<section class="p0 bb1 dn-992">
	<div class="container">
	  <div class="row">
	    <div class="col-lg-12">
	      <div class="custom_shop_category_nav_list_menu home6_style d-flex justify-content-between">
	        <ul class="mb0" style="display: flex; overflow-x: auto; white-space: nowrap; max-width: 100%;">
	         <?php
    			$nav_cats = $auth->getData(true,'tbl_category',array('parent'=>0,'status'=>1));
    			if ($nav_cats !== false) {
    				foreach ($nav_cats as $c) {
    					$active = '';
    					if (isset($page_nav_cat) && $c["id"] == $page_nav_cat) {
    						$active = 'active';
    					}
	      	?>
	        	<li class="list-inline-item"><a class="<?php echo $active; ?>" href="<?php echo $auth->generate_url('category/'.$c["slug"]); ?>"><span class="<?php echo $c["icon"] ?> pe-2 vam"></span><?php echo $c["name"]; ?></a></li>
	        <?php
	        		}
	    		}
	        ?>
	        </ul>
	      </div>
	    </div>
	  </div>
	</div>
	</section>