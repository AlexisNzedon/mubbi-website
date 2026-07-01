<?php
	require_once('asset/php/Setting.php');
	$setting = new Setting();

	if (isset($_SESSION["loggedUser"]['sessionType']) && $_SESSION["loggedUser"]['sessionType'] != '') {
		if ($_SESSION["loggedUser"]['sessionType'] == 'user') {header("Location: ".$setting->generate_url('en/account'));exit();}
		if ($_SESSION["loggedUser"]['sessionType'] == 'business') {header("Location: ".$setting->generate_url('en/vendor'));exit();}
	} else {
		unset($_SESSION["loggedUser"]['userID']);
		unset($_SESSION["loggedUser"]['loggedin']);
		unset($_SESSION["loggedUser"]['sessionType']);
		unset($_SESSION["loggedUser"]['sessionLastTime']);
		header("Location: ".$setting->site_url().'/log-in');
	}
?>