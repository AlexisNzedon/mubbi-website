<?php
  require_once'inc/header.php';
  $sidebar_supt = 'active';
  require_once'../inc/nav.php';
  require_once'../inc/nav-cat.php';
?>

<!-- Shop Hiddn SideBar -->
<div class="newticket-hidden-sbar" style="z-index:50000!important;">
   <div class="hsidebar-header">
      <div class="sidebar-close-icon"><span class="flaticon-close"></span></div>
      <h4 class="title">Create New Ticket</h4>
   </div>
   <div class="hsidebar-content">
      <div class="log_reg_form sidebar_area" style="padding:20px;">
         <div class="login_form">
            <form id="ticketForm">
              <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
              <p class="mb20">
                Note: Special characters are not allowed.
                <br>
                Fields with <span class="text-thm3">*</span> are required.
              </p>

               <div class="form-group mb5">
                  <label class="form-label">Subject <span class="text-thm3">*</span></label>
                  <input type="text" name="sub" class="form-control" placeholder="Enter ticket subject" required>
               </div>

               <div class="ui_kit_textarea form-group mb5">
                  <label class="form-label">Message <span class="text-thm3">*</span></label>
                  <textarea name="msg" class="form-control form-control-lg mb5" rows="4" placeholder="Enter message here" required></textarea>
               </div>

               <button type="submit" class="btn btn-log btn-thm mt20">Submit Ticket &nbsp;<i class="fa fa-check-circle"></i></button>
            </form>
         </div>
      </div>
   </div>
</div>
<!--End Shop Hiddn SideBar -->

<div id="ticket-open" style="z-index:50000!important;position: absolute;">

</div>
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
              <div class="dashboard__content bgc-gmart-gray">
                <div class="row pb30">
                  <div class="col-lg-12">
                    <div class="dashboard_title_area">
                      <h2>Support Tickets</h2>
                      <p class="para">Create support tickets to report a bug or to solve account related issues and we will assist you as soon as possible.</p>
                    </div>
                  </div>
                </div>
                <div class="row">
                  <div class="col-xl-12">
                    <div class="dashboard_product_list account_user_deails">
                      <div class="row d-block d-sm-flex justify-content-center justify-content-sm-between">
                        <div class="col-12">
                          <div class="dashboard_page_add_listing text-center text-sm-end mb30 mb15-520">
                            <a href="#" class="btn btn-order btn-lg btn-thm newticket-filter-btn"><i class="fas fa-plus-circle"></i>&nbsp; New Ticket</a>
                          </div>
                        </div>
                      </div>
                      <div id="ticket-table" class="order_table table-responsive">
                        <table class="table">
                          <thead class="table-light">
                            <tr>
                              <th scope="col">Created</th>
                              <th scope="col">ID</th>
                              <th scope="col">Subject</th>
                              <th scope="col">Message</th>
                              <th scope="col">Action</th>
                              <th scope="col">Status</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php
                              $tickets = $authed->getData('table','tbl_support WHERE user="'.$user_data["unique_id"].'" ORDER BY status ASC, created DESC');
                              if ($tickets !== false) {
                                $tk = 0;
                                echo '<div class="accordion accordion-flush" id="accordionFlushExample">';
                                foreach ($tickets as $ticket) {
                                  $st = 'style1';
                                  $tk++;
                                  $tkid = str_replace('TID-','', $ticket["ticket"]);
                                  if($ticket["status"] == 1){$st='style4';}
                                  if($ticket["status"] == 2){$st='style3';}
                                  if($ticket["status"] == 3){$st='style2';}
                                  $msg_data = json_decode($ticket["message"],true);
                              ?>
                            <tr>
                              <td><?php echo $authed->getDateTime($ticket["created"],'unix'); ?></td>
                              <td scope="row">
                                <?php echo $tkid; ?>
                              </td>
                              <td>
                                <?php echo $ticket["subject"] ?> 
                                <span class="badge badge-danger"></span>
                              </td>
                              <td class="status">
                                <span style="display:inline-block;" class="style1 text-center">
                                  <?php
                                    if ($ticket["is_read"] == 1) {
                                      echo 'New Message';
                                    }
                                    if ($ticket["is_read"] == 0) {
                                      echo 'All Read';
                                    }
                                  ?>
                                </span>
                              </td>
                              <td class="editing_list align-middle">
                                <ul>
                                  <?php if($ticket["status"] == 1 || $ticket["status"] == 0){ ?>
                                    <li class="list-inline-item mb-1 openTicket" name="<?php echo $tkid; ?>" img="<?php echo $user_data["photo"]; ?>">
                                      <a href="#" title="Open ticket"><span class="flaticon-mail-inbox-app"></span></a>
                                    </li>
                                    <li class="list-inline-item mb-1 closeTicket" name="<?php echo $tkid; ?>">
                                      <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Close ticket" data-bs-original-title="Close ticket" aria-label="Close ticket"><span class="flaticon-close"></span></a>
                                    </li>
                                  <?php } ?>
                                </ul>
                              </td>
                              <td class="status" style="padding-right:10px;">
                                <span class="<?php echo $st; ?>">
                                  <?php
                                    switch ($ticket["status"]) {
                                      case 0:
                                        echo 'Pending';
                                        break;
                                      case 1:
                                        echo 'Active';
                                        break;
                                        case 2:
                                        echo 'Closed';
                                        break;
                                        case 3:
                                        echo 'Closed';
                                        break;
                                      default:
                                        break;
                                    }
                                  ?>
                                </span>
                              </td>
                            </tr>
                            <?php
                                }
                              } else {
                            ?>
                            <tr>
                              <td colspan="5">
                                <div class="ui_kit_message_box">
                                  <div class="alert alert-dismissible fade show bgc-alice-blue" role="alert" style="height:auto;">
                                    No support tickets found, click the [ New Ticket ] button above to create a ticket.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                                  </div>
                                </div>
                              </td>
                            </tr>
                            <?php } ?>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
  
  <?php require_once'inc/footer.php'; ?>