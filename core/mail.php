<?php

$phpmailerPath = __DIR__ . '/../lib/phpmailer/src/';

// If PHPMailer is not available, do nothing.
if (
    !is_file($phpmailerPath . 'PHPMailer.php') ||
    !is_file($phpmailerPath . 'SMTP.php') ||
    !is_file($phpmailerPath . 'Exception.php')
) {
    return;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once $phpmailerPath . 'PHPMailer.php';
require_once $phpmailerPath . 'SMTP.php';
require_once $phpmailerPath . 'Exception.php';


/**
 * Configure base PHPMailer from env
 */
function mailer_create(): PHPMailer
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = env('MAIL_HOST', 'localhost');
    $mail->Port = (int) env('MAIL_PORT', 587);
    $mail->SMTPAuth = env('MAIL_SMTP_AUTH', 'true') !== 'false';
    $mail->Username = env('MAIL_USERNAME', '');
    $mail->Password = env('MAIL_PASSWORD', '');

    $secure = env('MAIL_ENCRYPTION', 'tls');

    if ($secure === 'tls') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    } elseif ($secure === 'ssl') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    }

    $mail->CharSet = 'UTF-8';

    $from = env(
        'MAIL_FROM_ADDRESS',
        env('MAIL_USERNAME', 'no-reply@example.com')
    );

    $name = env(
        'MAIL_FROM_NAME',
        env('APP_NAME', 'CM')
    );

    $mail->setFrom($from, $name);
    $mail->isHTML(true);

    return $mail;
}


function mail_view(string $view, array $data = []): string
{
    $folder = __DIR__ . '/../resources/emails/';

    // Email template folder doesn't exist
    if (!is_dir($folder)) {
        return '';
    }

    $path = $folder . $view . '.php';

    // Email template doesn't exist
    if (!is_file($path)) {
        return '';
    }

    if ($data) {
        extract($data, EXTR_SKIP);
    }

    ob_start();

    include $path;

    return ob_get_clean() ?: '';
}


function mail_send(
    string $to,
    string $name,
    string $subject,
    string $template,
    array $data = []
): bool {
    if (!$to) {
        error_log('[mail_send] Missing recipient address');
        return false;
    }

    try {
        $mail = mailer_create();

        $mail->clearAddresses();
        $mail->addAddress($to, $name);
        $mail->Subject = $subject;

        $viewData = array_merge($data, [
            'subject' => $subject,
            'name' => $name,
        ]);

        $body = mail_view($template, $viewData);

        // No email template available
        if ($body === '') {
            return false;
        }

        $mail->Body = $body;

        if (!empty($data['reply_to'])) {
            $mail->addReplyTo(
                $data['reply_to'],
                $data['reply_name'] ?? $data['reply_to']
            );
        }

        if (
            !empty($data['attachments']) &&
            is_array($data['attachments'])
        ) {
            foreach ($data['attachments'] as $att) {
                if (is_string($att) && is_file($att)) {
                    $mail->addAttachment($att);
                }
            }
        }

        return $mail->send();
    } catch (Exception $e) {
        error_log('[mail_send] ' . $e->getMessage());
        return false;
    }
}
