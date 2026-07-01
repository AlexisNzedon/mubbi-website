<?php
   require_once'asset/php/SEO.php';
   $seo_helper_temp = new SEO();
   
   $seo_data = [
       'title' => 'Frequently Asked Questions - Mubbi',
       'description' => 'Find answers to common questions about shopping, selling, payments, shipping, and more on Mubbi marketplace.',
       'keywords' => 'FAQ, frequently asked questions, help, support, Mubbi',
       'url' => $seo_helper_temp->generate_url('frequently-asked-questions'),
       'canonical' => $seo_helper_temp->generate_url('frequently-asked-questions'),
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
            <h2 class="breadcrumb_title">Frequently Asked Questions</h2>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a>Frequently Asked Questions</a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

	<!-- Our FAQ -->
	<section class="our-faq pb10">
		<div class="container">
      <div class="row">
        <div class="col-lg-6 offset-lg-3">
          <div class="main-title text-center">
            <h2>ACCOUNT</h2>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-8 offset-lg-2">
          <div class="shortcode_widget_accprdons">
            <div class="faq_according text-start">
              <div class="accordion" id="accordionExample">
                <div class="card">
                  <div class="card-header active" id="headingOne">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"><span>01</span> How do I create an account?</button>
                    </h2>
                  </div>
                  <div id="collapseOne" class="collapse show" aria-labelledby="headingOne" data-parent="#accordionExample">
                    <div class="card-body">
                      To create an account, simply login to www.mubbi.com.ng click on ‘Account’, on the page displayed, click on ‘Create Account’, then fill and submit the form displayed.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingTwo">
                    <h2 class="mb-0">
                      <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo"><span>02</span> How can I retrieve forgotten password?</button>
                    </h2>
                  </div>
                  <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionExample">
                    <div class="card-body">
                      To retrieve a forgotten password, click on ‘Lost Your Password’ and click on ‘Reset’. Follow the email prompt.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingThree">
                    <h2 class="mb-0">
                      <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree"><span>03</span> How can I change my personal details such as email address?</button>
                    </h2>
                  </div>
                  <div id="collapseThree" class="collapse" aria-labelledby="headingThree" data-parent="#accordionExample">
                    <div class="card-body">
                      To change personal information, login to www.mubbi.com.ng, on your dashboard select ‘Account Details’, edit your information and save.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingFour">
                    <h2 class="mb-0">
                      <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour"><span>04</span> Do third parties have access to my personal details?</button>
                    </h2>
                  </div>
                  <div id="collapseFour" class="collapse" aria-labelledby="headingFour" data-parent="#accordionExample">
                    <div class="card-body">
                      The Mubbi platform is secured with SSL certificate. This means the information you have with us is encrypted and third parties cannot view those information.
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-6 offset-lg-3">
          <div class="main-title text-center">
            <h2>USE OF MUBBI MARKETPLACE</h2>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-8 offset-lg-2">
          <div class="shortcode_widget_accprdons">
            <div class="faq_according text-start">
              <div class="accordion" id="accordionExample2">
                <div class="card">
                  <div class="card-header" id="headingSix">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSix" aria-expanded="true" aria-controls="collapseSix"><span>01</span> What is the monthly cost of your app?</button>
                    </h2>
                  </div>
                  <div id="collapseSix" class="collapse" aria-labelledby="headingSix" data-parent="#accordionExample2">
                    <div class="card-body">
                      Upon deployment, the Mubbi Mobile App shall be used free of extra charges.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingSeven">
                    <h2 class="mb-0">
                      <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSeven" aria-expanded="false" aria-controls="collapseSeven"><span>02</span> Do you have any local branches?</button>
                    </h2>
                  </div>
                  <div id="collapseSeven" class="collapse" aria-labelledby="headingSeven" data-parent="#accordionExample2">
                    <div class="card-body">
                      The Mubbi marketplace is not like any regular mobile shopping mall with branches all over the nation. Here, buyers can directly contact sellers, we only serve as intermediary between buyers and sellers in some cases like payments, conflict resolution and customer support.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingEight">
                    <h2 class="mb-0">
                      <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEight" aria-expanded="false" aria-controls="collapseEight"><span>03</span> What do I need to create an account?</button>
                    </h2>
                  </div>
                  <div id="collapseEight" class="collapse" aria-labelledby="headingEight" data-parent="#accordionExample2">
                    <div class="card-body">
                      To create an account, you must have a functional email account and a functional phone number.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingNine">
                    <h2 class="mb-0">
                      <button class="btn btn-link collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNine" aria-expanded="false" aria-controls="collapseNine"><span>04</span> Do you have iOS and Android apps?</button>
                    </h2>
                  </div>
                  <div id="collapseNine" class="collapse" aria-labelledby="headingNine" data-parent="#accordionExample2">
                    <div class="card-body">
                      We are currently working on deploying our iOS and Android Apps.
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-6 offset-lg-3">
          <div class="main-title text-center">
            <h2>PURCHASE AND PAYMENTS</h2>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-8 offset-lg-2">
          <div class="shortcode_widget_accprdons">
            <div class="faq_according text-start">
              <div class="accordion" id="accordionExample3">
                <div class="card">
                  <div class="card-header" id="headingS1">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS1" aria-expanded="true" aria-controls="collapseS1"><span>01</span> How can I order?</button>
                    </h2>
                  </div>
                  <div id="collapseS1" class="collapse" aria-labelledby="headingS1" data-parent="#accordionExample3">
                    <div class="card-body">
                      You can easily order items on Mubbi.  First, login to mubbi.com.ng, When you find a product you need, add it to cart.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS2">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS2" aria-expanded="true" aria-controls="collapseS2"><span>02</span> What payment methods can I use?</button>
                    </h2>
                  </div>
                  <div id="collapseS2" class="collapse" aria-labelledby="headingS2" data-parent="#accordionExample3">
                    <div class="card-body">
                      You can use transfer method or credit cards.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS3">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS3" aria-expanded="true" aria-controls="collapseS3"><span>03</span> What should I do if the payment is rejected?</button>
                    </h2>
                  </div>
                  <div id="collapseS3" class="collapse" aria-labelledby="headingS3" data-parent="#accordionExample3">
                    <div class="card-body">
                      Please try again after a little while. If the payment is still not accepted, verify your account balance to make sure you have enough credit balance.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS4">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS4" aria-expanded="true" aria-controls="collapseS4"><span>04</span> How can I change my delivery address?</button>
                    </h2>
                  </div>
                  <div id="collapseS4" class="collapse" aria-labelledby="headingS4" data-parent="#accordionExample3">
                    <div class="card-body">
                      Sign In to your account, on your dashboard, go to “Address”, click on ‘Edit Address’, input the new address and submit.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS5">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS5" aria-expanded="true" aria-controls="collapseS5"><span>05</span> What are the delivery charges?</button>
                    </h2>
                  </div>
                  <div id="collapseS5" class="collapse" aria-labelledby="headingS5" data-parent="#accordionExample3">
                    <div class="card-body">
                      Delivery charges are always displayed alongside any product displayed. For special deliveries, the seller would always directly contact the buyer. Don’t forget that at Mubbi, buyers have direct access and can interact with sellers.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS6">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS6" aria-expanded="true" aria-controls="collapseS6"><span>06</span> Can I cancel my order?</button>
                    </h2>
                  </div>
                  <div id="collapseS6" class="collapse" aria-labelledby="headingS6" data-parent="#accordionExample3">
                    <div class="card-body">
                      You can cancel your order as long as you have not proceeded to cash-out after which money has left your account to payment engine.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS7">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS7" aria-expanded="true" aria-controls="collapseS7"><span>07</span> What are the payment terms and conditions?</button>
                    </h2>
                  </div>
                  <div id="collapseS7" class="collapse" aria-labelledby="headingS7" data-parent="#accordionExample3">
                    <div class="card-body">
                      To view all payment terms, <a href="<?php echo $auth->generate_url('terms-condition'); ?>">click here</a>.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS8">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS8" aria-expanded="true" aria-controls="collapseS8"><span>08</span> How to contact customer service?</button>
                    </h2>
                  </div>
                  <div id="collapseS8" class="collapse" aria-labelledby="headingS8" data-parent="#accordionExample3">
                    <div class="card-body">
                      To contact us for further support, kindly click here or send us a mail at mubbi.support@gmail.com
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-6 offset-lg-3">
          <div class="main-title text-center">
            <h2>ORDER</h2>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-8 offset-lg-2">
          <div class="shortcode_widget_accprdons">
            <div class="faq_according text-start">
              <div class="accordion" id="accordionExample4">
                <div class="card">
                  <div class="card-header" id="headingS9">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS9" aria-expanded="true" aria-controls="collapseS9"><span>01</span> Can I track my order?</button>
                    </h2>
                  </div>
                  <div id="collapseS9" class="collapse" aria-labelledby="headingS9" data-parent="#accordionExample4">
                    <div class="card-body">
                      You will receive the order details as soon as soon as your purchase is confirmed.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS10">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS10" aria-expanded="true" aria-controls="collapseS10"><span>02</span> Delivery/Shipping cost?</button>
                    </h2>
                  </div>
                  <div id="collapseS10" class="collapse" aria-labelledby="headingS10" data-parent="#accordionExample4">
                    <div class="card-body">
                      Delivery charges are subject to location as well as negotiations with a seller. Don’t forget that at Mubbi, buyers have direct access and can interact with sellers.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS11">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS11" aria-expanded="true" aria-controls="collapseS11"><span>03</span> How can I change delivery/shipping address?</button>
                    </h2>
                  </div>
                  <div id="collapseS11" class="collapse" aria-labelledby="headingS11" data-parent="#accordionExample4">
                    <div class="card-body">
                      You can easily change your shipping address on your account menu. Simply login and click “my account” and “edit”.  You can also change the shipping address during the checkout process. Just click “edit” below “shipping address”.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS12">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS12" aria-expanded="true" aria-controls="collapseS12"><span>04</span> What countries do you ship to?</button>
                    </h2>
                  </div>
                  <div id="collapseS12" class="collapse" aria-labelledby="headingS12" data-parent="#accordionExample4">
                    <div class="card-body">
                      Orders are only available in Nigeria currently.
                    </div>
                  </div>
                </div>
                <div class="card">
                  <div class="card-header" id="headingS13">
                    <h2 class="mb-0">
                      <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseS13" aria-expanded="true" aria-controls="collapseS13"><span>05</span> Can I return a product?</button>
                    </h2>
                  </div>
                  <div id="collapseS13" class="collapse" aria-labelledby="headingS13" data-parent="#accordionExample4">
                    <div class="card-body">
                      To view product return policy, <a href="<?php echo $auth->generate_url('terms-condition'); ?>">click here</a>.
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

  <div class="bdrt1"></div>

<?php
  require_once'inc/footer.php';
?>