<?php
require_once 'Auth.php';

/**
 * Admin category CRUD (icon-based; no category images in apps).
 */
class CategoryAdmin extends Auth {

	public function newCategory() {
		$cat_id = $this->XSS($_POST['cat_id']);
		$category = html_entity_decode(trim($this->XSS($_POST['category'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$sec_cat = html_entity_decode(trim($this->XSS($_POST['sec_cat'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$sub_cat = html_entity_decode(trim($this->XSS($_POST['sub_cat'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$arrDataMain = isset($_POST['arrDataMain']) ? $this->XSS($_POST['arrDataMain']) : '';
		$arrDataMain = str_replace('&quot;', '"', $arrDataMain);
		$arrDataMain = str_replace('&amp;', '&', $arrDataMain);
		$arrDataMain = str_replace('[', '"', $arrDataMain);
		$arrDataMain = str_replace(']', '"', $arrDataMain);
		$arrDataMain = str_replace('"{"', '{"', $arrDataMain);
		$arrDataMain = str_replace('}}"', '}}', $arrDataMain);
		$arrDataMain = str_replace('},{', ',', $arrDataMain);

		if ($cat_id == 0) {
			$type = 'cat';
			$parent = 0;
			$cat = $category;
			if ($cat === '') {
				return array('status' => 'error', 'msg' => 'Category name is required.');
			}
			$slug = $this->slugify($cat);
			$icon = html_entity_decode(trim($this->XSS($_POST['icon'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
			$arrDataMain = null;
			$ImgfileName = null;
		} else {
			$sub_id = $this->XSS($_POST['sub_id']);
			$icon = null;
			$ImgfileName = null;
			if ($sub_id == 0) {
				$type = 'sub';
				$parent = $cat_id;
				$cat = $sec_cat;
				if ($cat === '') {
					return array('status' => 'error', 'msg' => 'Sub-category name is required.');
				}
				$slug = $this->slugify($cat);
			} else {
				$type = 'subsub';
				$parent = $sub_id;
				$cat = $sub_cat;
				if ($cat === '') {
					return array('status' => 'error', 'msg' => 'Sub-sub-category name is required.');
				}
				$slug = $this->slugify($cat);
				$arrDataMain = null;
			}
		}

		$sql = $this->sqlInsert(
			'INSERT INTO tbl_category(icon,img,type,name,slug,parent,inputs,status) VALUES (?,?,?,?,?,?,?,1)',
			'sssssss',
			$icon,
			$ImgfileName,
			$type,
			$cat,
			$slug,
			$parent,
			$arrDataMain
		);
		if ($sql !== -1) {
			return array('status' => 'success', 'msg' => 'Category was successfully created.');
		}
		return array('status' => 'error', 'msg' => 'Failed to create new category, try again later.');
	}

	public function getCategory() {
		$cat_id = $this->XSS($_POST['cat_id']);
		$sql = $this->sqlSelect('SELECT * from tbl_category where parent=?', 's', $cat_id);
		if ($sql && $sql->num_rows > 0) {
			echo '<option value="0">None</option>';
			while ($row = $sql->fetch_assoc()) {
				echo '<option value="' . (int) $row['id'] . '">' . htmlspecialchars($row['name']) . '</option>';
			}
		} else {
			echo '<option value="0">None</option>';
		}
	}

	public function getAllCategoriesForList() {
		$sql = $this->connect()->query(
			'SELECT c.*, p.name as parent_name FROM tbl_category c LEFT JOIN tbl_category p ON c.parent = p.id ORDER BY c.parent ASC, c.type ASC, c.name ASC'
		);
		$list = array();
		if ($sql && $sql->num_rows > 0) {
			while ($row = $sql->fetch_assoc()) {
				$list[] = $row;
			}
		}
		return $list;
	}

	public function updateCategory() {
		$id = (int) $this->XSS($_POST['category_id']);
		$name = html_entity_decode(trim($this->XSS($_POST['name'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$icon = isset($_POST['icon']) ? html_entity_decode(trim($this->XSS($_POST['icon'])), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
		$status = isset($_POST['status']) ? (int) $this->XSS($_POST['status']) : 1;
		if ($id <= 0 || $name === '') {
			return array('status' => 'error', 'msg' => 'Invalid category or name.');
		}
		$slug = $this->slugify($name);
		$stmt = $this->connect()->prepare('UPDATE tbl_category SET name=?, slug=?, icon=?, status=? WHERE id=?');
		if (!$stmt) {
			return array('status' => 'error', 'msg' => 'Database error.');
		}
		$stmt->bind_param('sssii', $name, $slug, $icon, $status, $id);
		if ($stmt->execute()) {
			$stmt->close();
			return array('status' => 'success', 'msg' => 'Category updated successfully.');
		}
		$stmt->close();
		return array('status' => 'error', 'msg' => 'Failed to update category.');
	}

	public function deleteCategory() {
		$id = (int) $this->XSS($_POST['category_id']);
		if ($id <= 0) {
			return array('status' => 'error', 'msg' => 'Invalid category.');
		}
		$check = $this->sqlSelect('SELECT id FROM tbl_category WHERE parent = ?', 'i', $id);
		if ($check && $check->num_rows > 0) {
			return array('status' => 'error', 'msg' => 'Cannot delete: category has children. Delete children first.');
		}
		$del = $this->sqlUpdate('DELETE FROM tbl_category WHERE id=?', 'i', $id);
		if ($del) {
			return array('status' => 'success', 'msg' => 'Category deleted.');
		}
		return array('status' => 'error', 'msg' => 'Failed to delete category.');
	}

	private function slugify($name) {
		$slug = strtolower(str_replace(' & ', '-', $name));
		return strtolower(preg_replace('/\s+/', '-', $slug));
	}
}
