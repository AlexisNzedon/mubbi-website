<?php
/**
 * Wishlist helpers — resolve product → shop/business and insert cart rows safely.
 */

/**
 * @return array{product_id:string,shop:string,business:?string,location:?string}|null
 */
function mubbi_wishlist_resolve_product($auth, $rawProdId) {
	$prod_id = trim((string) $rawProdId);
	if ($prod_id === '') {
		return null;
	}

	$pro = $auth->getData(false, 'tbl_product', array('product' => $prod_id));
	if (!$pro || !is_array($pro)) {
		$slugKey = strtolower($prod_id);
		$pro = $auth->getData(false, 'tbl_product', array('slug' => $slugKey));
		if ($pro && is_array($pro)) {
			$prod_id = $pro['product'];
		}
	}
	if (!$pro || !is_array($pro)) {
		return null;
	}

	$shop = $auth->getData('shop', 'tbl_product_shop', array('product' => $prod_id));
	if ($shop === false || $shop === null || $shop === '') {
		$list = $auth->getData(true, 'tbl_product_shop', array('product' => $prod_id));
		if (is_array($list) && count($list) > 0) {
			$shop = $list[0]['shop'] ?? '';
		}
	}

	$business = null;
	if (!empty($pro['business'])) {
		$business = $pro['business'];
	}

	if (($shop === false || $shop === null || $shop === '') && $business) {
		$shopRow = $auth->getData(false, 'tbl_shop', array('business' => $business, 'status' => 1));
		if (!$shopRow || !is_array($shopRow)) {
			$shops = $auth->getData(true, 'tbl_shop', array('business' => $business, 'status' => 1));
			if (is_array($shops) && count($shops) > 0) {
				$shopRow = $shops[0];
			}
		}
		if ($shopRow && is_array($shopRow) && !empty($shopRow['shop'])) {
			$shop = $shopRow['shop'];
		}
	}

	if ($shop && !$business) {
		$business = $auth->getData('business', 'tbl_shop', array('shop' => $shop));
		if ($business === false || $business === '') {
			$business = null;
		}
	}

	if ($shop === false || $shop === null || $shop === '') {
		return null;
	}

	$location = null;
	$db = defined('DB_DATABASE') ? DB_DATABASE : '';
	$hasBl = false;
	if ($db !== '') {
		$chk = $auth->sqlSelect(
			'SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema=? AND table_name=?',
			'ss',
			$db,
			'tbl_business_location'
		);
		if ($chk && $chk->num_rows > 0) {
			$row = $chk->fetch_assoc();
			$hasBl = ((int) ($row['c'] ?? 0)) > 0;
		}
	}
	if ($hasBl && $shop) {
		$locRow = $auth->getData(false, 'tbl_business_location', array('legacy_shop' => $shop, 'status' => 1));
		if ($locRow && is_array($locRow) && !empty($locRow['location'])) {
			$location = $locRow['location'];
		}
	}

	return array(
		'product_id' => $prod_id,
		'shop' => $shop,
		'business' => $business ?: null,
		'location' => $location,
	);
}

/**
 * @return array{error:bool,msg:string,wish?:string,prodID?:string}
 */
function mubbi_wishlist_add($auth, $userId, $rawProdId) {
	$user = trim((string) $userId);
	if ($user === '') {
		return array('error' => true, 'msg' => 'Sign in to save items.');
	}

	$ctx = mubbi_wishlist_resolve_product($auth, $rawProdId);
	if (!$ctx) {
		return array('error' => true, 'msg' => 'Product not found.');
	}

	$prod_id = $ctx['product_id'];
	$shop = $ctx['shop'];

	$exists = $auth->sqlSelect(
		'SELECT product FROM tbl_cart WHERE user=? AND product=? AND type=? AND status=1',
		'sss',
		$user,
		$prod_id,
		'wishlist'
	);
	if ($exists && $exists->num_rows > 0) {
		return array('error' => true, 'msg' => 'Item already added to wishlist!');
	}

	$db = defined('DB_DATABASE') ? DB_DATABASE : '';

	$hasBizCol = false;
	$hasLocCol = false;
	if ($db !== '') {
		$colChk = $auth->sqlSelect(
			'SELECT column_name FROM information_schema.columns WHERE table_schema=? AND table_name=? AND column_name IN (\'business\',\'location\')',
			'ss',
			$db,
			'tbl_cart'
		);
		if ($colChk) {
			while ($row = $colChk->fetch_assoc()) {
				if ($row['column_name'] === 'business') {
					$hasBizCol = true;
				}
				if ($row['column_name'] === 'location') {
					$hasLocCol = true;
				}
			}
		}
	}

	if ($hasBizCol && $hasLocCol) {
		$sql = $auth->sqlInsert(
			'INSERT INTO tbl_cart(user,type,product,shop,color,quantity,siz,status,created,business,location) VALUES(?,"wishlist",?,?,?,0,?,1,?,?,?)',
			'ssssssss',
			$user,
			$prod_id,
			$shop,
			'',
			'',
			(string) time(),
			$ctx['business'] ?? '',
			$ctx['location'] ?? ''
		);
	} elseif ($hasBizCol) {
		$sql = $auth->sqlInsert(
			'INSERT INTO tbl_cart(user,type,product,shop,color,quantity,siz,status,created,business) VALUES(?,"wishlist",?,?,?,0,?,1,?,?)',
			'sssssss',
			$user,
			$prod_id,
			$shop,
			'',
			'',
			(string) time(),
			$ctx['business'] ?? ''
		);
	} else {
		$sql = $auth->sqlInsert(
			'INSERT INTO tbl_cart(user,type,product,shop,color,quantity,siz,status,created) VALUES(?,"wishlist",?,?,?,0,?,1,?)',
			'ssssss',
			$user,
			$prod_id,
			$shop,
			'',
			'',
			(string) time()
		);
	}

	if ($sql !== -1) {
		return array(
			'error' => false,
			'msg' => 'Item has been added to wishlist',
			'wish' => 'true',
			'prodID' => $prod_id,
		);
	}

	return array('error' => true, 'msg' => 'Failed to add item to wishlist, please try again.');
}
