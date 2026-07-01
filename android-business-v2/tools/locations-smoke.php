<?php
/**
 * One-time diagnostic for locations API + LOC-36640104219
 * Open: http://localhost/WAJUC/Mubbi-Web/android-business-v2/tools/locations-smoke.php
 * Delete this file after debugging.
 */
header('Content-Type: text/plain; charset=utf-8');

require dirname(__DIR__, 2) . '/android-user-v2/lib/config.php';

$locId = $_GET['location'] ?? 'LOC-36640104219';
$userId = $_GET['user_id'] ?? 'UID-56416802542';

echo "API database (config.php): " . DB_DATABASE . "\n\n";

$c = @new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
if ($c->connect_error) {
    echo "CONNECT FAILED: {$c->connect_error}\n";
    exit;
}

$t = $c->query("SHOW TABLES LIKE 'tbl_business_location'");
echo "tbl_business_location in " . DB_DATABASE . ': ' . (($t && $t->num_rows) ? "YES\n" : "NO — table is in another DB (e.g. wajuc_mubbi-v2)?\n");

$esc = $c->real_escape_string($locId);
$r = $c->query("SELECT * FROM tbl_business_location WHERE location='$esc' LIMIT 1");
echo "\nRow for $locId:\n";
if ($r && $r->num_rows > 0) {
    print_r($r->fetch_assoc());
} else {
    echo "(not found in " . DB_DATABASE . ")\n";
}

if (DB_DATABASE !== 'wajuc_mubbi-v2') {
    $c2 = @new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, 'wajuc_mubbi-v2');
    if (!$c2->connect_error) {
        $r2 = $c2->query("SELECT location,business,state,lga,town FROM tbl_business_location WHERE location='$esc' LIMIT 1");
        echo "\nSame row in wajuc_mubbi-v2:\n";
        if ($r2 && $r2->num_rows > 0) {
            print_r($r2->fetch_assoc());
            echo "\n>>> Fix: set DB_DATABASE to wajuc_mubbi-v2 in android-user-v2/lib/config.php\n";
            echo ">>> OR copy tbl_business_location into wajuc_mubbi\n";
        } else {
            echo "(not found)\n";
        }
    }
}

echo "\n--- POST locations.php?type=list ---\n";
$ch = curl_init();
$url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
    . dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/locations.php';
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['type' => 'list', 'user_id' => $userId]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
]);
$listBody = curl_exec($ch);
$listCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "HTTP $listCode\n$listBody\n";

echo "\n--- POST locations.php?type=update (no changes) for $locId ---\n";
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'type' => 'update',
        'user_id' => $userId,
        'location' => $locId,
        'state' => 'Anambra',
        'lga' => 'Awka South',
        'town' => 'Awka',
        'address' => 'test',
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
]);
$updBody = curl_exec($ch);
$updCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "HTTP $updCode\n$updBody\n";

echo "\nDone.\n";
