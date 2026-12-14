<?php 	

require_once 'core.php';

$valid = array('success' => false, 'messages' => array());

if ($_POST) {	

	$categoryName   = v_str('editCategoriesName', 'Category name', 1, 100);
	$categoryStatus = v_in('editCategoriesStatus', 'Status', array(1, 2));
	$categoriesId   = v_int('editCategoriesId', 'Category', 1);
	$dup = $connect->prepare('SELECT categories_id FROM categories WHERE categories_name = ? AND categories_status = 1 AND categories_id <> ? LIMIT 1');
	$dup->bind_param('si', $categoryName, $categoriesId); $dup->execute();
	if ($dup->get_result()->num_rows) v_fail('A category with this name already exists.');

	// Use prepared statements to prevent SQL injection and apostrophe errors
	$stmt = $connect->prepare("UPDATE categories SET categories_name = ?, categories_active = ? WHERE categories_id = ?");
	$stmt->bind_param("sii", $categoryName, $categoryStatus, $categoriesId);

	if ($stmt->execute()) {
		$valid['success'] = true;
		$valid['messages'] = "Successfully Updated";	

		// Log inside if($_POST) and BEFORE closing the connection
		addSystemLog($connect, "Edit Category", "Category Name: $categoryName, Status: $categoryStatus");
	} else {
		$valid['success'] = false;
		$valid['messages'] = "Error while updating the categories";
	}
	 
	$stmt->close();
	$connect->close();

	echo json_encode($valid);
 
} // /if $_POST