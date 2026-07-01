<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once dirname(__DIR__) . '/android-user-v2/lib/chat_notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

/**
 * Parse legacy tbl_chat.message JSON into API message rows.
 */
function parseChatMessagesJson(string $json, string $merchantUserId, $auth = null): array
{
    $data = json_decode($json, true);
    if (!is_array($data)) {
        return [];
    }
    $msgs = [];
    foreach ($data as $timestamp => $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $from = $entry['from'] ?? 'user';
        $text = $entry['message'] ?? '';
        if ($auth !== null && method_exists($auth, 'repairQuotedText')) {
            $text = $auth->repairQuotedText($text);
        }
        $ts = is_numeric($timestamp) ? (int) $timestamp : 0;
        $isBusiness = ($from === 'business');
        $msgs[] = [
            'id' => (string) $ts,
            'sender' => $isBusiness ? $merchantUserId : 'buyer',
            'message' => $text,
            'created' => $ts,
            'is_mine' => $isBusiness,
        ];
    }
    usort($msgs, static fn ($a, $b) => ($a['created'] <=> $b['created']));
    return $msgs;
}

/**
 * @return array{name: string, photo_url: string}
 */
function buyerPeerProfile($auth, string $buyerUserId): array
{
    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $buyerUserId]);
    if ($user === false) {
        return ['name' => 'Buyer', 'photo_url' => ''];
    }
    $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    if ($name === '') {
        $name = 'Buyer';
    }
    $photo = trim((string) ($user['photo'] ?? ''));
    $photoUrl = '';
    if ($photo !== '' && $photo !== 'avatar.webp') {
        $photoUrl = $auth->generate_url('asset/img/user/' . $photo);
    }
    return ['name' => $name, 'photo_url' => $photoUrl];
}

function appendChatMessageJson(array $existing, string $from, string $text): array
{
    $ts = time();
    while (isset($existing[(string) $ts])) {
        $ts++;
    }
    $existing[(string) $ts] = ['from' => $from, 'message' => $text];
    return $existing;
}

function chatPreviewFromJson(string $json, $auth = null): string
{
    $data = json_decode($json, true);
    if (!is_array($data) || count($data) === 0) {
        return '';
    }
    $last = end($data);
    $text = is_array($last) ? (string) ($last['message'] ?? '') : '';
    if ($auth !== null && method_exists($auth, 'repairQuotedText')) {
        return $auth->repairQuotedText($text);
    }
    return $text;
}

/**
 * Load tbl_chat by public chat id (CID-…) or numeric row id.
 */
function resolveChatForMerchant($auth, MerchantHelpers $helpers, string $chatId, string $userId): ?array
{
    $bizIds = $helpers->businessIdsForUser($userId);
    $row = $auth->getData(false, 'tbl_chat', ['chat' => $chatId]);
    if ($row === false && ctype_digit($chatId)) {
        $row = $auth->getData(false, 'tbl_chat', ['id' => $chatId]);
    }
    if ($row === false) {
        return null;
    }
    $biz = $row['business'] ?? '';
    if (!in_array($biz, $bizIds, true)) {
        return null;
    }
    return $row;
}

try {
    $action = str_replace('-', '_', $_POST['action'] ?? $_POST['type'] ?? '');
    $userId = $auth->XSS($_POST['user_id'] ?? '');
    $helpers = new MerchantHelpers($auth);
    $bizIds = $helpers->businessIdsForUser($userId);
    $bizIn = count($bizIds) > 0 ? '"' . implode('","', array_map(static fn ($id) => addslashes($id), $bizIds)) . '"' : '"0"';
    $conn = $auth->connect();

    if ($action === 'chat_list') {
        $list = [];
        $res = $conn->query(
            "SELECT c.*, u.first_name, u.last_name FROM tbl_chat c 
             LEFT JOIN tbl_user u ON c.user=u.unique_id
             WHERE c.business IN ($bizIn) AND c.status=1 ORDER BY c.updated DESC"
        );
        if ($res) {
            while ($c = $res->fetch_assoc()) {
                $preview = chatPreviewFromJson($c['message'] ?? '', $auth);
                $buyerId = $c['user'] ?? '';
                $peer = buyerPeerProfile($auth, $buyerId);
                $peerName = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
                if ($peerName === '') {
                    $peerName = $peer['name'];
                }
                $list[] = [
                    'chat_id' => $c['chat'],
                    'id' => (int) ($c['id'] ?? 0),
                    'user' => $buyerId,
                    'peer_name' => $peerName,
                    'peer_photo' => $peer['photo_url'],
                    'unread' => (int) ($c['b_read'] ?? 0) > 0,
                    'updated' => (int) $c['updated'],
                    'last_message' => $preview,
                ];
            }
        }
        echo json_encode(['error' => false, 'chats' => $list]);
        exit;
    }

    if ($action === 'chat_msg') {
        $chatKey = $auth->XSS($_POST['chat_id'] ?? $_POST['chat'] ?? '');
        $chat = resolveChatForMerchant($auth, $helpers, $chatKey, $userId);
        if ($chat === null) {
            echo json_encode(['error' => true, 'message' => 'Chat not found']);
            exit;
        }
        $publicId = $chat['chat'];
        $auth->sqlUpdate('UPDATE tbl_chat SET b_read=0 WHERE chat=?', 's', $publicId);
        $msgs = parseChatMessagesJson($chat['message'] ?? '{}', $userId, $auth);
        $peer = buyerPeerProfile($auth, $chat['user'] ?? '');
        echo json_encode([
            'error' => false,
            'messages' => $msgs,
            'chat_id' => $publicId,
            'peer_name' => $peer['name'],
            'peer_photo' => $peer['photo_url'],
            'buyer_user_id' => $chat['user'] ?? '',
        ]);
        exit;
    }

    if ($action === 'open_chat') {
        $buyerId = $auth->XSS($_POST['buyer_user_id'] ?? $_POST['buyer_id'] ?? '');
        $businessId = $auth->XSS($_POST['business_id'] ?? $_POST['biz_id'] ?? '');
        if ($businessId === '' && count($bizIds) > 0) {
            $businessId = $bizIds[0];
        }
        $message = $auth->XSS($_POST['message'] ?? $_POST['msg'] ?? '');
        if ($buyerId === '' || $businessId === '') {
            echo json_encode(['error' => true, 'message' => 'Buyer and business required']);
            exit;
        }
        if (!in_array($businessId, $bizIds, true)) {
            echo json_encode(['error' => true, 'message' => 'Business not found']);
            exit;
        }
        $chatId = '';
        $res = $auth->sqlSelect('SELECT chat FROM tbl_chat WHERE user=? AND business=? AND status=1 LIMIT 1', 'ss', $buyerId, $businessId);
        if ($res && $res->num_rows > 0) {
            $chatId = $res->fetch_assoc()['chat'] ?? '';
        }
        $now = (string) time();
        if ($chatId === '') {
            $chatId = 'CID-' . rand(11111111111, 99999999999);
            $auth->sqlInsert(
                'INSERT INTO tbl_chat(chat,user,business,message,u_read,b_read,status,created,updated) VALUES (?,?,?,?,0,0,1,?,?)',
                'ssssss',
                $chatId,
                $buyerId,
                $businessId,
                '{}',
                $now,
                $now
            );
        }
        if ($message !== '') {
            $chat = $auth->getData(false, 'tbl_chat', ['chat' => $chatId]);
            $existing = json_decode($chat['message'] ?? '{}', true);
            if (!is_array($existing)) {
                $existing = [];
            }
            $existing = appendChatMessageJson($existing, 'business', $message);
            $ts = (string) time();
            $json = json_encode($existing);
            $auth->sqlUpdate(
                'UPDATE tbl_chat SET message=?,updated=?,u_read=1,b_read=0 WHERE chat=?',
                'sss',
                $json,
                $ts,
                $chatId
            );
            $chatRow = $auth->getData(false, 'tbl_chat', ['chat' => $chatId]);
            if ($buyerId !== '' && $chatRow) {
                $biz = $auth->getData(false, 'tbl_business', ['business' => $businessId]);
                $senderName = is_array($biz) ? trim((string) ($biz['name'] ?? 'Store')) : 'Store';
                $numericChatId = $chatRow['id'] ?? $chatId;
                mubbi_deliver_chat_notification($auth, [
                    'recipient_user_id' => $buyerId,
                    'sender_name' => $senderName,
                    'message_preview' => $message,
                    'recipient_app_type' => 'android_user',
                    'data' => [
                        'chat_id' => (string) $numericChatId,
                        'chat_type' => 'chat',
                        'user_name' => $senderName,
                    ],
                ]);
            }
        }
        echo json_encode(['error' => false, 'chat_id' => $chatId]);
        exit;
    }

    if ($action === 'send_msg') {
        $chatKey = $auth->XSS($_POST['chat_id'] ?? '');
        $message = $auth->XSS($_POST['message'] ?? $_POST['msg'] ?? '');
        if ($message === '') {
            echo json_encode(['error' => true, 'message' => 'Message required']);
            exit;
        }
        $chat = resolveChatForMerchant($auth, $helpers, $chatKey, $userId);
        if ($chat === null) {
            echo json_encode(['error' => true, 'message' => 'Chat not found']);
            exit;
        }
        $publicId = $chat['chat'];
        $existing = json_decode($chat['message'] ?? '{}', true);
        if (!is_array($existing)) {
            $existing = [];
        }
        $existing = appendChatMessageJson($existing, 'business', $message);
        $ts = (string) time();
        $json = json_encode($existing);
        $ok = $auth->sqlUpdate(
            'UPDATE tbl_chat SET message=?,updated=?,u_read=1,b_read=0 WHERE chat=?',
            'sss',
            $json,
            $ts,
            $publicId
        );
        if ($ok === false) {
            echo json_encode(['error' => true, 'message' => 'Send failed']);
            exit;
        }
        $buyerId = $chat['user'] ?? '';
        $biz = $auth->getData(false, 'tbl_business', ['business' => $chat['business'] ?? '']);
        $senderName = is_array($biz) ? trim((string) ($biz['name'] ?? 'Store')) : 'Store';
        if ($buyerId !== '') {
            $numericChatId = $chat['id'] ?? $publicId;
            mubbi_deliver_chat_notification($auth, [
                'recipient_user_id' => $buyerId,
                'sender_name' => $senderName,
                'message_preview' => $message,
                'recipient_app_type' => 'android_user',
                'data' => [
                    'chat_id' => (string) $numericChatId,
                    'chat_type' => 'chat',
                    'user_name' => $senderName,
                ],
            ]);
        }
        echo json_encode(['error' => false, 'message' => 'Sent']);
        exit;
    }

    echo json_encode(['error' => true, 'message' => 'Unknown action']);
} catch (Throwable $e) {
    error_log('chat.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => true, 'message' => 'Server error']);
}
