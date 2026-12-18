<?php

declare(strict_types=1);

namespace App\Infrastructure;

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

class MailerService
{
    private readonly string $host;
    private readonly int $port;
    private readonly string $fromAddress;
    private readonly string $fromName;

    public function __construct()
    {
        $this->host = getenv('SMTP_HOST') ?: 'mailpit';
        $this->port = (int) (getenv('SMTP_PORT') ?: 1025);
        $this->fromAddress = getenv('SMTP_FROM') ?: 'noreply@volleymanager.local';
        $this->fromName = 'VolleyManager';
    }

    public function send(string $to, string $subject, string $body): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $this->host;
            $mail->Port = $this->port;
            $mail->CharSet = 'UTF-8';
            $mail->SMTPAuth = false;

            $mail->setFrom($this->fromAddress, $this->fromName);
            $mail->addAddress($to);

            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body = $body;

            return $mail->send();
        } catch (Exception $e) {
            error_log('[MailerService] Błąd wysyłki e-maila: ' . $e->getMessage());
            return false;
        }
    }
}
