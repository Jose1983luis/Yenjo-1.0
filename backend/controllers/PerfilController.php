
<?php

require_once __DIR__ . '/../models/Usuario.php';

class PerfilController
{
    private Usuario $usuario;

    public function __construct(PDO $conexion)
    {
        $this->usuario = new Usuario($conexion);
    }

    /**
     * Obtener el perfil del usuario autenticado.
     */
    public function obtenerPerfil(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['usuario']['id_usuario'])) {
            http_response_code(401);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Debe iniciar sesión para consultar su perfil.'
            ]);

            return;
        }

        $idUsuario = (int) $_SESSION['usuario']['id_usuario'];

        $usuario = $this->usuario->obtenerPorId($idUsuario);

        if (!$usuario) {
            http_response_code(404);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'No se encontró el perfil del usuario.'
            ]);

            return;
        }

        echo json_encode([
            'estado' => true,
            'mensaje' => 'Perfil consultado correctamente.',
            'datos' => $usuario
        ]);
    }

    /**
     * Actualizar los datos personales del usuario autenticado.
     */
    public function actualizarPerfil(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['usuario']['id_usuario'])) {
            http_response_code(401);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Debe iniciar sesión para actualizar su perfil.'
            ]);

            return;
        }

        $idUsuario = (int) $_SESSION['usuario']['id_usuario'];

        $datos = json_decode(file_get_contents('php://input'), true);

        if (!is_array($datos)) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Los datos enviados no son válidos.'
            ]);

            return;
        }

        $nombre = trim($datos['nombre'] ?? '');
        $apellido = trim($datos['apellido'] ?? '');
        $correo = trim($datos['correo_electronico'] ?? '');
        $telefono = trim($datos['telefono'] ?? '');

        if (
            $nombre === '' ||
            $apellido === '' ||
            $correo === ''
        ) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Nombre, apellido y correo electrónico son obligatorios.'
            ]);

            return;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'El formato del correo electrónico no es válido.'
            ]);

            return;
        }

        // Validar que el teléfono contenga exactamente 10 números.
        if (!preg_match('/^[0-9]{10}$/', $telefono)) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'El teléfono debe contener exactamente 10 números.'
            ]);

            return;
        }
        try {

            $actualizado = $this->usuario->actualizarPerfil(
                $idUsuario,
                $nombre,
                $apellido,
                $correo,
                $telefono
            );

        } catch (PDOException $error) {

            // Detectar correo electrónico duplicado.
            if (
                $error->getCode() === '23000' &&
                isset($error->errorInfo[1]) &&
                $error->errorInfo[1] === 1062
            ) {
                http_response_code(409);

                echo json_encode([
                    'estado' => false,
                    'mensaje' => 'El correo electrónico ya está registrado por otro usuario.'
                ]);

                return;
            }

            throw $error;
        }

        if (!$actualizado) {
            http_response_code(500);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'No fue posible actualizar el perfil.'
            ]);

            return;
        }

        // Actualizar los datos básicos almacenados en la sesión.
        $_SESSION['usuario']['nombre'] = $nombre;
        $_SESSION['usuario']['correo_electronico'] = $correo;

        echo json_encode([
            'estado' => true,
            'mensaje' => 'Perfil actualizado correctamente.'
        ]);
    }
}
