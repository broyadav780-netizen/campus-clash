<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.save_path', sys_get_temp_dir());
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Auth;
use App\Database;

$tests = 0;
$assert = static function (bool $condition, string $message) use (&$tests): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $tests++;
};

$assert(e('<script>') === '&lt;script&gt;', 'HTML output escaping failed.');
$token = csrf_token();
$assert(strlen($token) === 64, 'CSRF token must contain 32 random bytes in hexadecimal.');
$_POST['csrf_token'] = $token;
$assert(verify_csrf(), 'A matching CSRF token must be accepted.');
$_POST['csrf_token'] = str_repeat('0', 64);
$assert(!verify_csrf(), 'A mismatched CSRF token must be rejected.');

try {
    Auth::register([
        'name' => 'Test',
        'email' => 'test@example.test',
        'password' => 'short',
        'role' => 'student',
    ]);
    throw new RuntimeException('Short passwords must be rejected before any database write.');
} catch (InvalidArgumentException) {
    $tests++;
}

$integration = filter_var(env('RUN_DB_INTEGRATION_TESTS', 'false'), FILTER_VALIDATE_BOOLEAN);
if ($integration) {
    $databaseName = (string) env('DB_DATABASE', '');
    if ((string) env('APP_ENV', '') !== 'test' || !str_ends_with($databaseName, '_test')) {
        throw new RuntimeException('Database integration tests require APP_ENV=test and a DB_DATABASE ending in _test.');
    }

    $pdo = Database::connection();
    $tableCount = (int) $pdo->query(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()'
    )->fetchColumn();
    $assert($tableCount === 40, 'Expected 40 schema tables; found ' . $tableCount . '.');
    $assert((int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn() === 4, 'Expected four roles in the reference seed.');
    $assert((int) $pdo->query('SELECT COUNT(*) FROM sports')->fetchColumn() === 17, 'Expected seventeen sport/esport categories.');
    $assert((int) $pdo->query('SELECT COUNT(*) FROM tournaments')->fetchColumn() === 0, 'Reference seed must not create tournaments.');
} else {
    echo "Database integration checks skipped. Set RUN_DB_INTEGRATION_TESTS=true only for a disposable *_test database.\n";
}

echo "PASS: {$tests} checks\n";
