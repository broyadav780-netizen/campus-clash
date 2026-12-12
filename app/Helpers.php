<?php

declare(strict_types=1);

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? getenv($key);
    return $value === false ? $default : $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    $base = rtrim(env('APP_URL', ''), '/');
    $path = '/' . ltrim($path, '/');
    return $base === '' ? $path : $base . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 302);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    return $submitted !== '' &&
        isset($_SESSION['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $submitted);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function old(string $key, string $default = ''): string
{
    return e((string) ($_SESSION['old'][$key] ?? $default));
}

function remember_old(array $values): void
{
    $_SESSION['old'] = $values;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function has_role(string $role): bool
{
    $user = current_user();
    return $user !== null && in_array($role, $user['roles'] ?? [], true);
}

function require_login(): void
{
    $user = current_user();
    if ($user === null) {
        redirect('/login');
    }

    try {
        $pdo = \App\Database::connection();
        $status = $pdo->prepare('SELECT status FROM users WHERE id = :id LIMIT 1');
        $status->execute(['id' => $user['id']]);
        if ($status->fetchColumn() !== 'active') {
            \App\Auth::logout();
            redirect('/login');
        }

        $roles = $pdo->prepare(
            'SELECT r.name FROM roles r JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = :id ORDER BY r.id'
        );
        $roles->execute(['id' => $user['id']]);
        $user['roles'] = array_column($roles->fetchAll(), 'name');
        if (!$user['roles']) {
            \App\Auth::logout();
            redirect('/login');
        }
        $_SESSION['user'] = $user;
    } catch (\RuntimeException) {
        http_response_code(503);
        exit('Account access is temporarily unavailable.');
    }
}

function require_role(string $role): void
{
    require_login();
    if (!has_role($role)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

