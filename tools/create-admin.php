<?php
// CLI: php tools/create-admin.php email@example.com "Name"  – creates or promotes an admin (local development).
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Db;

[$_, $email, $name] = $argv + [null, null, 'Admin'];
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/create-admin.php email [name]\n");
    exit(1);
}
fwrite(STDOUT, 'Password: ');
$password = trim((string) fgets(STDIN));
if (mb_strlen($password) < 10) {
    fwrite(STDERR, "Password must have at least 10 characters.\n");
    exit(1);
}
$email = mb_strtolower($email);
$existing = Db::one('SELECT id FROM users WHERE email = ?', [$email]);
if ($existing) {
    Db::run("UPDATE users SET role = 'admin', password_hash = ?, verified_at = COALESCE(verified_at, UTC_TIMESTAMP()) WHERE id = ?", [Auth::hash($password), $existing['id']]);
} else {
    Db::insert('users', ['email' => $email, 'password_hash' => Auth::hash($password), 'name' => $name, 'role' => 'admin', 'verified_at' => gmdate('Y-m-d H:i:s')]);
}
echo "Admin ready: $email\n";
