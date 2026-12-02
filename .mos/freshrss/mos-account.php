<?php
// MOS account command, run by mos-account as www-data: one JSON line {username, email, password} on stdin.
// Creates the owner as FreshRSS's default (administrator) user, or updates their email and password.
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

if (!is_file('/var/www/FreshRSS/data/config.php')) {
	answer(['error' => 'not-ready', 'detail' => 'FreshRSS has not finished installing yet']);
}

require '/var/www/FreshRSS/cli/_cli.php';

if (!FreshRSS_user_Controller::checkUsername($username)) {
	answer(['error' => 'username-rejected', 'detail' => 'FreshRSS usernames are letters, digits and _.@- up to 39 characters']);
}
if (strlen($password) < 7) {
	answer(['error' => 'password-rejected', 'detail' => 'FreshRSS passwords are at least 7 characters']);
}

$created = !FreshRSS_user_Controller::userExists($username);
$ok = $created
	? FreshRSS_user_Controller::createUser($username, $email, $password, ['language' => 'en', 'is_admin' => true], false)
	: FreshRSS_user_Controller::updateUser($username, $email, $password, ['is_admin' => true]);
if (!$ok) {
	answer(['error' => 'failed', 'detail' => 'FreshRSS could not ' . ($created ? 'create' : 'update') . ' the user']);
}

$system = FreshRSS_Context::systemConf();
if ($system->default_user !== $username) {
	$system->default_user = $username;
	$system->save();
}
invalidateHttpCache($username);
answer(['result' => $created ? 'created' : 'updated']);
