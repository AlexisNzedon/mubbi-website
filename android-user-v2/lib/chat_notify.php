<?php
/**
 * Push + email delivery for new chat/dispute messages.
 */
require_once __DIR__ . '/FirebaseNotification.php';

/**
 * @param Auth $auth
 * @param array{
 *   recipient_user_id: string,
 *   sender_name: string,
 *   message_preview: string,
 *   recipient_app_type: string,
 *   data?: array
 * } $params
 */
function mubbi_deliver_chat_notification($auth, array $params) {
    $recipientId = trim((string) ($params['recipient_user_id'] ?? ''));
    $senderName = trim((string) ($params['sender_name'] ?? 'Someone'));
    $preview = trim((string) ($params['message_preview'] ?? ''));
    $appType = trim((string) ($params['recipient_app_type'] ?? ''));
    $data = is_array($params['data'] ?? null) ? $params['data'] : [];

    if ($recipientId === '' || $preview === '') {
        return;
    }

    try {
        $fcm = ($appType === 'android_merchant')
            ? FirebaseNotification::forMerchant()
            : FirebaseNotification::forMarket();
        if (!$fcm->notifyChatMessage($recipientId, $senderName, $preview, $data, $appType)) {
            error_log("chat notify FCM failed recipient={$recipientId} app={$appType}");
        }
    } catch (Throwable $e) {
        error_log('chat notify FCM exception: ' . $e->getMessage());
    }

    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $recipientId]);
    if ($user === false) {
        return;
    }
    $email = trim((string) ($user['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return;
    }

    $appLabel = $appType === 'android_merchant' ? 'Mubbi Merchant' : 'Mubbi Market';
    if (!method_exists($auth, '_new_chat_message_email')) {
        return;
    }
    if (!$auth->_new_chat_message_email([
        'user_email' => $email,
        'firstname' => trim((string) ($user['first_name'] ?? '')),
        'sender_name' => $senderName,
        'message_preview' => $preview,
        'app_name' => $appLabel,
        'chat_id' => (string) ($data['chat_id'] ?? ''),
        'chat_type' => (string) ($data['chat_type'] ?? 'chat'),
    ])) {
        error_log("chat notify email failed recipient={$recipientId}");
    }
}
