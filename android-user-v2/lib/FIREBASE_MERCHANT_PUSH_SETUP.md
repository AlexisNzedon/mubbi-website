# Push notifications (FCM)

| App | Firebase project | `device_type` in `tbl_fcm_tokens` |
|-----|------------------|-----------------------------------|
| Mubbi Market (buyer) | **mubbi-market** | `android_user` |
| Mubbi Merchant (seller) | **mubbi-merchant** | `android_merchant` |

One person can use **both** apps with the same `user_id`. The table should have **at most 2 rows** for that user (one per `device_type`). The same `fcm_token` on both rows is normal on one phone.

## Service account JSON (server)

- Buyer pushes: `android-user-v2/lib/firebase-service-account.json`
- Merchant pushes: `android-user-v2/lib/firebase-service-account-merchant.json`

Deploy both to production.

## Sending

- Buyer message → merchant: `recipient_app_type = android_merchant`
- Merchant reply → buyer: `recipient_app_type = android_user`

Registration: `register-fcm-token.php` (buyer) and `android-business-v2/register-fcm-token.php` (merchant). Logic in `lib/fcm_register.php`.

## Test

Production requires `TEST_FCM_KEY` from `lib/config.php` as `?key=...`:

`test-fcm.php?key=YOUR_KEY&project=merchant&token=FCM_TOKEN`

Or by user id: `...&user_id=UID-...`

Local WAMP does not require `key`.

## DB cleanup

See `migrations/012_fcm_tokens_unique.sql`.
