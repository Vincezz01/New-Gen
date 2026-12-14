<?php
require_once 'core.php';
$valid = array('success' => false, 'messages' => '');
if ($_POST) {
	$name = v_str('categoriesName', 'Category name', 1, 100);
	$status = v_in('categoriesStatus', 'Status', array(1, 2));
	$dup = $connect->prepare('SELECT categories_id FROM categories WHERE categories_name = ? AND categories_status = 1 LIMIT 1');
	$dup->bind_param('s', $name); $dup->execute();
	if ($dup->get_result()->num_rows) v_fail('A category with this name already exists.');
	$stmt = $connect->prepare('INSERT INTO categories (categories_name, categories_active, categories_status) VALUES (?, ?, 1)');
	$stmt->bind_param('si', $name, $status);
	if ($stmt->execute()) { $valid['success'] = true; $valid['messages'] = 'Successfully Added'; }
	else $valid['messages'] = 'Error while adding the category';
	$connect->close();
	echo json_encode($valid);
}
