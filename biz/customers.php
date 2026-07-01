<?php
  require_once'inc/header.php';
?>
<div class="wrapper">

  <div class="preloader"></div>

  <?php
    $nav_customers = ' active';
    $sidebar_customers = ' -is-active';
    require_once'inc/nav.php'; ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php require_once'inc/sidebar.php'; ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb50">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Customers</h2>
                <p class="para">Manage your customers who ordered from your business.</p>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="order_table table-responsive">
                  <table class="table">
                    <thead class="table-light">
                      <tr>
                        <th scope="col">Customer</th>
                        <th scope="col">Phone Number</th>
                        <th scope="col">Total orders</th>
                        <th scope="col">Notes</th>
                        <th scope="col">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <!-- <tr>
                        <td>
                          <div class="d-flex customer_info">
                            <div class="flex-shrink-0 posr">
                              <img onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/avatar.webp'); ?>'" src="../../asset/images/team/customer1.png" alt="customer1.png">
                              <span class="active_status active"></span>
                            </div>
                            <div class="flex-grow-1 ms-3">
                              <h5 class="mb0">Cameron Williamson</h5>
                              <a class="heading-color" href="#">creativelayers088@gmail.com</a>
                            </div>
                          </div>
                        </td>
                        <td>(704) 555-0127</td>
                        <td>20</td>
                        <td>short note</td>
                        <td class="editing_list align-middle">
                          <ul>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit" data-bs-original-title="View" aria-label="View"><span class="flaticon-pencil"></span></a>
                            </li>
                            <li class="list-inline-item mb-1">
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete" data-bs-original-title="Edit" aria-label="Edit"><span class="flaticon-delete"></span></a>
                            </li>
                          </ul>
                        </td>
                      </tr> -->
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
        
<?php
  require_once'inc/footer.php';
?>