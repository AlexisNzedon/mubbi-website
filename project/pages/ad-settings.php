<?php
$title = 'AdMob Settings';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
require_once('../../asset/php/ad_config_helper.php');

$activeApp = mubbi_ad_normalize_app($_GET['app'] ?? 'merchant');
$conn = $authed->connect();
$state = [
    'app_key' => $activeApp,
    'settings' => mubbi_ad_default_settings($activeApp),
    'placements' => [],
    'supported_screens' => mubbi_ad_supported_screens($activeApp),
];
if ($conn) {
    $state = mubbi_ad_get_admin_state($conn, $activeApp);
}
$settings = $state['settings'];
$placements = $state['placements'];
$supportedScreens = $state['supported_screens'];

function sv($key, $default = '', $settings = []) {
    return htmlspecialchars($settings[$key] ?? $default, ENT_QUOTES, 'UTF-8');
}
?>

<style>
.mubbi-app-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: #ffffff;
    border: 1px solid #e6ebf1;
    border-radius: 10px;
    padding: 14px 18px;
    margin-bottom: 18px;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
}
.mubbi-app-bar .app-btn-group {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 8px;
}
.mubbi-toggle-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f1f4f8;
}
.mubbi-toggle-row:last-child {
    border-bottom: 0;
}
.mubbi-toggle-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    color: #374151;
    margin: 0;
    cursor: pointer;
}
/* Scoped pill switch immune to Materialize [type="checkbox"] + label overrides */
.mubbi-switch {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
    margin: 0;
    flex-shrink: 0;
    cursor: pointer;
}
.mubbi-switch input[type="checkbox"] {
    position: absolute !important;
    opacity: 0 !important;
    width: 0 !important;
    height: 0 !important;
    margin: 0 !important;
    pointer-events: none;
}
.mubbi-switch-slider {
    position: absolute;
    inset: 0;
    background-color: #cbd5e1;
    border-radius: 999px;
    transition: background-color 0.2s ease;
}
.mubbi-switch-slider::before {
    content: "";
    position: absolute;
    left: 3px;
    top: 3px;
    width: 18px;
    height: 18px;
    background-color: #ffffff;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
    transition: transform 0.2s ease;
}
.mubbi-switch input[type="checkbox"]:checked + .mubbi-switch-slider {
    background-color: #3867d6;
}
.mubbi-switch input[type="checkbox"]:checked + .mubbi-switch-slider::before {
    transform: translateX(20px);
}
</style>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <h3>AdMob Settings</h3>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('Dashboard') ?>"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="#">Site Settings</a></li>
                <li class="breadcrumb-item active">AdMob Settings</li>
            </ol>
        </div>

        <section class="content">
            <!-- App Selector Toolbar -->
            <div class="mubbi-app-bar">
                <div>
                    <div class="font-weight-bold text-dark" style="font-size: 15px;">Managing AdMob Configuration For</div>
                    <small class="text-muted">Select which app's Ad Unit IDs, Test Mode, and placements you want to update.</small>
                </div>
                <div class="app-btn-group" role="group" aria-label="Select App">
                    <button type="button"
                            class="btn app-switch-btn <?php echo $activeApp === 'market' ? 'btn-primary' : 'btn-outline-primary'; ?>"
                            data-app="market">
                        <i class="fa fa-shopping-bag mr-1"></i> Mubbi Market App
                    </button>
                    <button type="button"
                            class="btn app-switch-btn <?php echo $activeApp === 'merchant' ? 'btn-primary' : 'btn-outline-primary'; ?>"
                            data-app="merchant">
                        <i class="fa fa-store mr-1"></i> Merchant App
                    </button>
                </div>
            </div>

            <div id="mode-status-banner" class="alert <?php echo sv('test_mode', '1', $settings) === '1' ? 'alert-warning' : 'alert-success'; ?> d-flex align-items-center justify-content-between">
                <div>
                    <i class="fa <?php echo sv('test_mode', '1', $settings) === '1' ? 'fa-flask' : 'fa-check-circle'; ?> mr-2"></i>
                    <strong id="mode-status-title">
                        <?php echo sv('test_mode', '1', $settings) === '1' ? 'Test Mode Active' : 'Live Mode Active'; ?>
                    </strong>
                    <span id="mode-status-desc" class="ml-1">
                        <?php echo sv('test_mode', '1', $settings) === '1'
                            ? '— Serving Google official test ads for safe testing. Your approved AdMob IDs remain safely saved below.'
                            : '— Serving your approved live AdMob Ad Unit IDs stored in the database.'; ?>
                    </span>
                </div>
                <span class="badge badge-dark ml-2" id="active-app-badge">
                    <?php echo $activeApp === 'market' ? 'Mubbi Market' : 'Mubbi Merchant'; ?>
                </span>
            </div>

            <div class="row">
                <!-- Master Control -->
                <div class="col-lg-4 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Master Control</h4>
                        </div>
                        <div class="box-body">
                            <div class="form-group">
                                <label>Ads Enabled (Master Switch)</label>
                                <select class="form-control" id="ads_enabled">
                                    <option value="1" <?php if(sv('ads_enabled','1',$settings)==='1') echo 'selected'; ?>>On (Show Ads)</option>
                                    <option value="0" <?php if(sv('ads_enabled','1',$settings)==='0') echo 'selected'; ?>>Off (Hide All Ads)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Ad Mode</label>
                                <select class="form-control" id="test_mode">
                                    <option value="1" <?php if(sv('test_mode','1',$settings)==='1') echo 'selected'; ?>>Test Mode (Use Google Test Ads)</option>
                                    <option value="0" <?php if(sv('test_mode','1',$settings)==='0') echo 'selected'; ?>>Live Mode (Use Saved AdMob IDs)</option>
                                </select>
                                <small class="text-muted">Test Mode serves test ads without overwriting your saved DB Ad Unit IDs.</small>
                            </div>
                            <div class="form-group">
                                <label>Default Placement Style</label>
                                <select class="form-control" id="placement">
                                    <option value="end_of_screen" <?php if(sv('placement','end_of_screen',$settings)==='end_of_screen') echo 'selected'; ?>>End of Screen (inline at bottom of content)</option>
                                    <option value="sticky" <?php if(sv('placement','end_of_screen',$settings)==='sticky') echo 'selected'; ?>>Sticky (fixed above bottom nav)</option>
                                    <option value="both" <?php if(sv('placement','end_of_screen',$settings)==='both') echo 'selected'; ?>>Both (inline + sticky)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Default Ad Unit IDs -->
                <div class="col-lg-4 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Default Ad Unit IDs</h4>
                        </div>
                        <div class="box-body">
                            <div class="form-group">
                                <label>Android Banner ID</label>
                                <input type="text" class="form-control" id="banner_android_id" value="<?php echo sv('banner_android_id','',$settings); ?>" placeholder="ca-app-pub-xxxxx/xxxxx">
                            </div>
                            <div class="form-group">
                                <label>iOS Banner ID</label>
                                <input type="text" class="form-control" id="banner_ios_id" value="<?php echo sv('banner_ios_id','',$settings); ?>" placeholder="ca-app-pub-xxxxx/xxxxx">
                            </div>
                            <hr>
                            <div class="form-group">
                                <label>Interstitial Enabled</label>
                                <select class="form-control" id="interstitial_enabled">
                                    <option value="1" <?php if(sv('interstitial_enabled','0',$settings)==='1') echo 'selected'; ?>>Yes</option>
                                    <option value="0" <?php if(sv('interstitial_enabled','0',$settings)==='0') echo 'selected'; ?>>No</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Android Interstitial ID</label>
                                <input type="text" class="form-control" id="interstitial_android_id" value="<?php echo sv('interstitial_android_id','',$settings); ?>" placeholder="ca-app-pub-xxxxx/xxxxx">
                            </div>
                            <div class="form-group mb-0">
                                <label>iOS Interstitial ID</label>
                                <input type="text" class="form-control" id="interstitial_ios_id" value="<?php echo sv('interstitial_ios_id','',$settings); ?>" placeholder="ca-app-pub-xxxxx/xxxxx">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Screen Toggles -->
                <div class="col-lg-4 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Show Ads On Screens</h4>
                        </div>
                        <div class="box-body" id="screen-toggles-container">
                            <?php foreach ($supportedScreens as $screenKey => $meta): ?>
                                <?php $checked = sv('screen_' . $screenKey, $meta['default_enabled'], $settings) === '1'; ?>
                                <div class="mubbi-toggle-row">
                                    <span class="mubbi-toggle-label" onclick="document.getElementById('screen_<?php echo htmlspecialchars($screenKey); ?>').click();">
                                        <i class="fa <?php echo htmlspecialchars($meta['icon']); ?> text-muted"></i>
                                        <span><?php echo htmlspecialchars($meta['label']); ?></span>
                                    </span>
                                    <label class="mubbi-switch" for="screen_<?php echo htmlspecialchars($screenKey); ?>">
                                        <input type="checkbox"
                                               class="screen-toggle"
                                               id="screen_<?php echo htmlspecialchars($screenKey); ?>"
                                               data-screen="<?php echo htmlspecialchars($screenKey); ?>"
                                               <?php if ($checked) echo 'checked'; ?>>
                                        <span class="mubbi-switch-slider"></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-12">
                    <button type="button" class="btn btn-primary btn-lg" id="save-ad-settings">
                        <i class="fa fa-save"></i> Save App Settings
                    </button>
                </div>
            </div>

            <!-- Dynamic Ad Placements -->
            <div class="row">
                <div class="col-lg-4 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title" id="placement-form-title">Create New Ad Placement</h4>
                        </div>
                        <div class="box-body">
                            <input type="hidden" id="pl_id" value="0">
                            <div class="form-group">
                                <label>Screen</label>
                                <select class="form-control" id="pl_screen_key">
                                    <?php foreach ($supportedScreens as $screenKey => $meta): ?>
                                        <option value="<?php echo htmlspecialchars($screenKey); ?>">
                                            <?php echo htmlspecialchars($meta['label']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Position</label>
                                    <select class="form-control" id="pl_position">
                                        <option value="bottom">Bottom of Screen</option>
                                        <option value="top">Top of Screen</option>
                                        <option value="inline">Inline (In Content/Feed)</option>
                                        <option value="sticky">Sticky (Above Bottom Nav)</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Format</label>
                                    <select class="form-control" id="pl_format">
                                        <option value="banner">Banner</option>
                                        <option value="interstitial">Interstitial</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Placement Label</label>
                                <input type="text" class="form-control" id="pl_label" placeholder="e.g. Me Tab Bottom Banner">
                            </div>
                            <div class="form-group">
                                <label>Custom Android Ad Unit ID <small class="text-muted">(optional)</small></label>
                                <input type="text" class="form-control" id="pl_android_unit_id" placeholder="Leave blank to use app default">
                            </div>
                            <div class="form-group">
                                <label>Custom iOS Ad Unit ID <small class="text-muted">(optional)</small></label>
                                <input type="text" class="form-control" id="pl_ios_unit_id" placeholder="Leave blank to use app default">
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Inline Repeat Every</label>
                                    <input type="number" min="0" class="form-control" id="pl_repeat_every" value="0">
                                    <small class="text-muted">0 = show once</small>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Status</label>
                                    <select class="form-control" id="pl_is_active">
                                        <option value="1">Enabled</option>
                                        <option value="0">Disabled</option>
                                    </select>
                                </div>
                            </div>
                            <div class="d-flex">
                                <button type="button" class="btn btn-success mr-2" id="save-placement-btn">
                                    <i class="fa fa-plus"></i> Save Placement
                                </button>
                                <button type="button" class="btn btn-secondary d-none" id="cancel-placement-edit">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8 col-12">
                    <div class="box">
                        <div class="box-header with-border d-flex align-items-center justify-content-between">
                            <h4 class="box-title">Configured Ad Placements</h4>
                            <span class="badge badge-info" id="placement-count-badge"><?php echo count($placements); ?> placements</span>
                        </div>
                        <div class="box-body table-responsive">
                            <table class="table table-bordered table-hover" id="placements-table">
                                <thead>
                                    <tr>
                                        <th>Label / Screen</th>
                                        <th>Position</th>
                                        <th>Format</th>
                                        <th>Ad Unit Override</th>
                                        <th>Active</th>
                                        <th style="width: 110px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="placements-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var state = {
        appKey: <?php echo json_encode($activeApp); ?>,
        settings: <?php echo json_encode($settings); ?>,
        placements: <?php echo json_encode($placements); ?>,
        supportedScreens: <?php echo json_encode($supportedScreens); ?>
    };

    var apiEndpoint = <?php echo json_encode($setting->generate_url('api/ad-settings-api.php')); ?>;

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function notify(ok, msg) {
        if (typeof toastr !== 'undefined') {
            if (ok) toastr.success(msg);
            else toastr.error(msg);
        } else {
            alert(msg);
        }
    }

    function updateModeBanner() {
        var isTest = document.getElementById('test_mode').value === '1';
        var banner = document.getElementById('mode-status-banner');
        banner.className = 'alert d-flex align-items-center justify-content-between ' + (isTest ? 'alert-warning' : 'alert-success');
        document.getElementById('mode-status-title').textContent = isTest ? 'Test Mode Active' : 'Live Mode Active';
        document.getElementById('mode-status-desc').textContent = isTest
            ? '— Serving Google official test ads for safe testing. Your approved AdMob IDs remain safely saved below.'
            : '— Serving your approved live AdMob Ad Unit IDs stored in the database.';
        document.getElementById('active-app-badge').textContent = state.appKey === 'market' ? 'Mubbi Market' : 'Mubbi Merchant';
    }

    function renderAppState(data) {
        state.appKey = data.app_key || state.appKey;
        state.settings = data.settings || {};
        state.placements = data.placements || [];
        state.supportedScreens = data.supported_screens || {};

        document.querySelectorAll('.app-switch-btn').forEach(function(btn) {
            var match = btn.getAttribute('data-app') === state.appKey;
            btn.classList.toggle('btn-primary', match);
            btn.classList.toggle('btn-outline-primary', !match);
        });

        document.getElementById('ads_enabled').value = state.settings.ads_enabled || '1';
        document.getElementById('test_mode').value = state.settings.test_mode || '1';
        document.getElementById('placement').value = state.settings.placement || 'end_of_screen';
        document.getElementById('banner_android_id').value = state.settings.banner_android_id || '';
        document.getElementById('banner_ios_id').value = state.settings.banner_ios_id || '';
        document.getElementById('interstitial_enabled').value = state.settings.interstitial_enabled || '0';
        document.getElementById('interstitial_android_id').value = state.settings.interstitial_android_id || '';
        document.getElementById('interstitial_ios_id').value = state.settings.interstitial_ios_id || '';

        var togglesHtml = '';
        var optionsHtml = '';
        Object.keys(state.supportedScreens).forEach(function(key) {
            var meta = state.supportedScreens[key];
            var val = state.settings['screen_' + key];
            var checked = (val !== undefined ? val : meta.default_enabled) === '1';
            togglesHtml += '<div class="mubbi-toggle-row">'
                + '<span class="mubbi-toggle-label" onclick="document.getElementById(\'screen_' + esc(key) + '\').click();">'
                + '<i class="fa ' + esc(meta.icon) + ' text-muted"></i>'
                + '<span>' + esc(meta.label) + '</span>'
                + '</span>'
                + '<label class="mubbi-switch" for="screen_' + esc(key) + '">'
                + '<input type="checkbox" class="screen-toggle" id="screen_' + esc(key) + '" data-screen="' + esc(key) + '"' + (checked ? ' checked' : '') + '>'
                + '<span class="mubbi-switch-slider"></span>'
                + '</label>'
                + '</div>';
            optionsHtml += '<option value="' + esc(key) + '">' + esc(meta.label) + '</option>';
        });
        document.getElementById('screen-toggles-container').innerHTML = togglesHtml;
        document.getElementById('pl_screen_key').innerHTML = optionsHtml;

        resetPlacementForm();
        renderPlacementsTable();
        updateModeBanner();
    }

    function renderPlacementsTable() {
        var tbody = document.getElementById('placements-tbody');
        document.getElementById('placement-count-badge').textContent = state.placements.length + ' placements';

        if (!state.placements.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No placements yet for this app. Use the form on the left to add one.</td></tr>';
            return;
        }

        var html = '';
        state.placements.forEach(function(pl) {
            var screenMeta = state.supportedScreens[pl.screen_key] || { label: pl.screen_key };
            var unitInfo = pl.android_unit_id || pl.ios_unit_id
                ? '<small><div><strong>A:</strong> ' + esc(pl.android_unit_id || 'Default') + '</div><div><strong>i:</strong> ' + esc(pl.ios_unit_id || 'Default') + '</div></small>'
                : '<span class="text-muted">App default</span>';
            var repeatBadge = pl.repeat_every > 0 ? ' <span class="badge badge-light">every ' + pl.repeat_every + '</span>' : '';
            html += '<tr>'
                + '<td><strong>' + esc(pl.label || screenMeta.label) + '</strong><div class="text-muted small">Screen: ' + esc(screenMeta.label) + '</div></td>'
                + '<td><span class="badge badge-secondary">' + esc(pl.position) + '</span>' + repeatBadge + '</td>'
                + '<td><span class="badge badge-info">' + esc(pl.format) + '</span></td>'
                + '<td>' + unitInfo + '</td>'
                + '<td>'
                + '<label class="mubbi-switch" for="pl_switch_' + pl.id + '">'
                + '<input type="checkbox" class="pl-toggle" id="pl_switch_' + pl.id + '" data-id="' + pl.id + '"' + (pl.is_active ? ' checked' : '') + '>'
                + '<span class="mubbi-switch-slider"></span>'
                + '</label>'
                + '</td>'
                + '<td>'
                + '<button type="button" class="btn btn-xs btn-warning mr-1 pl-edit" data-id="' + pl.id + '" title="Edit"><i class="fa fa-edit"></i></button>'
                + '<button type="button" class="btn btn-xs btn-danger pl-delete" data-id="' + pl.id + '" title="Delete"><i class="fa fa-trash"></i></button>'
                + '</td>'
                + '</tr>';
        });
        tbody.innerHTML = html;
    }

    function resetPlacementForm() {
        document.getElementById('pl_id').value = '0';
        document.getElementById('placement-form-title').textContent = 'Create New Ad Placement';
        document.getElementById('pl_position').value = 'bottom';
        document.getElementById('pl_format').value = 'banner';
        document.getElementById('pl_label').value = '';
        document.getElementById('pl_android_unit_id').value = '';
        document.getElementById('pl_ios_unit_id').value = '';
        document.getElementById('pl_repeat_every').value = '0';
        document.getElementById('pl_is_active').value = '1';
        document.getElementById('cancel-placement-edit').classList.add('d-none');
    }

    function postApi(params) {
        return fetch(apiEndpoint, {
            method: 'POST',
            body: params
        }).then(function(res) { return res.json(); });
    }

    document.querySelectorAll('.app-switch-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var nextApp = this.getAttribute('data-app');
            if (nextApp === state.appKey) return;
            var params = new URLSearchParams();
            params.append('action', 'get_ad_settings');
            params.append('app_key', nextApp);
            postApi(params).then(function(res) {
                if (res.success) {
                    renderAppState(res);
                    if (window.history && window.history.replaceState) {
                        var url = new URL(window.location.href);
                        url.searchParams.set('app', nextApp);
                        window.history.replaceState({}, '', url.toString());
                    }
                } else {
                    notify(false, res.message || 'Failed to switch app');
                }
            }).catch(function() { notify(false, 'Network error'); });
        });
    });

    document.getElementById('test_mode').addEventListener('change', updateModeBanner);

    document.getElementById('save-ad-settings').addEventListener('click', function() {
        var btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

        var data = new URLSearchParams();
        data.append('action', 'save_ad_settings');
        data.append('app_key', state.appKey);
        data.append('ads_enabled', document.getElementById('ads_enabled').value);
        data.append('test_mode', document.getElementById('test_mode').value);
        data.append('placement', document.getElementById('placement').value);
        data.append('banner_android_id', document.getElementById('banner_android_id').value.trim());
        data.append('banner_ios_id', document.getElementById('banner_ios_id').value.trim());
        data.append('interstitial_enabled', document.getElementById('interstitial_enabled').value);
        data.append('interstitial_android_id', document.getElementById('interstitial_android_id').value.trim());
        data.append('interstitial_ios_id', document.getElementById('interstitial_ios_id').value.trim());

        document.querySelectorAll('.screen-toggle').forEach(function(el) {
            var screenKey = el.getAttribute('data-screen');
            data.append('screen_' + screenKey, el.checked ? '1' : '0');
        });

        postApi(data).then(function(res) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save"></i> Save App Settings';
            if (res.success) {
                renderAppState(res);
                notify(true, 'AdMob settings saved!');
            } else {
                notify(false, res.message || 'Failed to save');
            }
        }).catch(function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save"></i> Save App Settings';
            notify(false, 'Network error');
        });
    });

    document.getElementById('save-placement-btn').addEventListener('click', function() {
        var btn = this;
        btn.disabled = true;
        var data = new URLSearchParams();
        data.append('action', 'save_placement');
        data.append('app_key', state.appKey);
        data.append('id', document.getElementById('pl_id').value);
        data.append('screen_key', document.getElementById('pl_screen_key').value);
        data.append('position', document.getElementById('pl_position').value);
        data.append('format', document.getElementById('pl_format').value);
        data.append('label', document.getElementById('pl_label').value.trim());
        data.append('android_unit_id', document.getElementById('pl_android_unit_id').value.trim());
        data.append('ios_unit_id', document.getElementById('pl_ios_unit_id').value.trim());
        data.append('repeat_every', document.getElementById('pl_repeat_every').value || '0');
        data.append('is_active', document.getElementById('pl_is_active').value);

        postApi(data).then(function(res) {
            btn.disabled = false;
            if (res.success) {
                renderAppState(res);
                notify(true, res.message || 'Placement saved!');
            } else {
                notify(false, res.message || 'Failed to save placement');
            }
        }).catch(function() {
            btn.disabled = false;
            notify(false, 'Network error');
        });
    });

    document.getElementById('cancel-placement-edit').addEventListener('click', resetPlacementForm);

    document.getElementById('placements-tbody').addEventListener('change', function(e) {
        if (!e.target.classList.contains('pl-toggle')) return;
        var id = e.target.getAttribute('data-id');
        var data = new URLSearchParams();
        data.append('action', 'toggle_placement');
        data.append('app_key', state.appKey);
        data.append('id', id);
        data.append('is_active', e.target.checked ? '1' : '0');
        postApi(data).then(function(res) {
            if (res.success) {
                state.placements = res.placements || [];
                notify(true, 'Placement updated');
            } else {
                notify(false, res.message || 'Failed');
            }
        });
    });

    document.getElementById('placements-tbody').addEventListener('click', function(e) {
        var editBtn = e.target.closest('.pl-edit');
        if (editBtn) {
            var id = parseInt(editBtn.getAttribute('data-id'), 10);
            var pl = state.placements.find(function(x) { return x.id === id; });
            if (!pl) return;
            document.getElementById('pl_id').value = String(pl.id);
            document.getElementById('placement-form-title').textContent = 'Edit Placement #' + pl.id;
            document.getElementById('pl_screen_key').value = pl.screen_key;
            document.getElementById('pl_position').value = pl.position;
            document.getElementById('pl_format').value = pl.format;
            document.getElementById('pl_label').value = pl.label || '';
            document.getElementById('pl_android_unit_id').value = pl.android_unit_id || '';
            document.getElementById('pl_ios_unit_id').value = pl.ios_unit_id || '';
            document.getElementById('pl_repeat_every').value = String(pl.repeat_every || 0);
            document.getElementById('pl_is_active').value = pl.is_active ? '1' : '0';
            document.getElementById('cancel-placement-edit').classList.remove('d-none');
            return;
        }

        var delBtn = e.target.closest('.pl-delete');
        if (delBtn) {
            var delId = delBtn.getAttribute('data-id');
            if (!confirm('Delete this ad placement?')) return;
            var data = new URLSearchParams();
            data.append('action', 'delete_placement');
            data.append('app_key', state.appKey);
            data.append('id', delId);
            postApi(data).then(function(res) {
                if (res.success) {
                    renderAppState(res);
                    notify(true, 'Placement deleted');
                } else {
                    notify(false, res.message || 'Delete failed');
                }
            });
        }
    });

    renderPlacementsTable();
});
</script>

<?php require_once('../assets/auth/footer.php'); ?>
