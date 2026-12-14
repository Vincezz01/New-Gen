<?php
require_once 'core.php';

header('Content-Type: application/json');

$valid = array(
	'success'  => false,
	'messages' => ''
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$supplierId     = v_int('supplierId', 'Supplier', 1);
	$supplierName   = v_str('editSupplierName', 'Supplier name', 1, 150);
	$contactPerson  = v_str('editContactPerson', 'Contact person', 0, 100);
	$phone          = v_phone('editPhone', 'Phone');
	$email          = v_email('editEmail', 'Email');
	$address        = v_str('editAddress', 'Address', 0, 255);
	$supplierStatus = (int) v_in('editSupplierStatus', 'Status', array(1, 2));

	// 1. Fetch existing supplier values before updating
	$oldData = null;
	if ($oldStmt = $connect->prepare("SELECT supplier_name, contact_person, phone, email, address, status FROM suppliers WHERE supplier_id = ?")) {
		$oldStmt->bind_param("i", $supplierId);
		$oldStmt->execute();
		$oldRes = $oldStmt->get_result();
		if ($oldRes && $oldRes->num_rows > 0) {
			$oldData = $oldRes->fetch_assoc();
		}
		$oldStmt->close();
	}

	// 2. Update supplier safely using prepared statement
	$sql = "UPDATE suppliers
			SET supplier_name = ?,
				contact_person = ?,
				phone = ?,
				email = ?,
				address = ?,
				status = ?
			WHERE supplier_id = ?";

	if ($stmt = $connect->prepare($sql)) {
		$stmt->bind_param(
			"sssssii",
			$supplierName,
			$contactPerson,
			$phone,
			$email,
			$address,
			$supplierStatus,
			$supplierId
		);

		if ($stmt->execute()) {
			$details = "Updated Supplier ID #{$supplierId} ({$supplierName})";
			if ($oldData) {
				$details .= " | Contact: {$oldData['contact_person']} -> {$contactPerson}, Phone: {$oldData['phone']} -> {$phone}, Email: {$oldData['email']} -> {$email}, Status: {$oldData['status']} -> {$supplierStatus}";
			}

			if (function_exists('writeSystemLog')) {
				writeSystemLog($connect, "Edit Supplier", $details);
			} elseif (function_exists('addSystemLog')) {
				addSystemLog($connect, "Edit Supplier", $details);
			}

			$valid['success']  = true;
			$valid['messages'] = "Successfully Updated";
		} else {
			$valid['messages'] = "Error while updating supplier info: " . $stmt->error;
		}

		$stmt->close();
	} else {
		$valid['messages'] = "Database query preparation failed: " . $connect->error;
	}
}

$connect->close();
echo json_encode($valid);