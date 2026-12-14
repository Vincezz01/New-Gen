<?php
require_once 'core.php';
if ($_POST) {
	$valid = array('success' => false, 'messages' => '');
	$username = v_username('username');
	$userId = v_int('user_id', 'User', 1);
	$dup = $connect->prepare('SELECT user_id FROM users WHERE username = ? AND user_id <> ? LIMIT 1');
	$dup->bind_param('si', $username, $userId); $dup->execute();
	if ($dup->get_result()->num_rows) v_fail('That username is already in use.');
	$stmt = $connect->prepare('UPDATE users SET username = ? WHERE user_id = ?');
	$stmt->bind_param('si', $username, $userId);
	if ($stmt->execute()) { $valid['success'] = true; $valid['messages'] = 'Successfully Updated'; }
	else $valid['messages'] = 'Error while updating the username';
	$connect->close();
	echo json_encode($valid);
}
