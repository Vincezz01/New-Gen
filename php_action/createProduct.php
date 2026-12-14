<?php
require_once 'core.php';
$valid = array('success' => false, 'messages' => '');
if ($_POST) {
	$name     = v_str('productName', 'Product name', 1, 150);
	$qty      = v_int('quantity', 'Quantity', 0, 1000000);
	$rate     = v_num('rate', 'Rate', 0, 100000000);
	$brand    = v_int('brandName', 'Brand', 1);
	$category = v_int('categoryName', 'Category', 1);
	$status   = (int) v_in('productStatus', 'Status', array(1, 2));
	v_exists($connect, 'brands', 'brand_id', $brand, 'brand');
	v_exists($connect, 'categories', 'categories_id', $category, 'category');
	$url = v_image_upload('productImage');
	if ($url === '') $url = '../assests/images/stock/logo.png';   // no picture chosen: default logo

	$stmt = $connect->prepare('INSERT INTO product (product_name, product_image, brand_id, categories_id, quantity, rate, active, status) VALUES (?, ?, ?, ?, ?, ?, ?, 1)');
	$stmt->bind_param('ssiiidi', $name, $url, $brand, $category, $qty, $rate, $status);
	if ($stmt->execute()) {
		$valid['success'] = true; $valid['messages'] = 'Successfully Added';
		addSystemLog($connect, 'Create Product', 'Added new product: ' . $name . ' (Qty: ' . $qty . ')');
	} else $valid['messages'] = 'Error while adding the product';
	$connect->close();
	echo json_encode($valid);
}
