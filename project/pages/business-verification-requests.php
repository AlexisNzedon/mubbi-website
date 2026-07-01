<?php
$title = 'Verification Requests';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
require_once(__DIR__ . '/../assets/php/mubbi_bv_bootstrap.php');

$bvPageError = null;
if (!function_exists('mubbi_bv_ensure_schema')) {
	$bvPageError = 'Verification helpers could not be loaded. Upload project/assets/php/business_verification_helpers.php.';
} else {
	try {
		mubbi_bv_ensure_schema($authed);
	} catch (Throwable $e) {
		$bvPageError = $e->getMessage();
	}
}
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'pending_review';
?>
<div class="content-wrapper">
	<div class="container-full">
		<div class="content-header">
			<h3>Verification Requests</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('Dashboard'); ?>">Home</a></li>
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('business-verification-settings'); ?>">Settings</a></li>
				<li class="breadcrumb-item active">Requests</li>
			</ol>
		</div>
		<section class="content">
			<?php if ($bvPageError !== null): ?>
			<div class="alert alert-danger"><?php echo htmlspecialchars($bvPageError); ?></div>
			<?php else: ?>
			<div class="box">
				<div class="box-header with-border">
					<h4 class="box-title">Queue</h4>
					<div class="box-tools">
						<select id="statusFilter" class="form-control form-control-sm" style="width:200px;display:inline-block">
							<option value="all">All</option>
							<option value="pending_review" selected>Pending review</option>
							<option value="pending_payment">Pending payment</option>
							<option value="approved">Approved</option>
							<option value="rejected">Rejected</option>
							<option value="draft">Draft</option>
						</select>
						<button type="button" class="btn btn-sm btn-primary" id="reloadRequests">Refresh</button>
					</div>
				</div>
				<div class="box-body">
					<div id="requestsTable">Loading…</div>
				</div>
			</div>
			<style>
				.bv-answer-list { list-style: none; padding-left: 0; margin-bottom: 0; }
				.bv-answer-item { padding: 12px 14px; margin-bottom: 10px; background: #f4f6f9; border-radius: 4px; border-left: 3px solid #3c8dbc; }
				.bv-answer-item.bv-answer-file { border-left-color: #00a65a; background: #f6fffa; }
				.bv-answer-label { display: block; font-weight: 600; margin-bottom: 6px; color: #444; }
				.bv-view-file-btn { font-weight: 600; margin-top: 2px; }
				.bv-view-file-btn .fa { margin-right: 6px; }
				.bv-file-name { display: block; margin-top: 6px; font-size: 12px; color: #666; word-break: break-all; }
				#bvDetailModal .modal-body { max-height: 65vh; overflow-y: auto; }
				#bvDetailModal .bv-detail-meta { margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #eee; }
				#bvDetailLoading { padding: 40px 0; text-align: center; color: #888; }
			</style>
			<div class="modal fade" id="bvDetailModal" tabindex="-1" role="dialog" aria-labelledby="bvDetailModalLabel">
				<div class="modal-dialog modal-lg" role="document">
					<div class="modal-content">
						<div class="modal-header">
							<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
							<h4 class="modal-title" id="bvDetailModalLabel">Verification request</h4>
						</div>
						<div class="modal-body">
							<div id="bvDetailLoading" style="display:none"><i class="fa fa-spinner fa-spin"></i> Loading request…</div>
							<div id="detailBody"></div>
						</div>
						<div class="modal-footer">
							<textarea class="form-control mb-2" id="admin_notes" rows="2" placeholder="Admin notes (optional)"></textarea>
							<div class="text-right">
								<button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
								<button type="button" class="btn btn-success" id="btnApprove"><i class="fa fa-check"></i> Approve</button>
								<button type="button" class="btn btn-danger" id="btnReject"><i class="fa fa-times"></i> Reject</button>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?php endif; ?>
		</section>
	</div>
</div>
<?php require_once('../assets/auth/footer.php'); ?>
<script>
$(function() {
	var csrf = document.querySelector('meta[name="csrf_token"]').content;
	var currentRequestId = 0;
	var bvStatusLabels = <?php echo json_encode(array(
		'draft' => mubbi_bv_status_label('draft'),
		'pending_payment' => mubbi_bv_status_label('pending_payment'),
		'pending_review' => mubbi_bv_status_label('pending_review'),
		'approved' => mubbi_bv_status_label('approved'),
		'rejected' => mubbi_bv_status_label('rejected'),
	)); ?>;
	var bvStatusBadgeClass = <?php echo json_encode(array(
		'draft' => mubbi_bv_status_badge_class('draft'),
		'pending_payment' => mubbi_bv_status_badge_class('pending_payment'),
		'pending_review' => mubbi_bv_status_badge_class('pending_review'),
		'approved' => mubbi_bv_status_badge_class('approved'),
		'rejected' => mubbi_bv_status_badge_class('rejected'),
	)); ?>;
	function bvStatusLabel(st) {
		return bvStatusLabels[st] || (st || '').replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
	}
	function bvStatusBadge(st) {
		var cls = bvStatusBadgeClass[st] || 'default';
		return '<span class="label label-' + cls + '">' + bvStatusLabel(st) + '</span>';
	}
	function bvEscHtml(text) {
		return String(text || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
	}
	function bvFileViewButton(filePath) {
		var url = '<?php echo $setting->site_user_url; ?>/asset/img/business-verification/' + filePath;
		var fileName = (String(filePath).split('/').pop() || 'document').replace(/_/g, ' ');
		return '<a class="btn btn-sm btn-success bv-view-file-btn" target="_blank" rel="noopener noreferrer" href="' + bvEscHtml(url) + '">' +
			'<i class="fa fa-external-link"></i> View uploaded file</a>' +
			'<span class="bv-file-name"><i class="fa fa-paperclip"></i> ' + bvEscHtml(fileName) + '</span>';
	}
	function bvCloseDetailModal() {
		$('#bvDetailModal').modal('hide');
	}
	function bvOpenDetailModal(requestId) {
		currentRequestId = requestId;
		$('#admin_notes').val('');
		$('#detailBody').empty().hide();
		$('#bvDetailLoading').show();
		$('#bvDetailModalLabel').text('Verification request #' + requestId);
		$('#btnApprove, #btnReject').show().prop('disabled', true);
		$('#bvDetailModal').modal('show');
	}
	function bvRenderDetail(res) {
		var businessName = res.business ? res.business.name : '';
		$('#bvDetailModalLabel').text('Request #' + res.request.id + (businessName ? ' — ' + businessName : ''));
		var html = '<div class="bv-detail-meta">';
		html += '<p class="mb-1"><strong>Business:</strong> ' + bvEscHtml(businessName) + '</p>';
		html += '<p class="mb-0"><strong>Status:</strong> ' + bvStatusBadge(res.request.status) + '</p>';
		html += '</div>';
		html += '<ul class="bv-answer-list">';
		res.answers.forEach(function(a) {
			if (a.file_path) {
				html += '<li class="bv-answer-item bv-answer-file">';
				html += '<span class="bv-answer-label"><i class="fa fa-file-image-o"></i> ' + bvEscHtml(a.field.label) + '</span>';
				html += bvFileViewButton(a.file_path);
				html += '</li>';
			} else if ((a.value_text || '').trim() !== '') {
				html += '<li class="bv-answer-item">';
				html += '<span class="bv-answer-label">' + bvEscHtml(a.field.label) + '</span>';
				html += bvEscHtml(a.value_text);
				html += '</li>';
			}
		});
		html += '</ul>';
		$('#detailBody').html(html).show();
		$('#bvDetailLoading').hide();
		var reviewable = res.request.status === 'pending_review';
		$('#btnApprove, #btnReject').prop('disabled', !reviewable).toggle(reviewable);
	}
	function bvLoadRequestDetail(requestId) {
		bvOpenDetailModal(requestId);
		post('getVerificationRequestDetail', { request_id: requestId }, function(res) {
			if (res.status !== 'success') {
				bvCloseDetailModal();
				toastr.error(res.msg || 'Could not load request');
				return;
			}
			bvRenderDetail(res);
		}).fail(function() {
			bvCloseDetailModal();
			toastr.error('Could not load request details');
		});
	}
	function post(action, data, cb) {
		var payload = data;
		if (typeof payload === 'string') {
			payload = payload + (payload ? '&' : '') + 'csrf_token=' + encodeURIComponent(csrf);
		} else {
			payload = payload || {};
			payload.csrf_token = csrf;
		}
		return $.post(site.url + '/assets/php/User.php?action=' + action, payload, cb, 'json');
	}
	function loadRequests() {
		var st = $('#statusFilter').val();
		post('listVerificationRequests', { status: st }, function(res) {
			if (!res || res.status !== 'success') {
				var msg = (res && res.msg) ? res.msg : 'Failed to load requests';
				$('#requestsTable').html('<p class="text-danger">' + msg + '</p>');
				return;
			}
			var html = '<table class="table table-bordered table-striped"><thead><tr><th>ID</th><th>Business</th><th>Status</th><th>Submitted</th><th></th></tr></thead><tbody>';
			if (!res.requests.length) {
				html += '<tr><td colspan="5" class="text-center text-muted">No requests</td></tr>';
			}
			res.requests.forEach(function(r) {
				var sub = r.submitted_at ? new Date(r.submitted_at * 1000).toLocaleString() : '—';
				html += '<tr><td>' + r.id + '</td><td>' + (r.business_name || r.business) + '</td><td>' + bvStatusBadge(r.status) + '</td><td>' + sub + '</td>';
				html += '<td><button type="button" class="btn btn-xs btn-info btn-view" data-id="' + r.id + '">View</button></td></tr>';
			});
			html += '</tbody></table>';
			$('#requestsTable').html(html);
		});
	}
	$('#reloadRequests, #statusFilter').on('change click', function(e) {
		if (e.type === 'click' && e.target.id !== 'reloadRequests') return;
		loadRequests();
	});
	$('#statusFilter').val('<?php echo htmlspecialchars($statusFilter); ?>');
	$(document).on('click', '.btn-view', function() {
		bvLoadRequestDetail($(this).data('id'));
	});
	$('#btnApprove').on('click', function() {
		post('approveVerificationRequest', { request_id: currentRequestId, admin_notes: $('#admin_notes').val() }, function(res) {
			if (res.status === 'success') {
				toastr.success(res.msg);
				bvCloseDetailModal();
				loadRequests();
			} else {
				toastr.error(res.msg);
			}
		});
	});
	$('#btnReject').on('click', function() {
		post('rejectVerificationRequest', { request_id: currentRequestId, admin_notes: $('#admin_notes').val() }, function(res) {
			if (res.status === 'success') {
				toastr.success(res.msg);
				bvCloseDetailModal();
				loadRequests();
			} else {
				toastr.error(res.msg);
			}
		});
	});
	loadRequests();
	var deepLinkId = parseInt(new URLSearchParams(window.location.search).get('request_id') || '0', 10);
	if (deepLinkId > 0) {
		bvLoadRequestDetail(deepLinkId);
	}
});
</script>
