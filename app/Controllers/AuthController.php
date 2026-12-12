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
            try {
                $sent = Mailer::send(
                    $account['email'],
                    'Verify your Campus Clash account',
                    '<p>Welcome to Campus Clash. Verify your account:</p>' .
                    '<p><a href="' . e($verificationUrl) . '">Verify email</a></p>'
                );
            } catch (\Throwable) {
                $sent = false;
            }
            if ($sent) {
                flash('success', 'Account created. Check your email for the verification link.');
            } else {
                flash('warning', 'Account created, but the verification email was not sent. Email delivery is unavailable; contact support after SMTP is configured.');
            }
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

    public function resendVerification(): void
    {
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            $email = (string) ($_POST['email'] ?? '');
            $token = Auth::resendEmailVerification($email);
            if ($token !== null) {
                $verificationUrl = url('/verify-email?token=' . rawurlencode($token));
                try {
                    Mailer::send(
                        $email,
                        'Verify your Campus Clash account',
                        '<p>Verify your account:</p><p><a href="' . e($verificationUrl) . '">Verify email</a></p>'
                    );
                } catch (\Throwable) {
                    // Use the same public response for delivery failure and unknown accounts.
                }
            }
            flash('success', 'If that email has a pending account and delivery is enabled, a verification link will be sent.');
        } catch (\Throwable) {
            flash('success', 'If that email has a pending account and delivery is enabled, a verification link will be sent.');
        }
        redirect('/login');
    }

    public function forgot(): void
    {
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            $email = (string) ($_POST['email'] ?? '');
            $token = Auth::createPasswordReset($email);
            if ($token !== null) {
                $resetUrl = url('/reset-password?token=' . rawurlencode($token));
                try {
                    Mailer::send(
                        $email,
                        'Reset your Campus Clash password',
                        '<p>Use this link to reset your password:</p>' .
                        '<p><a href="' . e($resetUrl) . '">Reset password</a></p>'
                    );
                } catch (\Throwable) {
                    // Keep the public response the same whether delivery worked or not.
                }
            }
            flash('success', 'If the account exists and email delivery is enabled, a password reset message will be sent.');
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
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        Auth::logout();
        redirect('/');
    }
}

