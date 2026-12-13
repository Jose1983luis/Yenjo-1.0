
<?php

class RateLimitMiddleware
{
    private const LIMITE = 3;
    private const VENTANA_SEGUNDOS = 600;

    public static function verificar(): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        if (
            $ip === '' ||
            filter_var($ip, FILTER_VALIDATE_IP) === false
        ) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'No fue posible validar la solicitud.'
            ]);

            return false;
        }

        $directorio = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'yenjo_rate_limit';

        if (
            !is_dir($directorio) &&
            !mkdir($directorio, 0700, true) &&
            !is_dir($directorio)
        ) {
            error_log('No fue posible crear el directorio Rate Limit.');

            http_response_code(503);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'El servicio no está disponible temporalmente.'
            ]);

            return false;
        }

        $archivo = $directorio . DIRECTORY_SEPARATOR
            . hash('sha256', $ip) . '.json';

        $ahora = time();

        $contenido = @fopen($archivo, 'c+');

        if ($contenido === false) {
            error_log('No fue posible abrir el archivo Rate Limit.');

            http_response_code(503);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'El servicio no está disponible temporalmente.'
            ]);

            return false;
        }

        try {
            if (!flock($contenido, LOCK_EX)) {
                http_response_code(503);

                echo json_encode([
                    'estado' => false,
                    'mensaje' => 'El servicio no está disponible temporalmente.'
                ]);

                return false;
            }

            $datos = stream_get_contents($contenido);
            $intentos = json_decode($datos ?: '{}', true);

            if (!is_array($intentos)) {
                $intentos = [];
            }

            $intentos = array_filter(
                $intentos,
                fn($tiempo) =>
                    is_int($tiempo) &&
                    $tiempo > $ahora - self::VENTANA_SEGUNDOS
            );

            if (count($intentos) >= self::LIMITE) {
                $restante = min($intentos) +
                    self::VENTANA_SEGUNDOS - $ahora;

                http_response_code(429);

                header('Retry-After: ' . max(1, $restante));

                echo json_encode([
                    'estado' => false,
                    'mensaje' => 'Has alcanzado el límite de mensajes. Inténtalo nuevamente más tarde.'
                ]);

                return false;
            }

            $intentos[] = $ahora;

            rewind($contenido);
            ftruncate($contenido, 0);

            $guardado = fwrite(
                $contenido,
                json_encode(array_values($intentos))
            );

            if ($guardado === false || !fflush($contenido)) {

                error_log('No fue posible guardar el contador Rate Limit.');

                http_response_code(503);

                echo json_encode([
                    'estado' => false,
                    'mensaje' => 'El servicio no está disponible temporalmente.'
                ]);

                return false;
            }

            return true;

        } finally {
            flock($contenido, LOCK_UN);
            fclose($contenido);
        }
    }
}
