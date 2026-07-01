<?php
$title = 'Marketer Details';
require_once('../assets/auth/header.php');
require_once('../assets/auth/sidebar.php');

// Get marketer ID from URL
$marketer_id = isset($_GET['id']) ? $authed->XSS($_GET['id']) : '';

if (empty($marketer_id)) {
    header('Location: marketer-management.php');
    exit;
}

// Get marketer details
$query = "SELECT m.*, u.first_name, u.last_name, u.email, u.phone, u.other_names, u.state, u.lga, u.address, u.gender, u.dob, u.account_status, u.date_created
          FROM tbl_marketer m
          INNER JOIN tbl_user u ON m.user_id = u.unique_id
          WHERE m.marketer_id = ?";
$result = $authed->sqlSelect($query, 's', $marketer_id);

if (!$result || $result->num_rows == 0) {
    header('Location: marketer-management.php');
    exit;
}

$marketer = $result->fetch_assoc();

// Get filter parameters - check both $_GET and $_REQUEST in case of URL rewriting
$filter_type = 'all';
if (isset($_GET['filter']) && !empty($_GET['filter'])) {
    $filter_type = trim($authed->XSS($_GET['filter']));
} elseif (isset($_REQUEST['filter']) && !empty($_REQUEST['filter'])) {
    $filter_type = trim($authed->XSS($_REQUEST['filter']));
}

// Validate filter type - only allow valid values
$valid_filters = ['all', 'last_7_days', 'last_30_days', 'last_90_days', 'this_week', 'this_month', 'last_month', 'custom'];
if (!in_array($filter_type, $valid_filters)) {
    $filter_type = 'all';
}

$start_date = isset($_GET['start_date']) ? $authed->XSS($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? $authed->XSS($_GET['end_date']) : '';

// Calculate date range based on filter
$now = time();
$date_start = 0;
$date_end = $now;

switch($filter_type){
    case 'last_7_days':
        $date_start = $now - (7 * 24 * 60 * 60);
        break;
    case 'last_30_days':
        $date_start = $now - (30 * 24 * 60 * 60);
        break;
    case 'last_90_days':
        $date_start = $now - (90 * 24 * 60 * 60);
        break;
    case 'this_week':
        $day_of_week = date('w', $now);
        // Convert Sunday (0) to 7, then calculate days to subtract to get to Monday
        if ($day_of_week == 0) {
            $day_of_week = 7;
        }
        $date_start = $now - (($day_of_week - 1) * 24 * 60 * 60);
        $date_start = mktime(0, 0, 0, date('n', $date_start), date('j', $date_start), date('Y', $date_start));
        break;
    case 'this_month':
        $date_start = mktime(0, 0, 0, date('n', $now), 1, date('Y', $now));
        break;
    case 'last_month':
        // Get first day of last month
        $last_month = date('n', $now) - 1;
        $last_month_year = date('Y', $now);
        if ($last_month == 0) {
            $last_month = 12;
            $last_month_year = date('Y', $now) - 1;
        }
        $date_start = mktime(0, 0, 0, $last_month, 1, $last_month_year);
        // Get last day of last month
        $date_end = mktime(23, 59, 59, $last_month, date('t', mktime(0, 0, 0, $last_month, 1, $last_month_year)), $last_month_year);
        break;
    case 'custom':
        if(!empty($start_date) && !empty($end_date)){
            // Set start date to beginning of day (00:00:00)
            $date_start = strtotime($start_date . ' 00:00:00');
            // Set end date to end of day (23:59:59)
            $date_end = strtotime($end_date . ' 23:59:59');
            // Validate that dates were parsed correctly
            if($date_start === false || $date_end === false){
                // If dates are invalid, fall back to all time
                $date_start = 0;
                $date_end = $now;
            }
        } else {
            // If custom is selected but dates are empty, use all time
            $date_start = 0;
            $date_end = $now;
        }
        break;
    case 'all':
    default:
        $date_start = 0;
        $date_end = $now;
        break;
}

// Pagination for merchant referrals
$ref_per_page = 10;
$ref_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$ref_offset = ($ref_page - 1) * $ref_per_page;

// Count total referrals (same date filter)
$count_query = "SELECT COUNT(*) as total FROM tbl_marketer_referrals mr
                WHERE mr.marketer_id = ? AND mr.created_at >= ? AND mr.created_at <= ?";
$count_result = $authed->sqlSelect($count_query, 'sii', $marketer_id, $date_start, $date_end);
$total_referrals_count = ($count_result && $count_result->num_rows > 0) ? (int)$count_result->fetch_assoc()['total'] : 0;
$total_ref_pages = $total_referrals_count > 0 ? (int)ceil($total_referrals_count / $ref_per_page) : 0;

// Get referral statistics with location data, date filtering, and pagination
$referrals_query = "SELECT mr.*, u.unique_id, u.first_name, u.last_name, u.email, u.phone,
                    (SELECT COUNT(*) FROM tbl_business WHERE user = mr.merchant_user_id AND created >= ? AND created <= ?) as business_count
                    FROM tbl_marketer_referrals mr
                    INNER JOIN tbl_user u ON mr.merchant_user_id = u.unique_id
                    WHERE mr.marketer_id = ? AND mr.created_at >= ? AND mr.created_at <= ?
                    ORDER BY mr.created_at DESC
                    LIMIT ?, ?";
$referrals_result = $authed->sqlSelect($referrals_query, 'iisiiii', $date_start, $date_end, $marketer_id, $date_start, $date_end, $ref_offset, $ref_per_page);
$referrals = array();
if ($referrals_result && $referrals_result->num_rows > 0) {
    while ($row = $referrals_result->fetch_assoc()) {
        $referrals[] = $row;
    }
}

$total_referrals = $total_referrals_count;
$total_businesses = array_sum(array_column($referrals, 'business_count'));

// Get total products from referred merchants with date filtering
$products_query_prepared = $authed->connect()->prepare("
    SELECT COUNT(DISTINCT p.product) as count 
    FROM tbl_product p
    INNER JOIN tbl_marketer_referrals mr ON p.user = mr.merchant_user_id
    WHERE mr.marketer_id = ? AND p.created >= ? AND p.created <= ?
");
if ($products_query_prepared) {
    $products_query_prepared->bind_param('sii', $marketer_id, $date_start, $date_end);
    $products_query_prepared->execute();
    $products_result = $products_query_prepared->get_result();
    $total_products = $products_result ? $products_result->fetch_assoc()['count'] : 0;
    $products_query_prepared->close();
} else {
    $total_products = 0;
}
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <h3>Marketer Details</h3>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="marketer-management.php">Marketers</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($marketer['first_name'] . ' ' . $marketer['last_name']); ?></li>
            </ol>
        </div>

        <section class="content">
            
            <!-- Filter Section -->
            <div class="row">
                <div class="col-12">
                    <div class="box bg-light">
                        <div class="box-body">
                            <form id="filterForm" method="GET" action="">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($marketer_id); ?>">
                                <div class="row align-items-center">
                                    <div class="col-lg-3 col-md-4">
                                        <div class="form-group">
                                            <label>Filter By Period</label>
                                            <select name="filter" id="filterType" class="form-control">
                                                <option value="all" <?php echo ($filter_type === 'all') ? 'selected="selected"' : ''; ?>>All Time</option>
                                                <option value="last_7_days" <?php echo ($filter_type === 'last_7_days') ? 'selected="selected"' : ''; ?>>Last 7 Days</option>
                                                <option value="last_30_days" <?php echo ($filter_type === 'last_30_days') ? 'selected="selected"' : ''; ?>>Last 30 Days</option>
                                                <option value="last_90_days" <?php echo ($filter_type === 'last_90_days') ? 'selected="selected"' : ''; ?>>Last 90 Days</option>
                                                <option value="this_week" <?php echo ($filter_type === 'this_week') ? 'selected="selected"' : ''; ?>>This Week</option>
                                                <option value="this_month" <?php echo ($filter_type === 'this_month') ? 'selected="selected"' : ''; ?>>This Month</option>
                                                <option value="last_month" <?php echo ($filter_type === 'last_month') ? 'selected="selected"' : ''; ?>>Last Month</option>
                                                <option value="custom" <?php echo ($filter_type === 'custom') ? 'selected="selected"' : ''; ?>>Custom Range</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-md-4" id="customDateRange" style="display: <?php echo $filter_type == 'custom' ? 'block' : 'none'; ?>;">
                                        <div class="form-group">
                                            <label>Start Date</label>
                                            <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-md-4" id="customDateRangeEnd" style="display: <?php echo $filter_type == 'custom' ? 'block' : 'none'; ?>;">
                                        <div class="form-group">
                                            <label>End Date</label>
                                            <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-md-4">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <button type="submit" class="btn btn-primary btn-block">
                                                <i class="fa fa-filter"></i> Apply Filter
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Stats Row -->
            <div class="row" id="statsRow">
                <div class="col-lg-4 col-12">
                    <div class="info-box pull-up bg-hexagons-dark">
                        <span class="info-box-icon bg-primary"><i class="fa fa-users"></i></span>
                        <div class="info-box-content pull-right text-right">
                            <span class="info-box-number">Total Merchants</span>
                            <span class="info-box-text" id="totalMerchants"><?php echo $total_referrals; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-12">
                    <div class="info-box pull-up bg-hexagons-dark">
                        <span class="info-box-icon bg-success"><i class="fa fa-building"></i></span>
                        <div class="info-box-content pull-right text-right">
                            <span class="info-box-number">Total Businesses</span>
                            <span class="info-box-text" id="totalBusinesses"><?php echo $total_businesses; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-12">
                    <div class="info-box pull-up bg-hexagons-dark">
                        <span class="info-box-icon bg-info"><i class="fa fa-cubes"></i></span>
                        <div class="info-box-content pull-right text-right">
                            <span class="info-box-number">Total Products</span>
                            <span class="info-box-text" id="totalProducts"><?php echo $total_products; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Marketer Information -->
            <div class="row">
                <div class="col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Personal Information</h4>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th width="40%">Name:</th>
                                            <td><?php echo htmlspecialchars($marketer['first_name'] . ' ' . $marketer['last_name']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Email:</th>
                                            <td><?php echo htmlspecialchars($marketer['email']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Phone:</th>
                                            <td><?php echo htmlspecialchars($marketer['phone']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Referral Code:</th>
                                            <td><span class="badge badge-primary"><?php echo htmlspecialchars($marketer['referral_code']); ?></span></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th width="40%">Status:</th>
                                            <td>
                                                <?php if ($marketer['status'] == 1): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Account Status:</th>
                                            <td>
                                                <?php if ($marketer['account_status'] == 1): ?>
                                                    <span class="badge badge-success">Verified</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Unverified</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Joined Date:</th>
                                            <td><?php echo date('F d, Y', $marketer['date_created']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Marketer ID:</th>
                                            <td><small><?php echo htmlspecialchars($marketer['marketer_id']); ?></small></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Tracking Section -->
            <div class="row">
                <div class="col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Payment Tracking</h4>
                        </div>
                        <div class="box-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label>View by Period:</label>
                                    <select id="paymentPeriodType" class="form-control" style="width: auto; display: inline-block;">
                                        <option value="month">Monthly</option>
                                        <option value="week">Weekly</option>
                                    </select>
                                    <button type="button" class="btn btn-sm btn-info ml-2" onclick="loadPaymentStatus()">
                                        <i class="fa fa-refresh"></i> Refresh
                                    </button>
                                </div>
                            </div>
                            <div id="paymentStatusContainer">
                                <div class="text-center text-muted">
                                    <i class="fa fa-spinner fa-spin"></i> Loading payment status...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Referrals Table -->
            <div class="row">
                <div class="col-12">
                    <div class="box">
                        <div class="box-header with-border">
                            <h4 class="box-title">Merchant Referrals (<span id="referralsCount"><?php echo $total_referrals; ?></span>)</h4>
                        </div>
                        <div class="box-body" id="referralsContainer">
                            <?php
                            $ref_from = $total_referrals_count === 0 ? 0 : $ref_offset + 1;
                            $ref_to = min($ref_offset + $ref_per_page, $total_referrals_count);
                            ?>
                            <p class="text-muted mb-2" id="referralsShowing">Showing <?php echo $ref_from; ?>–<?php echo $ref_to; ?> of <?php echo $total_referrals_count; ?></p>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>Merchant Name</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Businesses</th>
                                            <th>Referred Date</th>
                                            <th>Creation Location</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($referrals as $referral): ?>
                                        <tr>
                                            <td><a href="<?php echo $setting->generate_url('users-profile/'.str_replace('UID-', '', $referral['unique_id'])) ?>"><?php echo htmlspecialchars($referral['first_name'] . ' ' . $referral['last_name']); ?></a></td>
                                            <td><?php echo htmlspecialchars($referral['email']); ?></td>
                                            <td><?php echo htmlspecialchars($referral['phone']); ?></td>
                                            <td><span class="badge badge-info"><?php echo $referral['business_count']; ?></span></td>
                                            <td><?php echo date('M d, Y', $referral['created_at']); ?></td>
                                            <td>
                                                <?php if (!empty($referral['creation_latitude']) && !empty($referral['creation_longitude'])): ?>
                                                    <div class="location-info">
                                                        <?php if (!empty($referral['creation_address'])): ?>
                                                            <small class="text-muted d-block"><?php echo htmlspecialchars($referral['creation_address']); ?></small>
                                                        <?php endif; ?>
                                                        <small class="text-muted d-block">
                                                            <?php echo number_format($referral['creation_latitude'], 6); ?>, <?php echo number_format($referral['creation_longitude'], 6); ?>
                                                        </small>
                                                        <?php if (!empty($referral['creation_location_timestamp'])): ?>
                                                            <small class="text-muted d-block">
                                                                <i class="fa fa-clock-o"></i> <?php echo date('M d, Y H:i', $referral['creation_location_timestamp']); ?>
                                                            </small>
                                                        <?php endif; ?>
                                                        <a href="https://www.google.com/maps?q=<?php echo urlencode($referral['creation_latitude'] . ',' . $referral['creation_longitude']); ?>" 
                                                           target="_blank" 
                                                           class="btn btn-xs btn-primary mt-1">
                                                            <i class="fa fa-map-marker"></i> View on Map
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">Not available</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($referrals)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">
                                                No referrals yet.
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php
                            $ref_base_url = 'marketer-details.php?id=' . urlencode($marketer_id) . '&filter=' . urlencode($filter_type);
                            if ($filter_type === 'custom' && $start_date !== '' && $end_date !== '') {
                                $ref_base_url .= '&start_date=' . urlencode($start_date) . '&end_date=' . urlencode($end_date);
                            }
                            $ref_base_url .= '&page=';
                            if ($total_ref_pages > 1):
                                $ref_links = '<nav><ul class="pagination justify-content-center mb-0">';
                                $ref_links .= $ref_page > 1
                                    ? '<li class="page-item"><a class="page-link" href="' . $ref_base_url . ($ref_page - 1) . '"><span class="ion-ios-arrow-thin-left"></span></a></li>'
                                    : '<li class="page-item disabled"><a class="page-link" href="#"><span class="ion-ios-arrow-thin-left"></span></a></li>';
                                for ($pg = 1; $pg <= $total_ref_pages; $pg++) {
                                    if ($ref_page == $pg) {
                                        $ref_links .= '<li class="page-item active"><a class="page-link" href="javascript:void(0)">' . $pg . '</a></li>';
                                    } else {
                                        $ref_links .= '<li class="page-item"><a class="page-link" href="' . $ref_base_url . $pg . '">' . $pg . '</a></li>';
                                    }
                                }
                                $ref_links .= $ref_page < $total_ref_pages
                                    ? '<li class="page-item"><a class="page-link" href="' . $ref_base_url . ($ref_page + 1) . '"><span class="ion-ios-arrow-thin-right"></span></a></li>'
                                    : '<li class="page-item disabled"><a class="page-link" href="#"><span class="ion-ios-arrow-thin-right"></span></a></li>';
                                $ref_links .= '</ul></nav>';
                            ?>
                            <div id="referralsPagination" class="mt-3"><?php echo $ref_links; ?></div>
                            <?php else: ?>
                            <div id="referralsPagination" class="mt-3"></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </section>
    </div>
</div>

<?php require_once('../assets/auth/footer.php'); ?>
<script>
var marketerId = '<?php echo htmlspecialchars($marketer_id, ENT_QUOTES); ?>';

// Show/hide custom date range inputs and handle AJAX filter
$(document).ready(function() {
    // Check on page load if custom filter is selected
    if ($('#filterType').val() == 'custom') {
        $('#customDateRange').show();
        $('#customDateRangeEnd').show();
    }
    
    $('#filterType').on('change', function() {
        if ($(this).val() == 'custom') {
            $('#customDateRange').show();
            $('#customDateRangeEnd').show();
        } else {
            $('#customDateRange').hide();
            $('#customDateRangeEnd').hide();
        }
    });
    
    // Handle form submission with AJAX
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        applyFilter();
    });
    
    // Load payment status on page load
    loadPaymentStatus();
});

// Apply filter using AJAX
function applyFilter() {
    var filterType = $('#filterType').val();
    var startDate = $('input[name="start_date"]').val();
    var endDate = $('input[name="end_date"]').val();
    
    // Show loading state
    $('#statsRow').css('opacity', '0.5');
    $('#referralsContainer').html('<div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Loading...</div>');
    
    $.ajax({
        url: site.url + '/assets/php/User.php?action=getMarketerReferralsFiltered',
        type: 'POST',
        data: {
            marketer_id: marketerId,
            filter_type: filterType,
            start_date: startDate,
            end_date: endDate,
            csrf_token: document.querySelector('meta[name="csrf_token"]').getAttribute('content')
        },
        dataType: 'json',
        success: function(response) {
            if (response.status == 'success') {
                // Update stats
                $('#totalMerchants').text(response.stats.total_referrals);
                $('#totalBusinesses').text(response.stats.total_businesses);
                $('#totalProducts').text(response.stats.total_products);
                $('#referralsCount').text(response.referrals_count);
                
                // Build "Showing X–Y of Z" and pagination
                var pag = response.pagination || {};
                var showingHtml = '<p class="text-muted mb-2" id="referralsShowing">Showing ' + (pag.showing_from || 0) + '–' + (pag.showing_to || 0) + ' of ' + (pag.total_count || 0) + '</p>';
                var paginationHtml = '';
                if (pag.total_pages > 1) {
                    var baseParams = { id: marketerId, filter: filterType };
                    if (filterType == 'custom' && startDate && endDate) {
                        baseParams.start_date = startDate;
                        baseParams.end_date = endDate;
                    }
                    paginationHtml = '<nav><ul class="pagination justify-content-center mb-0">';
                    if (pag.current_page > 1) {
                        baseParams.page = pag.current_page - 1;
                        paginationHtml += '<li class="page-item"><a class="page-link" href="' + window.location.pathname + '?' + $.param(baseParams) + '"><span class="ion-ios-arrow-thin-left"></span></a></li>';
                    } else {
                        paginationHtml += '<li class="page-item disabled"><a class="page-link" href="#"><span class="ion-ios-arrow-thin-left"></span></a></li>';
                    }
                    for (var pg = 1; pg <= pag.total_pages; pg++) {
                        if (pg == pag.current_page) {
                            paginationHtml += '<li class="page-item active"><a class="page-link" href="javascript:void(0)">' + pg + '</a></li>';
                        } else {
                            baseParams.page = pg;
                            paginationHtml += '<li class="page-item"><a class="page-link" href="' + window.location.pathname + '?' + $.param(baseParams) + '">' + pg + '</a></li>';
                        }
                    }
                    if (pag.current_page < pag.total_pages) {
                        baseParams.page = pag.current_page + 1;
                        paginationHtml += '<li class="page-item"><a class="page-link" href="' + window.location.pathname + '?' + $.param(baseParams) + '"><span class="ion-ios-arrow-thin-right"></span></a></li>';
                    } else {
                        paginationHtml += '<li class="page-item disabled"><a class="page-link" href="#"><span class="ion-ios-arrow-thin-right"></span></a></li>';
                    }
                    paginationHtml += '</ul></nav>';
                }
                paginationHtml = '<div id="referralsPagination" class="mt-3">' + paginationHtml + '</div>';
                
                // Update referrals table and pagination
                $('#referralsContainer').html(showingHtml + response.referrals_html + paginationHtml);
                
                // Update URL without page reload (reset to page 1 when filter changes)
                var url = new URL(window.location.href);
                url.searchParams.set('filter', filterType);
                url.searchParams.delete('page');
                if (filterType == 'custom' && startDate && endDate) {
                    url.searchParams.set('start_date', startDate);
                    url.searchParams.set('end_date', endDate);
                } else {
                    url.searchParams.delete('start_date');
                    url.searchParams.delete('end_date');
                }
                window.history.pushState({path: url.href}, '', url.href);
                
                // Show success message
                toastr.success('Filter applied successfully', 'Success');
            } else {
                toastr.error('Failed to apply filter', 'Error');
                $('#referralsContainer').html('<div class="alert alert-danger">Failed to load data.</div>');
            }
            $('#statsRow').css('opacity', '1');
        },
        error: function(xhr, status, error) {
            console.error('Filter error:', error);
            toastr.error('Error applying filter', 'Error');
            $('#referralsContainer').html('<div class="alert alert-danger">Error loading data.</div>');
            $('#statsRow').css('opacity', '1');
        }
    });
}

// Load payment status
function loadPaymentStatus() {
    var periodType = $('#paymentPeriodType').val();
    
    $.ajax({
        url: site.url + '/assets/php/User.php?action=getMarketerPaymentStatus',
        type: 'POST',
        data: {
            marketer_id: marketerId,
            period_type: periodType,
            csrf_token: document.querySelector('meta[name="csrf_token"]').getAttribute('content')
        },
        dataType: 'json',
        success: function(response) {
            if (response.status == 'success') {
                displayPaymentStatus(response.periods);
            } else {
                $('#paymentStatusContainer').html('<div class="alert alert-warning">Failed to load payment status.</div>');
            }
        },
        error: function() {
            $('#paymentStatusContainer').html('<div class="alert alert-danger">Error loading payment status.</div>');
        }
    });
}

// Display payment status
function displayPaymentStatus(periods) {
    if (periods.length == 0) {
        $('#paymentStatusContainer').html('<div class="alert alert-info">No periods found.</div>');
        return;
    }
    
    var html = '<div class="table-responsive"><table class="table table-bordered table-striped">';
    html += '<thead><tr><th>Period</th><th>Businesses Created</th><th>Payment Status</th><th>Paid Date</th><th>Action</th></tr></thead>';
    html += '<tbody>';
    
    periods.forEach(function(period) {
        html += '<tr>';
        html += '<td><strong>' + period.label + '</strong></td>';
        html += '<td><span class="badge badge-info">' + period.count + '</span></td>';
        
        if (period.paid) {
            html += '<td><span class="badge badge-success">Paid</span></td>';
            html += '<td>' + (period.paid_at ? new Date(period.paid_at * 1000).toLocaleDateString() : 'N/A') + '</td>';
            html += '<td><span class="text-muted">Already Paid</span></td>';
        } else {
            html += '<td><span class="badge badge-warning">Unpaid</span></td>';
            html += '<td>-</td>';
            html += '<td><button class="btn btn-sm btn-success" onclick="markPeriodPaid(' + period.start + ', ' + period.end + ')">';
            html += '<i class="fa fa-check"></i> Mark as Paid</button></td>';
        }
        
        html += '</tr>';
    });
    
    html += '</tbody></table></div>';
    $('#paymentStatusContainer').html(html);
}

// Mark period as paid
function markPeriodPaid(periodStart, periodEnd, periodType) {
    Swal.fire({
        title: 'Mark Period as Paid?',
        text: 'Are you sure you want to mark this period as paid?',
        type: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#dc3545',
        confirmButtonText: 'Yes, Mark as Paid',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.value) {
            $.ajax({
                url: site.url + '/assets/php/User.php?action=markPeriodPaid',
                type: 'POST',
                data: {
                    marketer_id: marketerId,
                    period_start: periodStart,
                    period_end: periodEnd,
                    period_type: periodType,
                    csrf_token: document.querySelector('meta[name="csrf_token"]').getAttribute('content')
                },
                dataType: 'json',
                success: function(response) {
                    if (response.status == 'success') {
                        toastr.success(response.msg, 'Success');
                        loadPaymentStatus();
                    } else {
                        toastr.error(response.msg, 'Error');
                    }
                },
                error: function() {
                    toastr.error('Failed to mark period as paid', 'Error');
                }
            });
        }
    });
}

var period_type = 'month';
$('#paymentPeriodType').on('change', function() {
    period_type = $(this).val();
    loadPaymentStatus();
});
</script>

