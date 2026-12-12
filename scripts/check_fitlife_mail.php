<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/fitlife_mail.php';

try {
    fitlifeResetSecret();
    $mail = fitlifeMailClient();
    if (!$mail->smtpConnect()) {
        throw new RuntimeException('Gmail SMTP connection failed. Check port 587 and STARTTLS.');
    }
    $mail->smtpClose();
    fwrite(STDOUT, "OK: FitLife authenticated to Gmail SMTP. No email was sent.\n");
} catch (Throwable $error) {
    fwrite(STDERR, 'FitLife mail check: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
