<?php 
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if(!isset($_SESSION['userId'])) {
	header('location: login.php');	
	exit();
}

/**
 * Reusable function to log user actions across the system
 * 
 * @param mysqli $connect The active database connection from db_connect.php
 * @param string $action  Short title of the action (e.g., "Add Product", "Delete Order")
 * @param string $details Specific info (e.g., "Added Product: Wireless Mouse (Qty: 10)")
 */
function addSystemLog($connect, $action, $details) {
	if(isset($_SESSION['userId'])) {
		$userId = $_SESSION['userId'];
		$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

		$stmt = $connect->prepare("INSERT INTO system_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
		if ($stmt) {
			$stmt->bind_param("isss", $userId, $action, $details, $ipAddress);
			$stmt->execute();
			$stmt->close();
		}
	}
}



/* ---------- input validation helpers (used by the php_action handlers) ---------- */
/** Stop with a JSON error the page scripts already understand ({success:false, messages}). */
function v_fail($msg) {
	if (!headers_sent()) header('Content-Type: application/json');
	echo json_encode(array('success' => false, 'messages' => $msg));
	exit;
}
/** Trimmed text field. $min 0 = optional. Rejects control characters. */
function v_str($key, $label, $min = 1, $max = 100) {
	$v = isset($_POST[$key]) && is_scalar($_POST[$key]) ? trim((string) $_POST[$key]) : '';
	if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $v)) v_fail("$label contains invalid characters.");
	$len = function_exists('mb_strlen') ? mb_strlen($v) : strlen($v);
	if ($min > 0 && $len < $min) v_fail($min === 1 ? "$label is required." : "$label must be at least $min characters.");
	if ($len > $max) v_fail("$label must be $max characters or fewer.");
	return $v;
}
function v_int($key, $label, $min = 0, $max = 2147483647) {
	$v = isset($_POST[$key]) && is_scalar($_POST[$key]) ? trim((string) $_POST[$key]) : '';
	if ($v === '' || !preg_match('/^-?\d+$/', $v)) v_fail("$label must be a whole number.");
	if ((int) $v < $min || (int) $v > $max) v_fail("$label must be between $min and $max.");
	return (int) $v;
}
function v_num($key, $label, $min = 0, $max = 999999999) {
	$v = isset($_POST[$key]) && is_scalar($_POST[$key]) ? trim(str_replace(',', '', (string) $_POST[$key])) : '';
	if ($v === '' || !is_numeric($v)) v_fail("$label must be a number.");
	if ((float) $v < $min || (float) $v > $max) v_fail("$label must be between $min and $max.");
	return (float) $v;
}
function v_in($key, $label, array $allowed) {
	$v = isset($_POST[$key]) && is_scalar($_POST[$key]) ? (string) $_POST[$key] : '';
	if (!in_array($v, array_map('strval', $allowed), true)) v_fail("$label has an invalid value.");
	return $v;
}
function v_email($key, $label, $required = false) {
	$v = v_str($key, $label, $required ? 1 : 0, 120);
	if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) v_fail("$label is not a valid email address.");
	return $v;
}
/** Phone: digits, spaces and + - ( ) only, 7 to 20 characters (optional unless $required). */
function v_phone($key, $label, $required = false) {
	$v = v_str($key, $label, $required ? 1 : 0, 30);
	if ($v !== '' && (!preg_match('/^[0-9+\-() .]{7,20}$/', $v) || strlen(preg_replace('/\D/', '', $v)) < 7)) v_fail("$label is not a valid phone number.");
	return $v;
}
/** Username: letters, numbers, dot, dash, underscore, 3 to 30 characters. */
function v_username($key, $label = 'Username') {
	$v = v_str($key, $label, 3, 30);
	if (!preg_match('/^[A-Za-z0-9._-]+$/', $v)) v_fail("$label may only contain letters, numbers, dot, dash and underscore.");
	return $v;
}
function v_password($key, $label = 'Password') {
	$v = isset($_POST[$key]) && is_scalar($_POST[$key]) ? (string) $_POST[$key] : '';
	if (strlen($v) < 6) v_fail("$label must be at least 6 characters.");
	if (strlen($v) > 72) v_fail("$label must be 72 characters or fewer.");
	return $v;
}


/** Validate and store an uploaded product picture. Returns the stored path, or '' when no file was chosen. */
function v_image_upload($field, $dir = '../assests/images/stock/') {
	if (empty($_FILES[$field]['name'])) return '';
	$f = $_FILES[$field];
	if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) v_fail('The picture is bigger than the server upload limit.');
	if ($f['error'] !== UPLOAD_ERR_OK) v_fail('The picture upload did not finish. Please try again.');
	if ($f['size'] > 5 * 1048576) v_fail('The picture must be 5 MB or smaller.');
	$info = @getimagesize($f['tmp_name']);
	$ext = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
	if (!$info || !isset($ext[$info[2]])) v_fail('Only JPG, PNG, GIF or WEBP pictures are accepted.');
	if (!is_dir($dir)) @mkdir($dir, 0755, true);
	$url = $dir . bin2hex(random_bytes(10)) . '.' . $ext[$info[2]];
	if (!is_uploaded_file($f['tmp_name']) || !move_uploaded_file($f['tmp_name'], $url)) v_fail('Error while uploading the picture.');
	return $url;
}
/** Make sure a brand / category id points at a real row. */
function v_exists($connect, $table, $col, $id, $label) {
	$stmt = $connect->prepare("SELECT 1 FROM `$table` WHERE `$col` = ? LIMIT 1");
	$stmt->bind_param('i', $id); $stmt->execute();
	if (!$stmt->get_result()->num_rows) v_fail("The selected $label does not exist.");
}


/** Shared order checks (create + edit). Returns an error message, or '' when everything is fine. */
function v_order_check($name, $contact, $address, $gstn, $orderDate, $installDate, $sub, $discount, $grand, $paid, $type, $status, $place) {
	$len = function ($v) { return function_exists('mb_strlen') ? mb_strlen($v) : strlen($v); };
	if ($name === '') return 'Client name is required.';
	if ($len($name) > 100) return 'Client name must be 100 characters or fewer.';
	if (preg_match('/[<>]/', $name)) return 'Client name contains invalid characters.';
	if ($contact !== '' && (!preg_match('/^[0-9+\-() .]{7,20}$/', $contact) || strlen(preg_replace('/\D/', '', $contact)) < 7)) return 'Enter a valid contact number.';
	if ($len($address) > 255) return 'Address must be 255 characters or fewer.';
	if ($len($gstn) > 50) return 'GSTN must be 50 characters or fewer.';
	if ($installDate !== null && $installDate !== '' && $orderDate !== '' && $installDate < $orderDate) return 'The installation date cannot be before the order date.';
	foreach (array('Subtotal' => $sub, 'Discount' => $discount, 'Grand total' => $grand, 'Paid amount' => $paid) as $k => $n) {
		if ((float) $n < 0) return "$k cannot be negative.";
		if ((float) $n > 1000000000) return "$k is too large.";
	}
	if ((float) $discount > (float) $sub + 0.005) return 'The discount cannot be more than the subtotal.';
	if ((float) $paid > (float) $grand + 0.005) return 'The paid amount cannot be more than the grand total.';
	if (!in_array((int) $type, array(1, 2, 3), true)) return 'Choose a payment type.';
	if (!in_array((int) $status, array(1, 2, 3), true)) return 'Choose a payment status.';
	if (!in_array((int) $place, array(1, 2), true)) return 'Choose a payment place.';
	return '';
}

?>
