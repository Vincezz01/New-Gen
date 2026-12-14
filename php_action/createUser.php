<?php
require_once 'core.php';
$valid = array('success' => false, 'messages' => '');
if ($_POST) {
	$userName = v_username('userName');
	$pass = v_password('upassword');
	$email = v_email('uemail', 'Email', true);
	$dup = $connect->prepare('SELECT user_id FROM users WHERE username = ? OR email = ? LIMIT 1');
	$dup->bind_param('ss', $userName, $email); $dup->execute();
	if ($dup->get_result()->num_rows) v_fail('That username or email is already in use.');
	$hash = md5($pass);
	$stmt = $connect->prepare('INSERT INTO users (username, password, email) VALUES (?, ?, ?)');
	$stmt->bind_param('sss', $userName, $hash, $email);
	if ($stmt->execute()) { $valid['success'] = true; $valid['messages'] = 'Successfully Added'; }
	else $valid['messages'] = 'Error while adding the user';
	$connect->close();
	echo json_encode($valid);
}
