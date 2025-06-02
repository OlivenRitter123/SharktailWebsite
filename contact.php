<?php
require __DIR__ . '/src/PHPMailer.php';
require __DIR__ . '/src/SMTP.php';
require __DIR__ . '/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = htmlspecialchars($_POST["name"]);  // Nachricht des Nutzers
    $email = htmlspecialchars($_POST["email"]);      // vom Nutzer eingegeben
    $message = htmlspecialchars($_POST["message"]);  // Nachricht des Nutzers

    // 1. Nachricht speichern (optional)
    file_put_contents("anfragen.txt", "E-Mail: $email\nNachricht: $message\n\n", FILE_APPEND);

    // 2. Mail an den Benutzer senden
    $mail = new PHPMailer(true);
    try {
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = 'smtps.udag.de';
        $mail->SMTPAuth = true;
        $mail->Username = 'contact@sharktail-studio.com';    // dein Mailtrap-Username
        $mail->Password = 'cBzgC677K7Sryee.';           // dein Mailtrap-Passwort (vollständig!)
        $mail->Port = 465;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;

        $mail->setFrom('contact@sharktail-studio.com', 'Sharktail Studio');
        $mail->addAddress($email); // <-- Empfänger ist der Benutzer selbst
        $mail->addAddress('contact@sharktail-studio.com');

        $mail->isHTML(false);
        $mail->Subject = 'Ihre Support-Anfrage ist eingegangen – Ticketbestätigung';
        $mail->Body    = "Betreff: Ihre Support-Anfrage ist eingegangen – Ticketbestätigung\n
\n
Hallo $name,\n
\n
vielen Dank für Ihre Nachricht!\n
Wir haben Ihre Support-Anfrage erfolgreich erhalten und werden uns so schnell wie möglich bei Ihnen melden.\n
\n
Zusammenfassung Ihrer Anfrage:\n
- Name: $name\n
- E-Mail: $email\n
- Nachricht:\n
$message\n
\n
Unser Support-Team wird Ihr Anliegen prüfen und sich zeitnah mit einer Rückmeldung bei Ihnen melden.\n
In der Zwischenzeit bitten wir um etwas Geduld.\n
\n
Mit freundlichen Grüßen\n
Ihr Support-Team\n
";

        
    } catch (Exception $e) {
        echo "Die Bestätigungs-E-Mail konnte nicht gesendet werden. Fehler: {$mail->ErrorInfo}";
    }
} else {
    echo "Bitte nutze das Formular.";
}
