<?php

require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/lib/wishlist_helpers.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

	if ($_POST['type'] == 'wishlist') {

		$user_id = $auth->XSS($_POST['user_id']);

		$wisharray = array();

		$sql = $auth->getData('table', "tbl_cart where type='wishlist' and user='$user_id'");

		if ($sql) {

			foreach ($sql as $cart) {

				$pro = $auth->getData(false, 'tbl_product', array('product' => $cart['product']));

				if (!$pro || !is_array($pro)) {
					continue;
				}

				$pImg = $auth->getData('tableAll', "tbl_product_details where product_id='" . $cart['product'] . "' and input_name='0'");

				if (!$pImg || !is_array($pImg) || empty($pImg['input_value'])) {

					$pImgFallback = $auth->sqlSelect(
						'SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=? ORDER BY id ASC LIMIT 1',
						'ss',
						$cart['product'],
						'0'
					);

					if ($pImgFallback && $pImgFallback->num_rows > 0) {
						$pImg = $pImgFallback->fetch_assoc();
					}
				}

				$imgFile = (is_array($pImg) && !empty($pImg['input_value'])) ? $pImg['input_value'] : '';

				$biz = null;
				$businessId = !empty($cart['business']) ? $cart['business'] : null;
				if ($businessId) {
					$biz = $auth->getData(false, 'tbl_business', array('business' => $businessId));
				}

				if (!$biz || !is_array($biz)) {
					$ctx = mubbi_wishlist_resolve_product($auth, $cart['product']);
					if ($ctx && !empty($ctx['business'])) {
						$biz = $auth->getData(false, 'tbl_business', array('business' => $ctx['business']));
					}
				}

				if (!$biz || !is_array($biz)) {
					$shop_id = $auth->getData(false, 'tbl_product_shop', array('product' => $cart['product']));
					if ($shop_id && is_array($shop_id) && !empty($shop_id['shop'])) {
						$shop = $auth->getData(false, 'tbl_shop', array('shop' => $shop_id['shop']));
						if ($shop && is_array($shop) && !empty($shop['business'])) {
							$biz = $auth->getData(false, 'tbl_business', array('business' => $shop['business']));
						}
					}
				}

				if (!$biz || !is_array($biz)) {
					continue;
				}

				$fullProdSlug = $pro['slug'] ?? '';
				$shortProdSlug = $fullProdSlug;

				if (strpos($fullProdSlug, '/') !== false) {
					$slugParts = array_values(array_filter(explode('/', $fullProdSlug)));
					if (count($slugParts) >= 2 && isset($biz['slug']) && $slugParts[0] === $biz['slug']) {
						$shortProdSlug = implode('/', array_slice($slugParts, 1));
					} elseif (!empty($slugParts)) {
						$shortProdSlug = end($slugParts);
					}
				}

				$wishArr = array(
					'wishID' => $cart['id'],
					'bizID' => $biz['business'],
					'bizSlug' => $biz['slug'] ?? '',
					'prodID' => $pro['product'],
					'prodSlug' => $shortProdSlug,
					'prodSlugFull' => $fullProdSlug,
					'product' => $pro['name'],
					'biz' => $biz['name'],
					'price' => $auth->naira($pro['price']),
					'wishImg' => $imgFile !== '' ? $auth->generate_url('asset/img/product/' . $imgFile) : '',
				);

				array_push($wisharray, $wishArr);
			}
		}

		echo json_encode(array('wish' => $wisharray));
		exit();
	}

	if ($_POST['type'] == 'remove_wishlist') {

		$user_id = $auth->XSS($_POST['user_id']);
		$id = $auth->XSS($_POST['prodID']);

		$ctx = mubbi_wishlist_resolve_product($auth, $id);
		if ($ctx) {
			$id = $ctx['product_id'];
		}

		$sql = $auth->sqlUpdate('DELETE from tbl_cart where product=? and user=? and type=?', 'sss', $id, $user_id, 'wishlist');

		if ($sql !== -1) {
			$wishArr = array('error' => false, 'msg' => 'Item Removed From Wishlist', 'wish' => 'false');
		} else {
			$wishArr = array('error' => true, 'msg' => 'Failed to remove item from wishlist, try again later');
		}

		echo json_encode($wishArr);
		exit();
	}

	if ($_POST['type'] == 'wishAdd') {

		$user = $auth->XSS($_POST['user_id']);
		$prod_id = $auth->XSS($_POST['prodID']);

		$result = mubbi_wishlist_add($auth, $user, $prod_id);
		echo json_encode($result);
		exit();
	}

	echo json_encode(array('error' => true, 'msg' => 'Invalid request.'));
	exit();
}

echo json_encode(array('error' => true, 'msg' => 'Method not allowed.'));
