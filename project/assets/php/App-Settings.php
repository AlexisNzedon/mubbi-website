<?php
require_once('Auth.php');

class AppSettings extends Auth {
    
    private $settings_table = 'tbl_app_settings';
    
    public function __construct() {
        try {
            $this->createSettingsTable();
        } catch (Exception $e) {
            error_log("AppSettings::__construct - Error creating settings table: " . $e->getMessage());
        }
    }
    
    /**
     * Create settings table if it doesn't exist
     */
    private function createSettingsTable() {
        $query = "CREATE TABLE IF NOT EXISTS `{$this->settings_table}` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `setting_key` varchar(100) NOT NULL,
            `setting_value` text,
            `setting_type` varchar(50) NOT NULL DEFAULT 'general',
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `setting_key` (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        // Use sqlSelect for CREATE TABLE since it doesn't return data
        $this->sqlSelect($query);
    }
    
    /**
     * Load settings by type
     */
    public function loadSettings($type = null) {
        try {
            if ($type) {
                $query = "SELECT setting_key, setting_value FROM {$this->settings_table} WHERE setting_type = ?";
                $result = $this->sqlSelect($query, 's', $type);
            } else {
                $query = "SELECT setting_key, setting_value, setting_type FROM {$this->settings_table}";
                $result = $this->sqlSelect($query);
            }
            
            $settings = array();
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    if ($type) {
                        $settings[$row['setting_key']] = $row['setting_value'];
                    } else {
                        $settings[$row['setting_type']][$row['setting_key']] = $row['setting_value'];
                    }
                }
            }
            
            return $settings;
        } catch (Exception $e) {
            error_log("AppSettings::loadSettings - Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Save settings by type
     */
    public function saveSettings($type, $data) {
        try {
            $success = true;
            
            foreach ($data as $key => $value) {
                $query = "INSERT INTO {$this->settings_table} (setting_key, setting_value, setting_type) 
                         VALUES (?, ?, ?) 
                         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP";
                
                $result = $this->sqlInsert($query, 'sss', $key, $value, $type);
                if ($result === -1) {
                    $success = false;
                    error_log("AppSettings::saveSettings - Failed to save setting: $key = $value");
                }
            }
            
            return $success;
        } catch (Exception $e) {
            error_log("AppSettings::saveSettings - Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get a specific setting value
     */
    public function getSetting($key, $default = null) {
        try {
            $query = "SELECT setting_value FROM {$this->settings_table} WHERE setting_key = ?";
            $result = $this->sqlSelect($query, 's', $key);
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                return $row['setting_value'];
            }
            
            return $default;
        } catch (Exception $e) {
            error_log("AppSettings::getSetting - Error: " . $e->getMessage());
            return $default;
        }
    }
    
    /**
     * Set a specific setting value
     */
    public function setSetting($key, $value, $type = 'general') {
        try {
            $query = "INSERT INTO {$this->settings_table} (setting_key, setting_value, setting_type) 
                     VALUES (?, ?, ?) 
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP";
            
            $result = $this->sqlInsert($query, 'sss', $key, $value, $type);
            return $result !== -1;
        } catch (Exception $e) {
            error_log("AppSettings::setSetting - Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Clear all logs
     */
    public function clearLogs() {
        try {
            // Clear error logs
            $logFiles = [
                '../error_log',
                '../project/pages/error_log',
                '../android-business/error_log'
            ];
            
            $cleared = 0;
            foreach ($logFiles as $logFile) {
                if (file_exists($logFile)) {
                    if (file_put_contents($logFile, '') !== false) {
                        $cleared++;
                    }
                }
            }
            
            // Clear database logs if they exist
            $query = "DELETE FROM tbl_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)";
            $this->sqlUpdate($query);
            
            return $cleared > 0;
        } catch (Exception $e) {
            error_log("AppSettings::clearLogs - Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create system backup
     */
    public function createBackup() {
        try {
            $backupDir = '../backups/';
            if (!file_exists($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            
            $timestamp = date('Y-m-d_H-i-s');
            $backupFile = $backupDir . 'backup_' . $timestamp . '.sql';
            
            // Database backup
            $dbHost = DB_HOST;
            $dbUser = DB_USERNAME;
            $dbPass = DB_PASSWORD;
            $dbName = DB_DATABASE;
            
            $command = "mysqldump -h{$dbHost} -u{$dbUser} -p{$dbPass} {$dbName} > {$backupFile}";
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0 && file_exists($backupFile)) {
                return array(
                    'success' => true,
                    'file' => $backupFile,
                    'size' => filesize($backupFile),
                    'timestamp' => $timestamp
                );
            }
            
            return false;
        } catch (Exception $e) {
            error_log("AppSettings::createBackup - Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get system information
     */
    public function getSystemInfo() {
        try {
            $info = array(
                'php_version' => PHP_VERSION,
                'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
                'database_version' => $this->getDatabaseVersion(),
                'disk_space' => disk_free_space('.'),
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size')
            );
            
            return $info;
        } catch (Exception $e) {
            error_log("AppSettings::getSystemInfo - Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get database version
     */
    private function getDatabaseVersion() {
        try {
            $query = "SELECT VERSION() as version";
            $result = $this->sqlSelect($query);
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                return $row['version'];
            }
            
            return 'Unknown';
        } catch (Exception $e) {
            return 'Unknown';
        }
    }
    
    /**
     * Initialize default settings
     */
    public function initializeDefaultSettings() {
        $defaultSettings = array(
            'general' => array(
                'site_name' => 'Mubbi Administrator',
                'site_email' => 'admin@mubbi.com.ng',
                'site_phone' => '+234-XXX-XXXX-XXX',
                'site_address' => 'Lagos, Nigeria',
                'site_description' => 'Mubbi - Your trusted marketplace platform'
            ),
            'business' => array(
                'currency' => 'NGN',
                'commission_rate' => '5.00',
                'min_withdrawal' => '1000.00',
                'max_withdrawal' => '1000000.00',
                'business_approval' => '1'
            ),
            'email' => array(
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => '587',
                'smtp_username' => '',
                'smtp_password' => '',
                'smtp_encryption' => 'tls'
            ),
            'security' => array(
                'session_timeout' => '60',
                'max_login_attempts' => '5',
                'password_min_length' => '8',
                'two_factor_auth' => '0',
                'ip_whitelist' => ''
            ),
            'maintenance' => array(
                'maintenance_mode' => '0',
                'maintenance_message' => 'We are currently performing maintenance. Please check back later.',
                'backup_frequency' => 'daily',
                'log_retention' => '30'
            )
        );
        
        foreach ($defaultSettings as $type => $settings) {
            foreach ($settings as $key => $value) {
                $this->setSetting($key, $value, $type);
            }
        }
    }
    
}

try {
    $appSettings = new AppSettings();
} catch (Exception $e) {
    error_log("AppSettings instantiation error: " . $e->getMessage());
    echo json_encode(array("status"=>"error","msg"=>"System error occurred"));
    exit;
}

if (isset($_REQUEST["action"])) {
    if(isset($_POST['csrf_token']) && $appSettings->validateToken($_POST['csrf_token'])){
        
        if($_REQUEST["action"]=="load"){
            $type = $_GET['type'] ?? null;
            $settings = $appSettings->loadSettings($type);
            if ($settings !== false) {
                echo json_encode(array('success' => true, 'data' => $settings));
            } else {
                echo json_encode(array('success' => false, 'message' => 'Failed to load settings'));
            }
        }
        
        if($_REQUEST["action"]=="save"){
            $type = $_POST['type'] ?? '';
            $data = $_POST['data'] ?? array();
            if (empty($type) || empty($data)) {
                echo json_encode(array('success' => false, 'message' => 'Missing required parameters'));
            } else {
                parse_str($data, $parsedData);
                if ($appSettings->saveSettings($type, $parsedData)) {
                    echo json_encode(array('success' => true, 'message' => 'Settings saved successfully'));
                } else {
                    echo json_encode(array('success' => false, 'message' => 'Failed to save settings'));
                }
            }
        }
        
        if($_REQUEST["action"]=="clear_logs"){
            if ($appSettings->clearLogs()) {
                echo json_encode(array('success' => true, 'message' => 'Logs cleared successfully'));
            } else {
                echo json_encode(array('success' => false, 'message' => 'Failed to clear logs'));
            }
        }
        
        if($_REQUEST["action"]=="create_backup"){
            $result = $appSettings->createBackup();
            if ($result && $result['success']) {
                echo json_encode(array('success' => true, 'message' => 'Backup created successfully', 'data' => $result));
            } else {
                echo json_encode(array('success' => false, 'message' => 'Failed to create backup'));
            }
        }
        
        if($_REQUEST["action"]=="system_info"){
            $info = $appSettings->getSystemInfo();
            if ($info !== false) {
                echo json_encode(array('success' => true, 'data' => $info));
            } else {
                echo json_encode(array('success' => false, 'message' => 'Failed to get system information'));
            }
        }
        
        if($_REQUEST["action"]=="init_defaults"){
            $appSettings->initializeDefaultSettings();
            echo json_encode(array('success' => true, 'message' => 'Default settings initialized'));
        }
        
        
    } else {
        echo json_encode(array("status"=>"error","msg"=>"Invalid Request"));
    }
}
?>
