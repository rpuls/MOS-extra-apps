<?php
// Reads {username, email, password} as one JSON line on stdin and makes that email BookStack's admin,
// mirroring `artisan bookstack:create-admin --initial`, which only takes the password as an argument.

use BookStack\Users\Models\Role;
use BookStack\Users\UserRepo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

function answer(array $result): void
{
    fwrite(STDOUT, json_encode($result) . "\n");
    exit(0);
}

$request = json_decode((string) fgets(STDIN), true);
if (!is_array($request)) {
    answer(['error' => 'failed']);
}
$email = $request['username'] ?? null;
$password = $request['password'] ?? null;

require '/app/www/vendor/autoload.php';
$app = require '/app/www/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (Validator::make(['email' => $email], ['email' => ['required', 'string', 'email', 'min:5']])->fails()) {
    answer(['error' => 'username-rejected']);
}
if (Validator::make(['password' => $password], ['password' => ['required', 'string', Password::default()]])->fails()) {
    answer(['error' => 'password-rejected']);
}

try {
    if (!Schema::hasTable('users')) {
        answer(['error' => 'not-ready']);
    }
} catch (Throwable) {
    answer(['error' => 'not-ready']);
}

$users = $app->make(UserRepo::class);
$adminRole = Role::getSystemRole('admin');
$name = ucfirst(strstr($email, '@', true) ?: 'Owner');

$placeholder = $users->getByEmail('admin@admin.com');
$existing = $users->getByEmail($email);
$admins = $adminRole->users()->get();

try {
    if ($existing) {
        $users->updateWithoutActivity($existing, ['password' => $password], true);
        if (!$existing->hasSystemRole('admin')) {
            $existing->attachRole($adminRole);
        }
        answer(['result' => 'updated']);
    }
    if ($placeholder && $placeholder->hasSystemRole('admin')) {
        $users->updateWithoutActivity($placeholder, ['email' => $email, 'name' => $name, 'password' => $password], true);
        answer(['result' => 'created']);
    }
    if ($admins->count() === 1) {
        $users->updateWithoutActivity($admins->first(), ['email' => $email, 'password' => $password], true);
        answer(['result' => 'updated']);
    }
    $user = $users->createWithoutActivity(['name' => $name, 'email' => $email, 'password' => $password], true);
    $user->attachRole($adminRole);
    answer(['result' => 'created']);
} catch (Throwable) {
    answer(['error' => 'failed']);
}
