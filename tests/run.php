<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Auth;
use App\Database;

$tests = 0;

$assert = static function (bool $condition, string $message): void {
    global $tests;
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $tests++;
};

$assert(e('<script>') === '&lt;script&gt;', 'HTML escaping failed.');
$assert(strlen(csrf_token()) === 64, 'CSRF token has an invalid length.');

try {
    Auth::register([
        'name' => 'Test',
        'email' => 'test@example.com',
        'password' => 'short',
        'role' => 'student',
    ]);
    throw new RuntimeException('Short passwords must be rejected.');
} catch (\InvalidArgumentException) {
    $tests++;
}

$pdo = Database::connection();
$tableCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.tables
     WHERE table_schema = 'campus_clash'"
)->fetchColumn();
$assert($tableCount === 40, 'Expected 40 database tables, found ' . $tableCount . '.');

$roleCount = (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();
$assert($roleCount === 4, 'Expected four seeded roles.');

$sportCount = (int) $pdo->query('SELECT COUNT(*) FROM sports')->fetchColumn();
$assert($sportCount === 14, 'Expected fourteen seeded sports.');

echo "PASS: {$tests} checks\n";

