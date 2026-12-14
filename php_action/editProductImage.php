<?php
require_once 'core.php';
$valid = array('success' => false, 'messages' => '');
if ($_POST) {
	$productId = v_int('productId', 'Product', 1);
	if (empty($_FILES['editProductImage']['name'])) v_fail('Choose a picture to upload.');
	v_exists($connect, 'product', 'product_id', $productId, 'product');
	$url = v_image_upload('editProductImage');
	$stmt = $connect->prepare('UPDATE product SET product_image = ? WHERE product_id = ?');
	$stmt->bind_param('si', $url, $productId);
	if ($stmt->execute()) { $valid['success'] = true; $valid['messages'] = 'Successfully Updated'; }
	else $valid['messages'] = 'Error while updating product image';
	$connect->close();
	echo json_encode($valid);
}
