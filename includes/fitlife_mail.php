<?php

use PHPMailer\PHPMailer\PHPMailer;

function fitlifeMailConfig(): array
{
    static $config;
    if ($config === null) {
        $path = getenv('FITLIFE_MAIL_CONFIG') ?: 'C:/FitoraPrivate/fitlife-mail.local.php';        if (!is_file($path)) {
            throw new RuntimeException('FitLife mail configuration file is missing: ' . $path);
        }
        $config = require $path;
        if (!is_array($config)) {
            throw new RuntimeException('Invalid FitLife mail configuration.');
        }
    }

    return $config;
}

function fitlifeResetSecret(): string
{
    $secret = (string) (fitlifeMailConfig()['reset_secret'] ?? '');
    if (!preg_match('/\A[a-f0-9]{64}\z/i', $secret)) {
        throw new RuntimeException('Set a 64-character hexadecimal FitLife reset secret.');
    }
    return $secret;
}

function fitlifeMailClient(): PHPMailer
{
    $sender = 'yarabarghothey@gmail.com';
    $appPassword = preg_replace('/\s+/', '', (string) (fitlifeMailConfig()['gmail_app_password'] ?? ''));
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    if ($appPassword === '') {
        throw new RuntimeException('Set gmail_app_password in the FitLife mail configuration.');
    }
    if (!is_file($autoload)) {
        throw new RuntimeException('PHPMailer is missing. Run composer require phpmailer/phpmailer in the project folder.');
    }
    require_once $autoload;

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->Port = 587;
    $mail->SMTPAuth = true;
    $mail->Username = $sender;
    $mail->Password = $appPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Timeout = 12;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($sender, 'FitLife');
    return $mail;
}

function fitlifeSendMail(string $recipient, string $subject, string $body): void
{
    $mail = fitlifeMailClient();
    $mail->addAddress($recipient);
    $mail->Subject = $subject;
    $mail->Body = $body;
    $mail->send();
}
