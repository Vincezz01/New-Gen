<?php

require_once 'core.php';

header('Content-Type: application/json');

$response = array(
	'success'  => false,
	'messages' => ''
);

// Convert PHP notices/warnings into exceptions so JSON stays valid
set_error_handler(function ($severity, $message, $file, $line) {
	if (!(error_reporting() & $severity)) {
		return false;
	}
	throw new ErrorException($message, 0, $severity, $file, $line);
});

try {
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		throw new Exception('Invalid request method.');
	}

	if (!isset($connect) || !($connect instanceof mysqli)) {
		throw new Exception('Database connection ($connect) is not available.');
	}

	$productId    = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
	$movementType = isset($_POST['movement_type']) ? strtoupper(trim($_POST['movement_type'])) : '';
	$qtyInput     = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
	$supplierId   = (isset($_POST['supplier_id']) && $_POST['supplier_id'] !== '') ? (int)$_POST['supplier_id'] : null;
	$referenceNo  = isset($_POST['reference_no']) ? trim($_POST['reference_no']) : '';
	$remarks      = isset($_POST['remarks']) ? trim($_POST['remarks']) : '';

	// Resolve logged-in user ID from common session keys
	$userId = 0;
	foreach (array('userId', 'user_id', 'id') as $key) {
		if (isset($_SESSION[$key]) && (int)$_SESSION[$key] > 0) {
			$userId = (int)$_SESSION[$key];
			break;
		}
	}

	if ($productId <= 0) {
		throw new Exception('Invalid product selected.');
	}
	if (!in_array($movementType, array('IN', 'OUT'), true)) {
		throw new Exception('Invalid movement type.');
	}
	if ($qtyInput <= 0 || $qtyInput > 1000000) {
		throw new Exception('Quantity must be between 1 and 1,000,000.');
	}
	if (strlen($referenceNo) > 60) throw new Exception('Reference number must be 60 characters or fewer.');
	if (strlen($remarks) > 500) throw new Exception('Remarks must be 500 characters or fewer.');
	if ($userId <= 0) {
		throw new Exception('User session not found. Please log in again.');
	}

	// Verify supplier exists if provided; otherwise set NULL to avoid FK error
	if ($supplierId !== null && $movementType === 'IN') {
		$supCheck = $connect->prepare("SELECT supplier_id FROM suppliers WHERE supplier_id = ? LIMIT 1");
		if ($supCheck) {
			$supCheck->bind_param("i", $supplierId);
			$supCheck->execute();
			$supRes = $supCheck->get_result();
			if (!$supRes || $supRes->num_rows === 0) {
				$supplierId = null;
			}
			$supCheck->close();
		}
	} else {
		$supplierId = null;
	}

	$connect->begin_transaction();

	// 1. Fetch current product quantity
	$lockStmt = $connect->prepare("SELECT quantity FROM product WHERE product_id = ? FOR UPDATE");
	if (!$lockStmt) {
		throw new Exception('Query error (select product): ' . $connect->error);
	}
	$lockStmt->bind_param("i", $productId);
	$lockStmt->execute();
	$lockRes = $lockStmt->get_result();

	if (!$lockRes || $lockRes->num_rows === 0) {
		$lockStmt->close();
		throw new Exception("Product #{$productId} not found in product table.");
	}

	$prodRow       = $lockRes->fetch_assoc();
	$previousStock = (int)$prodRow['quantity'];
	$lockStmt->close();

	// 2. Compute new stock
	if ($movementType === 'IN') {
		$newStock = $previousStock + $qtyInput;
	} else {
		if ($qtyInput > $previousStock) {
			throw new Exception("Insufficient stock. Current stock is {$previousStock}.");
		}
		$newStock = $previousStock - $qtyInput;
	}

	// 3. Update product quantity
	$updStmt = $connect->prepare("UPDATE product SET quantity = ? WHERE product_id = ?");
	if (!$updStmt) {
		throw new Exception('Query error (update product): ' . $connect->error);
	}
	$updStmt->bind_param("ii", $newStock, $productId);
	if (!$updStmt->execute()) {
		$err = $updStmt->error;
		$updStmt->close();
		throw new Exception('Failed to update product quantity: ' . $err);
	}
	$updStmt->close();

	// 4. Insert into stock_logs
	$refVal = ($referenceNo !== '') ? $referenceNo : null;
	$remVal = ($remarks !== '') ? $remarks : ($movementType === 'IN' ? 'Stock In' : 'Stock Out');

	$logStmt = $connect->prepare("
		INSERT INTO stock_logs (
			product_id,
			supplier_id,
			user_id,
			movement_type,
			quantity,
			previous_stock,
			new_stock,
			reference_no,
			remarks
		) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
	");
	if (!$logStmt) {
		throw new Exception('Query error (insert stock_logs — verify stock_logs table & columns exist): ' . $connect->error);
	}

	$logStmt->bind_param(
		"iiisiiiss",
		$productId,
		$supplierId,
		$userId,
		$movementType,
		$qtyInput,
		$previousStock,
		$newStock,
		$refVal,
		$remVal
	);

	if (!$logStmt->execute()) {
		$err = $logStmt->error;
		$logStmt->close();
		throw new Exception('Failed to insert into stock_logs: ' . $err);
	}
	$logStmt->close();

	$connect->commit();

	$response['success']  = true;
	$response['messages'] = "Stock {$movementType} saved. Quantity updated from {$previousStock} to {$newStock}.";
} catch (Throwable $e) {
	if (isset($connect) && $connect instanceof mysqli) {
		@$connect->rollback();
	}
	$response['success']  = false;
	$response['messages'] = $e->getMessage();
}

restore_error_handler();

if (isset($connect) && $connect instanceof mysqli) {
	$connect->close();
}

echo json_encode($response);