<?php
	require_once 'config.php';
	
	class Templates {

		private $site_name = 'Mubbi NG';
		private $site_url = 'https://mubbi.com.ng';
		private $site_support_mail = 'support@mubbi.com.ng';
		private $site_contact_mail = 'contact@mubbi.com.ng';
		
		public function _registration($_data){
			$title = $this->site_name.' Registration Information';
			$headers = "MIME-Version: 1.0" . PHP_EOL;
			$headers .= "Content-type: text/html; charset=utf-8" . PHP_EOL;
			$headers .= "From: $this->site_name Support Team <$this->site_support_mail>" . PHP_EOL;
			$headers .= "Organization: $this->site_name" . PHP_EOL;
			$headers .= "Reply-To: $this->site_name Support Team <$this->site_support_mail>" . PHP_EOL;
			$headers .= "Return-Path: $this->site_name <$this->site_support_mail>" . PHP_EOL;
			$headers .= "X-Priority: 3" . PHP_EOL;
			$headers .= "X-Mailer: PHP/" . phpversion() . PHP_EOL;
			$message = 'Click on the link below to be redirected to your registration page<br><a href="'.$_data['url'].'">Registration Page</a>';
			@mail($_data["email"],$title,$message,$headers,"-femail.support@mubbi.com.ng");
		}
		
		public function _new_admin($_data){
			$title = 'Account Registration';
			$headers = "MIME-Version: 1.0" . "\r\n";
			$headers .= "Content-type:text/html;charset=utf-8" . "\r\n";
			$headers .= "From: $this->site_name <$this->site_support_mail>" . "\r\n";
			$headers .= "Organization: $this->site_name" . "\r\n";
			$headers .= "Reply-To: $this->site_name Support Team <$this->site_support_mail>" . "\r\n";
			$headers .= "Return-Path: $this->site_name <$this->site_support_mail>" . "\r\n";
			$headers .= "X-Priority: 3" . "\r\n";
			$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
			$message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$title.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;}.email-container {width: 100%;margin: 0 auto;}.header {text-align: center;padding:15px 0;background-color: #f0f0f0;}.header img {max-width: 100%;}.footer {text-align: center;padding:15px 0;background-color: #f0f0f0;}.footer img {max-width: 100px;height: auto;}</style></head><body>
				<div class="email-container">
				<!-- Header -->
				<div class="header">
				<img src="'.$this->site_url.'/asset/img/logo.png" alt="Company Logo">
				<h1>Welcome to Mubbi, '.$_data['name'].'!</h1>
				<p>Click on the link below to create your account</p>
				<a href="'.$_data['url'].'">Registration Page</a>
				</div>
				
				<div class="footer">
				<p>Copyright © 2024 '.$this->site_name.'. All rights reserved.</p>
				<img src="'.$this->site_url.'/asset/img/logo.png" alt="Company Logo">
				<p>No. 24, EZENWAKA ESTATES ADJACENT CIHCOTEL HOTEL, AWKA, ANAMBRA STATE, NIGERIA</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:07077222747">070-7722-2747</a></p>
				</div></div></body></html>';
			@mail($_data["email"],$title,$message,$headers,"-fmubbi@mubbi.com.ng");
		}

		public function sendEmail($to, $toName, $subject, $message) {
			$headers = "MIME-Version: 1.0" . "\r\n";
			$headers .= "Content-type:text/html;charset=utf-8" . "\r\n";
			$headers .= "From: $this->site_name <$this->site_support_mail>" . "\r\n";
			$headers .= "Organization: $this->site_name" . "\r\n";
			$headers .= "Reply-To: $this->site_name Support Team <$this->site_support_mail>" . "\r\n";
			$headers .= "Return-Path: $this->site_name <$this->site_support_mail>" . "\r\n";
			$headers .= "X-Priority: 3" . "\r\n";
			$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
			
			// Wrap message in HTML template
			$html_message = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$subject.'</title><style>body, html {margin: 0;padding: 0;font-family: Arial, sans-serif;background-color: #f5f5f5;}.email-container {max-width: 600px;margin: 0 auto;background-color: #ffffff;}.header {text-align: center;padding:20px;background-color: #f0f0f0;border-bottom: 2px solid #ddd;}.header img {max-width: 150px;height: auto;}.content {padding: 20px;line-height: 1.6;color: #333;}.footer {text-align: center;padding:20px;background-color: #f0f0f0;border-top: 2px solid #ddd;font-size: 12px;color: #666;}.footer img {max-width: 100px;height: auto;margin-top: 10px;}</style></head><body>
				<div class="email-container">
				<div class="header">
				<img src="'.$this->site_url.'/asset/img/logo.png" alt="'.$this->site_name.' Logo">
				</div>
				<div class="content">
				'.$message.'
				</div>
				<div class="footer">
				<p>Copyright © '.date('Y').' '.$this->site_name.'. All rights reserved.</p>
				<p>No. 24, EZENWAKA ESTATES ADJACENT CIHCOTEL HOTEL, AWKA, ANAMBRA STATE, NIGERIA</p>
				<p>Email: <a href="mailto:'.$this->site_contact_mail.'">'.$this->site_contact_mail.'</a> | Phone: <a href="tel:07077222747">070-7722-2747</a></p>
				</div>
				</div>
				</body></html>';
			
			$result = @mail($to, $subject, $html_message, $headers, "-f{$this->site_support_mail}");
			return $result;
		}
	}
?>