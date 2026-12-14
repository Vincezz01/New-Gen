<?php

require_once 'core.php';

$sql = "SELECT supplier_id, supplier_name, contact_person, phone, email, address, status 
        FROM suppliers 
        ORDER BY supplier_id DESC";

$result = $connect->query($sql);

$output = array('data' => array());

if ($result && $result->num_rows > 0) {

	while ($row = $result->fetch_array()) {
		$supplierId    = (int)$row['supplier_id'];
		$supplierName  = htmlspecialchars($row['supplier_name'], ENT_QUOTES, 'UTF-8');
		$contactPerson = htmlspecialchars($row['contact_person'], ENT_QUOTES, 'UTF-8');
		$phone         = htmlspecialchars($row['phone'], ENT_QUOTES, 'UTF-8');
		$email         = htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8');
		$address       = htmlspecialchars($row['address'], ENT_QUOTES, 'UTF-8');

		// status label
		if ((int)$row['status'] == 1) {
			$statusBadge = "<label class='label label-success'>Active</label>";
		} else {
			$statusBadge = "<label class='label label-danger'>Inactive</label>";
		}

		// action dropdown button
		$button = '<!-- Single button -->
		<div class="btn-group">
		  <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
		    Action <span class="caret"></span>
		  </button>
		  <ul class="dropdown-menu">
		    <li><a type="button" data-toggle="modal" id="editSupplierModalBtn" data-target="#editSupplierModal" onclick="editSupplier(' . $supplierId . ')"> <i class="glyphicon glyphicon-edit"></i> Edit</a></li>
		    <li><a type="button" data-toggle="modal" data-target="#removeSupplierModal" id="removeSupplierModalBtn" onclick="removeSupplier(' . $supplierId . ')"> <i class="glyphicon glyphicon-trash"></i> Remove</a></li>       
		  </ul>
		</div>';

		$output['data'][] = array(
			$supplierName,
			$contactPerson,
			$phone,
			$email,
			$address,
			$statusBadge,
			$button
		);
	} // /while
} // if num_rows

$connect->close();

echo json_encode($output);