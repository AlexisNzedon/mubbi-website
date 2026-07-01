<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../asset/php/Auth.php';
$auth = new Auth();


// Set execution time limit to prevent timeouts
set_time_limit(25); // 25 seconds max execution time

// Enable query caching and optimization
ini_set('mysql.cache_type', 1);
ini_set('mysql.cache_size', 268435456); // 256MB cache

// Get search parameters
$searchTerm = isset($_POST['search_term']) ? trim($_POST['search_term']) : '';
$searchType = isset($_POST['search_type']) ? $_POST['search_type'] : 'all'; // 'businesses', 'products', 'all'
$page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
$limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 20;

// Optimize: Limit maximum results per page to prevent slow queries
$limit = min($limit, 50); // Maximum 50 results per page

$response = array(
    'success' => false,
    'message' => '',
    'data' => array(),
    'pagination' => array(
        'current_page' => $page,
        'total_pages' => 0,
        'total_results' => 0,
        'has_next' => false,
        'has_previous' => false
    )
);

// Custom business search function with ranking
function searchBusinessesWithRanking($auth, $searchTerm, $page = 1, $limit = 10) {
    $offset = ($page - 1) * $limit;
    $words = explode(" ", trim($searchTerm));
    $whereClause = [];
    $params = [];
    $format = "";

    foreach ($words as $word) {
        $whereClause[] = "(p.name LIKE ? OR p.description LIKE ? OR p.keywords LIKE ? OR pd.input_value LIKE ? OR b.name LIKE ?)";
        for ($i = 0; $i < 5; $i++) {
            $params[] = "%$word%";
            $format .= "s";
        }
    }

    // Main query with ranking
    $query = "SELECT DISTINCT b.business, b.id, b.name,
              CASE 
                WHEN b.name LIKE ? THEN 1
                WHEN b.name LIKE ? THEN 2
                ELSE 3
              END as rank_score
              FROM tbl_product p
              LEFT JOIN tbl_product_details pd ON p.product = pd.product_id
              LEFT JOIN tbl_product_shop ps ON p.product = ps.product
              LEFT JOIN tbl_business b ON ps.business = b.business
              WHERE b.status=1 AND " . implode(" AND ", $whereClause) . "
              GROUP BY b.business
              ORDER BY rank_score ASC, b.name ASC
              LIMIT ? OFFSET ?";

    // Add exact match parameters for ranking
    $params = array_merge(["%$searchTerm%", "$searchTerm%"], $params);
    $format = "ss" . $format;
    
    $params[] = $limit;
    $params[] = $offset;
    $format .= "ii";

    $results = $auth->sqlSelect($query, $format, ...$params);
    $businesses = [];
    
    if ($results) {
        while ($row = $results->fetch_assoc()) {
            $businesses[] = $row;
        }
    }

    // Count total results for pagination
    $countQuery = "SELECT COUNT(DISTINCT b.business) AS total
                   FROM tbl_product p
                   LEFT JOIN tbl_product_details pd ON p.product = pd.product_id
                   LEFT JOIN tbl_product_shop ps ON p.product = ps.product
                   LEFT JOIN tbl_business b ON ps.business = b.business
                   WHERE b.status=1 AND " . implode(" AND ", $whereClause);

    // Remove the ranking parameters for count query
    $countParams = array_slice($params, 2, -2); // Remove first 2 (ranking) and last 2 (limit/offset)
    $countFormat = substr($format, 2, -2); // Remove first 2 and last 2 characters

    $countResult = $auth->sqlSelect($countQuery, $countFormat, ...$countParams);
    $total = 0;
    if ($countResult) {
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];
    }

    $totalPages = ceil($total / $limit);

    return [
        'results' => !empty($businesses) ? $businesses : false,
        'total' => $total,
        'total_pages' => $totalPages,
        'current_page' => $page,
        'limit' => $limit,
        'has_next' => $page < $totalPages,
        'has_previous' => $page > 1
    ];
}

try {
    if (empty($searchTerm)) {
        $response['message'] = 'Search term is required';
        echo json_encode($response);
        exit;
    }

    $results = array();
    
    // Optimize: If user selects specific type, only search that type
    if ($searchType === 'businesses') {
        // Search businesses using custom query with ranking
        $businessResults = searchBusinessesWithRanking($auth, $searchTerm, $page, $limit);
        
        if ($businessResults['results'] !== false) {
            // Get all business IDs for batch processing
            $businessIds = array_column($businessResults['results'], 'business');
            $businessIdsStr = "'" . implode("','", $businessIds) . "'";
            
            // Single query to get all business details
            $businessDetailsQuery = "SELECT b.business, b.id, b.name, b.slug, b.description, b.logo,
                                           s.lga, s.state,
                                           COALESCE(r.avg_rating, 0) as avg_rating,
                                           COALESCE(r.review_count, 0) as review_count
                                    FROM tbl_business b
                                    LEFT JOIN (SELECT business, lga, state FROM tbl_shop GROUP BY business) s ON b.business = s.business
                                    LEFT JOIN (SELECT review_id, AVG(rating) as avg_rating, COUNT(*) as review_count 
                                              FROM tbl_reviews GROUP BY review_id) r ON b.business = r.review_id
                                    WHERE b.business IN ($businessIdsStr) AND b.status = 1";
            
            $businessDetails = $auth->sqlSelect($businessDetailsQuery);
            $businessData = [];
            
            if ($businessDetails) {
                while ($row = $businessDetails->fetch_assoc()) {
                    // Handle logo URL properly
                    $logoUrl = '';
                    if (!empty($row['logo']) && $row['logo'] !== 'logo.jpg') {
                        $logoUrl = $auth->generate_url('asset/img/business/' . $row['logo']);
                    } else {
                    }
                    
                    $businessData[$row['business']] = array(
                        'type' => 'business',
                        'id' => $row['id'],
                        'name' => $row['name'],
                        'slug' => $row['slug'],
                        'description' => $row['description'],
                        'logo' => $logoUrl,
                        'rating' => round($row['avg_rating'], 1),
                        'review_count' => $row['review_count'],
                        'locations' => array($row['lga'] . ', ' . $row['state']),
                        'created_at' => ''
                    );
                }
            }
            
            // Add results in the same order as search results
            foreach ($businessResults['results'] as $business) {
                if (isset($businessData[$business['business']])) {
                    $results[] = $businessData[$business['business']];
                }
            }
            
            // Set pagination info from business search
            $response['pagination'] = array(
                'current_page' => $page,
                'total_pages' => $businessResults['total_pages'],
                'total_results' => $businessResults['total'],
                'has_next' => $page < $businessResults['total_pages'],
                'has_previous' => $page > 1
            );
        }
    } else if ($searchType === 'products') {
        // Search products only
        $words = explode(" ", trim($searchTerm));
        $whereClause = [];
        $params = [];
        $format = "";

        foreach ($words as $word) {
            $whereClause[] = "(p.name LIKE ? OR p.description LIKE ? OR p.keywords LIKE ?)";
            for ($i = 0; $i < 3; $i++) {
                $params[] = "%$word%";
                $format .= "s";
            }
        }

        $offset = ($page - 1) * $limit;
        
        // Add ranking parameters at the beginning
        $rankingParams = ["%$searchTerm%", "$searchTerm%", "%$searchTerm%", "%$searchTerm%"];
        $params = array_merge($rankingParams, $params);
        $format = "ssss" . $format;
        
        $query = "SELECT DISTINCT p.product, p.name, p.description, p.keywords,
                         pd.input_value as image, p.price, p.old_price, ps.business, 
                         b.name as business_name, b.slug as business_slug,
                         CASE 
                           WHEN p.name LIKE ? THEN 1
                           WHEN p.name LIKE ? THEN 2
                           WHEN p.description LIKE ? THEN 3
                           WHEN p.keywords LIKE ? THEN 4
                           ELSE 5
                         END as rank_score
                  FROM tbl_product p
                  LEFT JOIN tbl_product_details pd ON p.product = pd.product_id AND pd.input_name = '0'
                  LEFT JOIN tbl_product_shop ps ON p.product = ps.product
                  LEFT JOIN tbl_business b ON ps.business = b.business
                  WHERE p.status = 1 AND b.status = 1 AND " . implode(" AND ", $whereClause) . "
                  ORDER BY rank_score ASC, p.name ASC
                  LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        $format .= "ii";
        
        $productResults = $auth->sqlSelect($query, $format, ...$params);
        
        if ($productResults) {
            while ($row = $productResults->fetch_assoc()) {
                // Calculate discount percentage if old_price exists and is greater than current price
                $discount = 0;
                if (!empty($row['old_price']) && $row['old_price'] > 0 && $row['old_price'] > $row['price']) {
                    $discount = round((($row['old_price'] - $row['price']) / $row['old_price']) * 100, 2);
                }
                
                $productData = array(
                    'type' => 'product',
                    'id' => $row['product'],
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'keywords' => $row['keywords'] ?? '',
                    'image' => $row['image'] ? $auth->generate_url('asset/img/product/' . $row['image']) : '',
                    'price' => $row['price'],
                    'old_price' => $row['old_price'] ?? 0,
                    'discount' => $discount,
                    'business_id' => $row['business'],
                    'business_name' => $row['business_name'],
                    'business_slug' => $row['business_slug']
                );
                
                $results[] = $productData;
            }
        }
    } else if ($searchType === 'all') {
        
        // Split the limit between businesses and products
        $businessLimit = ceil($limit / 2);
        $productLimit = floor($limit / 2);
        
        // Search businesses first
        $businessResults = searchBusinessesWithRanking($auth, $searchTerm, $page, $businessLimit);
        
        if ($businessResults['results'] !== false) {
            // Get business details using batch processing
            $businessIds = array_column($businessResults['results'], 'business');
            $businessIdsStr = "'" . implode("','", $businessIds) . "'";
            
            $businessDetailsQuery = "SELECT b.business, b.id, b.name, b.slug, b.description, b.logo,
                                           s.lga, s.state,
                                           COALESCE(r.avg_rating, 0) as avg_rating,
                                           COALESCE(r.review_count, 0) as review_count
                                    FROM tbl_business b
                                    LEFT JOIN (SELECT business, lga, state FROM tbl_shop GROUP BY business) s ON b.business = s.business
                                    LEFT JOIN (SELECT review_id, AVG(rating) as avg_rating, COUNT(*) as review_count 
                                              FROM tbl_reviews GROUP BY review_id) r ON b.business = r.review_id
                                    WHERE b.business IN ($businessIdsStr) AND b.status = 1";
            
            $businessDetails = $auth->sqlSelect($businessDetailsQuery);
            $businessData = [];
            
            if ($businessDetails) {
                while ($row = $businessDetails->fetch_assoc()) {
                    // Handle logo URL properly
                    $logoUrl = '';
                    if (!empty($row['logo']) && $row['logo'] !== 'logo.jpg') {
                        $logoUrl = $auth->generate_url('asset/img/business/' . $row['logo']);
                    } else {
                    }
                    
                    $businessData[$row['business']] = array(
                        'type' => 'business',
                        'id' => $row['id'],
                        'name' => $row['name'],
                        'slug' => $row['slug'],
                        'description' => $row['description'],
                        'logo' => $logoUrl,
                        'rating' => round($row['avg_rating'], 1),
                        'review_count' => $row['review_count'],
                        'locations' => array($row['lga'] . ', ' . $row['state']),
                        'created_at' => ''
                    );
                }
            }
            
            // Add business results
            foreach ($businessResults['results'] as $business) {
                if (isset($businessData[$business['business']])) {
                    $results[] = $businessData[$business['business']];
                }
            }
        }
        
        // Search products
        $words = explode(" ", trim($searchTerm));
        $whereClause = [];
        $params = [];
        $format = "";

        foreach ($words as $word) {
            $whereClause[] = "(p.name LIKE ? OR p.description LIKE ? OR p.keywords LIKE ?)";
            for ($i = 0; $i < 3; $i++) {
                $params[] = "%$word%";
                $format .= "s";
            }
        }

        $offset = ($page - 1) * $productLimit;
        
        // Add ranking parameters
        $rankingParams = ["%$searchTerm%", "$searchTerm%", "%$searchTerm%", "%$searchTerm%"];
        $params = array_merge($rankingParams, $params);
        $format = "ssss" . $format;
        
        $query = "SELECT DISTINCT p.product, p.name, p.description, p.keywords,
                         pd.input_value as image, p.price, p.old_price, ps.business, 
                         b.name as business_name, b.slug as business_slug,
                         CASE 
                           WHEN p.name LIKE ? THEN 1
                           WHEN p.name LIKE ? THEN 2
                           WHEN p.description LIKE ? THEN 3
                           WHEN p.keywords LIKE ? THEN 4
                           ELSE 5
                         END as rank_score
                  FROM tbl_product p
                  LEFT JOIN tbl_product_details pd ON p.product = pd.product_id AND pd.input_name = '0'
                  LEFT JOIN tbl_product_shop ps ON p.product = ps.product
                  LEFT JOIN tbl_business b ON ps.business = b.business
                  WHERE p.status = 1 AND b.status = 1 AND " . implode(" AND ", $whereClause) . "
                  ORDER BY rank_score ASC, p.name ASC
                  LIMIT ? OFFSET ?";
        
        $params[] = $productLimit;
        $params[] = $offset;
        $format .= "ii";
        
        $productResults = $auth->sqlSelect($query, $format, ...$params);
        
        if ($productResults) {
            while ($row = $productResults->fetch_assoc()) {
                $discount = 0;
                if (!empty($row['old_price']) && $row['old_price'] > 0 && $row['old_price'] > $row['price']) {
                    $discount = round((($row['old_price'] - $row['price']) / $row['old_price']) * 100, 2);
                }
                
                $productData = array(
                    'type' => 'product',
                    'id' => $row['product'],
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'keywords' => $row['keywords'] ?? '',
                    'image' => $row['image'] ? $auth->generate_url('asset/img/product/' . $row['image']) : '',
                    'price' => $row['price'],
                    'old_price' => $row['old_price'] ?? 0,
                    'discount' => $discount,
                    'business_id' => $row['business'],
                    'business_name' => $row['business_name'],
                    'business_slug' => $row['business_slug']
                );
                
                $results[] = $productData;
            }
        }
        
    }
    
    if (!empty($results)) {
        $response['success'] = true;
        $response['message'] = 'Search results found';
        $response['data'] = $results;
    } else {
        $response['success'] = true;
        $response['message'] = 'No results found for your search';
        $response['data'] = [];
    }

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'An error occurred while searching';
    
}


echo json_encode($response);
?>
