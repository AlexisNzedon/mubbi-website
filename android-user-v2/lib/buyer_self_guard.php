<?php
/**
 * Prevent buyers from purchasing from or chatting with their own shop.
 */

function mubbi_buyer_owns_product($auth, string $buyerUserId, string $productId): bool
{
    if ($buyerUserId === '' || $productId === '') {
        return false;
    }
    $product = $auth->getData(false, 'tbl_product', ['product' => $productId]);
    if ($product === false) {
        return false;
    }
    if (($product['user'] ?? '') === $buyerUserId) {
        return true;
    }
    $businessId = $product['business'] ?? '';
    if ($businessId !== '') {
        $bizUser = $auth->getData('user', 'tbl_business', ['business' => $businessId]);
        if ($bizUser !== false && $bizUser === $buyerUserId) {
            return true;
        }
    }
    return false;
}

function mubbi_buyer_owns_shop($auth, string $buyerUserId, string $shopId): bool
{
    if ($buyerUserId === '' || $shopId === '') {
        return false;
    }
    $shopUser = $auth->getData('user', 'tbl_shop', ['shop' => $shopId]);
    if ($shopUser !== false && $shopUser === $buyerUserId) {
        return true;
    }
    $businessId = $auth->getData('business', 'tbl_shop', ['shop' => $shopId]);
    if ($businessId !== false && $businessId !== '') {
        $bizUser = $auth->getData('user', 'tbl_business', ['business' => $businessId]);
        if ($bizUser !== false && $bizUser === $buyerUserId) {
            return true;
        }
    }
    return false;
}

function mubbi_buyer_owns_business($auth, string $buyerUserId, string $businessId): bool
{
    if ($buyerUserId === '' || $businessId === '') {
        return false;
    }
    $bizUser = $auth->getData('user', 'tbl_business', ['business' => $businessId]);
    return $bizUser !== false && $bizUser === $buyerUserId;
}

function mubbi_self_purchase_message(): string
{
    return 'You cannot buy from your own shop. Use the Mubbi Merchant app to manage your listings.';
}

function mubbi_self_chat_message(): string
{
    return 'You cannot message your own shop.';
}
