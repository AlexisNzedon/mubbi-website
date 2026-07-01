<?php
$title = 'Categories';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<div class="container-full">
		<!-- Content Header (Page header) -->
		<div class="content-header">
			<h3>
			Categories
			</h3>
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
				<li class="breadcrumb-item" aria-current="page">Site Settings</li>
				<li class="breadcrumb-item active">Categories</li>
			</ol>
		</div>
		
		<!-- Main content -->
		<section class="content">
			<div class="row">
				<div class="col-12">
					<div class="box">
						<div class="box-header with-border">
							<h4 class="box-title">Create Category</h4>
						</div>
						<div class="box-body">
							<form id="sub-form">
								<div class="row">
									<div class="col-md-4 col-12">
										<div class="form-group">
											<label>Main Category</label>
											<select class="form-control select2 w-p100" name="cat_id" id="cat_id">
												<option selected="selected" value="0">None</option>
												<?php $cats = $authed->getData('table','tbl_category where parent=0 order by name',false,false);
													if ($cats !== false) {foreach ($cats as $cat) { ?>
														<option value="<?php echo $cat['id'] ?>"><?php echo $cat['name'] ?></option>
												<?php } }?>
											</select>
										</div>
									</div>
									<div class="col-md-4 col-12 cat_div_name">
										<div class="form-group">
											<label>Main Category Name</label>
											<input type="text" name="category" class="form-control select2 w-p100" placeholder="ex: Electronics">
										</div>
									</div>
									<div class="col-md-4 col-12 cat_div_name">
										<div class="form-group">
											<label>App icon name</label>
											<input type="text" name="icon" class="form-control select2 w-p100" placeholder="e.g. Cpu, Shirt, Car">
											<small class="text-muted">Shown in buyer app category grid (Lucide-style name).</small>
										</div>
									</div>
									<div class="col-md-4 col-12" hidden id="sub_div">
										<div class="form-group">
											<label>Secondary Category Name</label>
											<select class="form-control select2 w-p100" name="sub_id" id="sub_cat" onchange="if($(this).val() == 0){$('#sub_sub_div').attr('hidden',true);$('#sub_div_name, #groupInput, #addToArray, #addToNewArray').removeAttr('hidden');}else{$('#sub_sub_div').removeAttr('hidden');$('#sub_div_name').attr('hidden',true);$('#groupInput, #addToArray, #addToNewArray').attr('hidden',true);}">
												
											</select>
										</div>
									</div>
									<div class="col-md-4 col-12" id="sub_div_name" hidden>
										<div class="form-group">
											<label>Secondary Category Name</label>
											<input type="text" name="sec_cat" class="form-control select2 w-p100" placeholder="ex: Tv and DVD Eqipment">
										</div>
									</div>
									<div class="col-md-4 col-12" id="sub_sub_div" hidden>
										<div class="form-group">
											<label>Sub-Category Name</label>
											<input type="text" name="sub_cat" class="form-control select2 w-p100" placeholder="ex: Tv">
										</div>
									</div>
								</div>
								<hr>
									<div id="groupInput" class="row" hidden>
										<div class="col-md-6 col-12">
											<div class="form-group">
												<label>Input Attribute</label>
												<select class="form-control select2 w-p100" name="inputAttr" id="inputAttr">
													<option>type</option>
													<option>name</option>
													<option>placeholder</option>
													<option>value</option>
													<option>textarea</option>
													<option>required</option>
													<option>col</option>
													<option>data</option>
													<option>accept</option>
													<option>alt</option>
													<option>autocomplete</option>
													<option>autofocus</option>
													<option>checked</option>
													<option>dirname</option>
													<option>disabled</option>
													<option>form</option>
													<option>formaction</option>
													<option>formenctype</option>
													<option>formmethod</option>
													<option>formnovalidate</option>
													<option>formtarget</option>
													<option>height</option>
													<option>list</option>
													<option>max</option>
													<option>maxlength</option>
													<option>min</option>
													<option>minlength</option>
													<option>multiple</option>
													<option>pattern</option>
													<option>popovertarget</option>
													<option>popovertargetaction</option>
													<option>readonly</option>
													<option>size</option>
													<option>src</option>
													<option>step</option>
													<option>width</option>
												</select>
											</div>
										</div>
										<div class="col-md-6 col-12">
											<div class="form-group">
												<label>Input Name</label>
												<input type="text" name="attrName" class="form-control select2 w-p100" placeholder="ex: brand" id="attrName" autocomplete="on">
											</div>
										</div>
										<div class="col-md-4 col-12">
											<label>Temporary Arrays</label>
											<textarea class="form-control" rows="10" name="arrData" id="arrData" style="resize: none;"></textarea>
										</div>
										<div class="col-md-8 col-12">
											<label>Created Arrays</label>
											<textarea class="form-control" rows="10" name="arrDataMain" id="arrDataMain" style="resize: none;"></textarea><br>
										</div>
									</div>
								<button type="button" class="btn btn-primary" id="addToArray" hidden>Add Array</button>
								<button type="button" class="btn btn-success" id="addToNewArray" hidden>Add to New Array</button>
								<button type="submit" class="btn btn-secondary">Create Category</button>
								<!-- /.row -->
							</form>
						</div>
					</div>
				</div>
			</div>
		</section>
		<!-- /.content -->
		
	</div>
</div>
<script>
	// var existingJsonArray = localStorage.getItem("input_arrays");
	var data = [
    {
        "doctor_id": "1",
        "doctor_type": "doctor",
        "reg_number": "1",
        "name": "abc",
        "email_id": "abc@gmail.com"
     },
     {
        "doctor_id": "2",
        "doctor_type": "doctor",
        "reg_number": "2",
        "name": "xyz",
        "email_id": "xyz@gmail.com"
     }
];

var dataTable = document.querySelector("#dataTable");

// data.forEach((item, i) => {
//     var row = dataTable.insertRow();
//     row.insertCell(0).innerHTML = item.input_arr;
//     row.insertCell(1).innerHTML = item.doctor_type;
//     row.insertCell(2).innerHTML = item.reg_number;
//     row.insertCell(3).innerHTML = item.name;
//     row.insertCell(4).innerHTML = item.email_id;
//     row.insertCell(5).innerHTML = item.email_id;
//     row.insertCell(6).innerHTML = item.email_id;
//     row.insertCell(7).innerHTML = item.email_id;
//     row.insertCell(8).innerHTML = item.email_id;
//   });
</script>
<!-- /.content-wrapper -->
<?php
require_once('../assets/auth/footer.php');
?>