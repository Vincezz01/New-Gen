<?php
require_once 'core.php';
$valid = array('success' => false, 'messages' => '');
if ($_POST) {
	$name = v_str('editBrandName', 'Brand name', 1, 100);
	$status = v_in('editBrandStatus', 'Status', array(1, 2));
	$id = v_int('brandId', 'Brand', 1);
	$dup = $connect->prepare('SELECT brand_id FROM brands WHERE brand_name = ? AND brand_status = 1 AND brand_id <> ? LIMIT 1');
	$dup->bind_param('si', $name, $id); $dup->execute();
	if ($dup->get_result()->num_rows) v_fail('A brand with this name already exists.');
	$stmt = $connect->prepare('UPDATE brands SET brand_name = ?, brand_active = ? WHERE brand_id = ?');
	$stmt->bind_param('sii', $name, $status, $id);
	if ($stmt->execute()) {
		addSystemLog($connect, 'Edit Brand', "Brand Name $name, Status $status");
		$valid['success'] = true; $valid['messages'] = 'Successfully Updated';
	} else $valid['messages'] = 'Error while updating the brand';
	$connect->close();
	echo json_encode($valid);
}
