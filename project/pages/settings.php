<?php
$title = 'Site Settings';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <h3>
                Site Settings
            </h3>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="#">Configuration</a></li>
                <li class="breadcrumb-item active">Site Settings</li>
            </ol>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="row">
                <!-- General Settings -->
                <div class="col-lg-6 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">General Settings</h4>
                        </div>
                        <div class="box-body">
                            <form id="generalSettings">
                                <div class="form-group">
                                    <label for="site_name">Site Name</label>
                                    <input type="text" class="form-control" id="site_name" name="site_name" placeholder="Enter site name">
                                </div>
                                <div class="form-group">
                                    <label for="site_email">Site Email</label>
                                    <input type="email" class="form-control" id="site_email" name="site_email" placeholder="Enter site email">
                                </div>
                                <div class="form-group">
                                    <label for="site_phone">Contact Phone</label>
                                    <input type="tel" class="form-control" id="site_phone" name="site_phone" placeholder="Enter contact phone">
                                </div>
                                <div class="form-group">
                                    <label for="site_address">Site Address</label>
                                    <textarea class="form-control" id="site_address" name="site_address" rows="3" placeholder="Enter site address"></textarea>
                                </div>
                                <div class="form-group">
                                    <label for="site_description">Site Description</label>
                                    <textarea class="form-control" id="site_description" name="site_description" rows="4" placeholder="Enter site description"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Save General Settings</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Business Settings -->
                <div class="col-lg-6 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Business Settings</h4>
                        </div>
                        <div class="box-body">
                            <form id="businessSettings">
                                <div class="form-group">
                                    <label for="currency">Default Currency</label>
                                    <select class="form-control" id="currency" name="currency">
                                        <option value="NGN">Nigerian Naira (NGN)</option>
                                        <option value="USD">US Dollar (USD)</option>
                                        <option value="EUR">Euro (EUR)</option>
                                        <option value="GBP">British Pound (GBP)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="commission_rate">Commission Rate (%)</label>
                                    <input type="number" class="form-control" id="commission_rate" name="commission_rate" placeholder="Enter commission rate" step="0.01" min="0" max="100">
                                </div>
                                <div class="form-group">
                                    <label for="min_withdrawal">Minimum Withdrawal Amount</label>
                                    <input type="number" class="form-control" id="min_withdrawal" name="min_withdrawal" placeholder="Enter minimum withdrawal amount" step="0.01" min="0">
                                </div>
                                <div class="form-group">
                                    <label for="max_withdrawal">Maximum Withdrawal Amount</label>
                                    <input type="number" class="form-control" id="max_withdrawal" name="max_withdrawal" placeholder="Enter maximum withdrawal amount" step="0.01" min="0">
                                </div>
                                <div class="form-group">
                                    <label for="business_approval">Business Approval Required</label>
                                    <select class="form-control" id="business_approval" name="business_approval">
                                        <option value="1">Yes</option>
                                        <option value="0">No</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-success">Save Business Settings</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Email Settings -->
                <div class="col-lg-6 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Email Settings</h4>
                        </div>
                        <div class="box-body">
                            <form id="emailSettings">
                                <div class="form-group">
                                    <label for="smtp_host">SMTP Host</label>
                                    <input type="text" class="form-control" id="smtp_host" name="smtp_host" placeholder="Enter SMTP host">
                                </div>
                                <div class="form-group">
                                    <label for="smtp_port">SMTP Port</label>
                                    <input type="number" class="form-control" id="smtp_port" name="smtp_port" placeholder="Enter SMTP port">
                                </div>
                                <div class="form-group">
                                    <label for="smtp_username">SMTP Username</label>
                                    <input type="text" class="form-control" id="smtp_username" name="smtp_username" placeholder="Enter SMTP username">
                                </div>
                                <div class="form-group">
                                    <label for="smtp_password">SMTP Password</label>
                                    <input type="password" class="form-control" id="smtp_password" name="smtp_password" placeholder="Enter SMTP password">
                                </div>
                                <div class="form-group">
                                    <label for="smtp_encryption">SMTP Encryption</label>
                                    <select class="form-control" id="smtp_encryption" name="smtp_encryption">
                                        <option value="none">None</option>
                                        <option value="ssl">SSL</option>
                                        <option value="tls">TLS</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-info">Save Email Settings</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Security Settings -->
                <div class="col-lg-6 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Security Settings</h4>
                        </div>
                        <div class="box-body">
                            <form id="securitySettings">
                                <div class="form-group">
                                    <label for="session_timeout">Session Timeout (minutes)</label>
                                    <input type="number" class="form-control" id="session_timeout" name="session_timeout" placeholder="Enter session timeout" min="5" max="1440">
                                </div>
                                <div class="form-group">
                                    <label for="max_login_attempts">Max Login Attempts</label>
                                    <input type="number" class="form-control" id="max_login_attempts" name="max_login_attempts" placeholder="Enter max login attempts" min="3" max="10">
                                </div>
                                <div class="form-group">
                                    <label for="password_min_length">Minimum Password Length</label>
                                    <input type="number" class="form-control" id="password_min_length" name="password_min_length" placeholder="Enter minimum password length" min="6" max="20">
                                </div>
                                <div class="form-group">
                                    <label for="two_factor_auth">Two-Factor Authentication</label>
                                    <select class="form-control" id="two_factor_auth" name="two_factor_auth">
                                        <option value="1">Enabled</option>
                                        <option value="0">Disabled</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="ip_whitelist">IP Whitelist (comma-separated)</label>
                                    <textarea class="form-control" id="ip_whitelist" name="ip_whitelist" rows="3" placeholder="Enter allowed IP addresses"></textarea>
                                </div>
                                <button type="submit" class="btn btn-warning">Save Security Settings</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Maintenance Settings -->
                <div class="col-lg-12 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Maintenance Settings</h4>
                        </div>
                        <div class="box-body">
                            <form id="maintenanceSettings">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="maintenance_mode">Maintenance Mode</label>
                                            <select class="form-control" id="maintenance_mode" name="maintenance_mode">
                                                <option value="0">Disabled</option>
                                                <option value="1">Enabled</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="maintenance_message">Maintenance Message</label>
                                            <textarea class="form-control" id="maintenance_message" name="maintenance_message" rows="4" placeholder="Enter maintenance message"></textarea>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="backup_frequency">Backup Frequency</label>
                                            <select class="form-control" id="backup_frequency" name="backup_frequency">
                                                <option value="daily">Daily</option>
                                                <option value="weekly">Weekly</option>
                                                <option value="monthly">Monthly</option>
                                                <option value="manual">Manual Only</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="log_retention">Log Retention (days)</label>
                                            <input type="number" class="form-control" id="log_retention" name="log_retention" placeholder="Enter log retention days" min="1" max="365">
                                        </div>
                                        <div class="form-group">
                                            <button type="button" class="btn btn-danger" id="clearLogs">Clear All Logs</button>
                                            <button type="button" class="btn btn-info" id="createBackup">Create Backup</button>
                                            <button type="button" class="btn btn-warning" id="initDefaults">Initialize Defaults</button>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Save Maintenance Settings</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- System Information -->
                <div class="col-lg-12 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">System Information</h4>
                        </div>
                        <div class="box-body">
                            <div class="row" id="systemInfo">
                                <div class="col-lg-6">
                                    <p><strong>Loading system information...</strong></p>
                                </div>
                            </div>
                            <button type="button" class="btn btn-info" id="refreshSystemInfo">Refresh Info</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- /.content -->
    </div>
</div>
<!-- /.content-wrapper -->


<?php
require_once('../assets/auth/footer.php');
?>
