<?php
$title = 'Advert Management';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <h3>Advert Management</h3>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="breadcrumb-item active">Advert Management</li>
            </ol>
        </div>

        <section class="content">
            <!-- Create/Edit Advert Form -->
            <div class="row">
                <div class="col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title" id="form-title">Create New Advert</h4>
                        </div>
                        <div class="box-body">
                            <form id="advert-form" enctype="multipart/form-data">
                                <input type="hidden" name="action" id="form-action" value="create">
                                <input type="hidden" name="unique_id" id="form-unique-id" value="">
                                
                                <div class="row">
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label>Advert Image <span class="text-danger">*</span></label>
                                            <input type="file" name="image" id="advert-image" class="form-control" accept="image/*">
                                            <input type="hidden" name="image_url" id="advert-image-url" value="">
                                            <small class="text-muted">Upload JPG, PNG, GIF, or WEBP (Recommended: 800x400px)</small>
                                            <div id="image-preview" style="margin-top: 10px; display: none;">
                                                <img id="preview-img" src="" alt="Preview" style="max-width: 100%; max-height: 200px; border: 1px solid #ddd; padding: 5px;">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label>Display Order</label>
                                            <input type="number" name="display_order" id="display-order" class="form-control" value="0" min="0">
                                            <small class="text-muted">Lower numbers appear first</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label>Title (Optional)</label>
                                            <input type="text" name="title" id="advert-title" class="form-control" placeholder="Advert title">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label>Button Text (Optional)</label>
                                            <input type="text" name="button_text" id="button-text" class="form-control" placeholder="e.g., Shop Now, Learn More">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12 col-12">
                                        <div class="form-group">
                                            <label>Description (Optional)</label>
                                            <textarea name="description" id="advert-description" class="form-control" rows="3" placeholder="Advert description"></textarea>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4 col-12">
                                        <div class="form-group">
                                            <label>Action Type <span class="text-danger">*</span></label>
                                            <select name="action_type" id="action-type" class="form-control" required>
                                                <option value="url">URL</option>
                                                <option value="product">Product</option>
                                                <option value="business">Business</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-8 col-12">
                                        <div class="form-group">
                                            <label id="action-value-label">Action Value (URL) <span class="text-danger">*</span></label>
                                            <input type="text" name="action_value" id="action-value" class="form-control" required placeholder="https://example.com or Product/Business Slug">
                                            <small class="text-muted" id="action-value-hint">Enter full URL starting with http:// or https://</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4 col-12">
                                        <div class="form-group">
                                            <label>Duration (milliseconds) <span class="text-danger">*</span></label>
                                            <input type="number" name="duration" id="duration" class="form-control" value="3000" min="1000" step="500" required>
                                            <small class="text-muted">Time to display each slide (default: 3000ms = 3 seconds)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-12">
                                        <div class="form-group">
                                            <label>Start Date/Time (Optional)</label>
                                            <input type="datetime-local" name="starts_at" id="starts-at" class="form-control">
                                            <small class="text-muted">When to start showing this advert</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-12">
                                        <div class="form-group">
                                            <label>Expiry Date/Time (Optional)</label>
                                            <input type="datetime-local" name="expires_at" id="expires-at" class="form-control">
                                            <small class="text-muted">When to stop showing this advert</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 col-12">
                                        <div class="form-group">
                                            <label>Status</label>
                                            <select name="is_active" id="is-active" class="form-control">
                                                <option value="1">Active</option>
                                                <option value="0">Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary" id="submit-btn">Create Advert</button>
                                    <button type="button" class="btn btn-default" id="cancel-btn" style="display:none;" onclick="resetForm()">Cancel</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Adverts List -->
            <div class="row">
                <div class="col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">All Adverts</h4>
                            <div class="box-tools pull-right">
                                <button type="button" class="btn btn-sm btn-success" id="save-advert-order-btn" style="display:none;">
                                    <i class="fa fa-save"></i> Save Order
                                </button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="adverts-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 60px;">Order</th>
                                            <th style="width: 120px;">Image</th>
                                            <th>Title</th>
                                            <th>Action Type</th>
                                            <th>Action Value</th>
                                            <th>Duration</th>
                                            <th>Status</th>
                                            <th>Dates</th>
                                            <th style="width: 150px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="adverts-tbody">
                                        <tr>
                                            <td colspan="9" class="text-center">Loading adverts...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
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

