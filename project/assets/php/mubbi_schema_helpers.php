<?php

if (!function_exists('mubbi_tbl_has_column')) {
	function mubbi_tbl_has_column($conn, $table, $column)
	{
		static $cache = array();
		$key = $table . '.' . $column;
		if (array_key_exists($key, $cache)) {
			return $cache[$key];
		}
		$t = $conn->real_escape_string($table);
		$c = $conn->real_escape_string($column);
		$r = $conn->query("SHOW COLUMNS FROM `$t` LIKE '$c'");
		$cache[$key] = $r && $r->num_rows > 0;

		return $cache[$key];
	}
}
