<?php
$title = 'AI Assistant Settings';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

$conn = $authed->connect();
$settings = [];
if ($conn) {
    $res = $conn->query("SELECT setting_key, setting_value FROM tbl_ai_settings");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}

function aiv($key, $default = '', $settings = []) {
    return htmlspecialchars($settings[$key] ?? $default);
}
?>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <h3>AI Assistant Settings</h3>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('Dashboard') ?>"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="#">Site Settings</a></li>
                <li class="breadcrumb-item active">AI Assistant Settings</li>
            </ol>
        </div>

        <section class="content">
            <div id="alert-box"></div>

            <div class="row">
                <!-- Provider & API Key -->
                <div class="col-lg-6 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">AI Provider</h4>
                        </div>
                        <div class="box-body">
                            <div class="form-group">
                                <label>Provider</label>
                                <select class="form-control" id="ai_provider">
                                    <option value="gemini" <?php if(aiv('provider','gemini',$settings)==='gemini') echo 'selected'; ?>>Google Gemini</option>
                                    <option value="openai" <?php if(aiv('provider','gemini',$settings)==='openai') echo 'selected'; ?>>OpenAI</option>
                                </select>
                                <small class="text-muted">Select which AI provider to use</small>
                            </div>
                            <div class="form-group">
                                <label>API Key</label>
                                <input type="password" class="form-control" id="ai_api_key" value="<?php echo aiv('api_key','',$settings); ?>" placeholder="Enter your API key">
                                <small class="text-muted">Your provider API key (stored securely in DB)</small>
                            </div>
                            <div class="form-group">
                                <label>Base URL</label>
                                <input type="text" class="form-control" id="ai_base_url" value="<?php echo aiv('base_url','https://generativelanguage.googleapis.com/v1beta',$settings); ?>" placeholder="https://generativelanguage.googleapis.com/v1beta">
                                <small class="text-muted">API base URL (default for Gemini: https://generativelanguage.googleapis.com/v1beta)</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Model & Quota -->
                <div class="col-lg-6 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Model & Limits</h4>
                        </div>
                        <div class="box-body">
                            <div class="form-group">
                                <label>Model</label>
                                <input type="text" class="form-control" id="ai_model" value="<?php echo aiv('model','gemini-2.0-flash-exp',$settings); ?>" placeholder="gemini-2.0-flash-exp">
                                <small class="text-muted">Gemini: gemini-2.0-flash-exp, gemini-1.5-flash | OpenAI: gpt-3.5-turbo, gpt-4</small>
                            </div>
                            <div class="form-group">
                                <label>Daily Quota (questions per user per day)</label>
                                <input type="number" class="form-control" id="ai_daily_quota" value="<?php echo aiv('daily_quota','5',$settings); ?>" min="1" max="100">
                                <small class="text-muted">How many AI questions each seller can ask per day</small>
                            </div>
                            <div class="form-group">
                                <label>Show Floating AI Button in App</label>
                                <select class="form-control" id="ai_show_fab">
                                    <option value="1" <?php if(aiv('show_floating_button','1',$settings)==='1') echo 'selected'; ?>>Yes</option>
                                    <option value="0" <?php if(aiv('show_floating_button','1',$settings)==='0') echo 'selected'; ?>>No</option>
                                </select>
                                <small class="text-muted">Show/hide the AI assistant floating button in the seller app</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <button type="button" class="btn btn-primary btn-lg" id="save-ai-settings">
                        <i class="fa fa-save"></i> Save AI Settings
                    </button>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('save-ai-settings').addEventListener('click', function() {
        var btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

        var data = new URLSearchParams();
        data.append('action', 'save_ai_settings');
        data.append('provider', document.getElementById('ai_provider').value);
        data.append('api_key', document.getElementById('ai_api_key').value.trim());
        data.append('model', document.getElementById('ai_model').value.trim());
        data.append('base_url', document.getElementById('ai_base_url').value.trim());
        data.append('daily_quota', document.getElementById('ai_daily_quota').value);
        data.append('show_floating_button', document.getElementById('ai_show_fab').value);

        fetch('api/ai-settings-api.php', {
            method: 'POST',
            body: data
        })
        .then(function(res) { return res.json(); })
        .then(function(res) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save"></i> Save AI Settings';
            if (res.success) {
                if (typeof toastr !== 'undefined') toastr.success('AI settings saved!');
                else alert('AI settings saved!');
            } else {
                if (typeof toastr !== 'undefined') toastr.error(res.message || 'Failed to save');
                else alert(res.message || 'Failed to save');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save"></i> Save AI Settings';
            if (typeof toastr !== 'undefined') toastr.error('Network error');
            else alert('Network error');
        });
    });
});
</script>

<?php require_once('../assets/auth/footer.php'); ?>
