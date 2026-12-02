<?php
// MOS account command, run by mos-account as www-data: one JSON line {username, email, password} on stdin.
// Runs Kimai's own kimai:user:create / kimai:user:password commands in this process, so the password stays in memory.
declare(strict_types=1);

use App\Entity\User;
use App\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Dotenv\Dotenv;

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
if (!preg_match('/^[A-Za-z0-9@._-]{2,60}$/', $username)) {
	answer(['error' => 'username-rejected', 'detail' => 'Kimai usernames are 2 to 60 letters, digits and @._-']);
}
if (strlen($password) < 8) {
	answer(['error' => 'password-rejected', 'detail' => 'Kimai passwords are at least 8 characters']);
}

require '/opt/kimai/vendor/autoload.php';
(new Dotenv())->bootEnv('/opt/kimai/.env');
$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'prod', false);
try {
	$kernel->boot();
	$users = $kernel->getContainer()->get('doctrine')->getManager()->getRepository(User::class);
	$existing = $users->count(['username' => $username]) > 0;
} catch (Throwable $error) {
	answer(['error' => 'not-ready', 'detail' => 'Kimai cannot reach its database yet (' . get_class($error) . ')']);
}

$console = new Application($kernel);
$console->setAutoExit(false);
$run = function (array $input) use ($console): void {
	$output = new BufferedOutput();
	if ($console->run(new ArrayInput($input), $output) !== 0) {
		$lines = array_values(array_filter(array_map('trim', explode("\n", $output->fetch()))));
		answer(['error' => 'failed', 'detail' => 'Kimai: ' . ($lines[0] ?? $input['command'] . ' failed')]);
	}
};

if (!$existing) {
	$run(['command' => 'kimai:user:create', 'username' => $username, 'email' => $email, 'role' => 'ROLE_SUPER_ADMIN', 'password' => $password]);
	answer(['result' => 'created']);
}
$run(['command' => 'kimai:user:password', 'username' => $username, 'password' => $password]);
$run(['command' => 'kimai:user:promote', 'username' => $username, '--super' => true]);
$run(['command' => 'kimai:user:activate', 'username' => $username]);
answer(['result' => 'updated']);
