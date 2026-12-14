<?php

require_once 'core.php';

header('Content-Type: application/json');

$supplierId = isset($_POST['supplierId']) ? (int)$_POST['supplierId'] : 0;
$row = array();

if ($supplierId > 0) {
	$stmt = $connect->prepare("SELECT supplier_id, supplier_name, contact_person, phone, email, address, status FROM suppliers WHERE supplier_id = ?");
	if ($stmt) {
		$stmt->bind_param("i", $supplierId);
		$stmt->execute();
		$result = $stmt->get_result();

		if ($result && $result->num_rows > 0) {
			$row = $result->fetch_assoc();
		}
		$stmt->close();
	}
}

$connect->close();

echo json_encode($row);