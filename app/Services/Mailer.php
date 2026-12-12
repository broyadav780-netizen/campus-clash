<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class Mailer
{
    public static function send(string $to, string $subject, string $html): bool
    {
        $enabled = filter_var(env('MAIL_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN);
        $logPath = dirname(__DIR__, 2) . '/storage/logs/mail.log';
        if (!is_dir(dirname($logPath))) {
            mkdir(dirname($logPath), 0775, true);
        }

        if (!$enabled) {
            file_put_contents(
                $logPath,
                '[' . date('c') . "] SMTP disabled; email not sent to {$to}: {$subject}\n",
                FILE_APPEND
            );
            return false;
        }

        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('Composer dependencies are not installed.');
        }
        require_once $autoload;

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) env('SMTP_HOST', '');
        $mail->Port = (int) env('SMTP_PORT', '587');
        $mail->SMTPAuth = true;
        $mail->Username = (string) env('SMTP_USERNAME', '');
        $mail->Password = (string) env('SMTP_PASSWORD', '');
        $mail->SMTPSecure = (string) env('SMTP_ENCRYPTION', 'tls');
        $mail->setFrom(
            (string) env('SMTP_FROM_EMAIL', 'no-reply@example.com'),
            (string) env('SMTP_FROM_NAME', 'Campus Clash')
        );
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = strip_tags($html);
        $mail->send();

        return true;
    }
}

