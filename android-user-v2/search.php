<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/lib/location_helpers.php';

/**
 * Whitelist product search sort keys (`sort` POST field). Same keys as product.php.
 * @return string trending|newest|price_asc|price_desc|rating
 */
function mubbi_normalize_product_sort($raw) {
	$allowed = array('trending', 'newest', 'price_asc', 'price_desc', 'rating');
	$key = strtolower(trim((string)$raw));
	return in_array($key, $allowed, true) ? $key : 'trending';
}

function mubbi_product_order_sql($sort) {
	switch ($sort) {
		case 'newest':
			return 'p.created DESC, p.views DESC, p.name ASC';
		case 'price_asc':
			return 'p.price ASC, p.name ASC';
		case 'price_desc':
			return 'p.price DESC, p.name ASC';
		case 'trending':
		default:
			return 'p.views DESC, p.created DESC, p.name ASC';
	}
}

/** Category filter for product search (`catID` POST, parent category id). */
function mubbi_search_cat_where($auth, $catIdRaw) {
	if (!isset($catIdRaw) || $catIdRaw === '' || $catIdRaw === 'all') {
		return '';
	}
	$cat1 = $auth->XSS($catIdRaw);
	$cat = $auth->getData(false, 'tbl_category', array('id' => $cat1));
	$_subs = array();
	if ($cat !== false) {
		$subs = $auth->getData(true, 'tbl_category', array('parent' => $cat['id']));
		if ($subs !== false) {
			foreach ($subs as $sub) {
				$_subs[] = "'" . $auth->XSS($sub['id']) . "'";
			}
		}
	}
	if (count($_subs) > 0) {
		return ' AND p.sub_cat IN (' . implode(',', $_subs) . ')';
	}
	return ' AND 1=0';
}

/** Optional filter: businesses with a shop/location in this state (`state` POST). */
function mubbi_search_state_sql($auth, $stateRaw) {
	return mubbi_search_state_filter($auth, $stateRaw, 'b.business');
}

/** State filter for product search (uses product_shop → business → shop/location). */
function mubbi_search_product_state_sql($auth, $stateRaw) {
	return mubbi_search_state_filter($auth, $stateRaw, 'ps.business');
}

function mubbi_search_verified_only($raw) {
	$v = strtolower(trim((string) $raw));
	return in_array($v, array('1', 'true', 'yes', 'on'), true);
}

function mubbi_search_verified_sql($verifiedOnly) {
	return $verifiedOnly ? ' AND b.biz_verified = 1' : '';
}

/**
 * Bind params in SQL placeholder order: lead (e.g. ranking CASE), state EXISTS, word LIKEs, tail (LIMIT).
 *
 * @return array{params:array<int,mixed>,format:string}
 */
function mubbi_bind_search_params($leadParams, $leadFormat, $stateClause, $wordParams, $wordFormat, $tailParams = array(), $tailFormat = '') {
	$params = is_array($leadParams) ? $leadParams : array();
	$format = (string) $leadFormat;
	if (!empty($stateClause['params'])) {
		$params = array_merge($params, $stateClause['params']);
		$format .= isset($stateClause['format']) ? $stateClause['format'] : str_repeat('s', count($stateClause['params']));
	}
	if (!empty($wordParams)) {
		$params = array_merge($params, $wordParams);
		$format .= (string) $wordFormat;
	}
	if (!empty($tailParams)) {
		$params = array_merge($params, $tailParams);
		$format .= (string) $tailFormat;
	}
	return array('params' => $params, 'format' => $format);
}

/**
 * Search products by term with optional category and sort.
 * @return array list of product result maps
 */
function searchProductsWithOptions($auth, $searchTerm, $page, $limit, $sort, $catWhere, $stateFilter = '', $verifiedOnly = false) {
	$stateClause = mubbi_search_product_state_sql($auth, $stateFilter);
	$verifiedSql = mubbi_search_verified_sql($verifiedOnly);
	$words = explode(' ', trim($searchTerm));
	$whereClause = array();
	$params = array();
	$format = '';

	foreach ($words as $word) {
		if ($word === '') {
			continue;
		}
		$whereClause[] = '(p.name LIKE ? OR p.description LIKE ? OR p.keywords LIKE ?)';
		for ($i = 0; $i < 3; $i++) {
			$params[] = "%$word%";
			$format .= 's';
		}
	}

	if (empty($whereClause)) {
		return array();
	}

	$offset = ($page - 1) * $limit;
	$results = array();

	if ($sort === 'rating') {
		$query = "SELECT DISTINCT p.product, p.name, p.description, p.keywords,
                         pd.input_value as image, p.price, p.old_price, ps.business,
                         b.name as business_name, b.slug as business_slug
                  FROM tbl_product p
                  LEFT JOIN tbl_product_details pd ON p.product = pd.product_id AND pd.input_name = '0'
                  LEFT JOIN tbl_product_shop ps ON p.product = ps.product
                  LEFT JOIN tbl_business b ON ps.business = b.business
                  LEFT JOIN (
                      SELECT review_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
                      FROM tbl_reviews GROUP BY review_id
                  ) r ON p.product = r.review_id
                  WHERE p.status = 1 AND b.status = 1" . $catWhere . $stateClause['sql'] . $verifiedSql . ' AND ' . implode(' AND ', $whereClause) . '
                  ORDER BY COALESCE(r.avg_rating, 0) DESC, COALESCE(r.review_count, 0) DESC, p.name ASC
                  LIMIT ? OFFSET ?';

		$bound = mubbi_bind_search_params(array(), '', $stateClause, $params, $format, array($limit, $offset), 'ii');
		$productResults = $auth->sqlSelectParams($query, $bound['format'], $bound['params']);
	} else {
		$orderBy = ($sort === 'trending')
			? 'rank_score ASC, p.name ASC'
			: mubbi_product_order_sql($sort);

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
                  WHERE p.status = 1 AND b.status = 1" . $catWhere . $stateClause['sql'] . $verifiedSql . ' AND ' . implode(' AND ', $whereClause) . '
                  ORDER BY ' . $orderBy . '
                  LIMIT ? OFFSET ?';

		$rankingParams = array("%$searchTerm%", "$searchTerm%", "%$searchTerm%", "%$searchTerm%");
		$bound = mubbi_bind_search_params($rankingParams, 'ssss', $stateClause, $params, $format, array($limit, $offset), 'ii');
		$productResults = $auth->sqlSelectParams($query, $bound['format'], $bound['params']);
	}

	if ($productResults) {
		while ($row = $productResults->fetch_assoc()) {
			$discount = 0;
			if (!empty($row['old_price']) && $row['old_price'] > 0 && $row['old_price'] > $row['price']) {
				$discount = round((($row['old_price'] - $row['price']) / $row['old_price']) * 100, 2);
			}

			$results[] = array(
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
				'business_slug' => $row['business_slug'],
			);
		}
	}

	return $results;
}

// Set execution time limit to prevent timeouts
set_time_limit(25);

// Get search parameters
$searchTerm = isset($_POST['search_term']) ? trim($_POST['search_term']) : '';
$searchType = isset($_POST['search_type']) ? $_POST['search_type'] : 'all'; // 'businesses', 'products', 'all'
$page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
$limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 20;
$sort = mubbi_normalize_product_sort(isset($_POST['sort']) ? $_POST['sort'] : 'trending');
$catWhere = mubbi_search_cat_where($auth, isset($_POST['catID']) ? $_POST['catID'] : '');
$searchState = isset($_POST['state']) ? trim((string)$_POST['state']) : '';
if (strtolower($searchState) === 'all') {
	$searchState = '';
}
$searchVerified = mubbi_search_verified_only(isset($_POST['verified_only']) ? $_POST['verified_only'] : '');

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
function searchBusinessesWithRanking($auth, $searchTerm, $page = 1, $limit = 10, $stateFilter = '', $verifiedOnly = false) {
    $offset = ($page - 1) * $limit;
    $words = explode(" ", trim($searchTerm));
    $whereClause = [];
    $wordParams = [];
    $wordFormat = "";

    foreach ($words as $word) {
        if ($word === '') {
            continue;
        }
        $whereClause[] = "(p.name LIKE ? OR p.description LIKE ? OR p.keywords LIKE ? OR pd.input_value LIKE ? OR b.name LIKE ?)";
        for ($i = 0; $i < 5; $i++) {
            $wordParams[] = "%$word%";
            $wordFormat .= "s";
        }
    }

    if (empty($whereClause)) {
        return array(
            'results' => false,
            'total' => 0,
            'total_pages' => 0,
            'current_page' => $page,
            'limit' => $limit,
            'has_next' => false,
            'has_previous' => false,
        );
    }

    $stateClause = mubbi_search_state_sql($auth, $stateFilter);
    $verifiedSql = mubbi_search_verified_sql($verifiedOnly);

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
              WHERE b.status=1" . $stateClause['sql'] . $verifiedSql . " AND " . implode(" AND ", $whereClause) . "
              GROUP BY b.business, b.id, b.name, rank_score
              ORDER BY rank_score ASC, b.name ASC
              LIMIT ? OFFSET ?";

    $bound = mubbi_bind_search_params(array("%$searchTerm%", "$searchTerm%"), 'ss', $stateClause, $wordParams, $wordFormat, array($limit, $offset), 'ii');

    $results = $auth->sqlSelectParams($query, $bound['format'], $bound['params']);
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
                   WHERE b.status=1" . $stateClause['sql'] . $verifiedSql . " AND " . implode(" AND ", $whereClause);

    $countBound = mubbi_bind_search_params(array(), '', $stateClause, $wordParams, $wordFormat);

    $countResult = $auth->sqlSelectParams($countQuery, $countBound['format'], $countBound['params']);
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
        $businessResults = searchBusinessesWithRanking($auth, $searchTerm, $page, $limit, $searchState, $searchVerified);
        
        if ($businessResults['results'] !== false) {
            // Get all business IDs for batch processing
            $businessIds = array_column($businessResults['results'], 'business');
            $businessIdsStr = "'" . implode("','", $businessIds) . "'";
            
            // Single query to get all business details
            $businessDetailsQuery = "SELECT b.business, b.id, b.name, b.slug, b.description, b.logo, b.biz_verified,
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
                        'rating' => round((float) ($row['avg_rating'] ?? 0), 1),
                        'review_count' => $row['review_count'],
                        'locations' => array($row['lga'] . ', ' . $row['state']),
                        'created_at' => '',
                        'bizVerified' => function_exists('mubbi_biz_verified_from_row') ? mubbi_biz_verified_from_row($row) : false,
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
        $results = searchProductsWithOptions($auth, $searchTerm, $page, $limit, $sort, $catWhere, $searchState, $searchVerified);
    } else if ($searchType === 'all') {
        
        // Split the limit between businesses and products
        $businessLimit = ceil($limit / 2);
        $productLimit = floor($limit / 2);
        
        // Search businesses first
        $businessResults = searchBusinessesWithRanking($auth, $searchTerm, $page, $businessLimit, $searchState, $searchVerified);
        
        if ($businessResults['results'] !== false) {
            // Get business details using batch processing
            $businessIds = array_column($businessResults['results'], 'business');
            $businessIdsStr = "'" . implode("','", $businessIds) . "'";
            
            $businessDetailsQuery = "SELECT b.business, b.id, b.name, b.slug, b.description, b.logo, b.biz_verified,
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
                        'rating' => round((float) ($row['avg_rating'] ?? 0), 1),
                        'review_count' => $row['review_count'],
                        'locations' => array($row['lga'] . ', ' . $row['state']),
                        'created_at' => '',
                        'bizVerified' => function_exists('mubbi_biz_verified_from_row') ? mubbi_biz_verified_from_row($row) : false,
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
        
        $productResults = searchProductsWithOptions($auth, $searchTerm, $page, $productLimit, $sort, $catWhere, $searchState, $searchVerified);
        foreach ($productResults as $productData) {
            $results[] = $productData;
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

} catch (Throwable $e) {
    $response['success'] = false;
    $response['message'] = 'An error occurred while searching';
    error_log('search.php: ' . $e->getMessage());
}


echo json_encode($response);
?>
