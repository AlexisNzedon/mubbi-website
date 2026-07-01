<?php
/**
 * Merchant categories — same data shape as android-business/category.php,
 * plus optional grouped payload for the seller app picker.
 */

function mubbi_category_display_name(array $row) {
    return str_replace('&amp;', '&', (string) ($row['name'] ?? ''));
}

function mubbi_category_parent_id(array $row) {
    if (!isset($row['parent'])) {
        return 0;
    }
    $p = $row['parent'];
    if ($p === '' || $p === null) {
        return 0;
    }
    return (int) $p;
}

/**
 * @param Auth $auth
 * @return array{categories: array, groups: array, selectable: array}
 */
function mubbi_merchant_category_payload($auth) {
    $legacy = [];
    $groups = [];
    $selectable = [];

    $rows = $auth->getData('table', 'tbl_category WHERE status=1 ORDER BY parent ASC, name ASC');
    if ($rows === false || !is_array($rows)) {
        return ['categories' => [], 'groups' => [], 'selectable' => []];
    }

    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }
        $parent = mubbi_category_parent_id($row);
        $legacy[] = [
            'id' => $id,
            'name' => mubbi_category_display_name($row),
            'parent_id' => $parent > 0 ? $parent : null,
            'inputs' => (string) ($row['inputs'] ?? ''),
        ];
    }

    // Build optgroups like legacy AddProduct.java (top-level → children).
    foreach ($legacy as $main) {
        if ($main['parent_id'] !== null) {
            continue;
        }
        $mainId = (int) $main['id'];
        $mainName = $main['name'];
        if ($mainName === '') {
            continue;
        }
        $children = [];
        foreach ($legacy as $sub) {
            $subParent = $sub['parent_id'];
            if ($subParent === null) {
                continue;
            }
            if ((int) $subParent !== $mainId) {
                continue;
            }
            $children[] = [
                'id' => (int) $sub['id'],
                'name' => $sub['name'],
                'parent_id' => $mainId,
                'inputs' => $sub['inputs'],
            ];
        }
        if (count($children) === 0) {
            continue;
        }
        usort($children, function ($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });
        $groups[] = [
            'parent_id' => $mainId,
            'parent_name' => $mainName,
            'children' => $children,
        ];
        foreach ($children as $child) {
            $selectable[] = $child;
        }
    }

    usort($groups, function ($a, $b) {
        return strcasecmp($a['parent_name'], $b['parent_name']);
    });

    return [
        'categories' => $legacy,
        'groups' => $groups,
        'selectable' => $selectable,
    ];
}
