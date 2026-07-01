<?php
/**
 * Nigerian state matching for search / proximity filters.
 */

function mubbi_table_exists($auth, $table)
{
	static $cache = array();
	$table = preg_replace('/[^a-z0-9_]/i', '', (string) $table);
	if ($table === '') {
		return false;
	}
	if (array_key_exists($table, $cache)) {
		return $cache[$table];
	}
	// MariaDB rejects prepared placeholders in SHOW TABLES; use information_schema instead.
	$res = $auth->sqlSelectParams(
		'SELECT 1 AS ok FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1',
		's',
		array($table)
	);
	$cache[$table] = $res && $res->num_rows > 0;
	return $cache[$table];
}

/** Canonical lowercase state key (e.g. "Anambra State." → "anambra"). */
function mubbi_normalize_state_key($stateRaw)
{
	$state = trim((string) $stateRaw);
	if ($state === '' || strtolower($state) === 'all') {
		return null;
	}
	$key = strtolower($state);
	$key = preg_replace('/\s+state\.?$/i', '', $key);
	$key = rtrim($key, "., \t\n\r");
	return $key !== '' ? $key : null;
}

/** Extra SQL OR fragments for common Nigerian state aliases (e.g. FCT ↔ Abuja). */
function mubbi_state_alias_sql($columnPrefix, $key)
{
	$extra = '';
	if ($key === 'fct') {
		$extra .= " OR LOWER(TRIM({$columnPrefix}state)) LIKE '%abuja%'";
		$extra .= " OR LOWER(TRIM(CONCAT(COALESCE({$columnPrefix}address, ''), ' ', COALESCE({$columnPrefix}lga, ''), ' ', COALESCE({$columnPrefix}state, '')))) LIKE '%abuja%'";
		$extra .= " OR LOWER(TRIM(CONCAT(COALESCE({$columnPrefix}address, ''), ' ', COALESCE({$columnPrefix}lga, ''), ' ', COALESCE({$columnPrefix}state, '')))) LIKE '%federal capital%'";
	} elseif ($key === 'abuja' || strpos($key, 'federal capital') !== false) {
		$extra .= " OR LOWER(TRIM({$columnPrefix}state)) IN ('fct')";
		$extra .= " OR LOWER(TRIM(CONCAT(COALESCE({$columnPrefix}address, ''), ' ', COALESCE({$columnPrefix}lga, ''), ' ', COALESCE({$columnPrefix}state, '')))) LIKE '%fct%'";
	}
	return $extra;
}

/**
 * SQL EXISTS filter: business has a shop or v2 location in the given state.
 *
 * @return array{sql:string,params:array<int,string>,format:string}
 */
function mubbi_search_state_filter($auth, $stateRaw, $businessRefSql)
{
	$key = mubbi_normalize_state_key($stateRaw);
	if ($key === null) {
		return array('sql' => '', 'params' => array(), 'format' => '');
	}

	$likeKey = '%' . $key . '%';
	$matchParams = array($key, $key . ' state', $key . '%', $likeKey);
	$matchFormat = 'ssss';

	$shopMatch = sprintf(
		'EXISTS (SELECT 1 FROM tbl_shop sh WHERE sh.business = %s
			AND (sh.status IS NULL OR sh.status IN (0, 1))
			AND (
				LOWER(TRIM(sh.state)) IN (?, ?)
				OR LOWER(TRIM(sh.state)) LIKE ?
				OR LOWER(TRIM(CONCAT(COALESCE(sh.address, \'\'), \' \', COALESCE(sh.lga, \'\'), \' \', COALESCE(sh.state, \'\')))) LIKE ?
				%s
			))',
		$businessRefSql,
		mubbi_state_alias_sql('sh.', $key)
	);

	$parts = array($shopMatch);
	$params = $matchParams;
	$format = $matchFormat;

	if (mubbi_table_exists($auth, 'tbl_business_location')) {
		$locMatch = sprintf(
			'EXISTS (SELECT 1 FROM tbl_business_location bl WHERE bl.business = %s
				AND (bl.status IS NULL OR bl.status = 1)
				AND (
					LOWER(TRIM(bl.state)) IN (?, ?)
					OR LOWER(TRIM(bl.state)) LIKE ?
					OR LOWER(TRIM(CONCAT(COALESCE(bl.address, \'\'), \' \', COALESCE(bl.lga, \'\'), \' \', COALESCE(bl.state, \'\')))) LIKE ?
					%s
				))',
			$businessRefSql,
			mubbi_state_alias_sql('bl.', $key)
		);
		$parts[] = $locMatch;
		$params = array_merge($params, $matchParams);
		$format .= $matchFormat;
	}

	return array(
		'sql' => ' AND (' . implode(' OR ', $parts) . ')',
		'params' => $params,
		'format' => $format,
	);
}
