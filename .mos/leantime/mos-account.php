<?php
// Reads {username, email, password} as one JSON line on stdin and makes that email a Leantime owner.
// Leantime's console takes a password only as an argument or a terminal prompt, so the console install (db:migrate) and
// user:add run with a random throwaway password, which is then replaced by the owner's, hashed as patchUser does.

const APP_DIR = '/var/www/html';

function answer(array $result): void
{
    fwrite(STDOUT, json_encode($result) . "\n");
    exit(0);
}

function leantime(array $args): bool
{
    $process = proc_open(array_merge(['php', APP_DIR . '/bin/leantime'], $args), [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, APP_DIR);
    return is_resource($process) && proc_close($process) === 0;
}

$request = json_decode((string) fgets(STDIN), true);
if (!is_array($request)) {
    answer(['error' => 'failed']);
}
$email = $request['username'] ?? null;
$password = $request['password'] ?? null;
if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    answer(['error' => 'username-rejected']);
}
if (!is_string($password) || strlen($password) < 8) {
    answer(['error' => 'password-rejected']);
}

try {
    $db = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', getenv('LEAN_DB_HOST'), getenv('LEAN_DB_PORT') ?: '3306', getenv('LEAN_DB_DATABASE')),
        getenv('LEAN_DB_USER'),
        getenv('LEAN_DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Throwable) {
    answer(['error' => 'not-ready']);
}

$installed = (bool) $db->query("SHOW TABLES LIKE 'zp_user'")->fetchColumn();
$throwaway = bin2hex(random_bytes(24));
$name = ucfirst(strstr($email, '@', true) ?: 'Owner');

// The console install creates the schema and the user, then fails while adding milestones to its sample project
// (no signed-in user for the permission check, Leantime 3.17.0). A second run applies any pending updates.
if (!$installed) {
    leantime(['db:migrate', '--no-interaction', "--email=$email", "--password=$throwaway", '--company-name=Leantime', "--first-name=$name", '--last-name=']);
    if (!leantime(['db:migrate', '--no-interaction'])) {
        answer(['error' => 'failed']);
    }
}

$find = $db->prepare('SELECT id FROM zp_user WHERE username = ?');
$find->execute([$email]);
$userId = $find->fetchColumn();
$result = $installed ? 'updated' : 'created';
if (!$userId) {
    if (!leantime(['user:add', '--no-interaction', "--email=$email", "--password=$throwaway", '--role=owner', "--first-name=$name"])) {
        answer(['error' => 'failed']);
    }
    $find->execute([$email]);
    $userId = $find->fetchColumn();
    $result = 'created';
}
if (!$userId) {
    answer(['error' => 'failed']);
}

$db->prepare("UPDATE zp_user SET password = ?, status = 'a', role = 50 WHERE id = ?")
    ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
answer(['result' => $result]);
