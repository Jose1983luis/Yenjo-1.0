<?php

use PHPMailer\PHPMailer\PHPMailer;

class CorreoService
{
    private PHPMailer $mail;

    public function __construct()
    {
        $this->mail = require dirname(__DIR__) . '/config/mail.php';
    }

    /**
     * Envía un correo electrónico.
     */
    public function enviar(
        string $destinatario,
        string $asunto,
        string $mensaje,
        ?string $correoRespuesta = null,
        ?string $nombreRespuesta = null
    ): bool {

        if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'La dirección del destinatario no es válida.'
            );
        }

        if ($correoRespuesta !== null &&
            !filter_var($correoRespuesta, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'La dirección de respuesta no es válida.'
            );
        }

        try {
            $this->mail->clearAddresses();
            $this->mail->clearReplyTos();

            $this->mail->addAddress($destinatario);

            if ($correoRespuesta !== null) {
                $this->mail->addReplyTo(
                    $correoRespuesta,
                    $nombreRespuesta ?? ''
                );
            }

            $this->mail->isHTML(false);
            $this->mail->Subject = $asunto;
            $this->mail->Body = $mensaje;

            return $this->mail->send();

        } finally {
            $this->mail->clearAddresses();
            $this->mail->clearReplyTos();
        }
    }
}