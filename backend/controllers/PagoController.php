
<?php

require_once __DIR__ . '/../models/Pago.php';

class PagoController
{
    private Pago $pago;

    public function __construct(PDO $conexion)
    {
        $this->pago = new Pago($conexion);
    }

   public function obtenerTodos(): void
{
    $usuario = $_SESSION['usuario'] ?? null;

    if (!is_array($usuario) || !isset($usuario['id_usuario'])) {
        http_response_code(401);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'Acceso no autorizado. Debe iniciar sesión.'
        ]);
        return;
    }

    $rol = $usuario['nombre_rol'] ?? '';

    // La vista administrativa es exclusiva del Administrador.
    if (
        ($_GET['vista'] ?? '') === 'admin' &&
        $rol !== 'Administrador'
    ) {
        http_response_code(403);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'No tiene permisos para acceder a la gestión de pagos.'
        ]);
        return;
}

    if ($rol === 'Administrador') {
        echo json_encode([
            'estado' => true,
            'datos' => $this->pago->obtenerTodos()
        ]);
        return;
    }

    if ($rol === 'Cliente') {
        $idCliente = (int) $usuario['id_usuario'];

        echo json_encode([
            'estado' => true,
            'datos' => $this->pago->obtenerPorCliente($idCliente)
        ]);
        return;
    }

    http_response_code(403);
    echo json_encode([
        'estado' => false,
        'mensaje' => 'No tiene permisos para consultar pagos.'
    ]);
}

    public function obtenerPorId($id): void
{
    $usuario = $_SESSION['usuario'] ?? null;

    if (!is_array($usuario) || !isset($usuario['id_usuario'])) {
        http_response_code(401);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'Acceso no autorizado. Debe iniciar sesión.'
        ]);
        return;
    }

    $rol = $usuario['nombre_rol'] ?? '';

    if ($rol === 'Administrador') {
        $pago = $this->pago->obtenerPorId((int) $id);
    } elseif ($rol === 'Cliente') {
        $pago = $this->pago->obtenerPorIdCliente(
            (int) $id,
            (int) $usuario['id_usuario']
        );
    } else {
        http_response_code(403);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'No tiene permisos para consultar este pago.'
        ]);
        return;
    }

    if ($pago === false) {
        http_response_code(404);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'Pago no encontrado.'
        ]);
        return;
    }

    echo json_encode([
        'estado' => true,
        'datos' => $pago
    ]);
}

public function crear(): void
{
    $usuario = $_SESSION['usuario'] ?? null;

    // Verificar sesión.
    if (!is_array($usuario) || !isset($usuario['id_usuario'])) {
        http_response_code(401);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'Debe iniciar sesión.'
        ]);
        return;
    }

    $rol = $usuario['nombre_rol'] ?? '';

    // Solo Cliente y Administrador pueden registrar pagos.
    if (!in_array($rol, ['Cliente', 'Administrador'], true)) {
        http_response_code(403);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'No tiene permisos para registrar pagos.'
        ]);
        return;
    }

    $datos = json_decode(file_get_contents('php://input'), true);

    if (!is_array($datos) || !isset($datos['id_cita'], $datos['metodo_pago'])) {
        http_response_code(400);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'Debe indicar la cita y el método de pago.'
        ]);
        return;
    }

    $idCita = filter_var($datos['id_cita'], FILTER_VALIDATE_INT);

    if (!$idCita || $idCita <= 0) {
        http_response_code(400);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'El identificador de la cita no es válido.'
        ]);
        return;
    }

    // Traducir los métodos de la interfaz a los valores de la BD.
    $metodos = [
        'Nequi' => 'Transferencia',
        'Daviplata' => 'Transferencia',
        'Transferencia' => 'Transferencia',
        'Efectivo' => 'Efectivo'
    ];

    $metodoSeleccionado = $datos['metodo_pago'];

    if (!isset($metodos[$metodoSeleccionado])) {
        http_response_code(400);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'El método de pago seleccionado no está disponible.'
        ]);
        return;
    }

    $metodoPago = $metodos[$metodoSeleccionado];

    try {

        if ($rol === 'Cliente') {

            // Obtener la cita y comprobar que pertenece al cliente.
            $cita = $this->pago->obtenerCitaParaPago(
                $idCita,
                (int) $usuario['id_usuario']
            );

            if ($cita === false) {
                http_response_code(404);
                echo json_encode([
                    'estado' => false,
                    'mensaje' => 'La cita no existe, no pertenece al cliente o su servicio no está activo.'
                ]);
                return;
            }

            // No permitir pagos de citas canceladas.
            if ($cita['estado_cita'] === 'Cancelada') {
                http_response_code(400);
                echo json_encode([
                    'estado' => false,
                    'mensaje' => 'No se puede registrar el pago de una cita cancelada.'
                ]);
                return;
            }

            // Construir los datos desde información confiable del servidor.
            $datosPago = [
                'id_cita' => (int) $cita['id_cita'],
                'valor' => $cita['precio'],
                'fecha_pago' => (new DateTimeImmutable(
                    'now',
                    new DateTimeZone('America/Bogota')
                ))->format('Y-m-d H:i:s'),
                'metodo_pago' => $metodoPago,
                'estado' => 'Pendiente'
            ];

        } else {

            // Conservar el registro administrativo existente.
            if (
                !isset(
                    $datos['valor'],
                    $datos['fecha_pago']
                ) ||
                !is_numeric($datos['valor']) ||
                (float) $datos['valor'] <= 0
            ) {
                http_response_code(400);
                echo json_encode([
                    'estado' => false,
                    'mensaje' => 'Los datos del pago no son válidos.'
                ]);
                return;
            }

            $estadosPermitidos = [
                'Pendiente',
                'Pagado',
                'Reembolsado'
            ];

            $estado = $datos['estado'] ?? 'Pendiente';

            if (!in_array($estado, $estadosPermitidos, true)) {
                http_response_code(400);
                echo json_encode([
                    'estado' => false,
                    'mensaje' => 'El estado del pago no es válido.'
                ]);
                return;
            }

            $datosPago = [
                'id_cita' => $idCita,
                'valor' => $datos['valor'],
                'fecha_pago' => $datos['fecha_pago'],
                'metodo_pago' => $metodoPago,
                'estado' => $estado
            ];
        }

        if ($this->pago->crear($datosPago)) {
            http_response_code(201);
            echo json_encode([
                'estado' => true,
                'mensaje' => 'Pago registrado correctamente.',
                'datos' => [
                    'id_cita' => $datosPago['id_cita'],
                    'valor' => $datosPago['valor'],
                    'metodo_pago' => $datosPago['metodo_pago'],
                    'estado' => $datosPago['estado']
                ]
            ]);
        }

    } catch (PDOException $e) {

        error_log(
            'Error en PagoController::crear(): ' .
            $e->getMessage()
        );

        http_response_code(400);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'No se pudo registrar el pago. Verifique que la cita exista y no tenga un pago registrado.'
        ]);
    }
}

    public function actualizar(int $id): void
    {   
        $usuario = $_SESSION['usuario'] ?? null;

if (!is_array($usuario) || !isset($usuario['id_usuario'])) {
    http_response_code(401);
    echo json_encode([
        'estado' => false,
        'mensaje' => 'Acceso no autorizado. Debe iniciar sesión.'
    ]);
    return;
}

if (($usuario['nombre_rol'] ?? '') !== 'Administrador') {
    http_response_code(403);
    echo json_encode([
        'estado' => false,
        'mensaje' => 'No tiene permisos para actualizar pagos.'
    ]);
    return;
}
        $datos = json_decode(file_get_contents('php://input'), true);

        if (
            !is_array($datos) ||
            !isset(
                $datos['id_cita'],
                $datos['valor'],
                $datos['fecha_pago'],
                $datos['metodo_pago'],
                $datos['estado']
            )
        ) {
            http_response_code(400);
            echo json_encode([
                'estado' => false,
                'mensaje' => 'Faltan datos obligatorios para actualizar el pago'
            ]);
            return;
        }

        $metodosPermitidos = ['Efectivo', 'Transferencia'];
        $estadosPermitidos = ['Pendiente', 'Pagado', 'Reembolsado'];

        if (
            !is_numeric($datos['id_cita']) ||
            (int) $datos['id_cita'] <= 0 ||
            !is_numeric($datos['valor']) ||
            (float) $datos['valor'] <= 0 ||
            !in_array($datos['metodo_pago'], $metodosPermitidos, true) ||
            !in_array($datos['estado'], $estadosPermitidos, true)
        ) {
            http_response_code(400);
            echo json_encode([
                'estado' => false,
                'mensaje' => 'Los datos del pago no son válidos'
            ]);
            return;
        }

        $datos['id_cita'] = (int) $datos['id_cita'];

        try {
            if ($this->pago->actualizar($id, $datos)) {
                echo json_encode([
                    'estado' => true,
                    'mensaje' => 'Pago actualizado correctamente'
              ]);
          } else {
              http_response_code(404);
              echo json_encode([
                  'estado' => false,
                  'mensaje' => 'No se encontró el pago para actualizar'
           ]);
         }

        } catch (PDOException $e) {

            error_log(
                'Error en PagoController::actualizar(): ' .
                $e->getMessage()
            );

            http_response_code(400);
            echo json_encode([
                'estado' => false,
                'mensaje' => 'No se pudo actualizar el pago. Verifique que la cita exista y no tenga otro pago registrado.'
            ]);
        }
    }

    public function eliminar(int $id): void
    {   
        $usuario = $_SESSION['usuario'] ?? null;

if (!is_array($usuario) || !isset($usuario['id_usuario'])) {
    http_response_code(401);
    echo json_encode([
        'estado' => false,
        'mensaje' => 'Acceso no autorizado. Debe iniciar sesión.'
    ]);
    return;
}

if (($usuario['nombre_rol'] ?? '') !== 'Administrador') {
    http_response_code(403);
    echo json_encode([
        'estado' => false,
        'mensaje' => 'No tiene permisos para eliminar pagos.'
    ]);
    return;
}
        if ($this->pago->eliminar($id)) {
            echo json_encode([
                'estado' => true,
                'mensaje' => 'Pago eliminado correctamente'
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'estado' => false,
                'mensaje' => 'No se encontró el pago para eliminar'
            ]);
        }
    }
}
