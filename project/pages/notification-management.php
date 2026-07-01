<?php
$title = 'Notification Management';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>Notification Management</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#">Notification</a></li>
				<li class="breadcrumb-item active">Notification Management</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">All Notifications</h4>
							<div class="box-tools pull-right">
								<a href="<?php echo $setting->generate_url('send-notification') ?>" class="btn btn-primary">
									<i class="fa fa-plus"></i> Send New Notification
								</a>
							</div>
						</div>
						<div class="box-body">
							<div class="row mb-3">
								<div class="col-md-3">
									<select id="filter-type" class="form-control">
										<option value="">All Types</option>
										<option value="notification">Notification</option>
										<option value="message_board">Message Board</option>
									</select>
								</div>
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
											<th>Type</th>
											<th>Target</th>
											<th>Created</th>
											<th>Status</th>
											<th>Actions</th>
										</tr>
									</thead>
									<tbody id="notifications-table">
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

function loadNotifications(page = 1) {
	currentPage = page;
	
	// Check if elements exist
	const filterType = document.getElementById('filter-type');
	const filterStatus = document.getElementById('filter-status');
	const filterDateFrom = document.getElementById('filter-date-from');
	const filterDateTo = document.getElementById('filter-date-to');
	const notificationsTable = document.getElementById('notifications-table');
	
	if (!notificationsTable) {
		console.error('Notifications table element not found');
		return;
	}
	
	const filters = {
		type: filterType ? filterType.value : '',
		status: filterStatus ? filterStatus.value : '',
		date_from: filterDateFrom ? filterDateFrom.value : '',
		date_to: filterDateTo ? filterDateTo.value : '',
		limit: 20,
		offset: (page - 1) * 20
	};
	
	const params = new URLSearchParams();
	Object.keys(filters).forEach(key => {
		if (filters[key]) params.append(key, filters[key]);
	});
	
	// Show loading state
	notificationsTable.innerHTML = '<tr><td colspan="7" class="text-center">Loading...</td></tr>';
	
	fetch('<?php echo $setting->generate_url("api/notification-api") ?>?action=get-notifications&' + params.toString())
		.then(response => {
			if (!response.ok) {
				throw new Error('Network response was not ok');
			}
			return response.text();
		})
		.then(text => {
			try {
				const data = JSON.parse(text);
				
				if (data.error) {
					notificationsTable.innerHTML = '<tr><td colspan="7" class="text-center text-danger">' + (data.message || 'Error loading notifications') + '</td></tr>';
					return;
				}
				
				if (data.notifications && data.notifications.length > 0) {
					let html = '';
					data.notifications.forEach(notif => {
						const createdDate = notif.created_at ? new Date(notif.created_at * 1000).toLocaleString() : 'N/A';
						const statusBadge = notif.status == 1 ? '<span class="label label-success">Active</span>' : '<span class="label label-danger">Inactive</span>';
						const typeLabel = notif.type === 'notification' ? 'Notification' : 'Message Board';
						
						html += `
							<tr>
								<td>${notif.notification_id || 'N/A'}</td>
								<td>${notif.title || 'N/A'}</td>
								<td>${typeLabel}</td>
								<td>${notif.target_type || 'N/A'}</td>
								<td>${createdDate}</td>
								<td>${statusBadge}</td>
								<td>
									<a href="<?php echo $setting->generate_url("notification-details") ?>?id=${notif.notification_id}" class="btn btn-sm btn-info">
										<i class="fa fa-eye"></i> View
									</a>
									${notif.type === 'notification' ? `
										<button class="btn btn-sm btn-danger" onclick="deleteNotification('${notif.notification_id}')">
											<i class="fa fa-trash"></i> Delete
										</button>
									` : ''}
								</td>
							</tr>
						`;
					});
					notificationsTable.innerHTML = html;
				} else {
					notificationsTable.innerHTML = '<tr><td colspan="7" class="text-center">No notifications found</td></tr>';
				}
			} catch (e) {
				console.error('JSON Parse Error:', e);
				console.error('Response text:', text);
				notificationsTable.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error parsing response. Check console for details.</td></tr>';
			}
		})
		.catch(error => {
			console.error('Fetch Error:', error);
			notificationsTable.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error loading notifications: ' + error.message + '</td></tr>';
		});
}

function applyFilters() {
	loadNotifications(1);
}

function deleteNotification(notificationId) {
	Swal.fire({
		title: 'Are you sure?',
		text: 'Do you want to delete this notification?',
		type: 'warning',
		showCancelButton: true,
		confirmButtonColor: '#3085d6',
		cancelButtonColor: '#d33',
		confirmButtonText: 'Yes, delete it!',
		cancelButtonText: 'Cancel'
	}).then((result) => {
		if (result.isConfirmed) {
			const formData = new FormData();
			formData.append('action', 'delete-notification');
			formData.append('notification_id', notificationId);
			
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
						text: 'Notification deleted successfully',
						confirmButtonText: 'OK'
					}).then(() => {
						loadNotifications(currentPage);
					});
				}
			})
			.catch(error => {
				console.error('Error:', error);
				Swal.fire({
					type: 'error',
					title: 'Error',
					text: 'Error deleting notification'
				});
			});
		}
	});
}

// Wait for DOM to be ready
document.addEventListener('DOMContentLoaded', function() {
	loadNotifications();
});
</script>

<?php
require_once('../assets/auth/footer.php');
?>

