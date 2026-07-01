<?php
/**
 * Local smoke test — run: php smoke_test.php
 * Delete or restrict on production.
 */
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['page'] = '1';

ob_start();
include __DIR__ . '/home.php';
$out = ob_get_clean();

$data = json_decode($out, true);
if (!is_array($data)) {
    fwrite(STDERR, "home.php: invalid JSON\n" . substr($out, 0, 200) . "\n");
    exit(1);
}
echo "home.php OK — keys: " . implode(', ', array_keys($data)) . "\n";
exit(0);
