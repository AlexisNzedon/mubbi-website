<?php
	require_once __DIR__ . '/config.php';

	use PHPMailer\PHPMailer\PHPMailer;
	use PHPMailer\PHPMailer\SMTP;
	use PHPMailer\PHPMailer\Exception;

	require __DIR__ . '/PHPMailer/src/Exception.php';
	require __DIR__ . '/PHPMailer/src/PHPMailer.php';
	require __DIR__ . '/PHPMailer/src/SMTP.php';
	
	class Templates {

		private $site_name = 'Mubbi NG';
		private $site_url = 'https://mubbi.com.ng';
		private $site_mail = 'mubbi@mubbi.com.ng';
		private $site_support_mail = 'support@mubbi.com.ng';
		private $site_contact_mail = 'contact@mubbi.com.ng';
        private $site_contact_link = '07077222747';
        private $site_contact = '070-7722-2747';

		public function sendEmail($to, $toName, $subj, $msg) {
			$mail = new PHPMailer(true);
			try {
			    //Server settings
			    //$mail->SMTPDebug = SMTP::DEBUG_SERVER;                //Enable verbose debug output
			    $mail->isSMTP();                                     //Send using SMTP
			    $mail->Host       = 'mubbi.com.ng';               //Set the SMTP server to send through
			    $mail->SMTPAuth   = true;                          //Enable SMTP authentication
			    $mail->Username   = 'support@mubbi.com.ng';         //SMTP username
			    $mail->Password   = '_Al!RmoGE+Wm';             //SMTP password
			    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;//Enable implicit TLS encryption
			    $mail->Port       = 465;                       //TCP port to connect to; use 587 if you have set `SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS`

			    //Recipients
			    $mail->setFrom('support@mubbi.com.ng', 'Mubbi NG');
			    $mail->addAddress($to, $toName);     //Add a recipient
			    $mail->addReplyTo('support@mubbi.com.ng', 'Mubbi NG Support');

			    //Content
			    $mail->CharSet = PHPMailer::CHARSET_UTF8;
			    $mail->isHTML(true);
			    $mail->Subject = $subj;
			    $mail->Body    = $msg;

			    $mail->send();
			    return true;
			}
			catch(Exception $e) {
				return false;
				// echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
			}
		}

        public function _subscribe($_data){
        	$title = 'Newsletter Subscription';
        	$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style></head><body>
        		<div class="email-container">
        		<!-- Header -->
        		<div class="header">
        		<h1>Welcome to Mubbi!</h1>
        		</div>
        		<p>Thank you for subscribing to our newsletter! We are excited to have you on board.</p>
        		<p>You can look forward to receiving updates on our latest news, exclusive content, and special offers. We promise to keep our content engaging and valuable.</p>
        		<p>If you ever have any questions or feedback, please do not hesitate to reach out to us at support@mubbi.com.ng.</p>
        		<p>Welcome to our community!</p>
        		<div class="footer">
        		<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
     
        		<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Company Logo">
        		<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:'.$this->site_contact_link.'">'.$this->site_contact.'</a></p>
        		</div></div></body></html>';
        	if ($this->sendEmail($_data["email"],'Mubbi User',$title,$message)) {
        		return true;
        	}
        	return false;
        }

		public function _registration($_data){
			$title = 'Account Registration';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style></head><body>
				<div class="email-container">
				<!-- Header -->
				<div class="header">
				<h1>Welcome to Mubbi, '.$_data["firstname"].'</h1>
				</div>
				<p>Your account on www.mubbi.com.ng was successfully created. Use the activation code below to activate your account now.</p>
				<p>Code: '.$_data["token"].'</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Company Logo">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:'.$this->site_contact_link.'">'.$this->site_contact.'</a></p>
				</div></div></body></html>';
			if ($this->sendEmail($_data["user_email"],$_data["firstname"],$title,$message)) {
        		return true;
        	}
        	return false;
		}

		public function _activation_code($_data){
			$title = 'Activation Code';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style></head><body>
				<div class="email-container">
				<!-- Header -->
				<div class="header">
				<h1>Hello, '.$_data["firstname"].'</h1>
				</div>
				<p>Copy the activation code below to activate your account.</p>
				<p>Code: '.$_data["token"].'</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Company Logo">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:'.$this->site_contact_link.'">'.$this->site_contact.'</a></p>
				</div></div></body></html>';
			if ($this->sendEmail($_data["user_email"],$_data["firstname"],$title,$message)) {
        		return true;
        	}
        	return false;
		}

		/** Merchant app: numeric code entry (not web reset link only). */
		public function _merchant_password_reset_code($_data){
			$title = 'Mubbi Merchant - Password Reset Code';
			$code = htmlspecialchars((string) ($_data['token'] ?? ''), ENT_QUOTES, 'UTF-8');
			$firstname = htmlspecialchars((string) ($_data['firstname'] ?? 'Merchant'), ENT_QUOTES, 'UTF-8');
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.code {font-size: 28px;font-weight: bold;letter-spacing: 4px;text-align: center;margin: 20px 0;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style></head><body>
				<div class="email-container">
				<div class="header"><h1>Password reset</h1></div>
				<p>Hello, '.$firstname.',</p>
				<p>Enter this code in the Mubbi Merchant app to set a new password:</p>
				<p class="code">'.$code.'</p>
				<p>If you did not request this, you can ignore this email.</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Mubbi">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				</div></div></body></html>';
			if ($this->sendEmail($_data['user_email'], $_data['firstname'], $title, $message)) {
				return true;
			}
			return false;
		}

		/** Email when a followed shop lists a new product (tbl_preference.offer). */
		public function _followed_shop_new_product_email($_data) {
			$shop = htmlspecialchars((string) ($_data['shop_name'] ?? 'A shop you follow'), ENT_QUOTES, 'UTF-8');
			$product = htmlspecialchars((string) ($_data['product_name'] ?? 'New product'), ENT_QUOTES, 'UTF-8');
			$price = htmlspecialchars((string) ($_data['price_display'] ?? ''), ENT_QUOTES, 'UTF-8');
			$title = 'New product at ' . $shop;
			$firstname = htmlspecialchars((string) ($_data['firstname'] ?? ''), ENT_QUOTES, 'UTF-8');
			$greeting = $firstname !== '' ? 'Hello, ' . $firstname . ',' : 'Hello,';
			$priceLine = $price !== '' ? '<p><strong>Price:</strong> ' . $price . '</p>' : '';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . $title . '</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.preview {font-size: 16px;margin: 16px 0;padding: 12px;background: #f5f8fb;border-radius: 8px;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style></head><body>
				<div class="email-container">
				<div class="header"><h1>New listing</h1></div>
				<p>' . $greeting . '</p>
				<p><strong>' . $shop . '</strong> just added a new product on Mubbi Market:</p>
				<p class="preview">' . $product . '</p>
				' . $priceLine . '
				<p>Open the Mubbi Market app to view and shop.</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Mubbi">
				<p>Copyright © 2024 ' . $this->site_name . '. All rights reserved.</p>
				</div></div></body></html>';
			if ($this->sendEmail($_data['user_email'], $firstname !== '' ? $firstname : 'Mubbi user', $title, $message)) {
				return true;
			}
			return false;
		}

		/** Email when someone sends a chat or dispute message. */
		public function _new_chat_message_email($_data) {
			$appName = htmlspecialchars((string) ($_data['app_name'] ?? 'Mubbi'), ENT_QUOTES, 'UTF-8');
			$title = 'New message on ' . $appName;
			$firstname = htmlspecialchars((string) ($_data['firstname'] ?? ''), ENT_QUOTES, 'UTF-8');
			$sender = htmlspecialchars((string) ($_data['sender_name'] ?? 'Someone'), ENT_QUOTES, 'UTF-8');
			$preview = htmlspecialchars((string) ($_data['message_preview'] ?? ''), ENT_QUOTES, 'UTF-8');
			$greeting = $firstname !== '' ? 'Hello, ' . $firstname . ',' : 'Hello,';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . $title . '</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.preview {font-size: 16px;margin: 16px 0;padding: 12px;background: #f5f8fb;border-radius: 8px;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style></head><body>
				<div class="email-container">
				<div class="header"><h1>New message</h1></div>
				<p>' . $greeting . '</p>
				<p><strong>' . $sender . '</strong> sent you a message on ' . $appName . ':</p>
				<p class="preview">' . $preview . '</p>
				<p>Open the app to read and reply.</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Mubbi">
				<p>Copyright © 2024 ' . $this->site_name . '. All rights reserved.</p>
				</div></div></body></html>';
			if ($this->sendEmail($_data['user_email'], $firstname !== '' ? $firstname : 'Mubbi user', $title, $message)) {
				return true;
			}
			return false;
		}

		public function _reset_password($_data){
			$title = 'Password Reset';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style><link rel="stylesheet" href="'.$this->site_url.'/asset/css/bootstrap.min.css'.'"></head><body>
				<div class="email-container">
				<!-- Header -->
				<div class="header">
				<h1>Password Reset Link</h1>
				</div>
				<p>Dear '.$_data["firstname"].', Click the button below to reset your account password.</p>
				<p class="text-center"><a href="'.$this->site_url.'/reset/'.$_data["uid"].'/'.$_data["token"].'" class="btn btn-primary btn-outline-secondary">Reset Password</a></p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Company Logo">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:'.$this->site_contact_link.'">'.$this->site_contact.'</a></p>
				</div></div></body></html>';
			if ($this->sendEmail($_data["user_email"],$_data["firstname"],$title,$message)) {
        		return true;
        	}
        	return false;
		}

		public function _order_creation($_data){
			$title = 'Your Order Has Been Placed!';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style><link rel="stylesheet" href="'.$this->site_url.'/asset/css/bootstrap.min.css'.'"></head><body>
				<div class="email-container">
				<!-- Header -->
				<div class="header">
				<h1>Thank You For Your Order!</h1>
				</div>
				<p>Dear '.$_data["firstname"].',</p>
				<p>We are happy to let you know that we have received your order. Your order ID is <strong>'.$_data["order_uid"].'</strong>.</p>
				<p>The seller will update your order shortly with shipment information, after which you can proceed to make payment.</p>
				<p>Thank you.</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Company Logo">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:'.$this->site_contact_link.'">'.$this->site_contact.'</a></p>
				</div></div></body></html>';
			if ($this->sendEmail($_data["user_email"],$_data["firstname"],$title,$message)) {
        		return true;
        	}
        	return false;
		}

		public function _seller_new_order_alert($_data){
			$title = 'New Order Received!';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style><link rel="stylesheet" href="'.$this->site_url.'/asset/css/bootstrap.min.css'.'"></head><body>
				<div class="email-container">
				<!-- Header -->
				<div class="header">
				<h1>New Order Alert</h1>
				</div>
				<p>Dear '.$_data["seller_name"].',</p>
				<p>You have received a new order <strong>'.$_data["order_uid"].'</strong> from <strong>'.$_data["buyer_name"].'</strong>.</p>
				<p>Please review the order and set the shipping price or details as soon as possible.</p>
				<p class="text-center"><a href="'.$this->site_url.'/biz/order-single.php?id='.$_data["order_uid"].'" class="btn btn-primary btn-outline-secondary">View Order</a></p>
				<p>If you have any questions or need assistance, feel free to contact our support team.</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Company Logo">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:'.$this->site_contact_link.'">'.$this->site_contact.'</a></p>
				</div></div></body></html>';
			if ($this->sendEmail($_data["seller_email"],$_data["seller_name"],$title,$message)) {
        		return true;
        	}
        	return false;
		}

		public function _order_accepted($_data){
			$title = 'Your Order Has Been Accepted!';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style><link rel="stylesheet" href="'.$this->site_url.'/asset/css/bootstrap.min.css'.'"></head><body>
				<div class="email-container">
				<!-- Header -->
				<div class="header">
				<h1>Your Order Has Been Accepted!</h1>
				</div>
				<p>Dear '.$_data["firstname"].',</p>
				<p>Good news! The seller has accepted your order <strong>'.$_data["order_uid"].'</strong> and shipping price has been set. You can now proceed to make payment to complete your purchase.</p>
				<p class="text-center"><a href="'.$this->site_url.'/invoice.php?id='.$_data["order_uid"].'" class="btn btn-primary btn-outline-secondary">Pay for Your Order</a></p>
				<p>If you have any questions or need assistance, feel free to contact our support team.</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Company Logo">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:'.$this->site_contact_link.'">'.$this->site_contact.'</a></p>
				</div></div></body></html>';
			if ($this->sendEmail($_data["user_email"],$_data["firstname"],$title,$message)) {
        		return true;
        	}
        	return false;
		}

		public function _order_paid($_data){
			$title = 'Payment Received - Order Confirmed!';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style><link rel="stylesheet" href="'.$this->site_url.'/asset/css/bootstrap.min.css'.'"></head><body>
				<div class="email-container">
				<!-- Header -->
				<div class="header">
				<h1>Payment Successful!</h1>
				</div>
				<p>Dear '.$_data["firstname"].',</p>
				<p>We have received your payment for order <strong>'.$_data["order_uid"].'</strong>. Thank you for completing your purchase!</p>
				<p>The seller will now process and ship your order. You will receive another email with tracking or delivery details once your order is shipped.</p>
				<p class="text-center"><a href="'.$this->site_url.'/invoice.php?id='.$_data["order_uid"].'" class="btn btn-primary btn-outline-secondary">View Your Order</a></p>
				<p>If you have any questions or need assistance, feel free to contact our support team.</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Company Logo">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:'.$this->site_contact_link.'">'.$this->site_contact.'</a></p>
				</div></div></body></html>';
			if ($this->sendEmail($_data["user_email"],$_data["firstname"],$title,$message)) {
        		return true;
        	}
        	return false;
		}

		public function _seller_payment_alert($_data){
			$title = 'Payment Received for Your Order!';
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style><link rel="stylesheet" href="'.$this->site_url.'/asset/css/bootstrap.min.css'.'"></head><body>
				<div class="email-container">
				<!-- Header -->
				<div class="header">
				<h1>Order Payment Received</h1>
				</div>
				<p>Dear '.$_data["seller_name"].',</p>
				<p>Payment has been received for order <strong>'.$_data["order_uid"].'</strong> from <strong>'.$_data["buyer_name"].'</strong>.</p>
				<p>Please proceed to ship or deliver the order as soon as possible.</p>
				<p class="text-center"><a href="'.$this->site_url.'/biz/order-single.php?id='.$_data["order_uid"].'" class="btn btn-primary btn-outline-secondary">View Order Details</a></p>
				<p>If you have any questions or need assistance, feel free to contact our support team.</p>
				<div class="footer">
				<img src="https://mubbi.com.ng/asset/img/logo.png" alt="Company Logo">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:'.$this->site_contact_link.'">'.$this->site_contact.'</a></p>
				</div></div></body></html>';
			if ($this->sendEmail($_data["seller_email"],$_data["seller_name"],$title,$message)) {
        		return true;
        	}
        	return false;
		}

	}
?>