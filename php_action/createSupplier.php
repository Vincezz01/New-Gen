<?php

require_once 'core.php';

$valid['success'] = array('success' => false, 'messages' => array());

if ($_POST) {

	$supplierName   = $connect->real_escape_string(v_str('supplierName', 'Supplier name', 1, 150));
	$contactPerson  = $connect->real_escape_string(v_str('contactPerson', 'Contact person', 0, 100));
	$phone          = $connect->real_escape_string(v_phone('phone', 'Phone'));
	$email          = $connect->real_escape_string(v_email('email', 'Email'));
	$address        = $connect->real_escape_string(v_str('address', 'Address', 0, 255));
	$supplierStatus = (int) v_in('supplierStatus', 'Status', array(1, 2));

	$sql = "INSERT INTO suppliers (supplier_name, contact_person, phone, email, address, status) 
			VALUES ('$supplierName', '$contactPerson', '$phone', '$email', '$address', '$supplierStatus')";

	if ($connect->query($sql) === TRUE) {
		if (function_exists('addSystemLog')) {
			addSystemLog($connect, "Create Supplier", "Added new supplier: " . $supplierName . " (Contact: " . $contactPerson . ")");
		}
		$valid['success'] = true;
		$valid['messages'] = "Successfully Added";
	} else {
		$valid['success'] = false;
		$valid['messages'] = "Error while adding the supplier";
	}

	$connect->close();

	echo json_encode($valid);
} // /if $_POST