<?php
   require_once'asset/php/SEO.php';
   $seo_helper_temp = new SEO();
   
   $seo_data = [
       'title' => 'Privacy Policy - Mubbi',
       'description' => 'Read Mubbi\'s Privacy Policy to understand how we collect, use, and protect your personal information.',
       'keywords' => 'privacy policy, data protection, Mubbi privacy',
       'url' => $seo_helper_temp->generate_url('privacy-policy'),
       'canonical' => $seo_helper_temp->generate_url('privacy-policy'),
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
            <h2 class="breadcrumb_title">Privacy Policy</h2>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a>Privacy Policy</a></li>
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
                  <button class="nav-link text-start" id="nav-data-tab" data-bs-toggle="tab" data-bs-target="#nav-data" type="button" role="tab" aria-controls="nav-data" aria-selected="false">Collection of Data</button>
                  <button class="nav-link text-start" id="nav-contact-tab" data-bs-toggle="tab" data-bs-target="#nav-contact" type="button" role="tab" aria-controls="nav-contact" aria-selected="false">Contact Us</button>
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
                  <h4 class="title"><b>Introduction</b></h4>
                  <p class="mb25">This Privacy Policy describes Our policies and procedures on the collection, use and disclosure of Your information when You use the Service and tells You about Your privacy rights and how the law protects You.
                  <br>
                  We use Your Personal data to provide and improve the Service. By using the Service, You agree to the collection and use of information in accordance with this Privacy Policy.</p>
                  <p class="mb5"><b>Interpretation and Definitions</b></p>
                  <p class="mb5"><b>Interpretation</b></p>
                  <p class="mb5">The words of which the initial letter is capitalized have meanings defined under the following conditions. The following definitions shall have the same meaning regardless of whether they appear in singular or in plural.</p>
                  <p class="mb5"><b>Definitions</b></p>
                  <p>For the purposes of this Privacy Policy:</p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p><b>Account</b> means a unique account created for You to access our Service or parts of our Service.</p></li>
                    <li><p><b>Affiliate</b> means an entity that controls, is controlled by or is under common control with a party, where "control" means ownership of 50% or more of the shares, equity interest or other securities entitled to vote for election of directors or other managing authority.</p></li>
                    <li><p><b>Application</b>  refers to Mubbi - Buyers meet Sellers, the software program provided by the Company.</p></li>
                    <li><p><b>Company</b> (referred to as either "the Company", "We", "Us" or "Our" in this Agreement) refers to Mubbi Market, Ezenwaka Estates, by Cihcotel Hotels, off Unizik Tempsite, Awka, Anambra State, Nigeria.</p></li>
                    <li><p><b>Cookies</b> are small files that are placed on Your computer, mobile device or any other device by a website, containing the details of Your browsing history on that website among its many uses.</p></li>
                    <li><p><b>Country</b> refers to: Nigeria</p></li>
                    <li><p><b>Device</b> means any device that can access the Service such as a computer, a cellphone or a digital tablet.</p></li>
                    <li><p><b>Personal Data</b> is any information that relates to an identified or identifiable individual.</p></li>
                    <li><p><b>Service</b> refers to the Application or the Website or both.</p></li>
                    <li><p><b>Service Provider</b> means any natural or legal person who processes the data on behalf of the Company. It refers to third-party companies or individuals employed by the Company to facilitate the Service, to provide the Service on behalf of the Company, to perform services related to the Service or to assist the Company in analyzing how the Service is used.</p></li>
                    <li><p><b>Usage Data</b> refers to data collected automatically, either generated by the use of the Service or from the Service infrastructure itself (for example, the duration of a page visit).</p></li>
                    <li><p><b>Website</b> refers to Mubbi, accessible from https://mubbi.com.ng</p></li>
                    <li><p><b>You</b> means the individual accessing or using the Service, or the company, or other legal entity on behalf of which such individual is accessing or using the Service, as applicable.</p></li>
                  </ul>
                </div>
              </div>

              <div class="tab-pane fade show active" id="nav-data" role="tabpanel" aria-labelledby="nav-data-tab">
                <div class="grids mb30">
                  <h4 class="title"><b>Collecting and Using Your Personal Data</b></h4>
                  <p class="mb5"><b>Types of Data Collected</b></p>
                  <p class="mb5"><b>Personal Data</b></p>
                  <p class="mb5">While using Our Service, We may ask You to provide Us with certain personally identifiable information that can be used to contact or identify You. Personally identifiable information may include, but is not limited to:</p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p>Email address</p></li>
                    <li><p>First name and last name</p></li>
                    <li><p>Phone number</p></li>
                    <li><p>Address, State, Province, ZIP/Postal code, City</p></li>
                    <li><p>Usage Data</p></li>
                  </ul>
                  <p class="mb5"><b>Usage Data</b></p>
                  <p class="mb5">
                    Usage Data is collected automatically when using the Service.
                    <br>
                    Usage Data may include information such as Your Device's Internet Protocol address (e.g. IP address), browser type, browser version, the pages of our Service that You visit, the time and date of Your visit, the time spent on those pages, unique device identifiers and other diagnostic data.
                    <br>
                    When You access the Service by or through a mobile device, We may collect certain information automatically, including, but not limited to, the type of mobile device You use, Your mobile device unique ID, the IP address of Your mobile device, Your mobile operating system, the type of mobile Internet browser You use, unique device identifiers and other diagnostic data.
                    <br>
                    We may also collect information that Your browser sends whenever You visit our Service or when You access the Service by or through a mobile device.
                  </p>
                  <p class="mb5"><b>Information Collected while Using the Application</b></p>
                  <p class="mb5">While using Our Application, in order to provide features of Our Application, We may collect, with Your prior permission:</p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p>Information regarding your location</p></li>
                    <li><p>Information from your Device's phone book (contacts list)</p></li>
                    <li><p>Pictures and other information from your Device's camera and photo library</p></li>
                  </ul>
                  <p class="mb5">
                    We use this information to provide features of Our Service, to improve and customize Our Service. The information may be uploaded to the Company's servers and/or a Service Provider's server or it may be simply stored on Your device.
                    <br>
                    You can enable or disable access to this information at any time, through Your Device settings.
                  </p>
                  <p class="mb5"><b>Tracking Technologies and Cookies</b></p>
                  <p class="mb5">We use Cookies and similar tracking technologies to track the activity on Our Service and store certain information. Tracking technologies used are beacons, tags, and scripts to collect and track information and to improve and analyze Our Service. The technologies We use may include:</p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p><b>Cookies or Browser Cookies:</b> A cookie is a small file placed on Your Device. You can instruct Your browser to refuse all Cookies or to indicate when a Cookie is being sent. However, if You do not accept Cookies, You may not be able to use some parts of our Service. Unless you have adjusted Your browser setting so that it will refuse Cookies, our Service may use Cookies.</p></li>
                    <li><p><b>Web Beacons:</b> Certain sections of our Service and our emails may contain small electronic files known as web beacons (also referred to as clear gifs, pixel tags, and single-pixel gifs) that permit the Company, for example, to count users who have visited those pages or opened an email and for other related website statistics (for example, recording the popularity of a certain section and verifying system and server integrity).</p></li>
                  </ul>
                  <p class="mb5">
                    Cookies can be "Persistent" or "Session" Cookies. Persistent Cookies remain on Your personal computer or mobile device when You go offline, while Session Cookies are deleted as soon as You close Your web browser.
                    <br>
                    We use both Session and Persistent Cookies for the purposes set out below:
                  </p>

                  <ul class="order_list list-style-type-bullet">
                    <li><p><b>Necessary / Essential Cookies</b></p></li>
                  </ul>
                  <p class="mb5">Type: Session Cookies</p>
                  <p class="mb5">Administered by: Us</p>
                  <p class="mb5">Purpose: These Cookies are essential to provide You with services available through the Website and to enable You to use some of its features. They help to authenticate users and prevent fraudulent use of user accounts. Without these Cookies, the services that You have asked for cannot be provided, and We only use these Cookies to provide You with those services.</p>

                  <ul class="order_list list-style-type-bullet">
                    <li><p><b>Cookies Policy / Notice Acceptance Cookies</b></p></li>
                  </ul>
                  <p class="mb5">Type: Persistent Cookies</p>
                  <p class="mb5">Administered by: Us</p>
                  <p class="mb5">Purpose: These Cookies identify if users have accepted the use of cookies on the Website.</p>

                  <ul class="order_list list-style-type-bullet">
                    <li><p><b>Functionality Cookies</b></p></li>
                  </ul>
                  <p class="mb5">Type: Persistent Cookies</p>
                  <p class="mb5">Administered by: Us</p>
                  <p class="mb5">
                    Purpose: These Cookies allow us to remember choices You make when You use the Website, such as remembering your login details or language preference. The purpose of these Cookies is to provide You with a more personal experience and to avoid You having to re-enter your preferences every time You use the Website.
                    <br>
                    For more information about the cookies we use and your choices regarding cookies, please visit our Cookies Policy or the Cookies section of our Privacy Policy.
                  </p>
                  <p class="mb5"><b>Use of Your Personal Data</b></p>
                  <p class="mb5">The Company may use Personal Data for the following purposes:</p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p><b>To provide and maintain our Service,</b> including to monitor the usage of our Service.</p></li>
                    <li><p><b>To manage Your Account:</b> to manage Your registration as a user of the Service. The Personal Data You provide can give You access to different functionalities of the Service that are available to You as a registered user.</p></li>
                    <li><p><b>For the performance of a contract:</b> the development, compliance and undertaking of the purchase contract for the products, items or services You have purchased or of any other contract with Us through the Service.</p></li>
                    <li><p><b>To contact You:</b> To contact You by email, telephone calls, SMS, or other equivalent forms of electronic communication, such as a mobile application's push notifications regarding updates or informative communications related to the functionalities, products or contracted services, including the security updates, when necessary or reasonable for their implementation.</p></li>
                    <li><p><b>To provide You</b> with news, special offers and general information about other goods, services and events which we offer that are similar to those that you have already purchased or enquired about unless You have opted not to receive such information.</p></li>
                    <li><p><b>To manage Your requests:</b> To attend and manage Your requests to Us.</p></li>
                    <li><p><b>For business transfers:</b> We may use Your information to evaluate or conduct a merger, divestiture, restructuring, reorganization, dissolution, or other sale or transfer of some or all of Our assets, whether as a going concern or as part of bankruptcy, liquidation, or similar proceeding, in which Personal Data held by Us about our Service users is among the assets transferred.</p></li>
                    <li><p><b>For other purposes:</b> We may use Your information for other purposes, such as data analysis, identifying usage trends, determining the effectiveness of our promotional campaigns and to evaluate and improve our Service, products, services, marketing and your experience.</p></li>
                  </ul>
                  <p class="mb5">We may share Your personal information in the following situations:</p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p><b>With Service Providers:</b> We may share Your personal information with Service Providers to monitor and analyze the use of our Service, to contact You.</p></li>
                    <li><p><b>For business transfers:</b> We may share or transfer Your personal information in connection with, or during negotiations of, any merger, sale of Company assets, financing, or acquisition of all or a portion of Our business to another company.</p></li>
                    <li><p><b>With Affiliates:</b> We may share Your information with Our affiliates, in which case we will require those affiliates to honor this Privacy Policy. Affiliates include Our parent company and any other subsidiaries, joint venture partners or other companies that We control or that are under common control with Us.</p></li>
                    <li><p><b>With business partners:</b> We may share Your information with Our business partners to offer You certain products, services or promotions.</p></li>
                    <li><p><b>With other users:</b> when You share personal information or otherwise interact in the public areas with other users, such information may be viewed by all users and may be publicly distributed outside.</p></li>
                    <li><p><b>With Your consent:</b> We may disclose Your personal information for any other purpose with Your consent.</p></li>
                  </ul>
                  <p class="mb5"><b>Retention of Your Personal Data</b></p>
                  <p class="mb5">
                    The Company will retain Your Personal Data only for as long as is necessary for the purposes set out in this Privacy Policy. We will retain and use Your Personal Data to the extent necessary to comply with our legal obligations (for example, if we are required to retain your data to comply with applicable laws), resolve disputes, and enforce our legal agreements and policies.
                    <br>
                    The Company will also retain Usage Data for internal analysis purposes. Usage Data is generally retained for a shorter period of time, except when this data is used to strengthen the security or to improve the functionality of Our Service, or We are legally obligated to retain this data for longer time periods.
                  </p>
                  <p class="mb5"><b>Transfer of Your Personal Data</b></p>
                  <p class="mb5">
                    Your information, including Personal Data, is processed at the Company's operating offices and in any other places where the parties involved in the processing are located. It means that this information may be transferred to — and maintained on — computers located outside of Your state, province, country or other governmental jurisdiction where the data protection laws may differ than those from Your jurisdiction.
                    <br>
                    Your consent to this Privacy Policy followed by Your submission of such information represents Your agreement to that transfer.
                    <br>
                    The Company will take all steps reasonably necessary to ensure that Your data is treated securely and in accordance with this Privacy Policy and no transfer of Your Personal Data will take place to an organization or a country unless there are adequate controls in place including the security of Your data and other personal information.
                  </p>
                  <p class="mb5"><b>Delete Your Personal Data</b></p>
                  <p class="mb5">
                    You have the right to delete or request that We assist in deleting the Personal Data that We have collected about You.
                    <br>
                    Our Service may give You the ability to delete certain information about You from within the Service.
                    <br>
                    You may update, amend, or delete Your information at any time by signing in to Your Account, if you have one, and visiting the account settings section that allows you to manage Your personal information. You may also contact Us to request access to, correct, or delete any personal information that You have provided to Us.
                    <br>
                    Please note, however, that We may need to retain certain information when we have a legal obligation or lawful basis to do so.
                  </p>
                  <p class="mb5"><b>Disclosure of Your Personal Data</b></p>
                  <p class="mb5"><b>Business Transactions</b></p>
                  <p class="mb5">If the Company is involved in a merger, acquisition or asset sale, Your Personal Data may be transferred. We will provide notice before Your Personal Data is transferred and becomes subject to a different Privacy Policy.</p>
                  <p class="mb5"><b>Law enforcement</b></p>
                  <p class="mb5">Under certain circumstances, the Company may be required to disclose Your Personal Data if required to do so by law or in response to valid requests by public authorities (e.g. a court or a government agency).</p>
                  <p class="mb5"><b>Other legal requirements</b></p>
                  <p class="mb5">The Company may disclose Your Personal Data in the good faith belief that such action is necessary to:</p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p>Comply with a legal obligation</p></li>
                    <li><p>Protect and defend the rights or property of the Company</p></li>
                    <li><p>Prevent or investigate possible wrongdoing in connection with the Service</p></li>
                    <li><p>Protect the personal safety of Users of the Service or the public</p></li>
                    <li><p>Protect against legal liability</p></li>
                  </ul>
                  <p class="mb5"><b>Security of Your Personal Data</b></p>
                  <p class="mb5">The security of Your Personal Data is important to Us, but remember that no method of transmission over the Internet, or method of electronic storage is 100% secure. While We strive to use commercially acceptable means to protect Your Personal Data, We cannot guarantee its absolute security.</p>
                  <p class="mb5"><b>Children's Privacy</b></p>
                  <p class="mb5">
                    Our Service does not address anyone under the age of 13. We do not knowingly collect personally identifiable information from anyone under the age of 13. If You are a parent or guardian and You are aware that Your child has provided Us with Personal Data, please contact Us. If We become aware that We have collected Personal Data from anyone under the age of 13 without verification of parental consent, We take steps to remove that information from Our servers.
                    <br>
                    If We need to rely on consent as a legal basis for processing Your information and Your country requires consent from a parent, We may require Your parent's consent before We collect and use that information.
                  </p>
                  <p class="mb5"><b>Links to Other Websites</b></p>
                  <p class="mb5">
                    Our Service may contain links to other websites that are not operated by Us. If You click on a third party link, You will be directed to that third party's site. We strongly advise You to review the Privacy Policy of every site You visit.
                    <br>
                    We have no control over and assume no responsibility for the content, privacy policies or practices of any third party sites or services.
                  </p>
                  <p class="mb5"><b>Changes to this Privacy Policy</b></p>
                  <p class="mb5">
                    We may update Our Privacy Policy from time to time. We will notify You of any changes by posting the new Privacy Policy on this page.
                    <br>
                    We will let You know via email and/or a prominent notice on Our Service, prior to the change becoming effective and update the "Last updated" date at the top of this Privacy Policy.
                    <br>
                    You are advised to review this Privacy Policy periodically for any changes. Changes to this Privacy Policy are effective when they are posted on this page.
                  </p>
                </div>
              </div>

              <div class="tab-pane fade show active" id="nav-contact" role="tabpanel" aria-labelledby="nav-contact-tab">
                <div class="grids mb30">
                  <h4 class="title"><b>Contact Us</b></h4>
                  <p class="mb5">If you have any questions about this Privacy Policy, You can contact us:</p>
                  <ul class="order_list list-style-type-bullet">
                    <li><p>By email: <a href="mailto:contact@mubbi.com.ng"><u>contact@mubbi.com.ng</u></a></p></li>
                    <li><p>By visiting this page on our website: <a href="https://mubbi.com.ng/contact-us"><u>Contact Us</u></a></p></li>
                    <li><p>By phone number: <a href="tel:07077222747"><u>+(234) 0707 722 2747</u></a></p></li>
                  </ul>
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