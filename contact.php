<?php
declare(strict_types=1);

require __DIR__ . '/src/PHPMailer.php';
require __DIR__ . '/src/SMTP.php';
require __DIR__ . '/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function respond(string $message, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kontakt – Sharktail Studio</title><body style="font-family:sans-serif;max-width:650px;margin:4rem auto;padding:0 1rem;background:#111318;color:#f4f6fb"><h1>' . $safeMessage . '</h1><p><a style="color:#93c5fd" href="contact.html">Zurück zum Kontaktformular</a></p></body></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond('Bitte nutze das Kontaktformular.', 405);
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254 || $message === '' || mb_strlen($message) > 5000) {
    respond('Bitte überprüfe deine Eingaben und versuche es erneut.', 400);
}

// Zugangsdaten als Umgebungsvariablen am Webserver hinterlegen, niemals hier eintragen.
$smtpHost = getenv('SHARKTAIL_SMTP_HOST') ?: 'smtps.udag.de';
$smtpUser = getenv('SHARKTAIL_SMTP_USER');
$smtpPassword = getenv('SHARKTAIL_SMTP_PASSWORD');
$contactAddress = getenv('SHARKTAIL_CONTACT_EMAIL') ?: 'contact@sharktail-studio.com';

if (!$smtpUser || !$smtpPassword) {
    error_log('Sharktail contact form: SMTP credentials are not configured.');
    respond('Der E-Mail-Versand ist derzeit nicht verfügbar. Bitte kontaktiere uns direkt per E-Mail.', 503);
}

$mail = new PHPMailer(true);
try {
    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host = $smtpHost;
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUser;
    $mail->Password = $smtpPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;
    $mail->setFrom($contactAddress, 'Sharktail Studio');
    $mail->addAddress($contactAddress);
    $mail->addReplyTo($email, $name);
    $mail->isHTML(false);
    $mail->Subject = 'Neue Kontaktanfrage – Sharktail Studio';
    $mail->Body = "Name: {$name}\nE-Mail: {$email}\n\nNachricht:\n{$message}";
    $mail->send();
    respond('Vielen Dank! Deine Nachricht wurde erfolgreich gesendet.');
} catch (Exception $exception) {
    error_log('Sharktail contact form mail error: ' . $mail->ErrorInfo);
    respond('Deine Nachricht konnte leider nicht gesendet werden. Bitte versuche es später erneut oder schreibe uns direkt eine E-Mail.', 500);
}
