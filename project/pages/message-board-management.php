<?php
$title = 'Message Board Management';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>Message Board Management</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#">Notification</a></li>
				<li class="breadcrumb-item active">Message Board</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">All Message Board Announcements</h4>
							<div class="box-tools pull-right">
								<a href="<?php echo $setting->generate_url('create-message-board') ?>" class="btn btn-primary">
									<i class="fa fa-plus"></i> Create New Message Board
								</a>
							</div>
						</div>
						<div class="box-body">
							<div class="row mb-3">
								<div class="col-md-3">
									<select id="filter-status" class="form-control">
										<option value="">All Status</option>
										<option value="1">Active</option>
										<option value="0">Inactive</option>
									</select>
								</div>
								<div class="col-md-3">
									<input type="date" id="filter-date-from" class="form-control" placeholder="Date From">
								</div>
								<div class="col-md-3">
									<input type="date" id="filter-date-to" class="form-control" placeholder="Date To">
									<button class="btn btn-info mt-2" onclick="applyFilters()">Apply Filters</button>
								</div>
							</div>
							<div class="table-responsive">
								<table class="table table-bordered table-striped">
									<thead>
										<tr>
											<th>ID</th>
											<th>Title</th>
											<th>Target</th>
											<th>Created</th>
											<th>Expires</th>
											<th>Status</th>
											<th>Actions</th>
										</tr>
									</thead>
									<tbody id="message-boards-table">
										<tr>
											<td colspan="7" class="text-center">Loading...</td>
										</tr>
									</tbody>
								</table>
							</div>
							<div id="pagination-container"></div>
						</div>
					</div>
				</div>
			</div>
		</section>
		<!-- /.content -->
	</div>
</div>
<!-- /.content-wrapper -->

<script>
let currentPage = 1;

function loadMessageBoards(page = 1) {
	currentPage = page;
	const filters = {
		status: document.getElementById('filter-status').value,
		date_from: document.getElementById('filter-date-from').value,
		date_to: document.getElementById('filter-date-to').value,
		limit: 20,
		offset: (page - 1) * 20
	};
	
	const params = new URLSearchParams();
	Object.keys(filters).forEach(key => {
		if (filters[key]) params.append(key, filters[key]);
	});
	
	fetch('<?php echo $setting->generate_url("api/notification-api") ?>?action=get-message-boards&' + params.toString())
		.then(response => response.json())
		.then(data => {
			if (data.error) {
				document.getElementById('message-boards-table').innerHTML = '<tr><td colspan="7" class="text-center text-danger">' + data.message + '</td></tr>';
				return;
			}
			
			if (data.message_boards && data.message_boards.length > 0) {
				let html = '';
				data.message_boards.forEach(msg => {
					const createdDate = new Date(msg.created_at * 1000).toLocaleString();
					const expiresDate = msg.expires_at ? new Date(msg.expires_at * 1000).toLocaleString() : 'Never';
					const statusBadge = msg.status == 1 ? '<span class="label label-success">Active</span>' : '<span class="label label-danger">Inactive</span>';
					
					html += `
						<tr>
							<td>${msg.message_id}</td>
							<td>${msg.title}</td>
							<td>${msg.target_type}</td>
							<td>${createdDate}</td>
							<td>${expiresDate}</td>
							<td>${statusBadge}</td>
							<td>
								<button class="btn btn-sm btn-info" onclick="previewMessage('${msg.message_id}')">
									<i class="fa fa-eye"></i> Preview
								</button>
								<button class="btn btn-sm btn-danger" onclick="deleteMessageBoard('${msg.message_id}')">
									<i class="fa fa-trash"></i> Delete
								</button>
							</td>
						</tr>
					`;
				});
				document.getElementById('message-boards-table').innerHTML = html;
			} else {
				document.getElementById('message-boards-table').innerHTML = '<tr><td colspan="7" class="text-center">No message boards found</td></tr>';
			}
		})
		.catch(error => {
			console.error('Error:', error);
			document.getElementById('message-boards-table').innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error loading message boards</td></tr>';
		});
}

function applyFilters() {
	loadMessageBoards(1);
}

function previewMessage(messageId) {
	// Simple preview - can be enhanced with modal
	Swal.fire({
		type: 'info',
		title: 'Preview',
		text: 'Preview functionality - Message ID: ' + messageId
	});
}

function deleteMessageBoard(messageId) {
	Swal.fire({
		title: 'Are you sure?',
		text: 'Do you want to delete this message board?',
		type: 'warning',
		showCancelButton: true,
		confirmButtonColor: '#3085d6',
		cancelButtonColor: '#d33',
		confirmButtonText: 'Yes, delete it!',
		cancelButtonText: 'Cancel'
	}).then((result) => {
		if (result.isConfirmed) {
			const formData = new FormData();
			formData.append('action', 'delete-message-board');
			formData.append('message_id', messageId);
			
			fetch('<?php echo $setting->generate_url("api/notification-api") ?>', {
				method: 'POST',
				body: formData
			})
			.then(response => response.json())
			.then(data => {
				if (data.error) {
					Swal.fire({
						type: 'error',
						title: 'Error',
						text: data.message
					});
				} else {
					Swal.fire({
						type: 'success',
						title: 'Deleted!',
						text: 'Message board deleted successfully',
						confirmButtonText: 'OK'
					}).then(() => {
						loadMessageBoards(currentPage);
					});
				}
			})
			.catch(error => {
				console.error('Error:', error);
				Swal.fire({
					type: 'error',
					title: 'Error',
					text: 'Error deleting message board'
				});
			});
		}
	});
}

// Load message boards on page load
loadMessageBoards();
</script>

<?php
require_once('../assets/auth/footer.php');
?>

