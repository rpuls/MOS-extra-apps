<?php
// MOS account command, run by mos-account as www-data: one JSON line {username, email, password} on stdin.
// The first time it fills in Wallos's own registration form on loopback, so Wallos sets up the owner's categories,
// currencies and settings itself; later it updates the owner's sign-in in the database.
declare(strict_types=1);

function answer(array $fields): never {
	echo json_encode($fields), "\n";
	exit(isset($fields['result']) ? 0 : 1);
}

$account = json_decode((string) fgets(STDIN), true);
if (!is_array($account)) {
	answer(['error' => 'failed', 'detail' => 'input is not JSON']);
}
$username = trim((string) ($account['username'] ?? ''));
$email = trim((string) ($account['email'] ?? ''));
$password = (string) ($account['password'] ?? '');
if (!preg_match('/^[A-Za-z0-9@._-]{1,64}$/', $username)) {
	answer(['error' => 'username-rejected', 'detail' => 'Use letters, digits and @._- for the Wallos username']);
}

$file = '/var/www/html/db/wallos.db';
if (!is_file($file)) {
	answer(['error' => 'not-ready', 'detail' => 'Wallos has not created its database yet']);
}
$db = new SQLite3($file);
$db->busyTimeout(15000);

if ((int) $db->querySingle('SELECT COUNT(*) FROM user') === 0) {
	$form = http_build_query([
		'username' => $username, 'firstname' => explode('@', $username)[0], 'lastname' => '', 'email' => $email,
		'password' => $password, 'confirm_password' => $password, 'main_currency' => 'EUR', 'language' => 'en',
	]);
	$context = stream_context_create(['http' => [
		'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $form,
		'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 60,
	]]);
	if (@file_get_contents('http://127.0.0.1/registration.php', false, $context) === false) {
		answer(['error' => 'not-ready', 'detail' => 'Wallos is not answering yet']);
	}
	$made = $db->prepare('SELECT COUNT(*) FROM user WHERE username = :username');
	$made->bindValue(':username', $username);
	if ((int) $made->execute()->fetchArray()[0] !== 1) {
		answer(['error' => 'failed', 'detail' => 'Wallos did not create the owner']);
	}
	answer(['result' => 'created']);
}

$owner = $db->querySingle('SELECT id, password FROM user ORDER BY id LIMIT 1', true);
$update = $db->prepare('UPDATE user SET username = :username, email = :email WHERE id = :id');
$update->bindValue(':username', $username);
$update->bindValue(':email', $email);
$update->bindValue(':id', $owner['id'], SQLITE3_INTEGER);
if (!@$update->execute()) {
	answer(['error' => 'username-rejected', 'detail' => 'another Wallos user already has that username or email']);
}
// A new hash would sign out every browser, so an unchanged password is left alone.
if (!password_verify($password, $owner['password'])) {
	$set = $db->prepare('UPDATE user SET password = :password WHERE id = :id');
	$set->bindValue(':password', password_hash($password, PASSWORD_DEFAULT));
	$set->bindValue(':id', $owner['id'], SQLITE3_INTEGER);
	$set->execute();
}
answer(['result' => 'updated']);
