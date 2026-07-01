<?php
/**
 * Fix Notification Recipients Script
 * 
 * This script fixes missing recipient records for notifications and message boards
 * that were created before the account type bug was fixed.
 * 
 * Run this once to fix existing notifications/message boards.
 */
$title = 'Fix Notification Recipients';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

// Use the existing $authed object from User.php (already loaded in header)
// This avoids duplicate includes of Auth.php and config.php
// We don't need NotificationManager or MessageBoardManager - just use Auth directly
global $authed;
$auth = $authed;

$results = array();
$errors = array();

if (isset($_POST['fix_notifications'])) {
    try {
        // Get all notifications with target_type='buyers' that might be missing recipients
        $notifications = $auth->getData('table', "tbl_admin_notifications WHERE target_type='buyers' AND status=1",false,false);
        
        if ($notifications && is_array($notifications)) {
            foreach ($notifications as $notification) {
                $notification_id = $notification['notification_id'];
                
                // Check if recipient records exist
                $existing_recipients = $auth->getData('table', "tbl_notification_recipients WHERE notification_id='$notification_id'",false,false);
                
                if (empty($existing_recipients)) {
                    // No recipients found - need to create them
                    // Get all buyers (user accounts)
                    $buyers = $auth->getData('table', "tbl_user WHERE acc_type='user' AND account_status != 2",false,false);
                    
                    if ($buyers && is_array($buyers)) {
                        $now = time();
                        $conn = $auth->connect();
                        $inserted = 0;
                        
                        if ($conn) {
                            // Insert recipients in chunks
                            $chunk_size = 500;
                            $user_chunks = array_chunk(array_map(function($u) { return $u['unique_id']; }, $buyers), $chunk_size);
                            
                            foreach ($user_chunks as $chunk) {
                                $values = array();
                                foreach ($chunk as $user_id) {
                                    $escaped_notif_id = $conn->real_escape_string($notification_id);
                                    $escaped_user_id = $conn->real_escape_string($user_id);
                                    $values[] = "('$escaped_notif_id', '$escaped_user_id', $now)";
                                }
                                
                                $query = 'INSERT IGNORE INTO tbl_notification_recipients (notification_id, user_id, created_at) VALUES ' . implode(', ', $values);
                                
                                if ($conn->query($query)) {
                                    $inserted += count($chunk);
                                }
                            }
                            $conn->close();
                        }
                        
                        $results[] = "Fixed notification '{$notification['title']}' - Added $inserted recipient records";
                    }
                } else {
                    $results[] = "Notification '{$notification['title']}' already has " . count($existing_recipients) . " recipient records";
                }
            }
        }
        
        // Fix message boards
        $message_boards = $auth->getData('table', "tbl_message_board WHERE target_type='buyers' AND status=1",false,false);
        
        if ($message_boards && is_array($message_boards)) {
            foreach ($message_boards as $message_board) {
                // Find associated notification record
                $notif = $auth->getData('tableAll', 'tbl_admin_notifications where type = "message_board" and created_at = "'.$message_board['created_at'].'"', false,false);
                
                if ($notif) {
                    $notification_id = $notif['notification_id'];
                    
                    // Check if recipient records exist
                    $existing_recipients = $auth->getData('table', "tbl_notification_recipients WHERE notification_id='$notification_id'",false,false);
                    
                    if (empty($existing_recipients)) {
                        // Get all buyers
                        $buyers = $auth->getData('table', "tbl_user WHERE acc_type='user' AND account_status != 2",false,false);
                        
                        if ($buyers && is_array($buyers)) {
                            $now = time();
                            $conn = $auth->connect();
                            $inserted = 0;
                            
                            if ($conn) {
                                foreach ($buyers as $buyer) {
                                    $user_id = $buyer['unique_id'];
                                    $result = $auth->sqlInsert(
                                        'INSERT IGNORE INTO tbl_notification_recipients (notification_id, user_id, created_at) VALUES (?, ?, ?)',
                                        'ssi',
                                        $notification_id,
                                        $user_id,
                                        $now
                                    );
                                    
                                    if ($result !== -1) {
                                        $inserted++;
                                    }
                                }
                                $conn->close();
                            }
                            
                            $results[] = "Fixed message board '{$message_board['title']}' - Added $inserted recipient records";
                        }
                    } else {
                        $results[] = "Message board '{$message_board['title']}' already has " . count($existing_recipients) . " recipient records";
                    }
                }
            }
        }
        
    } catch (Exception $e) {
        $errors[] = "Error: " . $e->getMessage();
    }
}
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <h3>Fix Notification Recipients</h3>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('dashboard') ?>"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="breadcrumb-item active">Fix Notification Recipients</li>
            </ol>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="row">
                <div class="col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Fix Missing Recipient Records</h4>
                        </div>
                        <div class="box-body">
                            <div class="alert alert-info">
                                <h4><i class="icon fa fa-info"></i> About This Tool</h4>
                                <p>This tool fixes missing recipient records for notifications and message boards that were created before the account type bug was fixed.</p>
                                <p><strong>What it does:</strong></p>
                                <ul>
                                    <li>Finds all notifications/message boards with target_type='buyers'</li>
                                    <li>Checks if recipient records exist</li>
                                    <li>Creates missing recipient records for all buyers (acc_type='user')</li>
                                </ul>
                            </div>
                            
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger">
                                    <h4>Errors:</h4>
                                    <ul>
                                        <?php foreach ($errors as $error): ?>
                                            <li><?php echo htmlspecialchars($error); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($results)): ?>
                                <div class="alert alert-success">
                                    <h4>Results:</h4>
                                    <ul>
                                        <?php foreach ($results as $result): ?>
                                            <li><?php echo htmlspecialchars($result); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <button type="submit" name="fix_notifications" class="btn btn-primary btn-lg">
                                    <i class="fa fa-wrench"></i> Fix Notification Recipients
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<?php
require_once('../assets/auth/footer.php');
?>

