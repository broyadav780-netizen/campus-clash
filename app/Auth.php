<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;
use PDO;
use RuntimeException;

final class Auth
{
    public static function register(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $role = (string) ($input['role'] ?? 'student');

        if ($name === '' || strlen($name) > 120) {
            throw new InvalidArgumentException('Enter a valid full name.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        if (strlen($password) < 10) {
            throw new InvalidArgumentException('Password must contain at least 10 characters.');
        }
        if (!in_array($role, ['student', 'organizer'], true)) {
            throw new InvalidArgumentException('Invalid account type.');
        }

        $pdo = Database::connection();
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $exists->execute(['email' => $email]);
        if ($exists->fetch()) {
            throw new InvalidArgumentException('An account already exists for this email.');
        }

        $verificationToken = bin2hex(random_bytes(32));
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, status)
                 VALUES (:name, :email, :password_hash, :status)'
            );
            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'status' => 'pending',
            ]);
            $userId = (int) $pdo->lastInsertId();

            $roleStmt = $pdo->prepare(
                'INSERT INTO user_roles (user_id, role_id)
                 SELECT :user_id, id FROM roles WHERE name = :role LIMIT 1'
            );
            $roleStmt->execute(['user_id' => $userId, 'role' => $role]);

            if ($role === 'student') {
                $profile = $pdo->prepare(
                    'INSERT INTO student_profiles (user_id, college_id)
                     VALUES (:user_id, NULL)'
                );
                $profile->execute(['user_id' => $userId]);
            } else {
                $profile = $pdo->prepare(
                    'INSERT INTO organizer_profiles (user_id, organization_name, verification_status)
                     VALUES (:user_id, :organization_name, :verification_status)'
                );
                $profile->execute([
                    'user_id' => $userId,
                    'organization_name' => $name,
                    'verification_status' => 'pending',
                ]);
            }

            $verification = $pdo->prepare(
                'INSERT INTO email_verifications (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 24 HOUR))'
            );
            $verification->execute([
                'user_id' => $userId,
                'token_hash' => hash('sha256', $verificationToken),
            ]);

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'verification_token' => $verificationToken,
        ];
    }

    public static function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');

        $pdo = Database::connection();
        $attempts = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (email = :email OR ip_address = :ip)
               AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
               AND succeeded = 0'
        );
        $attempts->execute(['email' => $email, 'ip' => $ip]);
        if ((int) $attempts->fetchColumn() >= 5) {
            throw new RuntimeException('Too many login attempts. Try again after 15 minutes.');
        }

        $stmt = $pdo->prepare(
            'SELECT id, name, email, password_hash, status
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            self::recordFailedAttempt($pdo, $email, $ip);
            throw new InvalidArgumentException('Invalid email or password.');
        }
        if ($user['status'] === 'suspended') {
            throw new RuntimeException('This account has been suspended.');
        }
        if ($user['status'] !== 'active') {
            throw new RuntimeException('Verify your email before signing in.');
        }

        $roles = $pdo->prepare(
            'SELECT r.name FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = :user_id'
        );
        $roles->execute(['user_id' => $user['id']]);
        $roleNames = array_column($roles->fetchAll(), 'name');

        $insert = $pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, succeeded)
             VALUES (:email, :ip, 1)'
        );
        $insert->execute(['email' => $email, 'ip' => $ip]);

        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'roles' => $roleNames,
        ];

        return $_SESSION['user'];
    }

    public static function verifyEmail(string $token): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT user_id FROM email_verifications
             WHERE token_hash = :token_hash
               AND expires_at > NOW()
               AND used_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        $verification = $stmt->fetch();
        if (!$verification) {
            throw new InvalidArgumentException('The verification link is invalid or expired.');
        }

        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare(
                'UPDATE users SET status = :status, email_verified_at = NOW()
                 WHERE id = :id'
            );
            $update->execute(['status' => 'active', 'id' => $verification['user_id']]);
            $used = $pdo->prepare(
                'UPDATE email_verifications SET used_at = NOW()
                 WHERE user_id = :user_id AND token_hash = :token_hash'
            );
            $used->execute([
                'user_id' => $verification['user_id'],
                'token_hash' => hash('sha256', $token),
            ]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public static function resendEmailVerification(string $email): ?string
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            return null;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare('SELECT id, status FROM users WHERE email = :email LIMIT 1 FOR UPDATE');
            $query->execute(['email' => $email]);
            $user = $query->fetch();
            if (!$user || $user['status'] !== 'pending') {
                $pdo->commit();
                return null;
            }

            $recent = $pdo->prepare(
                'SELECT COUNT(*) FROM email_verifications
                 WHERE user_id = :user_id AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
            );
            $recent->execute(['user_id' => $user['id']]);
            if ((int) $recent->fetchColumn() >= 3) {
                $pdo->commit();
                return null;
            }

            $pdo->prepare(
                'UPDATE email_verifications SET used_at = NOW()
                 WHERE user_id = :user_id AND used_at IS NULL'
            )->execute(['user_id' => $user['id']]);

            $token = bin2hex(random_bytes(32));
            $insert = $pdo->prepare(
                'INSERT INTO email_verifications (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 24 HOUR))'
            );
            $insert->execute([
                'user_id' => $user['id'],
                'token_hash' => hash('sha256', $token),
            ]);
            $pdo->commit();
            return $token;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function createPasswordReset(string $email): ?string
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => strtolower(trim($email))]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }

        $recent = $pdo->prepare(
            'SELECT COUNT(*) FROM password_resets
             WHERE user_id = :user_id AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
        );
        $recent->execute(['user_id' => $user['id']]);
        if ((int) $recent->fetchColumn() >= 3) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $insert = $pdo->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
        );
        $insert->execute([
            'user_id' => $user['id'],
            'token_hash' => hash('sha256', $token),
        ]);
        return $token;
    }

    public static function resetPassword(string $token, string $password): void
    {
        if (strlen($password) < 10) {
            throw new InvalidArgumentException('Password must contain at least 10 characters.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT user_id FROM password_resets
             WHERE token_hash = :token_hash
               AND expires_at > NOW()
               AND used_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        $reset = $stmt->fetch();
        if (!$reset) {
            throw new InvalidArgumentException('The reset link is invalid or expired.');
        }

        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare(
                'UPDATE users SET password_hash = :password_hash WHERE id = :id'
            );
            $update->execute([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $reset['user_id'],
            ]);
            $used = $pdo->prepare(
                'UPDATE password_resets SET used_at = NOW()
                 WHERE user_id = :user_id AND token_hash = :token_hash'
            );
            $used->execute([
                'user_id' => $reset['user_id'],
                'token_hash' => hash('sha256', $token),
            ]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    private static function recordFailedAttempt(PDO $pdo, string $email, string $ip): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, succeeded)
             VALUES (:email, :ip, 0)'
        );
        $stmt->execute(['email' => $email, 'ip' => $ip]);
    }
}

