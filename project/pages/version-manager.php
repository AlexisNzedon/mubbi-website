<?php
$title = 'Version Manager';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

// Get all versions
$versions_result = $authed->sqlSelect("SELECT * FROM tbl_app_versions ORDER BY app_type, version_code DESC, created_at DESC");
$versions = [];

if ($versions_result && $versions_result->num_rows > 0) {
    while ($row = $versions_result->fetch_assoc()) {
        $versions[] = $row;
    }
}

// Get statistics
$stats = [];
$stats_result = $authed->sqlSelect("
    SELECT app_type, COUNT(*) as count, SUM(is_active) as active_count 
    FROM tbl_app_versions 
    GROUP BY app_type
");
if ($stats_result && $stats_result->num_rows > 0) {
    while ($row = $stats_result->fetch_assoc()) {
        $stats[$row['app_type']] = $row;
    }
}
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <h3>
                <i class="fa fa-code-branch"></i> App Version Manager
            </h3>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="#">Site Settings</a></li>
                <li class="breadcrumb-item active">Version Manager</li>
            </ol>
        </div>

        <!-- Main content -->
        <section class="content">
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="box box-success">
                        <div class="box-body text-center">
                            <i class="fa fa-user fa-3x text-success mb-3"></i>
                            <h3><?php echo $stats['user']['count'] ?? 0; ?></h3>
                            <h6>User App Versions</h6>
                            <small class="text-muted"><?php echo $stats['user']['active_count'] ?? 0; ?> Active</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="box box-danger">
                        <div class="box-body text-center">
                            <i class="fa fa-store fa-3x text-danger mb-3"></i>
                            <h3><?php echo $stats['merchant']['count'] ?? 0; ?></h3>
                            <h6>Merchant App Versions</h6>
                            <small class="text-muted"><?php echo $stats['merchant']['active_count'] ?? 0; ?> Active</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="box box-warning">
                        <div class="box-body text-center">
                            <i class="fa fa-bullhorn fa-3x text-warning mb-3"></i>
                            <h3><?php echo $stats['marketer']['count'] ?? 0; ?></h3>
                            <h6>Marketer App Versions</h6>
                            <small class="text-muted"><?php echo $stats['marketer']['active_count'] ?? 0; ?> Active</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="box box-primary">
                        <div class="box-body text-center">
                            <i class="fa fa-code-branch fa-3x text-primary mb-3"></i>
                            <h3><?php echo ($stats['user']['count'] ?? 0) + ($stats['merchant']['count'] ?? 0) + ($stats['marketer']['count'] ?? 0); ?></h3>
                            <h6>Total Versions</h6>
                            <small class="text-muted"><?php echo ($stats['user']['active_count'] ?? 0) + ($stats['merchant']['active_count'] ?? 0) + ($stats['marketer']['active_count'] ?? 0); ?> Active</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search and Add Section -->
            <div class="row">
                <div class="col-12">
                    <div class="box bg-light">
                        <div class="box-body p-0">
                            <div class="row align-items-center">
                                <div class="col-lg-3">
                                    <div class="input-group">
                                        <input class="form-control text-dark p-20 bg-white" type="text" data-ref="input-search" placeholder="Search Versions..." id="search" name="search">
                                        <div class="input-group-prepend" id="searchBtn">
                                            <button class="btn btn-danger" type="button"><i class="ion ion-search"></i> Search</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3">
                                    <button class="btn btn-primary" data-toggle="modal" data-target="#addVersionModal">
                                        <i class="fa fa-plus"></i> Add New Version
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Versions Display -->
            <div class="row">
                <div class="col-lg-12 col-12">
                    <div class="row version-filter" data-ref="version-filter" id="searchResult">
                        <?php if (is_array($versions) && !empty($versions)): ?>
                            <?php foreach ($versions as $version): ?>
                                <?php if (is_array($version)): ?>
                                <div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
                                    <div class="box box-body bg-hexagons-dark pull-up">
                                        <div class="flexbox align-items-center">
                                            <?php 
                                            $appTypeClass = 'primary';
                                            $appTypeIcon = 'code-branch';
                                            if ($version['app_type'] === 'user') {
                                                $appTypeClass = 'success';
                                                $appTypeIcon = 'user';
                                            } elseif ($version['app_type'] === 'merchant') {
                                                $appTypeClass = 'danger';
                                                $appTypeIcon = 'store';
                                            } elseif ($version['app_type'] === 'marketer') {
                                                $appTypeClass = 'warning';
                                                $appTypeIcon = 'bullhorn';
                                            }
                                            ?>
                                            <span class="label label-<?php echo $appTypeClass; ?>">
                                                <i class="fa fa-<?php echo $appTypeIcon; ?>"></i>
                                                <?php echo ucfirst($version['app_type'] ?? ''); ?>
                                            </span>
                                            <?php if($version['is_active'] == 1): ?>
                                                <label class="label label-success">Active</label>
                                            <?php else: ?>
                                                <label class="label label-danger">Inactive</label>
                                            <?php endif; ?>
                                            <label class="toggler toggler-yellow">
                                                <?php if($version['is_active'] == 1): ?>
                                                    <button class="btn btn-danger fa fa-ban" 
                                                            data-action="update" 
                                                            data-table="tbl_app_versions" 
                                                            data-id="id" 
                                                            data-id-value="<?php echo $version['id'] ?? ''; ?>" 
                                                            data-value-data="is_active" 
                                                            data-value="0" 
                                                            data-qn="deactivate <?php echo $version['version_name'] ?? ''; ?> version" 
                                                            data-refresh=".version-filter"> Deactivate</button>
                                                <?php else: ?>
                                                    <button class="btn btn-success fa fa-check-square-o" 
                                                            data-action="update" 
                                                            data-table="tbl_app_versions" 
                                                            data-id="id" 
                                                            data-id-value="<?php echo $version['id'] ?? ''; ?>" 
                                                            data-value-data="is_active" 
                                                            data-value="1" 
                                                            data-qn="activate <?php echo $version['version_name'] ?? ''; ?> version" 
                                                            data-refresh=".version-filter"> Activate</button>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                        <div class="media align-items-center p-0">
                                            <div class="text-center">
                                                <i class="fa fa-code-branch fa-3x text-primary"></i>
                                            </div>
                                            <div>
                                                <h3 class="no-margin text-bold"><?php echo htmlspecialchars($version['version_name'] ?? ''); ?></h3>
                                                <span><b>Version Code:</b> <?php echo $version['version_code'] ?? ''; ?></span><br>
                                                <span><b>Level:</b> 
                                                    <span class="label label-<?php echo ($version['level'] ?? '') == 'warning' ? 'warning' : 'danger'; ?>">
                                                        <?php echo ucfirst($version['level'] ?? ''); ?>
                                                    </span>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="flexbox align-items-center mt-25">
                                            <div>
                                                <p class="no-margin font-weight-600"><span class="text-warning">Message</span></p>
                                                <p class="no-margin"><?php echo htmlspecialchars(substr($version['message'] ?? '', 0, 50)) . (strlen($version['message'] ?? '') > 50 ? '...' : ''); ?></p>
                                            </div>
                                            <div class="text-right">
                                                <p class="no-margin font-weight-600"><span class="text-warning">Created</span></p>
                                                <p class="no-margin"><b><?php echo isset($version['created_at']) ? date('M j, Y', strtotime($version['created_at'])) : ''; ?></b></p>
                                            </div>
                                        </div>
                                        <div class="bt-1 py-10 mt-10">
                                            <button class="btn btn-info btn-sm" 
                                                    onclick="editVersion(<?php echo htmlspecialchars(json_encode($version)); ?>)">
                                                <i class="fa fa-edit"></i> Edit
                                            </button>
                                            <?php if($version['is_active'] != 1): ?>
                                                <button class="btn btn-danger btn-sm" 
                                                        data-action="update" 
                                                        data-table="tbl_app_versions" 
                                                        data-id="id" 
                                                        data-id-value="<?php echo $version['id'] ?? ''; ?>" 
                                                        data-value-data="id" 
                                                        data-value="<?php echo $version['id'] ?? ''; ?>" 
                                                        data-qn="delete <?php echo $version['version_name'] ?? ''; ?> version" 
                                                        data-refresh=".version-filter"
                                                        onclick="deleteVersion(<?php echo $version['id'] ?? ''; ?>)">
                                                    <i class="fa fa-trash"></i> Delete
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
                                <div class="box box-body bg-hexagons-dark pull-up">
                                    <div class="media align-items-center p-0">
                                        <div class="text-center">
                                            <h2>No Versions Found</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <!-- /.content -->
    </div>
</div>
<!-- /.content-wrapper -->

<!-- Add Version Modal -->
<div class="modal fade" id="addVersionModal" tabindex="-1" role="dialog" aria-labelledby="addVersionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addVersionModalLabel">Add New Version</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="addVersionForm">
                <input type="hidden" name="action" value="addVersion">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="app_type">App Type: <span class="text-danger">*</span></label>
                        <select name="app_type" id="app_type" class="form-control" required>
                            <option value="">Select App Type</option>
                            <option value="user">User App (com.wajuc.mubbi)</option>
                            <option value="merchant">Merchant App (com.wajuc.mubbi_merchant)</option>
                            <option value="marketer">Marketer App (com.wajuc.mubbi.marketer)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="version_name">Version Name: <span class="text-danger">*</span></label>
                        <input type="text" name="version_name" id="version_name" class="form-control" required placeholder="e.g., 1.2.0">
                    </div>
                    
                    <div class="form-group">
                        <label for="version_code">Version Code: <span class="text-danger">*</span></label>
                        <input type="number" name="version_code" id="version_code" class="form-control" required placeholder="e.g., 12" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label for="level">Level: <span class="text-danger">*</span></label>
                        <select name="level" id="level" class="form-control" required>
                            <option value="warning">Warning (User can dismiss)</option>
                            <option value="disable">Disable (User must update)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message: <span class="text-danger">*</span></label>
                        <textarea name="message" id="message" class="form-control" rows="3" required placeholder="Message to show to users"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="update_url">Update URL (optional):</label>
                        <input type="url" name="update_url" id="update_url" class="form-control" placeholder="https://play.google.com/store/apps/details?id=...">
                        <small class="form-text text-muted">Leave empty to use default Play Store URL</small>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="force_update" id="force_update" value="1"> Force Update (Cannot be dismissed)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-plus"></i> Add Version
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Version Modal -->
<div class="modal fade" id="editVersionModal" tabindex="-1" role="dialog" aria-labelledby="editVersionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editVersionModalLabel">Edit Version</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editVersionForm">
                <input type="hidden" name="action" value="editVersion">
                <input type="hidden" name="version_id" id="edit_version_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_app_type">App Type: <span class="text-danger">*</span></label>
                        <select name="app_type" id="edit_app_type" class="form-control" required>
                            <option value="user">User App (com.wajuc.mubbi)</option>
                            <option value="merchant">Merchant App (com.wajuc.mubbi_merchant)</option>
                            <option value="marketer">Marketer App (com.wajuc.mubbi.marketer)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_version_name">Version Name: <span class="text-danger">*</span></label>
                        <input type="text" name="version_name" id="edit_version_name" class="form-control" required placeholder="e.g., 1.2.0">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_version_code">Version Code: <span class="text-danger">*</span></label>
                        <input type="number" name="version_code" id="edit_version_code" class="form-control" required placeholder="e.g., 12" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_level">Level: <span class="text-danger">*</span></label>
                        <select name="level" id="edit_level" class="form-control" required>
                            <option value="warning">Warning (User can dismiss)</option>
                            <option value="disable">Disable (User must update)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_message">Message: <span class="text-danger">*</span></label>
                        <textarea name="message" id="edit_message" class="form-control" rows="3" required placeholder="Message to show to users"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_update_url">Update URL (optional):</label>
                        <input type="url" name="update_url" id="edit_update_url" class="form-control" placeholder="https://play.google.com/store/apps/details?id=...">
                        <small class="form-text text-muted">Leave empty to use default Play Store URL</small>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="force_update" id="edit_force_update" value="1"> Force Update (Cannot be dismissed)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Update Version
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Version Manager specific functions
function editVersion(version) {
    $('#edit_version_id').val(version.id);
    $('#edit_app_type').val(version.app_type);
    $('#edit_version_name').val(version.version_name);
    $('#edit_version_code').val(version.version_code);
    $('#edit_level').val(version.level);
    $('#edit_message').val(version.message);
    $('#edit_update_url').val(version.update_url);
    $('#edit_force_update').prop('checked', version.force_update == 1);
    
    $('#editVersionModal').modal('show');
}

function deleteVersion(id) {
    if(confirm('Are you sure you want to delete this version?')) {
        $.ajax({
            url: site.url + '/assets/php/User.php',
            type: 'POST',
            data: {
                action: 'deleteVersion',
                id: id,
                csrf_token: document.querySelector('meta[name="csrf_token"]').getAttribute('content')
            },
            success: function(response) {
                var result = JSON.parse(response);
                if(result.status === 'success') {
                    location.reload();
                } else {
                    toastr.error(result.msg, 'Error Notice!');
                }
            },
            error: function() {
                toastr.error('Error deleting version', 'Error Notice!');
            }
        });
    }
}
</script>

<?php
require_once('../assets/auth/footer.php');
?>