<?php
require_once 'core.php';
$valid = array('success' => false, 'messages' => '');
if ($_POST) {
	$name = v_username('edituserName');
	$id = v_int('userid', 'User', 1);
	$dup = $connect->prepare('SELECT user_id FROM users WHERE username = ? AND user_id <> ? LIMIT 1');
	$dup->bind_param('si', $name, $id); $dup->execute();
	if ($dup->get_result()->num_rows) v_fail('That username is already in use.');
	if (isset($_POST['editPassword']) && $_POST['editPassword'] !== '') {
		$hash = md5(v_password('editPassword', 'New password'));
		$stmt = $connect->prepare('UPDATE users SET username = ?, password = ? WHERE user_id = ?');
		$stmt->bind_param('ssi', $name, $hash, $id);
	} else {
		$stmt = $connect->prepare('UPDATE users SET username = ? WHERE user_id = ?');
		$stmt->bind_param('si', $name, $id);
	}
	if ($stmt->execute()) { $valid['success'] = true; $valid['messages'] = 'Successfully Updated'; }
	else $valid['messages'] = 'Error while updating the user';
}
$connect->close();
echo json_encode($valid);
