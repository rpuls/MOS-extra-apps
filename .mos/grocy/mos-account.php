<?php
// Reads {username, email, password} as one JSON line on stdin and makes that user a Grocy admin.
// Grocy creates its database, with a default admin/admin user, when its start page is first requested.

const DB_FILE = '/config/data/grocy.db';

function answer(array $result): void
{
    fwrite(STDOUT, json_encode($result) . "\n");
    exit(0);
}

function migrated(): bool
{
    if (!file_exists(DB_FILE)) {
        return false;
    }
    $db = new PDO('sqlite:' . DB_FILE);
    return (bool) $db->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'permission_hierarchy'")->fetchColumn();
}

$request = json_decode((string) fgets(STDIN), true);
if (!is_array($request)) {
    answer(['error' => 'failed']);
}
$username = $request['username'] ?? null;
$password = $request['password'] ?? null;
if (!is_string($username) || !preg_match('/^[A-Za-z0-9._@+-]{1,64}$/', $username)) {
    answer(['error' => 'username-rejected']);
}
if (!is_string($password) || $password === '') {
    answer(['error' => 'password-rejected']);
}

if (!migrated()) {
    @file_get_contents('http://127.0.0.1/');
}
if (!migrated()) {
    answer(['error' => 'not-ready']);
}

try {
    $db = new PDO('sqlite:' . DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA busy_timeout = 10000');
    $db->beginTransaction();
    $hash = password_hash($password, PASSWORD_ARGON2ID);
    $find = $db->prepare('SELECT id FROM users WHERE username = ?');

    $find->execute([$username]);
    $userId = $find->fetchColumn();
    $find->execute(['admin']);
    $placeholderId = $find->fetchColumn();
    $userCount = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();

    if ($userId) {
        $result = 'updated';
        $db->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $userId]);
    } elseif ($placeholderId && $userCount === 1) {
        $result = 'created';
        $userId = $placeholderId;
        $db->prepare('UPDATE users SET username = ?, password = ? WHERE id = ?')->execute([$username, $hash, $userId]);
    } else {
        $result = 'created';
        $db->prepare('INSERT INTO users (username, password) VALUES (?, ?)')->execute([$username, $hash]);
        $userId = $db->lastInsertId();
    }

    $db->prepare("INSERT OR IGNORE INTO user_permissions (user_id, permission_id)
        SELECT ?, id FROM permission_hierarchy WHERE name = 'ADMIN'")->execute([$userId]);
    $db->prepare('DELETE FROM sessions WHERE user_id = ?')->execute([$userId]);
    $db->commit();
    answer(['result' => $result]);
} catch (Throwable) {
    answer(['error' => 'failed']);
}
