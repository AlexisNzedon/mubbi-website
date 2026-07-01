<?php
  require_once'inc/header.php';
?>
<div class="wrapper">
	<div class="preloader"></div>

  <!-- header middle -->
  <?php
    $sidebar_inv = 'active';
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
						<div class="col-xl-12">
              <div class="account_user_deails pl40 pl0-lg">
                <h2 class="title mb30">Invoice</h2>
                <div class="order_table table-responsive">
                  <table class="table">
                    <thead class="table-light">
                      <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Product</th>
                        <th scope="col">Date</th>
                        <th scope="col">Amount</th>
                        <th scope="col">Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <!--<tr>-->
                      <!--  <th scope="row">#1923</th>-->
                      <!--  <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>-->
                      <!--  <td>Aug 15, 2020</td>-->
                      <!--  <td>$56.00</td>-->
                      <!--  <td class="status"><span class="style1">Delivered</span></td>-->
                      <!--</tr>-->
                      <!--<tr>-->
                      <!--  <th scope="row">#1923</th>-->
                      <!--  <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>-->
                      <!--  <td>Aug 15, 2020</td>-->
                      <!--  <td>$56.00</td>-->
                      <!--  <td class="status"><span class="style2">Cancel</span></td>-->
                      <!--</tr>-->
                      <!--<tr>-->
                      <!--  <th scope="row">#1923</th>-->
                      <!--  <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>-->
                      <!--  <td>Aug 15, 2020</td>-->
                      <!--  <td>$56.00</td>-->
                      <!--  <td class="status"><span class="style3">In Progress</span></td>-->
                      <!--</tr>-->
                      <!--<tr>-->
                      <!--  <th scope="row">#1923</th>-->
                      <!--  <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>-->
                      <!--  <td>Aug 15, 2020</td>-->
                      <!--  <td>$56.00</td>-->
                      <!--  <td class="status"><span class="style1">Delivered</span></td>-->
                      <!--</tr>-->
                      <!--<tr>-->
                      <!--  <th scope="row">#1923</th>-->
                      <!--  <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>-->
                      <!--  <td>Aug 15, 2020</td>-->
                      <!--  <td>$56.00</td>-->
                      <!--  <td class="status"><span class="style2">Cancel</span></td>-->
                      <!--</tr>-->
                      <!--<tr>-->
                      <!--  <th scope="row">#1923</th>-->
                      <!--  <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>-->
                      <!--  <td>Aug 15, 2020</td>-->
                      <!--  <td>$56.00</td>-->
                      <!--  <td class="status"><span class="style3">In Progress</span></td>-->
                      <!--</tr>-->
                    </tbody>
                  </table>
                </div>
                
              </div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
  
  <?php require_once'inc/footer.php'; ?>