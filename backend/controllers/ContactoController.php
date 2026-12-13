<?php

require_once __DIR__ . '/../services/CorreoService.php';

class ContactoController
{

    /**
     * Recibir y procesar un mensaje del formulario de contacto.
     */
    public function enviarMensaje(): void
    {
        $datos = json_decode(file_get_contents('php://input'), true);

        if (!is_array($datos)) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Los datos enviados no son válidos.'
            ]);

            return;
        }

        // Rechazar silenciosamente los envíos que completen el Honeypot.
        if (!empty($datos['sitio_web'])) {
            http_response_code(200);

            echo json_encode([
                'estado' => true,
                'mensaje' => 'Tu mensaje fue recibido correctamente.'
            ]);

            return;
        }

        $nombre = trim($datos['nombre'] ?? '');
        $correo = trim($datos['correo'] ?? '');
        $mensaje = trim($datos['mensaje'] ?? '');

        if ($nombre === '' || $correo === '' || $mensaje === '') {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Todos los campos son obligatorios.'
            ]);

            return;
        }

        if (
            strlen($nombre) > 150 ||
            strlen($correo) > 254 ||
            strlen($mensaje) > 5000
        ) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Los datos superan la longitud permitida.'
            ]);

            return;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'El correo electrónico no es válido.'
            ]);

            return;
        }

        try {
            $correoService = new CorreoService();

            $enviado = $correoService->enviar(
                $_ENV['MAIL_USERNAME'],
                'Nuevo mensaje de contacto - YENJO 1.0',
                "Nuevo mensaje recibido desde YENJO 1.0\n\n"
                . "Nombre: $nombre\n"
                . "Correo: $correo\n\n"
                . "Mensaje:\n$mensaje",
                $correo,
                $nombre
            );

            if (!$enviado) {
                throw new RuntimeException('El servicio de correo no confirmó el envío.');
            }

            echo json_encode([
                'estado' => true,
                'mensaje' => 'Tu mensaje fue enviado correctamente. Gracias por contactarnos.'
            ]);

        } catch (Throwable $e) {

            error_log('Error en contacto: ' . $e->getMessage());

            http_response_code(500);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'No fue posible enviar tu mensaje. Inténtalo nuevamente.'
            ]);
        }
    }
}