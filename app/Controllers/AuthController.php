<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Services\Mailer;
use App\View;
use InvalidArgumentException;
use RuntimeException;

final class AuthController
{
    public function showLogin(): void
    {
        View::render('pages/auth', [
            'title' => 'Sign in',
            'mode' => 'login',
        ]);
    }

    public function showRegister(): void
    {
        View::render('pages/auth', [
            'title' => 'Create account',
            'mode' => 'register',
        ]);
    }

    public function showForgot(): void
    {
        View::render('pages/auth', [
            'title' => 'Reset password',
            'mode' => 'forgot',
        ]);
    }

    public function showReset(): void
    {
        View::render('pages/auth', [
            'title' => 'Choose a new password',
            'mode' => 'reset',
            'token' => (string) ($_GET['token'] ?? ''),
        ]);
    }

    public function login(): void
    {
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            $user = Auth::login(
                (string) ($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? '')
            );
            $role = $user['roles'][0] ?? 'student';
            redirect('/' . $role . '/dashboard');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            remember_old(['email' => (string) ($_POST['email'] ?? '')]);
            flash('error', $exception->getMessage());
            redirect('/login');
        }
    }

    public function register(): void
    {
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            $account = Auth::register([
                'name' => (string) ($_POST['name'] ?? ''),
                'email' => (string) ($_POST['email'] ?? ''),
                'password' => (string) ($_POST['password'] ?? ''),
                'role' => (string) ($_POST['role'] ?? 'student'),
            ]);
            $verificationUrl = url('/verify-email?token=' . rawurlencode($account['verification_token']));
            Mailer::send(
                $account['email'],
                'Verify your Campus Clash account',
                '<p>Welcome to Campus Clash. Verify your account:</p>' .
                '<p><a href="' . e($verificationUrl) . '">Verify email</a></p>'
            );
            flash('success', 'Account created. Check your email for the verification link.');
            redirect('/login');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            remember_old([
                'name' => (string) ($_POST['name'] ?? ''),
                'email' => (string) ($_POST['email'] ?? ''),
                'role' => (string) ($_POST['role'] ?? 'student'),
            ]);
            flash('error', $exception->getMessage());
            redirect('/register');
        }
    }

    public function forgot(): void
    {
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            $token = Auth::createPasswordReset((string) ($_POST['email'] ?? ''));
            $resetUrl = url('/reset-password?token=' . rawurlencode($token));
            Mailer::send(
                (string) $_POST['email'],
                'Reset your Campus Clash password',
                '<p>Use this link to reset your password:</p>' .
                '<p><a href="' . e($resetUrl) . '">Reset password</a></p>'
            );
            flash('success', 'If the account exists, a reset link has been generated.');
            redirect('/login');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            flash('error', $exception->getMessage());
            redirect('/forgot-password');
        }
    }

    public function reset(): void
    {
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            Auth::resetPassword(
                (string) ($_POST['token'] ?? ''),
                (string) ($_POST['password'] ?? '')
            );
            flash('success', 'Password updated. You can now sign in.');
            redirect('/login');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            flash('error', $exception->getMessage());
            redirect('/reset-password?token=' . rawurlencode((string) ($_POST['token'] ?? '')));
        }
    }

    public function verify(): void
    {
        try {
            Auth::verifyEmail((string) ($_GET['token'] ?? ''));
            flash('success', 'Email verified. You can now sign in.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            flash('error', $exception->getMessage());
        }
        redirect('/login');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/');
    }
}

