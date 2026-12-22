
<?php

require_once __DIR__ . '/../models/Usuario.php';

class UsuarioController
{
    private Usuario $usuario;

    public function __construct(PDO $conexion)
    {
        $this->usuario = new Usuario($conexion);
    }

    public function obtenerTodos(): void
    {
        $usuarios = $this->usuario->obtenerTodos();

        echo json_encode([
            'estado' => true,
            'datos' => $usuarios
        ]);
    }

    public function obtenerEstilistasActivos(): void
{
    $estilistas = $this->usuario->obtenerEstilistasActivos();

    echo json_encode([
        'estado' => true,
        'datos' => $estilistas
    ]);
}

    public function obtenerPorId(int $id): void
    {
        $usuario = $this->usuario->obtenerPorId($id);

        if ($usuario) {
            echo json_encode([
                'estado' => true,
                'datos' => $usuario
            ]);
        } else {
            http_response_code(404);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Usuario no encontrado'
            ]);
        }
    }

    public function crear(): void
    {
        $datos = json_decode(file_get_contents('php://input'), true);

        if (!is_array($datos)) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Datos JSON no válidos'
            ]);

            return;
        }

        $camposRequeridos = [
            'nombre',
            'apellido',
            'correo',
            'telefono',
            'password'
        ];

        foreach ($camposRequeridos as $campo) {
            if (!isset($datos[$campo]) || $datos[$campo] === '') {
                http_response_code(400);

                echo json_encode([
                    'estado' => false,
                    'mensaje' => "El campo {$campo} es obligatorio"
                ]);

                return;
            }
        }

        // El registro público asigna siempre el rol Cliente.
        // En la base de datos de YENJO 1.0, Cliente corresponde al ID 2.
        $idRol = 2;

        $passwordHash = password_hash(
            $datos['password'],
            PASSWORD_DEFAULT
        );

        $fechaRegistro = date('Y-m-d H:i:s');
        $estado = 'Activo';

        try {

    $resultado = $this->usuario->crear(
        $idRol,
        $datos['nombre'],
        $datos['apellido'],
        $datos['correo'],
        $datos['telefono'],
        $passwordHash,
        $fechaRegistro,
        $estado
    );

} catch (PDOException $error) {

    // Correo electrónico duplicado.
    if (
        $error->getCode() === '23000' &&
        isset($error->errorInfo[1]) &&
        $error->errorInfo[1] === 1062
    ) {
        http_response_code(409);

        echo json_encode([
            'estado' => false,
            'mensaje' => 'El correo electrónico ya se encuentra registrado.'
        ]);

        return;
    }

    // Otros errores de base de datos.

    error_log(
        'Error en UsuarioController::crear(): ' .
        $error->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'estado' => false,
        'mensaje' => 'Ocurrió un error al registrar el usuario.'
    ]);

    return;
}

        if ($resultado) {
            http_response_code(201);

            echo json_encode([
                'estado' => true,
                'mensaje' => 'Usuario creado correctamente'
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'No fue posible crear el usuario'
            ]);
        }
    }

    public function actualizar(int $id): void
    {
        $datos = json_decode(file_get_contents('php://input'), true);

        if (!is_array($datos)) {
            http_response_code(400);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'Datos JSON no válidos'
            ]);

            return;
        }

        $camposRequeridos = [
            'id_rol',
            'nombre',
            'apellido',
            'correo',
            'telefono',
            'estado'
        ];

        foreach ($camposRequeridos as $campo) {
            if (!isset($datos[$campo]) || $datos[$campo] === '') {
                http_response_code(400);

                echo json_encode([
                    'estado' => false,
                    'mensaje' => "El campo {$campo} es obligatorio"
                ]);

                return;
            }
        }

        $resultado = $this->usuario->actualizar(
            $id,
            (int) $datos['id_rol'],
            $datos['nombre'],
            $datos['apellido'],
            $datos['correo'],
            $datos['telefono'],
            $datos['estado']
        );

        if ($resultado) {
            echo json_encode([
                'estado' => true,
                'mensaje' => 'Usuario actualizado correctamente'
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'No fue posible actualizar el usuario'
            ]);
        }
    }

    public function eliminar(int $id): void
    {
        $resultado = $this->usuario->eliminar($id);

        if ($resultado) {
            echo json_encode([
                'estado' => true,
                'mensaje' => 'Usuario eliminado correctamente'
            ]);
        } else {
            http_response_code(500);

            echo json_encode([
                'estado' => false,
                'mensaje' => 'No fue posible eliminar el usuario'
            ]);
        }
    }
}
