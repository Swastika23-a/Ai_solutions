<?php
// utils_mail.php
// Simple email helper. Works with PHPMailer (recommended) or falls back to mail().

function send_confirmation_email($toEmail, $toName, $subject, $htmlBody, $icsAttachmentString = null, $icsFilename = 'invite.ics') {
    // --- PHPMailer path (recommended) ---
    // 1) Download PHPMailer: https://github.com/PHPMailer/PHPMailer/releases
    // 2) extract PHPMailer into /vendor/PHPMailer
    // 3) uncomment this block and configure SMTP below

    /*
    require_once __DIR__ . '/vendor/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/vendor/PHPMailer/src/SMTP.php';
    require_once __DIR__ . '/vendor/PHPMailer/src/Exception.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        // SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'YOUR_EMAIL@gmail.com';
        $mail->Password   = 'YOUR_APP_PASSWORD';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('YOUR_EMAIL@gmail.com', 'AI-Solutions');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;

        if ($icsAttachmentString) {
            $mail->addStringAttachment($icsAttachmentString, $icsFilename, 'base64', 'text/calendar; charset=utf-8; method=REQUEST');
        }

        $mail->send();
        return true;
    } catch (Exception $e) {
        // fall through to mail()
    }
    */

    // --- Minimal fallback using PHP mail() ---
    $headers  = "MIME-Version: 1.0\r\n";
    $boundary = uniqid('np');

    if ($icsAttachmentString) {
        $headers .= "Content-Type: multipart/mixed;boundary=" . $boundary . "\r\n";
        $message  = "This is a MIME encoded message.\r\n\r\n";
        $message .= "--" . $boundary . "\r\n";
        $message .= "Content-type: text/html; charset=utf-8\r\n\r\n";
        $message .= $htmlBody . "\r\n";
        $message .= "--" . $boundary . "\r\n";
        $message .= "Content-Type: text/calendar; charset=utf-8; method=REQUEST\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n";
        $message .= "Content-Disposition: attachment; filename=\"$icsFilename\"\r\n\r\n";
        $message .= chunk_split(base64_encode($icsAttachmentString)) . "\r\n";
        $message .= "--" . $boundary . "--";
        return @mail($toEmail, $subject, $message, $headers);
    } else {
        $headers .= "Content-type: text/html; charset=utf-8\r\n";
        return @mail($toEmail, $subject, $htmlBody, $headers);
    }
}
