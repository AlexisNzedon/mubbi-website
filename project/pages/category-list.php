<?php
$title = 'Category List';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

$categories = $authed->getAllCategoriesForList();
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>Category List</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="<?php echo $setting->generate_url('Dashboard'); ?>"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item" aria-current="page">Site Settings</li>
				<li class="breadcrumb-item active">Category List</li>
			</ol>
		</div>

		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">All Categories</h4>
							<div class="box-tools">
								<a href="<?php echo $setting->generate_url('category'); ?>" class="btn btn-sm btn-primary"><i class="fa fa-plus"></i> Create Category</a>
							</div>
						</div>
						<div class="box-body">
							<div class="table-responsive">
								<table class="table table-bordered table-striped" id="categoriesTable">
									<thead>
										<tr>
											<th>ID</th>
											<th>Name</th>
											<th>Type</th>
											<th>Parent</th>
											<th>Slug</th>
											<th>Icon</th>
											<th>Status</th>
											<th>Actions</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($categories as $cat): ?>
										<tr data-id="<?php echo (int)$cat['id']; ?>">
											<td><?php echo (int)$cat['id']; ?></td>
											<td><?php echo htmlspecialchars($cat['name']); ?></td>
											<td>
												<?php
												$typeLabel = $cat['type'] === 'cat' ? 'Main' : ($cat['type'] === 'sub' ? 'Sub' : 'Sub-Sub');
												echo htmlspecialchars($typeLabel);
												?>
											</td>
											<td><?php echo $cat['parent_name'] ? htmlspecialchars($cat['parent_name']) : '—'; ?></td>
											<td><small><?php echo htmlspecialchars($cat['slug']); ?></small></td>
											<td><?php echo $cat['icon'] ? '<i class="' . htmlspecialchars($cat['icon']) . '"></i>' : '—'; ?></td>
											<td>
												<?php if ((int)$cat['status'] === 1): ?>
													<span class="badge badge-success">Active</span>
												<?php else: ?>
													<span class="badge badge-secondary">Inactive</span>
												<?php endif; ?>
											</td>
											<td>
												<button type="button" class="btn btn-xs btn-info btn-edit-category" data-id="<?php echo (int)$cat['id']; ?>" data-name="<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>" data-icon="<?php echo htmlspecialchars($cat['icon'] ?? '', ENT_QUOTES); ?>" data-status="<?php echo (int)$cat['status']; ?>"><i class="fa fa-edit"></i> Edit</button>
												<button type="button" class="btn btn-xs btn-danger btn-delete-category" data-id="<?php echo (int)$cat['id']; ?>" data-name="<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>"><i class="fa fa-trash"></i> Delete</button>
											</td>
										</tr>
										<?php endforeach; ?>
										<?php if (empty($categories)): ?>
										<tr>
											<td colspan="8" class="text-center text-muted">No categories found. <a href="<?php echo $setting->generate_url('category'); ?>">Create one</a>.</td>
										</tr>
										<?php endif; ?>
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

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Edit Category</h5>
				<button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
			</div>
			<form id="editCategoryForm">
				<div class="modal-body">
					<input type="hidden" name="category_id" id="edit_category_id">
					<div class="form-group">
						<label>Name</label>
						<input type="text" name="name" id="edit_name" class="form-control" required>
					</div>
					<div class="form-group">
						<label>App icon name (e.g. Cpu, Shirt)</label>
						<input type="text" name="icon" id="edit_icon" class="form-control" placeholder="Cpu">
					</div>
					<div class="form-group">
						<label>Status</label>
						<select name="status" id="edit_status" class="form-control">
							<option value="1">Active</option>
							<option value="0">Inactive</option>
						</select>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
					<button type="submit" class="btn btn-primary">Save changes</button>
				</div>
			</form>
		</div>
	</div>
</div>

<?php require_once('../assets/auth/footer.php'); ?>
<script>
$(function() {
	// Open edit modal
	$(document).on('click', '.btn-edit-category', function() {
		var id = $(this).data('id');
		var name = $(this).data('name');
		var icon = $(this).data('icon') || '';
		var status = $(this).data('status');
		$('#edit_category_id').val(id);
		$('#edit_name').val(name);
		$('#edit_icon').val(icon);
		$('#edit_status').val(status);
		$('#editCategoryModal').modal('show');
	});

	// Submit edit form
	$('#editCategoryForm').on('submit', function(e) {
		e.preventDefault();
		var $btn = $(this).find('button[type="submit"]');
		$btn.prop('disabled', true);
		$.ajax({
			url: site.url + '/assets/php/User.php?action=updateCategory',
			type: 'POST',
			data: $(this).serialize() + '&csrf_token=' + encodeURIComponent(document.querySelector('meta[name="csrf_token"]').getAttribute('content')),
			dataType: 'json',
			success: function(res) {
				$btn.prop('disabled', false);
				if (res.status === 'success') {
					toastr.success(res.msg);
					$('#editCategoryModal').modal('hide');
					location.reload();
				} else {
					toastr.error(res.msg || 'Update failed');
				}
			},
			error: function() {
				$btn.prop('disabled', false);
				toastr.error('Request failed');
			}
		});
	});

	// Delete category
	$(document).on('click', '.btn-delete-category', function() {
		var id = $(this).data('id');
		var name = $(this).data('name');
		Swal.fire({
			title: 'Delete category?',
			text: 'Are you sure you want to delete "' + name + '"?',
			type: 'warning',
			showCancelButton: true,
			confirmButtonColor: '#d33',
			cancelButtonColor: '#3085d6',
			confirmButtonText: 'Yes, delete'
		}).then(function(result) {
			if (result.value) {
				$.ajax({
					url: site.url + '/assets/php/User.php?action=deleteCategory',
					type: 'POST',
					data: { category_id: id, csrf_token: document.querySelector('meta[name="csrf_token"]').getAttribute('content') },
					dataType: 'json',
					success: function(res) {
						if (res.status === 'success') {
							toastr.success(res.msg);
							$('tr[data-id="' + id + '"]').fadeOut(300, function() { $(this).remove(); });
						} else {
							toastr.error(res.msg || 'Delete failed');
						}
					},
					error: function() {
						toastr.error('Request failed');
					}
				});
			}
		});
	});
});
</script>
