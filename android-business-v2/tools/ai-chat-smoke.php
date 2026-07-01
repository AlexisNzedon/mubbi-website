<?php
/**
 * CLI smoke test for ai-assistant.php chat action.
 * Usage: php tools/ai-chat-smoke.php UID-56416802542
 */
$_SERVER['REQUEST_METHOD'] = 'POST';
$userId = $argv[1] ?? '';
if ($userId === '') {
    fwrite(STDERR, "Usage: php ai-chat-smoke.php <user_id>\n");
    exit(1);
}
$_POST = [
    'action' => 'chat',
    'user_id' => $userId,
    'query' => 'Say hello in one short sentence.',
    'business_id' => '',
];
chdir(dirname(__DIR__));
include 'ai-assistant.php';
