<?php
require_once 'core.php';
if ($_POST) {
	$valid = array('success' => false, 'messages' => '');
	$current = isset($_POST['password']) ? (string) $_POST['password'] : '';
	if ($current === '') v_fail('Current password is required.');
	$new = v_password('npassword', 'New password');
	if ($new !== (string) ($_POST['cpassword'] ?? '')) v_fail('New password does not match with Confirm password');
	if ($new === $current) v_fail('The new password must be different from the current one.');
	$userId = v_int('user_id', 'User', 1);
	$stmt = $connect->prepare('SELECT password FROM users WHERE user_id = ?');
	$stmt->bind_param('i', $userId); $stmt->execute();
	$row = $stmt->get_result()->fetch_assoc();
	if (!$row || md5($current) !== $row['password']) v_fail('Current password is incorrect');
	$hash = md5($new);
	$up = $connect->prepare('UPDATE users SET password = ? WHERE user_id = ?');
	$up->bind_param('si', $hash, $userId);
	if ($up->execute()) { $valid['success'] = true; $valid['messages'] = 'Successfully Updated'; }
	else $valid['messages'] = 'Error while updating the password';
	$connect->close();
	echo json_encode($valid);
}
