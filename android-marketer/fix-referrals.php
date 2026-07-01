<?php
/**
 * Backfill script to add missing referral entries
 * This should be run once to fix any businesses created before referral tracking was added
 */

require_once '../asset/php/Auth.php';

echo "<h2>Referral Backfill Script</h2>";

// Get all businesses that don't have referral entries
$query = "
    SELECT DISTINCT b.business, b.user, b.created
    FROM tbl_business b
    LEFT JOIN tbl_marketer_referrals mr ON b.business = mr.business_id
    WHERE mr.id IS NULL AND b.status != 3
    ORDER BY b.created DESC
";

$result = $auth->connect()->query($query);

if (!$result) {
    die("Query failed: " . $auth->connect()->error);
}

echo "<p>Found " . $result->num_rows . " businesses without referral entries.</p>";

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; padding: 5px;'>";
    echo "<tr><th>Business ID</th><th>Merchant ID</th><th>Created</th><th>Action</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['business']) . "</td>";
        echo "<td>" . htmlspecialchars($row['user']) . "</td>";
        echo "<td>" . date('Y-m-d H:i:s', $row['created']) . "</td>";
        echo "<td>";
        echo "<form method='POST' style='display:inline;'>";
        echo "<input type='hidden' name='business_id' value='" . htmlspecialchars($row['business']) . "'>";
        echo "<input type='hidden' name='merchant_id' value='" . htmlspecialchars($row['user']) . "'>";
        echo "<input type='text' name='marketer_id' placeholder='Marketer ID' required>";
        echo "<button type='submit' name='action' value='add_referral'>Add Referral</button>";
        echo "</form>";
        echo "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_referral') {
    $business_id = $auth->XSS($_POST['business_id']);
    $merchant_id = $auth->XSS($_POST['merchant_id']);
    $marketer_id = $auth->XSS($_POST['marketer_id']);
    
    // Verify the marketer exists
    $marketer = $auth->getData(false, 'tbl_marketer', array('unique_id' => $marketer_id));
    if (!$marketer) {
        echo "<p style='color:red;'>Error: Marketer ID not found: $marketer_id</p>";
        exit;
    }
    
    // Verify the business exists and belongs to the merchant
    $business = $auth->getData(false, 'tbl_business', array('business' => $business_id, 'user' => $merchant_id));
    if (!$business) {
        echo "<p style='color:red;'>Error: Business not found or doesn't belong to merchant</p>";
        exit;
    }
    
    // Check if referral already exists
    $existing = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id=?', 
        'sss', $marketer_id, $merchant_id, $business_id);
    
    if ($existing && $existing->num_rows > 0) {
        echo "<p style='color:orange;'>Warning: Referral already exists!</p>";
    } else {
        // Add the referral
        $sql = $auth->sqlInsert(
            'INSERT INTO tbl_marketer_referrals(marketer_id, merchant_user_id, business_id, created_at) VALUES (?,?,?,?)', 
            'sssi', 
            $marketer_id, 
            $merchant_id, 
            $business_id, 
            $business['created']
        );
        
        if ($sql !== -1) {
            echo "<p style='color:green;'>✓ Referral added successfully!</p>";
            echo "<p><a href='fix-referrals.php'>Refresh</a></p>";
        } else {
            echo "<p style='color:red;'>Error: Failed to add referral</p>";
        }
    }
}

echo "<hr>";
echo "<h3>Debug: Check Marketer Referrals</h3>";
echo "<form method='GET'>";
echo "<input type='text' name='check_marketer' placeholder='Marketer ID' required>";
echo "<button type='submit'>Check</button>";
echo "</form>";

if (isset($_GET['check_marketer'])) {
    $marketer_id = $auth->XSS($_GET['check_marketer']);
    $referrals = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=?', 's', $marketer_id);
    
    echo "<h4>Referrals for Marketer: $marketer_id</h4>";
    if ($referrals && $referrals->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; padding: 5px;'>";
        echo "<tr><th>ID</th><th>Merchant ID</th><th>Business ID</th><th>Created</th></tr>";
        while ($row = $referrals->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['merchant_user_id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['business_id']) . "</td>";
            echo "<td>" . date('Y-m-d H:i:s', $row['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No referrals found for this marketer.</p>";
    }
}
?>

