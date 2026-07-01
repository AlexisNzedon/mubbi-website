<?php
$title = 'Business Verification Settings';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
require_once(__DIR__ . '/../assets/php/mubbi_bv_bootstrap.php');

$bvPageError = null;
$config = array('is_enabled' => 0, 'price_ngn' => 0, 'auto_approve_mode' => 'manual');
$fields = array();

if (!function_exists('mubbi_bv_ensure_schema')) {
	$bvPageError = 'Verification helpers could not be loaded. Upload project/assets/php/business_verification_helpers.php and mubbi_bv_bootstrap.php.';
} else {
	try {
		mubbi_bv_ensure_schema($authed);
		$config = mubbi_bv_get_config($authed);
		$fields = $authed->getData('table', 'tbl_business_verification_field ORDER BY sort_order ASC, id ASC', false, false) ?: array();
	} catch (Throwable $e) {
		$bvPageError = $e->getMessage();
	}
}
?>
<div class="content-wrapper">
	<div class="container-full">
		<div class="content-header">
			<h3>Business Verification Settings</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('Dashboard'); ?>">Home</a></li>
				<li class="breadcrumb-item active">Verification Settings</li>
			</ol>
		</div>
		<section class="content">
			<?php if ($bvPageError !== null): ?>
			<div class="alert alert-danger"><?php echo htmlspecialchars($bvPageError); ?></div>
			<?php else: ?>
			<div class="row">
				<div class="col-lg-6">
					<div class="box">
						<div class="box-header"><h4 class="box-title">Program settings</h4></div>
						<div class="box-body">
							<form id="bvConfigForm">
								<div class="form-group">
									<label class="d-block mb-1">Merchant verification</label>
									<label class="d-flex align-items-center" style="cursor:pointer; gap:8px; font-weight:normal;">
										<input type="checkbox" name="is_enabled" value="1" <?php echo (int)($config['is_enabled'] ?? 0) ? 'checked' : ''; ?>
											style="width:18px;height:18px;margin:0;cursor:pointer;opacity:1;position:static;">
										<span><strong>Enable verification for merchants</strong> — sellers can use “Get verified” in the app</span>
									</label>
									<small class="text-muted d-block mt-1">Uncheck to turn off the whole verification program.</small>
								</div>
								<div class="form-group">
									<label>Verification fee (₦)</label>
									<input type="number" class="form-control" name="price_ngn" min="0" step="1" value="<?php echo (int) mubbi_bv_price_ngn($config); ?>">
									<small class="text-muted">Enter amount in Naira. Use 0 for free verification.</small>
								</div>
								<div class="form-group">
									<label>Auto-approve mode</label>
									<select class="form-control" name="auto_approve_mode">
										<?php
										$modes = array('manual' => 'Manual (admin only)', 'on_documents' => 'After required documents', 'on_payment' => 'After payment', 'on_documents_and_payment' => 'Documents + payment');
										$cur = $config['auto_approve_mode'] ?? 'manual';
										foreach ($modes as $k => $label) {
											$sel = $k === $cur ? 'selected' : '';
											echo '<option value="' . htmlspecialchars($k) . '" ' . $sel . '>' . htmlspecialchars($label) . '</option>';
										}
										?>
									</select>
								</div>
								<button type="submit" class="btn btn-primary">Save settings</button>
							</form>
						</div>
					</div>
				</div>
				<div class="col-lg-6">
					<div class="box">
						<div class="box-header"><h4 class="box-title">Form fields (merchant app)</h4></div>
						<div class="box-body">
							<form id="bvFieldForm">
								<input type="hidden" name="field_id" id="field_id" value="0">
								<div class="form-group">
									<label>Label</label>
									<input type="text" class="form-control" name="label" required>
								</div>
								<div class="form-group">
									<label>Field key</label>
									<input type="text" class="form-control" name="field_key" placeholder="e.g. id_card" required>
								</div>
								<div class="form-group">
									<label>Type</label>
									<select class="form-control" name="field_type">
										<option value="text">Text</option>
										<option value="textarea">Textarea</option>
										<option value="number">Number</option>
										<option value="date">Date</option>
										<option value="select">Select</option>
										<option value="file">File upload</option>
									</select>
								</div>
								<div class="form-group">
									<label>Options JSON (for select)</label>
									<input type="text" class="form-control" name="options_json" placeholder='["Option A","Option B"]'>
								</div>
								<div class="form-group">
									<label class="d-block mb-1">Required for merchants?</label>
									<label class="d-flex align-items-center" style="cursor:pointer; gap:8px; font-weight:normal;">
										<input type="checkbox" name="is_required" value="1" checked
											style="width:18px;height:18px;margin:0;cursor:pointer;opacity:1;position:static;">
										<span>Yes — merchant must complete this field before submitting</span>
									</label>
									<small class="text-muted d-block mt-1">Uncheck for optional fields (e.g. “Middle name”).</small>
								</div>
								<div class="form-group">
									<label>Sort order</label>
									<input type="number" class="form-control" name="sort_order" value="0">
								</div>
								<button type="submit" class="btn btn-success">Add / update field</button>
								<button type="button" class="btn btn-secondary" id="resetFieldForm">Reset</button>
							</form>
							<hr>
							<table class="table table-sm">
								<thead><tr><th>Order</th><th>Label</th><th>Key</th><th>Type</th><th>Required</th><th></th></tr></thead>
								<tbody>
								<?php foreach ($fields as $f): if (!(int)($f['is_active'] ?? 1)) continue; ?>
									<tr>
										<td><?php echo (int)($f['sort_order'] ?? 0); ?></td>
										<td><?php echo htmlspecialchars($f['label']); ?></td>
										<td><code><?php echo htmlspecialchars($f['field_key']); ?></code></td>
										<td><?php echo htmlspecialchars($f['field_type']); ?></td>
										<td><?php echo (int)($f['is_required'] ?? 1) ? 'Yes' : 'No'; ?></td>
										<td>
											<button type="button" class="btn btn-xs btn-info btn-edit-field" data-field='<?php echo htmlspecialchars(json_encode($f), ENT_QUOTES); ?>'>Edit</button>
											<button type="button" class="btn btn-xs btn-danger btn-del-field" data-id="<?php echo (int)$f['id']; ?>">Remove</button>
										</td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				</div>
			</div>
			<p><a href="<?php echo $setting->generate_url('business-verification-requests'); ?>">View verification requests &rarr;</a></p>
			<?php endif; ?>
		</section>
	</div>
</div>
<?php require_once('../assets/auth/footer.php'); ?>
<script>
$(function() {
	var csrf = document.querySelector('meta[name="csrf_token"]').content;
	function post(action, data, cb) {
		var payload = data;
		if (typeof payload === 'string') {
			payload = payload + (payload ? '&' : '') + 'csrf_token=' + encodeURIComponent(csrf);
		} else {
			payload = payload || {};
			payload.csrf_token = csrf;
		}
		$.post(site.url + '/assets/php/User.php?action=' + action, payload, cb, 'json');
	}
	$('#bvConfigForm').on('submit', function(e) {
		e.preventDefault();
		var d = $(this).serializeArray();
		d.push({name: 'is_enabled', value: $(this).find('[name=is_enabled]').is(':checked') ? 1 : 0});
		post('saveVerificationConfig', $.param(d), function(res) {
			res.status === 'success' ? toastr.success(res.msg) : toastr.error(res.msg);
		});
	});
	$('#bvFieldForm').on('submit', function(e) {
		e.preventDefault();
		var d = $(this).serializeArray();
		d.push({name: 'is_required', value: $(this).find('[name=is_required]').is(':checked') ? 1 : 0});
		d.push({name: 'is_active', value: 1});
		post('saveVerificationField', $.param(d), function(res) {
			if (res.status === 'success') { toastr.success(res.msg); location.reload(); }
			else toastr.error(res.msg);
		});
	});
	$('#resetFieldForm').on('click', function() { $('#bvFieldForm')[0].reset(); $('#field_id').val(0); });
	$('.btn-edit-field').on('click', function() {
		var f = JSON.parse($(this).attr('data-field'));
		$('#field_id').val(f.id);
		$('[name=label]').val(f.label);
		$('[name=field_key]').val(f.field_key);
		$('[name=field_type]').val(f.field_type);
		$('[name=options_json]').val(f.options_json || '');
		$('[name=is_required]').prop('checked', parseInt(f.is_required) === 1);
		$('[name=sort_order]').val(f.sort_order);
	});
	$('.btn-del-field').on('click', function() {
		var id = $(this).data('id');
		post('deleteVerificationField', { field_id: id }, function(res) {
			if (res.status === 'success') { toastr.success(res.msg); location.reload(); }
			else toastr.error(res.msg);
		});
	});
});
</script>
