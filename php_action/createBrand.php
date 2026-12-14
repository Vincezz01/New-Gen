<?php
require_once 'core.php';
$valid = array('success' => false, 'messages' => '');
if ($_POST) {
	$name = v_str('brandName', 'Brand name', 1, 100);
	$status = v_in('brandStatus', 'Status', array(1, 2));
	$dup = $connect->prepare('SELECT brand_id FROM brands WHERE brand_name = ? AND brand_status = 1 LIMIT 1');
	$dup->bind_param('s', $name); $dup->execute();
	if ($dup->get_result()->num_rows) v_fail('A brand with this name already exists.');
	$stmt = $connect->prepare('INSERT INTO brands (brand_name, brand_active, brand_status) VALUES (?, ?, 1)');
	$stmt->bind_param('si', $name, $status);
	if ($stmt->execute()) { $valid['success'] = true; $valid['messages'] = 'Successfully Added'; }
	else $valid['messages'] = 'Error while adding the brand';
	$connect->close();
	echo json_encode($valid);
}
