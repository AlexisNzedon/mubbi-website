<?php
$title = 'Marketer Management';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

// Get statistics
$total_marketers = $authed->countRows("SELECT * FROM tbl_marketer");
$total_referrals = $authed->countRows("SELECT * FROM tbl_marketer_referrals");

// Get all marketers for display
$marketers_query = "SELECT m.*, u.first_name, u.last_name, u.email, u.phone, u.account_status, u.date_created,
                    (SELECT COUNT(*) FROM tbl_marketer_referrals WHERE marketer_id = m.marketer_id) as total_referrals
                    FROM tbl_marketer m
                    INNER JOIN tbl_user u ON m.user_id = u.unique_id
                    ORDER BY m.created_at DESC";
$marketers_result = $authed->connect()->query($marketers_query);
$marketers = array();
if ($marketers_result && $marketers_result->num_rows > 0) {
    while ($row = $marketers_result->fetch_assoc()) {
        $marketers[] = $row;
    }
}
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <h3>Marketer Management</h3>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="breadcrumb-item active">Marketers</li>
            </ol>
        </div>

        <section class="content">

            <!-- Stats Row -->
            <div class="row">
                <div class="col-lg-6 col-12">
                    <div class="info-box pull-up bg-hexagons-dark">
                        <span class="info-box-icon bg-primary"><i class="fa fa-users"></i></span>
                        <div class="info-box-content pull-right text-right">
                            <span class="info-box-number">Total Marketers</span>
                            <span class="info-box-text"><?php echo $total_marketers; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-12">
                    <div class="info-box pull-up bg-hexagons-dark">
                        <span class="info-box-icon bg-success"><i class="fa fa-link"></i></span>
                        <div class="info-box-content pull-right text-right">
                            <span class="info-box-number">Total Referrals</span>
                            <span class="info-box-text"><?php echo $total_referrals; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Create Marketer Form -->
            <div class="row">
                <div class="col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Create New Marketer</h4>
                        </div>
                        <div class="box-body">
                            <form id="createMarketer">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>First Name <span class="text-danger">*</span></label>
                                            <input type="text" name="firstname" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Last Name <span class="text-danger">*</span></label>
                                            <input type="text" name="lastname" class="form-control" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Email <span class="text-danger">*</span></label>
                                            <input type="email" name="email" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Phone <span class="text-danger">*</span></label>
                                            <input type="tel" name="phone" class="form-control" required maxlength="11">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Password <span class="text-danger">*</span></label>
                                            <input type="password" name="password" class="form-control" required minlength="6">
                                            <small class="text-muted">Minimum 6 characters</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Referral Code <span class="text-danger">*</span></label>
                                            <input type="text" name="referral_code" class="form-control" required placeholder="e.g., MUBBI2024">
                                            <small class="text-muted">Unique identifier for this marketer</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-plus"></i> Create Marketer
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Marketers List -->
            <div class="row">
                <div class="col-12">
                    <div class="box bg-light">
                        <div class="box-body p-0">
                            <div class="row align-items-center">
                                <div class="col-lg-3">
                                    <div class="input-group">
                                        <input class="form-control text-dark p-20 bg-white" type="text" placeholder="Search Marketers..." id="search" name="search">
                                        <div class="input-group-prepend" id="searchMarketers">
                                            <button class="btn btn-danger" type="button"><i class="ion ion-search"></i> Search</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12 col-12">
                    <div class="row marketer-filter" id="searchResult">
                        <?php foreach ($marketers as $marketer): ?>
                        <div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
                            <div class="box box-body bg-hexagons-dark pull-up">
                                <div class="flexbox align-items-center">
                                    <?php if($marketer['status'] == 1): ?>
                                    <label class="label label-success">Active</label>
                                    <?php else: ?>
                                    <label class="label label-danger">Inactive</label>
                                    <?php endif; ?>
                                    <label class="toggler toggler-yellow">
                                        <?php if($marketer['status'] == 1): ?>
                                            <button class="btn btn-danger fa fa-ban" onclick="update('tbl_marketer', 'marketer_id', '<?php echo $marketer['marketer_id'] ?>', 'status', 0, 'deactivate <?php echo $marketer['first_name'].' '.$marketer['last_name'] ?> marketer', '.marketer-filter')"> Deactivate</button>
                                        <?php else: ?>
                                            <button class="btn btn-success fa fa-check-square-o" onclick="update('tbl_marketer', 'marketer_id', '<?php echo $marketer['marketer_id'] ?>', 'status', 1, 'activate <?php echo $marketer['first_name'].' '.$marketer['last_name'] ?> marketer', '.marketer-filter')"> Activate</button>
                                        <?php endif; ?>
                                    </label>
                                </div>
                                <a href="<?php echo $setting->generate_url('marketer-details/'.$marketer['marketer_id']) ?>">
                                    <div class="media align-items-center p-0">
                                        <div class="text-center">
                                            <i class="fa fa-user-circle fa-5x text-primary"></i>
                                        </div>
                                        <div>
                                            <h3 class="no-margin text-bold"><?php echo htmlspecialchars($marketer['first_name'].' '.$marketer['last_name']); ?></h3>
                                            <span><b>Email:</b> <?php echo htmlspecialchars($marketer['email']); ?></span><br>
                                            <span><b>Phone:</b> <?php echo htmlspecialchars($marketer['phone']); ?></span><br>
                                            <span><b>Code:</b> <span class="badge badge-primary"><?php echo htmlspecialchars($marketer['referral_code']); ?></span></span>
                                        </div>
                                    </div>
                                    <div class="flexbox align-items-center mt-25">
                                        <div>
                                            <p class="no-margin font-weight-600"><span class="text-warning">Total Referrals</span></p>
                                            <p class="no-margin"><span class="badge badge-success"><?php echo $marketer['total_referrals']; ?></span></p>
                                        </div>
                                        <div class="text-right">
                                            <p class="no-margin font-weight-600"><span class="text-warning">Joined</span></p>
                                            <p class="no-margin"><b><?php echo date('M d, Y', $marketer['date_created']); ?></b></p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($marketers)): ?>
                        <div class="col-12">
                            <div class="alert alert-warning">
                                <i class="fa fa-exclamation"></i> No marketer records found.
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </section>
    </div>
</div>

<?php require_once('../assets/auth/footer.php'); ?>
