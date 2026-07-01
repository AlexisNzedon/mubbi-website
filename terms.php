<?php
   require_once'asset/php/SEO.php';
   $seo_helper_temp = new SEO();
   
   $seo_data = [
       'title' => 'Terms and Conditions - Mubbi',
       'description' => 'Read Mubbi\'s Terms and Conditions. Understand the rules and guidelines for using our marketplace platform.',
       'keywords' => 'terms and conditions, terms of service, Mubbi terms',
       'url' => $seo_helper_temp->generate_url('terms-condition'),
       'canonical' => $seo_helper_temp->generate_url('terms-condition'),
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
            <h2 class="breadcrumb_title">General Terms and Conditions of Use</h2>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a>Terms and Conditions</a></li>
            </ol>
            <h5 class="mt10">Last updated: August 11, 2024</h5>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!-- Our Terms & Conditions -->
  <section class="our-terms pt70">
    <div class="container">
      <div class="row">
        <div class="col-md-3 col-lg-3 col-xl-2">
          <div class="terms_condition_widget mb30-sm">
            <div class="widget_list">
              <h5 class="title">Topics</h5>
              <nav>
                <div class="nav nav-tabs text-start" id="nav-tab" role="tablist">
                  <button class="nav-link text-start" id="nav-intro-tab" data-bs-toggle="tab" data-bs-target="#nav-intro" type="button" role="tab" aria-controls="nav-intro" aria-selected="true">Introduction</button>
                  <button class="nav-link text-start" id="nav-payment-tab" data-bs-toggle="tab" data-bs-target="#nav-payment" type="button" role="tab" aria-controls="nav-payment" aria-selected="false">Purchase Condition, Cancellation, Refund & Return</button>
                  <button class="nav-link text-start" id="nav-property-tab" data-bs-toggle="tab" data-bs-target="#nav-property" type="button" role="tab" aria-controls="nav-property" aria-selected="false">Intellectual Property, Privacy, Termination, Changes To Terms</button>
                </div>
              </nav>
            </div>
          </div>
        </div>
        <div class="col-md-9 col-lg-9 col-xl-10">
          <div class="terms_condition_grid text-start">
            <div class="tab-content" id="nav-tabContent">
              <div class="tab-pane fade show active" id="nav-intro" role="tabpanel" aria-labelledby="nav-intro-tab">
                <div class="grids mb60">
                  <h4 class="title"><b>1.  INTRODUCTION</b></h4>
                  <p class="mb25">Welcome to mubbi.com.ng! These Terms and Conditions of Use are part of the User Agreement. The Site is owned and managed by Mubbi, also defined as (“mubbi.com.ng”, "we", "us", “our” and "administrator").Your access to and use of the services, information and materials provided on this Site is conditional upon your acceptance of our Terms and Conditions of Use. By your continued access of this Website and its resources, you have agreed to be bound by the terms and conditions set out. If you do not agree to these terms, please do not use Mubbi or its resources.</p>
                  <p class="mb5"><b>1.2. ABOUT MUBBI</b></p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p><b>Mubbi provides a complete e-commerce platform that enables users’ carryout commerce activities.</b>
                      Among other features, this platform includes a range of tools for traders to build and customize their physical stores to online stores/e-shop, manage products, inventory, payments, fulfillment, business operations, marketing and advertising, and engage with existing and potential customers; making it easy for everyone to do business anywhere.
                      <br>
                    Your access and use of our website and mobile applications, as well as any service or content are governed by these Terms. <b>You must read, agree with and accept all of the terms and conditions contained or expressly referenced in these Terms and Conditions of Use.</b> This includes the User Privacy Policy and the Cookie Notice. If you do not agree with these general Terms and Conditions or any part of these laid out Terms and Conditions, you must not use our platform.</p></li>
                    <li><p><b>The Administrator itself is not an importer, manufacturer, distributor, or seller of any item</b>, as well as not a provider of any service posted by users on the Platform. In addition, the Administrator is neither a marketer nor a person acting on user's behalf with respect to the marketing of any goods or services posted on the Platform. The actual sale and purchase contracts or services contracts are entered into directly between the users, and the Administrator itself is not a party to such transactions. The Administrator simply provides users with an opportunity to communicate.
                      <br>
                    Any guidance we provide as part of our Services, such as pricing, shipping, listing, and sourcing is solely informational and you may decide to follow it or not. We may help facilitate the resolution of disputes between buyers and sellers through various programs. Unless otherwise expressly provided, Mubbi has no control over and does not guarantee: the existence, quality, safety, or legality of items advertised; the truth or accuracy of users' content or listings; the ability of sellers to sell items; the ability of buyers to pay for items; or that a buyer or seller will actually complete a transaction or return an item.</p></li>
                  </ul>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>2. USAGE & ACCOUNT REGISTRATION</b></h4>
                  <p class="mb5"><b>To access and use most of our services, you must register for a Mubbi Account</b></p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p>You may not register with our platform if you are under 18 years of age (by using our marketplace or agreeing to these general terms and conditions you warrant and represent to us that you are at least 18 years of age)</p></li>
                    <li><p>In order to use certain features of our services you may need to register an account on the platform and provide certain information about yourself as prompted by the registration form. Example, your full legal name, business address, phone number, a valid email address.</p></li>
                    <li><p>You may create an Account as an individual or as an authorized representative of a company</p></li>
                    <li><p>You acknowledge that you are solely responsible for safeguarding and maintaining the confidentiality of access details to your Account and that you are fully responsible and liable for any activity performed using your Account access details. You agree to immediately notify us of any unauthorized use, or suspected unauthorized use of your Account or any other breach of security. We cannot and will not be liable for any loss or damage arising from your failure to comply with the above requirements.</p></li>
                    <li><p>We reserve the right to suspend or terminate your Account, or your access to the Service, with or without notice to you, in the event that you breach these Terms and Conditions of Use.</p></li>
                    <li><p>In the event of a dispute with regard to Account ownership, we reserve the right to request re-verification to determine or confirm Account ownership. Verification requirements may include, but is not limited to, a copy of your business registration documents, verifiable license or government issued ID.</p></li>
                  </ul>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>3. USER CONDUCT</b></h4>
                  <p class="mb5">You agree to use our platform in compliance with all applicable laws and regulations. You are solely responsible for any content you post or transmit on our website. You agree not to engage in any unlawful, harmful, or disruptive activities on our website.</p>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>4. CONTENT LISTING CONDITIONS</b></h4>
                  <ul class="order_list list-style-type-bullet">
                    <li><p>We strive to create a marketplace where buyers easily find what they are looking for. Therefore, the appearance or placement of listings in search and browse results will depend on a variety of factors such as buyer's preference, price and shipping cost, and relevance to user query.</p></li>
                    <li><p>When listing items for sale on your e-shop, you agree to comply with our Listing policies and also agree to the following:</p>
                    <ul class="order_list list-style-type-bullet">
                      <li><p>You assume full responsibility for all items offered and the authenticity and content of listing, including listing content created using tools offered by Mubbi or third parties such as translation, image editing, or other generative artificial intelligence tools.</p></li>
                      <li><p>Reported content would be duly reviewed and appropriate measures taken to ensure best practices in such regard. Similarly, reported accounts would undergo review and could be suspended, banned or deleted.</p></li>
                      <li><p>Content that violates listing policies and conditions may be modified or deleted at our sole discretion.</p></li>
                    </ul>
                  </li>
                </ul>
                <h5 class="title mt20"><b>ADS' PLACEMENT POLICY</b></h5>
                <p class="mb5">To ensure a smooth experience for both sellers and buyers, Sellers are advised to note the following while uploading items on Mubbi:</p>
                <ul class="order_list list-style-type-bullet">
                  <li><p>Provide accurate and detailed description: Provide an accurate and comprehensive description of the item being uploaded. Include information such as brand, size, color, condition, and any other relevant details. Make sure to mention any flaws or defects, if applicable.</p></li>
                  <li><p>Use high-quality images: Upload clear and high-resolution images that accurately represent the item. Include pictures from different angles and zoom in on any important details or flaws. Do not use images downloaded online or low-quality photos as it can mislead buyers.</p></li>
                  <li><p>Authenticity and originality: Only upload items that are genuine and original. Do not sell counterfeit or replica products, as it violates the terms of the Mubbi platform.</p></li>
                  <li><p>Pricing transparency: Clearly state the item's price, including any applicable taxes or additional charges. Avoid misleading buyers with hidden costs or deceptive pricing strategies.</p></li>
                  <li><p>Condition and usage disclosure: Clearly mention the item's condition, whether it is new, used, or refurbished. Describe the level of usage or wear and tear, and disclose any minor or major damages. Honesty is crucial to maintain trust with potential buyers.</p></li>
                  <li><p>Prohibited items: Familiarize yourself with the list of prohibited items on Mubbi. Ensure that you do not upload items that violate these rules. Common examples include weapons, drugs, counterfeit goods, adult content, stolen items, or any other illegal or inappropriate products.</p></li>
                  <li><p>Compliance with local regulations: Adhere to local laws and regulations as applicable in Nigeria when uploading items. </p></li>
                  <li><p>Copyright and intellectual property: Respect intellectual property rights and do not upload items that infringe on copyrights, trademarks, or patents. Avoid selling unauthorized copies of branded products or using copyrighted images without permission.</p></li>
                  <li><p>Banned or recalled items: Avoid selling items that have been banned or recalled by relevant authorities. Stay up-to-date with product recalls or any safety concerns to ensure that you do not upload such items onto the online market platform.</p></li>
                  <li><p>Terms and conditions: Clearly outline your terms and conditions, including return policies, payment method accepted, and any other relevant information to buyers.</p></li>
                  <li><p>Feedback and communication: Maintain open and timely communication with potential buyers. Promptly respond to inquiries, provide additional information if requested, and act professionally throughout the transaction process. Encourage buyers to leave feedback after the transaction is complete.</p></li>
                </ul>
                <p class="mb5">
                  <b>Reporting policy breaches</b>
                  <br>
                  Whenever you notice any item that violates Mubbi policies, please report by clicking the Report Item link, or by reaching us through our Contact Us page. Such items would be pulled down and all parties concerned are notified immediately.
                </p>
                <h5 class="title mt20"><b>PROHIBITED ITEMS</b></h5>
                <p class="mb5">The following presents a list of items that are prohibited and forbidden for upload by sellers on the Mubbi marketplace:</p>
                <ul class="order_list list-style-type-bullet">
                  <li><p>Weapons and firearms</p></li>
                  <li><p>Stolen goods or items of unproven sources</p></li>
                  <li><p>Counterfeit or fake products</p></li>
                  <li><p>Illegal drugs or drug paraphernalia</p></li>
                  <li><p>Adult content or pornography</p></li>
                  <li><p>Materials that exploit or abuse children</p></li>
                  <li><p>Items that violate intellectual property rights, such as counterfeit software, pirated movies or pirated brand-name goods</p></li>
                  <li><p>Poached animal materials and other wildlife products </p></li>
                  <li><p>Explosives or hazardous materials</p></li>
                  <li><p>Prescription drugs or controlled substances</p></li>
                  <li><p>Products that promote violence or hate speech</p></li>
                </ul>
                <p class="mb5">To ensure that the Mubbi community is safe for everyone, Sellers are advised to adhere to all terms and conditions of use of Mubbi. Penalties for posting of prohibited items on the Mubbi platform could range from temporary to permanent suspension of accounts. Applicable local laws against exhibition and sales of such items could also apply.</p>
                <p class="mb5">
                  <b>Reporting policy breaches</b>
                  <br>
                  Whenever you notice any item that violates Mubbi policies, please report by clicking the Report Item link, or by reaching us through our Contact Us page. Such items would be pulled down and all parties concerned are notified immediately.

                </p>
              </div>
            </div>
            <div class="tab-pane fade show active" id="nav-payment" role="tabpanel" aria-labelledby="nav-payment-tab">
              <div class="grids mb60">
                <h4 class="title"><b>5. PURCHASE CONDITIONS</b></h4>
                <p class="mb5">The purchase conditions also apply to all users - sellers and buyers alike; all purchase terms and conditions are exemplified for easy understanding</p>
                <ul class="order_list list-style-type-bullet">
                  <li><p>When purchasing an item on the Mubbi Marketplace, a contract for the sale and purchase of a product or products will come into force between the buyer and seller and accordingly you commit to buying or selling the relevant product or products upon the buyer’s confirmation of purchase through the marketplace;</p></li>
                  <li><p>Products must be of satisfactory quality fit and safe for any purpose specified in and conform in all material respects to the product listing and any other description of the products supplied or made available by the seller to the buyer;</p></li>
                  <li><p>You are responsible for reading the full item listing before committing to buy;</p></li>
                  <li><p>The price for a product will be as stated in the relevant product listing. It also includes all taxes and comply with applicable laws in force from time to time;</p></li>
                  <li><p>Delivery charges, packaging and handling charges, insurance costs other subordinate costs and charges where applicable will only be payable by the buyer if this is clearly stated in the product listing.</p></li>
                  <li><p>When listing an item, you acknowledge and agree to provide contact information, a refund policy and order fulfillment timelines on your Mubbi e-shop.</p></li>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>6. PAYMENTS</b></h4>
                  <ul class="order_list list-style-type-bullet">
                    <li><p>Transactions using our platform are facilitated by designated payment channels with credit cards / debit cards</p></li>
                    <li><p>Secure Payment Options: Mubbi offers secure payment methods, such as with credit cards which help protect your financial information.</p></li>
                    <li><p>You also agree to the Payment Terms to the extent applicable to you.</p></li>
                  </ul>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>7. PAYMENT TERMS</b></h4>
                  <p class="mb5">Payment Terms for mubbi.com.ng include the following:</p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p>All payments must be made in full at the time of making a purchase on our website.</p></li>
                    <li><p>Accepted methods of payment include major credit cards, debit cards, bank transfers, and any other method as listed.</p></li>
                    <li><p>Prices listed on our platform are in currency determined by the location of the seller.</p></li>
                    <li><p>Any discounts, coupons or promotions must be applied at the time of purchase and cannot be added retrospectively.</p></li>
                    <li><p>Orders will not be shipped or made available for download until payments have been successfully processed.</p></li>
                    <li><p>In the case of payment disputes, customers are encouraged to contact our customer service team for prompt assistance.</p></li>
                    <li><p>Mubbi uses secure payment gateways to ensure the safety of our customers’ financial information. No payment data will be stored by our website.</p></li>
                    <li><p>We reserve the right to change the payment terms at any time without prior notification</p></li>
                  </ul>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>8. CANCELLATION, REFUND AND RETURN</b></h4>
                  <ul class="order_list list-style-type-bullet">
                    <li><p>Refunds and return of ordered items shall be facilitated by the Mubbi team.</p></li>
                    <li><p>Upon completion of payments, an order cannot be cancelled.</p></li>
                    <li><p>Sellers can create rules to automate replacements, returns, and refunds under certain circumstances. You also agree to comply with our return policy</p></li>
                    <li><p>Most sales on mubbi.com.ng go smoothly, but if there's an issue with a purchase, buyers can get their money back if an item didn't arrive, is faulty or damaged. You agree to comply with the return policy and permit us to make a final decision on return and refunds.</p></li>
                    <li><p>We may suspend any pending return or refund if we notice any abuse or interference to the proper working of the process from the user.</p></li>
                  </ul>
                </div>
              </div>
              <div class="tab-pane fade show active" id="nav-property" role="tabpanel" aria-labelledby="nav-property-tab">
                <div class="grids mb60">
                  <h4 class="title"><b>9. INTELLECTUAL PROPERTY</b></h4>
                  <p class="mb5">All content on Mubbi, including but not limited to text, images, logos, and trademarks, is the property of mubbi.com.ng or its licensors and is protected by intellectual property laws. You may not use,reproduce, or distribute any content from our marketplace without our prior written consent.</p>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>10. PRIVACY</b></h4>
                  <p class="mb5">Our privacy practices are outlined in our Privacy Policy, which is incorporated into these Terms by reference. By using our services, you consent to the collection, use, and sharing of your information as described in the Privacy Policy.</p>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>11. LIMITATION OF LIABILITY</b></h4>
                  <p class="mb5">To the extent permitted by law, we shall not be liable for any direct, indirect, incidental, special, or consequential damages arising out of or in any way connected with your use of our website or the products or services offered on our website.</p>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>12. TERMINATION</b></h4>
                  <p class="mb5">We reserve the right to terminate or suspend your access to our platform at any time, without notice, for any reason. You may also terminate your account at any time by contacting us.</p>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>13. CHANGES TO TERMS</b></h4>
                  <p class="mb5">We reserve the right to update or modify these Terms at any time. Any changes will be effective immediately upon posting on our website. It is your responsibility to review these Terms periodically for updates.</p>
                </div>
                <div class="grids mb60">
                  <h4 class="title"><b>14. GOVERNING LAW</b></h4>
                  <p class="mb5">These Terms are governed by and construed in accordance with the laws of The Federal Republic of Nigeria. Any disputes arising out of these Terms shall be subject to the exclusive jurisdiction of any court of competent jurisdiction resident in Nigeria.</p>
                  <p class="mt25">If you have further questions with regard to these Terms, please <a href="mailto:contact@mubbi.com.ng"><u>contact us</u></a>.</p>
                  <p class="mb5">Thank you for using mubbi.com.ng!</p>
                  <p class="mb5">Mubbi.com.ng Team</p>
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