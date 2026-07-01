<?php

/**
 * Fix apostrophes corrupted by legacy XSS() (&#039; → 039;s). Pass through new text unchanged.
 */
function repairApiText($auth, string $text): string
{
    if ($auth !== null && method_exists($auth, 'repairQuotedText')) {
        return $auth->repairQuotedText($text);
    }
    return $text;
}

/**
 * Seller reply fields for review API payloads (when columns exist).
 *
 * @return array{seller_reply: string, seller_reply_date: string}
 */
function reviewSellerReplyFields($auth, array $rev): array
{
    $reply = trim((string) ($rev['seller_reply'] ?? ''));
    if ($reply === '') {
        return ['seller_reply' => '', 'seller_reply_date' => ''];
    }
    $ts = (int) ($rev['seller_reply_at'] ?? 0);
    $date = '';
    if ($ts > 0) {
        $date = $auth->getDate((string) $ts, 'unix') . ' ' . $auth->getTime((string) $ts, 'unix');
    }
    return [
        'seller_reply' => repairApiText($auth, $reply),
        'seller_reply_date' => $date,
    ];
}
