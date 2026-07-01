<?php
  require_once'inc/header.php';
?>
<div class="wrapper">

  <div class="preloader"></div>

  <?php
    $nav_order = ' active';
    $sidebar_order = ' -is-active';
    require_once'inc/nav.php';
  ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php require_once'inc/sidebar.php'; ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb30">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>My Orders</h2>
                <p class="para">View and make payments and track progress of your orders.</p>
              </div>
            </div>
          </div>
          
          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="faq_according text-start">
                  <div class="accordion" id="accordionExample">
                    <div class="card">
                      <div class="card-header" id="headingOne">
                        <h2 class="mb-0">
                          <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"><i class="fa fa-cog"></i> ORDER GUIDE</button>
                        </h2>
                      </div>
                      <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                        <div class="card-body">
                          <div class="ui_page_heading mb30">
                            <h4 class="mb25 short_code_title">Action buttons</h4>
                            <p>In the order table below, these buttons help you manage each order.</p>
                            <ul class="order_list list-style-type-bullet">
                              <li style="list-style-type:none;">
                                <span style="font-size:20px;" class="flaticon-money-bag"></span> &nbsp; <a>Make Payment: Click this button to navigate to a page where you can see the payment details for the order you want to purchase. Each business payment information is accessible through this button.</a>
                              </li>
                              <li style="list-style-type:none;">
                                <span style="font-size:20px;" class="fas fa-gift"></span> &nbsp; <a>Confirm Delivery: Click this button to confirm the delivery of the item you order. You can still dispute the order within 15 days of delivery confirmation</a>
                              </li>
                              <li style="list-style-type:none;">
                                <span style="font-size:20px;" class="fas fa-close"></span> &nbsp; <a>Cancel Order: Click this button to cancel the purchase. (<b>NB:</b> you can only cancel orders that are yet to be paid or yet to be accepted by the seller)</a>
                              </li>
                            </ul>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div id="my-orders" class="order_table table-responsive">
                  <table class="table">
                    <thead class="table-light">
                      <tr>
                        <th scope="col">Order ID</th>
                        <th scope="col">Product</th>
                        <th scope="col">Business</th>
                        <th scope="col">Date</th>
                        <th scope="col">Total Amount</th>
                        <th scope="col">Shipping</th>
                        <th scope="col">Payment Method</th>
                        <th scope="col">Payment/Item Status</th>
                        <th scope="col">Shipping Address</th>
                        <th scope="col">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php $sql = $authed->getData("table","tbl_order where user='".$_SESSION["loggedUser"]['userID']."' and status<>3 and status<>5 and status<>4");if($sql){foreach($sql as $order){
                          $carts = $authed->getData("table","tbl_order_cart_item where order_id='".$order['order_id']."'");
                          if($order['pay_on_delivery'] == 0){
                            $stat = "<span>Bank Transfer</span>";
                          }else if($order['pay_on_delivery'] == 1){
                            $stat = "<span>Pay on delivery</span>";
                          }else{
                            $stat = "<span>Online Payment</span>";
                          }
                          if($order['status'] == 0){
                            $stat_pay = "<span style='display:inline-block;' class='style3 text-center'>Pending</span>";
                          }else if($order['status'] == 1){
                            $stat_pay = "<span style='display:inline-block;' class='style1 text-center'>Order Accepted</span>";
                          }else if($order['status'] == 2){
                            $stat_pay = "<span style='display:inline-block;' class='style4 text-center'>Delivered</span>";
                          }else{
                            $stat_pay = "<span style='display:inline-block;' class='style1 text-center'>Cancelled</span>";
                          }
                        ?>
                        <tr>
                          <th scope="row">#<?php echo str_replace("OID-","",$order['order_id']) ?></th>
                          <td>
                            <?php
                              foreach ($carts as $cart_id) {
                                $cart = $authed->getData(false,"tbl_cart",array("id"=>$cart_id['cart']));
                                $shop = $authed->getData(false,"tbl_shop",array("shop"=>$cart['shop']));
                                $biz = $authed->getData(false,"tbl_business",array("business"=>$shop['business']));
                              ?>
                                <a href="<?php echo $authed->generate_url('product/'.str_replace('PID-','',$authed->getData('product','tbl_product',array('product'=>$cart["product"])))) ?>">
                                  <?php echo $authed->getData('name','tbl_product',array('product'=>$cart["product"])).' : '; ?>
                                </a>
                              <?php } ?>
                          </td>
                          <td><a href="<?php echo $authed->generate_url('business/'.$biz['slug']) ?>"><?php echo $biz['name'] ?></a></td>
                          <td><?php echo $authed->getDate($order['created'],"unix") ?></td>
                          <td><span><?php echo $authed->naira($order['amt']); ?></span></td>
                          <td>
                            <div class="d-inline-flex align-items-center">
                              <span><?php echo $authed->naira($order['fees']); ?></span>
                              <?php if (!empty($order['fees']) && $order['status'] == 1 && $order['paid'] == 0) { ?>
                                <button class="btn btn-danger btn-sm ms-2 reject-shipping-fee" data-order="<?php echo str_replace("OID-","",$order['order_id']); ?>">Reject</button>
                              <?php } ?>
                            </div>
                          </td>
                          <td><?php echo $stat ?></td>
                          <td class="status"><?php echo $stat_pay ?></td>
                          <td><?php echo $order['address'] ?></td>
                          <td class="editing_list align-middle">
                            <ul>
                              <?php if($order['status'] == 1){ ?>
                              <li class="list-inline-item mb-1">
                                <a href="<?php echo $authed->generate_url('order-invoice') ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Make Payment" data-bs-original-title="Make Payment" aria-label="Make Payment"><span class="flaticon-money-bag"></span></a>
                              </li>
                              <?php }
                              if($order['status'] == 2){ ?>
                                <li class="list-inline-item mb-1">
                                  <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Confirm Delivery" data-bs-original-title="Confirm Delivery" aria-label="Confirm Delivery" name="<?php echo $order["order_id"]; ?>" id="confirmOrder"><span class="fas fa-gift"></span></a>
                                </li>
                              <?php }
                              if($order['status'] <> 0 && $order['status'] <> 4){ ?>
                              <li class="list-inline-item mb-1">
                                <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Open Dispute" data-bs-original-title="Open Dispute" aria-label="Open Dispute" name="<?php echo $order["order_id"]; ?>" id="disputeOrder"><span class="fas fa-exclamation-triangle"></span></a>
                              </li>
                              <?php }
                              if($order['status'] == 0 && $order['paid'] == 0){ ?>
                                <li class="list-inline-item mb-1">
                                  <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Cancel Order" data-bs-original-title="Cancel Order" aria-label="Cancel Order" name="<?php echo $order["order_id"]; ?>" id="cancelOrder"><span class="fas fa-close"></span></a>
                                </li>
                              <?php } ?>
                              <li class="list-inline-item mb-1">
                                <a href="#" data-bs-toggle="modal" title="Message seller" data-bs-target="#contactSellerModal" onclick="loadBusinessChat('<?php echo $order['order_id']; ?>')" data-bs-original-title="Message seller" aria-label="Message seller" name="<?php echo $order["order_id"]; ?>" id="msgSeller">
                                  <span class="fas fa-envelope"></span>
                                </a>
                              </li>
                            </ul>
                          </td>
                        </tr>
                      <?php }} ?>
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

<!-- Contact Seller Modal -->
<div class="sign_up_modal modal fade" id="contactSellerModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Contact Seller</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pb20">
        <div class="message_container mt20" id="chat-box">
          <?php if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) { ?>
            <div id="chat-content">
              <!-- Chat content will be loaded dynamically -->
            </div>
          <?php } else { ?>
            <div class="ui_kit_message_box">
              <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> You need to be logged in to message this business. 
                <a href="javascript:void(0)" class="btn btn-thm btn-sm contact-login-btn" data-bs-dismiss="modal" style="padding: 3px 8px; font-size: 12px;">Login to message</a>
              </div>
            </div>
          <?php } ?>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="shippingFeeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Shipping Fee Confirmation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="shippingFeeModalBody">
        <!-- Content set by JS -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-danger" id="confirmRejectShipping">Reject</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const contactSellerModal = document.getElementById('contactSellerModal');
    
    document.querySelectorAll('.contact-login-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            contactSellerModal.addEventListener('hidden.bs.modal', function handler() {
                contactSellerModal.removeEventListener('hidden.bs.modal', handler);
                document.querySelector('.signin-filter-btn').click();
            }, { once: true });
        });
    });
});

function loadBusinessChat(orderId) {
    const chatContent = document.getElementById('chat-content');
    if (!chatContent) return;

    // Make an AJAX call to get business details and chat history
    fetch('../../inc/ajax/get_order_business_chat.php?order_id=' + orderId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                chatContent.innerHTML = `
                    <div class="user_heading">
                        <div class="wrap">
                            <span class="contact-status ${data.status}"></span>
                            <img width="50px" height="50px" class="img-fluid mr10" 
                                onerror="this.onerror=null; this.src='${data.default_avatar}'" 
                                src="${data.business_logo}" alt="Business logo"/>
                            <div class="meta">
                                <h5 class="name">${data.business_name}</h5>
                                <p class="preview">${data.online_status}</p>
                            </div>
                        </div>
                    </div>
                    <div class="inbox_chatting_box">
                        <ul class="chatting_content">
                            ${data.chat_history}
                        </ul>
                    </div>
                    <div class="mi_text">
                        <div class="message_input">
                            <form onsubmit="return false;" class="row-cols-lg-auto g-3 align-items-center">
                                <textarea class="form-control" name="${data.business_id}" 
                                    placeholder="Type a Message" rows="4" id="message" 
                                    style="padding-right:100px!important;"></textarea>
                                <button class="btn biz-chat" img="${data.user_photo}" 
                                    id="${data.business_id}" type="button">Send</button>
                            </form>
                        </div>
                    </div>`;

                // Insert order details into message
                setTimeout(() => {
                    const messageInput = document.getElementById('message');
                    if (messageInput) {
                        //messageInput.value = "I would like to discuss Order #" + orderId.replace("OID-", "") + "\n";
                        messageInput.focus();
                    }
                }, 500);
            } else {
                chatContent.innerHTML = `
                    <div class="alert alert-danger">
                        ${data.message || 'Unable to load chat. Please try again.'}
                    </div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            chatContent.innerHTML = `
                <div class="alert alert-danger">
                    An error occurred while loading the chat. Please try again.
                </div>`;
        });
}
</script>

<script>
let currentOrderId = null;

document.querySelectorAll('.reject-shipping-fee').forEach(btn => {
  btn.addEventListener('click', function() {
    currentOrderId = this.getAttribute('data-order');
    document.getElementById('shippingFeeModalBody').textContent = "Do you want to reject the shipping fee for this order?";
    new bootstrap.Modal(document.getElementById('shippingFeeModal')).show();
  });
});

document.getElementById('confirmRejectShipping').onclick = function() {
  updateShippingFeeStatus(currentOrderId);
};

function updateShippingFeeStatus(orderId) {
  swal({ type: 'info',title:'Reject Shipping Fee',onBeforeOpen: () => {
    Swal.showLoading();
      $.ajax({
      url: site.url+'/asset/php/User.php?action=reject-shipping-fee',type:'POST',cache: false,dataType:'JSON',
      data:{csrf_token:$('meta[name="csrf_token"]').attr('content'),id:encodeURIComponent(orderId),status:3},
      success: function(response){
        Swal.close();
        // Close the modal
        var shippingFeeModal = bootstrap.Modal.getInstance(document.getElementById('shippingFeeModal'));
        if (shippingFeeModal) {
          shippingFeeModal.hide();
        }
        if (response.status == 'error') {
              swal({type:'error',title:'Reject Shipping Fee Failed!',html: "<p>"+response.msg+"</p>"});
            } else {
              $('#my-orders').load(location.href + " #my-orders>*", "");
              swal({type:'success',title:'Shipping Fee Rejected!',html: "<p>"+response.msg+"</p>"});
            }
      }
    });
  },allowOutsideClick:false,html: "<hr>Processing your request, please wait..."
  });
}
</script>