<?php
$title = 'AdMob Settings';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

// Load current settings from DB
$conn = $authed->connect();
$settings = [];
if ($conn) {
    $res = $conn->query("SELECT setting_key, setting_value FROM tbl_ad_settings");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}

function sv($key, $default = '', $settings = []) {
    return htmlspecialchars($settings[$key] ?? $default);
}
?>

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
            <div id="alert-box"></div>

            <div class="row">
                <!-- General Toggle -->
                <div class="col-lg-4 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Master Control</h4>
                        </div>
                        <div class="box-body">
                            <div class="form-group">
                                <label>Ads Enabled</label>
                                <select class="form-control" id="ads_enabled">
                                    <option value="1" <?php if(sv('ads_enabled','1',$settings)==='1') echo 'selected'; ?>>Yes</option>
                                    <option value="0" <?php if(sv('ads_enabled','1',$settings)==='0') echo 'selected'; ?>>No</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Placement Style</label>
                                <select class="form-control" id="placement">
                                    <option value="end_of_screen" <?php if(sv('placement','end_of_screen',$settings)==='end_of_screen') echo 'selected'; ?>>End of Screen (inline at bottom of content)</option>
                                    <option value="sticky" <?php if(sv('placement','sticky',$settings)==='sticky') echo 'selected'; ?>>Sticky (fixed above bottom nav)</option>
                                    <option value="both" <?php if(sv('placement','both',$settings)==='both') echo 'selected'; ?>>Both (inline + sticky)</option>
                                </select>
                                <small class="text-muted">Where banners appear in the app</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Banner Ad Unit IDs -->
                <div class="col-lg-4 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Banner Ad Unit IDs</h4>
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
                        </div>
                    </div>
                </div>

                <!-- Screen Toggles -->
                <div class="col-lg-4 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Show Ads On Screens</h4>
                        </div>
                        <div class="box-body">
                            <div class="form-group">
                                <div class="custom-control custom-switch mb-10">
                                    <input type="checkbox" class="custom-control-input screen-toggle" id="screen_home" data-key="screen_home" <?php if(sv('screen_home','1',$settings)==='1') echo 'checked'; ?>>
                                    <label class="custom-control-label" for="screen_home"><i class="fa fa-home"></i> Home (Dashboard)</label>
                                </div>
                                <div class="custom-control custom-switch mb-10">
                                    <input type="checkbox" class="custom-control-input screen-toggle" id="screen_products" data-key="screen_products" <?php if(sv('screen_products','1',$settings)==='1') echo 'checked'; ?>>
                                    <label class="custom-control-label" for="screen_products"><i class="fa fa-box"></i> Products</label>
                                </div>
                                <div class="custom-control custom-switch mb-10">
                                    <input type="checkbox" class="custom-control-input screen-toggle" id="screen_orders" data-key="screen_orders" <?php if(sv('screen_orders','1',$settings)==='1') echo 'checked'; ?>>
                                    <label class="custom-control-label" for="screen_orders"><i class="fa fa-shopping-cart"></i> Orders</label>
                                </div>
                                <div class="custom-control custom-switch mb-10">
                                    <input type="checkbox" class="custom-control-input screen-toggle" id="screen_business" data-key="screen_business" <?php if(sv('screen_business','1',$settings)==='1') echo 'checked'; ?>>
                                    <label class="custom-control-label" for="screen_business"><i class="fa fa-building"></i> Business</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Interstitial Settings -->
            <div class="row">
                <div class="col-lg-4 col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Interstitial Ads</h4>
                        </div>
                        <div class="box-body">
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
                            <div class="form-group">
                                <label>iOS Interstitial ID</label>
                                <input type="text" class="form-control" id="interstitial_ios_id" value="<?php echo sv('interstitial_ios_id','',$settings); ?>" placeholder="ca-app-pub-xxxxx/xxxxx">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <button type="button" class="btn btn-primary btn-lg" id="save-ad-settings">
                        <i class="fa fa-save"></i> Save All Settings
                    </button>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('save-ad-settings').addEventListener('click', function() {
        var btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

        var data = new URLSearchParams();
        data.append('action', 'save_ad_settings');
        data.append('ads_enabled', document.getElementById('ads_enabled').value);
        data.append('placement', document.getElementById('placement').value);
        data.append('banner_android_id', document.getElementById('banner_android_id').value.trim());
        data.append('banner_ios_id', document.getElementById('banner_ios_id').value.trim());
        data.append('interstitial_enabled', document.getElementById('interstitial_enabled').value);
        data.append('interstitial_android_id', document.getElementById('interstitial_android_id').value.trim());
        data.append('interstitial_ios_id', document.getElementById('interstitial_ios_id').value.trim());
        data.append('screen_home', document.getElementById('screen_home').checked ? '1' : '0');
        data.append('screen_products', document.getElementById('screen_products').checked ? '1' : '0');
        data.append('screen_orders', document.getElementById('screen_orders').checked ? '1' : '0');
        data.append('screen_business', document.getElementById('screen_business').checked ? '1' : '0');

        fetch('api/ad-settings-api.php', {
            method: 'POST',
            body: data
        })
        .then(function(res) { return res.json(); })
        .then(function(res) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save"></i> Save All Settings';
            if (res.success) {
                if (typeof toastr !== 'undefined') toastr.success('AdMob settings saved!');
                else alert('AdMob settings saved!');
            } else {
                if (typeof toastr !== 'undefined') toastr.error(res.message || 'Failed to save');
                else alert(res.message || 'Failed to save');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save"></i> Save All Settings';
            if (typeof toastr !== 'undefined') toastr.error('Network error');
            else alert('Network error');
        });
    });
});
</script>

<?php require_once('../assets/auth/footer.php'); ?>
