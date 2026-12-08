<?php
// Wysyłanie e-maili przez PHPMailer (SMTP, np. Mailtrap).
// Gdy wysyłanie jest wyłączone w konfiguracji albo PHPMailer nie jest
// zainstalowany, wiadomość trafia do pliku storage/mail.log.

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function send_mail(string $toEmail, string $toName, string $subject, string $body): bool
{
    if (config('mail.enabled') && class_exists(PHPMailer::class)) {
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = (string) config('mail.host');
            $mail->Port       = (int) config('mail.port');
            $mail->SMTPAuth   = true;
            $mail->Username   = (string) config('mail.username');
            $mail->Password   = (string) config('mail.password');
            $mail->SMTPSecure = (string) config('mail.encryption');
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom((string) config('mail.from_email'), (string) config('mail.from_name'));
            $mail->addAddress($toEmail, $toName);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->send();
            return true;
        } catch (Throwable $e) {
            error_log('Błąd wysyłki e-maila: ' . $e->getMessage());
            log_mail($toEmail, $subject, $body, 'BŁĄD WYSYŁKI: ' . $e->getMessage());
            return false;
        }
    }

    log_mail($toEmail, $subject, $body);
    return true;
}

function log_mail(string $to, string $subject, string $body, string $note = ''): void
{
    $entry = sprintf(
        "==== %s ====\nDo: %s\nTemat: %s\n%s\n%s\n\n",
        date('Y-m-d H:i:s'),
        $to,
        $subject,
        $note !== '' ? $note . "\n" : '',
        $body
    );
    file_put_contents(ROOT_DIR . '/storage/mail.log', $entry, FILE_APPEND | LOCK_EX);
}
