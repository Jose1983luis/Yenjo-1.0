<?php

// Cargar dependencias de Composer
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Dotenv\Dotenv;
use PHPMailer\PHPMailer\PHPMailer;

// Cargar variables de entorno
$rutaProyecto = dirname(__DIR__, 2);

$dotenv = Dotenv::createImmutable($rutaProyecto);
$dotenv->safeLoad();

// Comprobar las variables necesarias
$variablesRequeridas = [
    'MAIL_HOST',
    'MAIL_PORT',
    'MAIL_USERNAME',
    'MAIL_PASSWORD',
    'MAIL_ENCRYPTION',
    'MAIL_FROM_ADDRESS'
];

foreach ($variablesRequeridas as $variable) {
    if (empty($_ENV[$variable])) {
        throw new RuntimeException(
            "Falta configurar la variable: $variable"
        );
    }
}

// Configurar PHPMailer
$mail = new PHPMailer(true);

$mail->isSMTP();
$mail->Host = $_ENV['MAIL_HOST'];
$mail->SMTPAuth = true;
$mail->Username = $_ENV['MAIL_USERNAME'];
$mail->Password = $_ENV['MAIL_PASSWORD'];
$mail->Port = (int) $_ENV['MAIL_PORT'];

if ($_ENV['MAIL_ENCRYPTION'] === 'tls') {
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
} elseif ($_ENV['MAIL_ENCRYPTION'] === 'ssl') {
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
} else {
    throw new RuntimeException(
        'Tipo de cifrado SMTP no válido.'
    );
}

$mail->CharSet = 'UTF-8';

$mail->setFrom(
    $_ENV['MAIL_FROM_ADDRESS'],
    $_ENV['MAIL_FROM_NAME'] ?? 'YENJO 1.0'
);

return $mail;