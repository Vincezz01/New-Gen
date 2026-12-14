<?php

require_once 'core.php';

header('Content-Type: application/json');

$valid = array('success' => false, 'messages' => '');

$supplierId = isset($_POST['supplierId']) ? (int)$_POST['supplierId'] : 0;

if ($supplierId > 0) {
	$stmt = $connect->prepare("UPDATE suppliers SET status = 2 WHERE supplier_id = ?");
	if ($stmt) {
		$stmt->bind_param("i", $supplierId);

		if ($stmt->execute()) {
			if (function_exists('writeSystemLog')) {
				writeSystemLog($connect, "Remove Supplier", "Removed Supplier ID #{$supplierId}");
			} elseif (function_exists('addSystemLog')) {
				addSystemLog($connect, "Remove Supplier", "Removed Supplier ID #{$supplierId}");
			}

			$valid['success'] = true;
			$valid['messages'] = "Successfully Removed";
		} else {
			$valid['success'] = false;
			$valid['messages'] = "Error while removing the supplier";
		}

		$stmt->close();
	} else {
		$valid['success'] = false;
		$valid['messages'] = "Database query preparation failed: " . $connect->error;
	}
} else {
	$valid['messages'] = "Invalid supplier ID.";
}

$connect->close();

echo json_encode($valid);