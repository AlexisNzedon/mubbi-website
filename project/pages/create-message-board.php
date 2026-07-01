<?php
$title = 'Create Message Board';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>Create Message Board</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item"><a href="#">Notification</a></li>
				<li class="breadcrumb-item active">Create Message Board</li>
			</ol>
		</div>
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">Create Message Board Announcement</h4>
						</div>
						<div class="box-body">
							<form id="createMessageBoardForm">
								<div class="form-group">
									<label>Title <span class="text-danger">*</span></label>
									<input type="text" name="title" class="form-control" required placeholder="Enter message board title">
								</div>
								
								<div class="form-group">
									<label>Content <span class="text-danger">*</span></label>
									<textarea name="content" class="form-control" rows="8" required placeholder="Enter message board content"></textarea>
								</div>
								
								<div class="form-group">
									<label>Recipient Type <span class="text-danger">*</span></label>
									<select name="target_type" id="target_type" class="form-control" required onchange="handleTargetTypeChange()">
										<option value="all">All Users</option>
										<option value="buyers">Buyers Only</option>
										<option value="sellers">Sellers Only</option>
										<option value="specific">Specific Users</option>
									</select>
								</div>
								
								<!-- Specific Users Selection -->
								<div id="specific-users-section" style="display: none;">
									<div class="form-group">
										<label>Search Users</label>
										<div class="input-group">
											<input type="text" id="user-search" class="form-control" placeholder="Search by name, email, or phone" onkeyup="searchUsers()">
											<span class="input-group-addon"><i class="fa fa-search"></i></span>
										</div>
									</div>
									
									<div class="form-group">
										<label>Account Type Filter</label>
										<select id="account-type-filter" class="form-control" onchange="loadUsers()">
											<option value="">All Users</option>
											<option value="buyers">Buyers Only</option>
											<option value="sellers">Sellers Only</option>
											<option value="marketers">Marketers Only</option>
										</select>
									</div>
									
									<div class="form-group">
										<label>Select Users</label>
										<div id="users-list-container" style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; padding: 10px;">
											<p class="text-center">Loading users...</p>
										</div>
										<div class="mt-2">
											<button type="button" class="btn btn-sm btn-info" onclick="selectAllUsers()">Select All</button>
											<button type="button" class="btn btn-sm btn-warning" onclick="deselectAllUsers()">Deselect All</button>
											<span id="selected-count" class="ml-2">0 users selected</span>
										</div>
										<div id="pagination-users" class="mt-2"></div>
									</div>
								</div>
								
								<div class="form-group">
									<label>Expiration Date (Optional)</label>
									<input type="datetime-local" name="expires_at" class="form-control" placeholder="Leave empty for no expiration">
									<small class="text-muted">Message board will automatically expire on this date</small>
								</div>
								
								<div class="form-group">
									<button type="submit" class="btn btn-primary">
										<i class="fa fa-save"></i> Create Message Board
									</button>
									<a href="<?php echo $setting->generate_url('message-board-management') ?>" class="btn btn-default">Cancel</a>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>
		</section>
		<!-- /.content -->
	</div>
</div>
<!-- /.content-wrapper -->

<style>
#users-list-container input[type="checkbox"] {
	width: 20px !important;
	height: 20px !important;
	min-width: 20px !important;
	min-height: 20px !important;
	display: inline-block !important;
	visibility: visible !important;
	opacity: 1 !important;
	border: 2px solid #007bff !important;
	border-radius: 3px !important;
	background-color: #fff !important;
	cursor: pointer !important;
	margin: 0 !important;
	padding: 0 !important;
	-webkit-appearance: checkbox !important;
	-moz-appearance: checkbox !important;
	appearance: checkbox !important;
	vertical-align: middle !important;
}

#users-list-container input[type="checkbox"]:checked {
	background-color: #007bff !important;
	border-color: #007bff !important;
	background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='white' d='M10 3L4.5 8.5 2 6' stroke='white' stroke-width='2' fill-rule='evenodd'/%3E%3C/svg%3E") !important;
	background-repeat: no-repeat !important;
	background-position: center !important;
}
</style>

<script>
let selectedUsers = [];
let currentUsersPage = 1;
let usersSearchTimeout;

function handleTargetTypeChange() {
	const targetType = document.getElementById('target_type').value;
	const specificSection = document.getElementById('specific-users-section');
	
	if (targetType === 'specific') {
		specificSection.style.display = 'block';
		loadUsers();
	} else {
		specificSection.style.display = 'none';
		selectedUsers = [];
		updateSelectedCount();
	}
}

function searchUsers() {
	clearTimeout(usersSearchTimeout);
	usersSearchTimeout = setTimeout(() => {
		currentUsersPage = 1;
		loadUsers();
	}, 500);
}

function loadUsers(page = 1) {
	currentUsersPage = page;
	const search = document.getElementById('user-search').value;
	const accountType = document.getElementById('account-type-filter').value;
	
	const params = new URLSearchParams({
		action: 'get-users',
		search: search,
		page: page,
		limit: 50
	});
	
	if (accountType) {
		params.append('account_type', accountType);
	}
	
	document.getElementById('users-list-container').innerHTML = '<p class="text-center">Loading users...</p>';
	
	fetch('<?php echo $setting->generate_url("api/notification-api") ?>?' + params.toString())
		.then(response => response.json())
		.then(data => {
			if (data.error) {
				document.getElementById('users-list-container').innerHTML = '<p class="text-center text-danger">' + data.message + '</p>';
				return;
			}
			
			if (data.users && data.users.length > 0) {
				let html = '';
				data.users.forEach(user => {
					const isChecked = selectedUsers.includes(user.user_id);
					html += `
						<div style="padding: 10px; border-bottom: 1px solid #eee; display: flex; align-items: center; cursor: pointer; position: relative;" onclick="if(event.target.type !== 'checkbox' && event.target.tagName !== 'INPUT' && event.target.tagName !== 'SPAN' && !event.target.classList.contains('custom-checkbox')) { document.getElementById('cb_${user.user_id}').click(); }">
							<label style="display: flex; align-items: center; margin: 0; cursor: pointer; flex-shrink: 0; margin-right: 15px; position: relative; width: 20px; height: 20px;">
								<input type="checkbox" id="cb_${user.user_id}" value="${user.user_id}" ${isChecked ? 'checked' : ''} onchange="toggleUser('${user.user_id}')" onclick="event.stopPropagation();" style="position: absolute; left: 0; top: 0; width: 20px !important; height: 20px !important; margin: 0 !important; padding: 0 !important; cursor: pointer !important; opacity: 0 !important; z-index: 2 !important;">
								<span class="custom-checkbox" style="position: absolute; left: 0; top: 0; width: 20px; height: 20px; border: 2px solid #007bff; border-radius: 3px; background-color: ${isChecked ? '#007bff' : '#fff'}; pointer-events: none; display: block !important; z-index: 1;">
									${isChecked ? '<svg style="width: 12px; height: 12px; position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M10 3L4.5 8.5 2 6" stroke="white" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>' : ''}
								</span>
							</label>
							<span style="flex: 1; margin: 0; display: flex; align-items: center;">
								<strong>${user.name}</strong> - ${user.email} <span class="badge ${user.account_type === 'buyer' ? 'badge-success' : user.account_type === 'marketer' ? 'badge-warning' : 'badge-info'}" style="margin-left: 8px;">${user.account_type}</span>
							</span>
						</div>
					`;
				});
				document.getElementById('users-list-container').innerHTML = html;
				
				// Pagination
				if (data.total_pages > 1) {
					let paginationHtml = '<div class="pagination">';
					if (data.page > 1) {
						paginationHtml += `<button class="btn btn-sm btn-default" onclick="loadUsers(${data.page - 1})">Previous</button> `;
					}
					paginationHtml += `<span>Page ${data.page} of ${data.total_pages}</span>`;
					if (data.page < data.total_pages) {
						paginationHtml += ` <button class="btn btn-sm btn-default" onclick="loadUsers(${data.page + 1})">Next</button>`;
					}
					paginationHtml += '</div>';
					document.getElementById('pagination-users').innerHTML = paginationHtml;
				} else {
					document.getElementById('pagination-users').innerHTML = '';
				}
			} else {
				document.getElementById('users-list-container').innerHTML = '<p class="text-center">No users found</p>';
				document.getElementById('pagination-users').innerHTML = '';
			}
		})
		.catch(error => {
			console.error('Error:', error);
			document.getElementById('users-list-container').innerHTML = '<p class="text-center text-danger">Error loading users</p>';
		});
}

function toggleUser(userId) {
	const index = selectedUsers.indexOf(userId);
	const checkbox = document.getElementById('cb_' + userId);
	const customCheckbox = checkbox ? checkbox.parentElement.querySelector('.custom-checkbox') : null;
	
	if (index > -1) {
		selectedUsers.splice(index, 1);
		if (customCheckbox) {
			customCheckbox.style.backgroundColor = '#fff';
			customCheckbox.innerHTML = '';
		}
	} else {
		selectedUsers.push(userId);
		if (customCheckbox) {
			customCheckbox.style.backgroundColor = '#007bff';
			customCheckbox.innerHTML = '<svg style="width: 12px; height: 12px; position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M10 3L4.5 8.5 2 6" stroke="white" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		}
	}
	updateSelectedCount();
}

function selectAllUsers() {
	const checkboxes = document.querySelectorAll('#users-list-container input[type="checkbox"]');
	checkboxes.forEach(cb => {
		if (!cb.checked) {
			cb.checked = true;
			const userId = cb.value;
			if (!selectedUsers.includes(userId)) {
				selectedUsers.push(userId);
			}
			const customCheckbox = cb.parentElement.querySelector('.custom-checkbox');
			if (customCheckbox) {
				customCheckbox.style.backgroundColor = '#007bff';
				customCheckbox.innerHTML = '<svg style="width: 12px; height: 12px; position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M10 3L4.5 8.5 2 6" stroke="white" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>';
			}
		}
	});
	updateSelectedCount();
}

function deselectAllUsers() {
	const checkboxes = document.querySelectorAll('#users-list-container input[type="checkbox"]');
	checkboxes.forEach(cb => {
		if (cb.checked) {
			cb.checked = false;
			const userId = cb.value;
			const index = selectedUsers.indexOf(userId);
			if (index > -1) {
				selectedUsers.splice(index, 1);
			}
			const customCheckbox = cb.parentElement.querySelector('.custom-checkbox');
			if (customCheckbox) {
				customCheckbox.style.backgroundColor = '#fff';
				customCheckbox.innerHTML = '';
			}
		}
	});
	updateSelectedCount();
}

function updateSelectedCount() {
	document.getElementById('selected-count').textContent = selectedUsers.length + ' users selected';
}

document.getElementById('createMessageBoardForm').addEventListener('submit', function(e) {
	e.preventDefault();
	
	const formData = new FormData(this);
	formData.append('action', 'create-message-board');
	
	const targetType = formData.get('target_type');
	if (targetType === 'specific') {
		if (selectedUsers.length === 0) {
			Swal.fire({
				type: 'warning',
				title: 'No Users Selected',
				text: 'Please select at least one user'
			});
			return;
		}
		formData.append('target_users', JSON.stringify(selectedUsers));
	}
	
	// Handle expiration date
	const expiresAt = formData.get('expires_at');
	if (expiresAt) {
		// Convert datetime-local to timestamp
		const date = new Date(expiresAt);
		formData.set('expires_at', Math.floor(date.getTime() / 1000));
	} else {
		formData.delete('expires_at');
	}
	
	const submitBtn = this.querySelector('button[type="submit"]');
	submitBtn.disabled = true;
	submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Creating...';
	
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
			submitBtn.disabled = false;
			submitBtn.innerHTML = '<i class="fa fa-save"></i> Create Message Board';
		} else {
			Swal.fire({
				type: 'success',
				title: 'Message board created successfully!',
				html: 'Total recipients: ' + data.total_recipients,
				confirmButtonText: 'OK'
			}).then((result) => {
				if (result.isConfirmed) {
					window.location.href = '<?php echo $setting->generate_url("message-board-management") ?>';
				}
			});
		}
	})
	.catch(error => {
		console.error('Error:', error);
		Swal.fire({
			type: 'error',
			title: 'Error',
			text: 'Error creating message board'
		});
		submitBtn.disabled = false;
		submitBtn.innerHTML = '<i class="fa fa-save"></i> Create Message Board';
	});
});
</script>

<?php
require_once('../assets/auth/footer.php');
?>

