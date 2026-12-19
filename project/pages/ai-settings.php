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
                                    <option value="anthropic" <?php if(aiv('provider','gemini',$settings)==='anthropic') echo 'selected'; ?>>Anthropic Claude</option>
                                </select>
                                <small class="text-muted">Select which AI provider to use</small>
                            </div>
                            <div class="form-group">
                                <label>API Key</label>
                                <input type="password" autocomplete="new-password" class="form-control" id="ai_api_key" value="" placeholder="<?php echo !empty($settings['api_key']) ? 'Saved key — leave blank to keep it' : 'Enter your API key'; ?>">
                                <small class="text-muted">Your provider API key is stored on the server and never shown after saving.</small>
                            </div>
                            <div class="form-group">
                                <label>Base URL</label>
                                <input type="text" class="form-control" id="ai_base_url" value="<?php echo aiv('base_url','https://generativelanguage.googleapis.com/v1beta',$settings); ?>" placeholder="https://generativelanguage.googleapis.com/v1beta">
                                <small class="text-muted">Gemini: https://generativelanguage.googleapis.com/v1beta · Anthropic: https://api.anthropic.com</small>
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
                                <small class="text-muted">Claude: claude-haiku-5-5 | Gemini: gemini-2.5-flash-lite | OpenAI: provider-supported model</small>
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
                    <div class="box">
                        <div class="box-header with-border"><h4 class="box-title">Product Listing Generation</h4></div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>Enable Generate with AI</label>
                                    <select class="form-control" id="listing_enabled">
                                        <option value="1" <?php if(aiv('listing_enabled','0',$settings)==='1') echo 'selected'; ?>>Enabled</option>
                                        <option value="0" <?php if(aiv('listing_enabled','0',$settings)!=='1') echo 'selected'; ?>>Disabled</option>
                                    </select>
                                    <small class="text-muted">Controls the product wizard feature independently of AI chat.</small>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Daily generations per seller</label>
                                    <input type="number" class="form-control" id="listing_daily_quota" value="<?php echo aiv('listing_daily_quota','15',$settings); ?>" min="1" max="100">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Provider</label>
                                    <select class="form-control" id="listing_provider">
                                        <option value="anthropic" <?php if(aiv('listing_provider','anthropic',$settings)==='anthropic') echo 'selected'; ?>>Anthropic Claude</option>
                                        <option value="gemini" <?php if(aiv('listing_provider','anthropic',$settings)==='gemini') echo 'selected'; ?>>Google Gemini</option>
                                        <option value="openai" <?php if(aiv('listing_provider','anthropic',$settings)==='openai') echo 'selected'; ?>>OpenAI</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Product generation API key</label>
                                    <input type="password" autocomplete="new-password" class="form-control" id="listing_api_key" value="" placeholder="<?php echo !empty($settings['listing_api_key']) ? 'Saved key — leave blank to keep it' : 'Enter product generation API key'; ?>">
                                    <small class="text-muted">The saved key is never displayed.</small>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Product generation model</label>
                                    <input type="text" class="form-control" id="listing_model" value="<?php echo aiv('listing_model','claude-haiku-5-5',$settings); ?>">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Higher accuracy retry model (Claude)</label>
                                    <input type="text" class="form-control" id="listing_high_accuracy_model" value="<?php echo aiv('listing_high_accuracy_model','claude-sonnet-5-5',$settings); ?>">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Provider base URL</label>
                                    <input type="text" class="form-control" id="listing_base_url" value="<?php echo aiv('listing_base_url','https://api.anthropic.com',$settings); ?>">
                                </div>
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
    var chatProvider = document.getElementById('ai_provider');
    var previousProvider = chatProvider.value;
    chatProvider.addEventListener('change', function() {
        var model = document.getElementById('ai_model');
        var baseUrl = document.getElementById('ai_base_url');
        var defaultModels = ['gemini-2.0-flash-exp', 'gemini-2.5-flash-lite', 'gpt-3.5-turbo', 'claude-haiku-5-5'];
        var defaultBaseUrls = [
            'https://generativelanguage.googleapis.com/v1beta',
            'https://api.openai.com/v1',
            'https://api.anthropic.com'
        ];
        if (defaultModels.indexOf(model.value.trim()) >= 0 || !model.value.trim()) {
            model.value = this.value === 'anthropic' ? 'claude-haiku-5-5'
                : (this.value === 'gemini' ? 'gemini-2.5-flash-lite' : 'gpt-3.5-turbo');
        }
        if (defaultBaseUrls.indexOf(baseUrl.value.trim()) >= 0 || !baseUrl.value.trim()) {
            baseUrl.value = this.value === 'anthropic' ? 'https://api.anthropic.com'
                : (this.value === 'gemini' ? 'https://generativelanguage.googleapis.com/v1beta' : 'https://api.openai.com/v1');
        }
        if (this.value !== previousProvider) {
            document.getElementById('ai_api_key').value = '';
            document.getElementById('ai_api_key').placeholder = 'Enter API key for ' + this.options[this.selectedIndex].text;
            previousProvider = this.value;
        }
    });

    document.getElementById('save-ai-settings').addEventListener('click', function() {
        var btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

        var data = new URLSearchParams();
        data.append('action', 'save_ai_settings');
        data.append('provider', document.getElementById('ai_provider').value);
        var chatKey = document.getElementById('ai_api_key').value.trim();
        if (chatKey) data.append('api_key', chatKey);
        data.append('model', document.getElementById('ai_model').value.trim());
        data.append('base_url', document.getElementById('ai_base_url').value.trim());
        data.append('daily_quota', document.getElementById('ai_daily_quota').value);
        data.append('show_floating_button', document.getElementById('ai_show_fab').value);
        data.append('listing_enabled', document.getElementById('listing_enabled').value);
        data.append('listing_daily_quota', document.getElementById('listing_daily_quota').value);
        data.append('listing_provider', document.getElementById('listing_provider').value);
        data.append('listing_model', document.getElementById('listing_model').value.trim());
        data.append('listing_high_accuracy_model', document.getElementById('listing_high_accuracy_model').value.trim());
        data.append('listing_base_url', document.getElementById('listing_base_url').value.trim());
        var listingKey = document.getElementById('listing_api_key').value.trim();
        if (listingKey) data.append('listing_api_key', listingKey);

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
