<?php

require_once __DIR__ . '/../config/error_handler.php';

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../controllers/AutenticacionController.php';
require_once __DIR__ . '/../middleware/AutenticacionMiddleware.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/ServicioController.php';
require_once __DIR__ . '/../controllers/DisponibilidadController.php';
require_once __DIR__ . '/../controllers/CitaController.php';
require_once __DIR__ . '/../controllers/PagoController.php';
require_once __DIR__ . '/../controllers/DashboardController.php';
require_once __DIR__ . '/../controllers/PerfilController.php';
require_once __DIR__ . '/../controllers/ContactoController.php';
require_once __DIR__ . '/../middleware/RateLimitMiddleware.php';

$metodo = $_SERVER['REQUEST_METHOD'];
$recurso = $_GET['recurso'] ?? null;

// Protección del módulo Usuarios
// El registro público se separará de la administración.
if (
    $recurso === 'usuarios' &&
    !($metodo === 'POST' && !isset($_GET['id']))
) {
    if (!AutenticacionMiddleware::verificarRol(['Administrador'])) {
        exit;
    }
}

/**
 * Protección de las operaciones administrativas de Servicios.
 * La consulta GET permanece disponible públicamente.
 */
if (
    $recurso === 'servicios' &&
    in_array($metodo, ['POST', 'PUT', 'DELETE'], true)
) {
    if (!AutenticacionMiddleware::verificarRol(['Administrador'])) {
        exit;
    }
}

if (
    $recurso === 'disponibilidad' &&
    in_array($metodo, ['POST', 'PUT', 'DELETE'], true)
) {
    if (!AutenticacionMiddleware::verificarRol(['Administrador', 'Estilista'])) {
        exit;
    }
}

// Protección de sesión para consultar disponibilidad por estilista y día.
if (
    $recurso === 'disponibilidad' &&
    $metodo === 'GET' &&
    isset($_GET['id_estilista'], $_GET['dia_semana'])
) {
    if (!AutenticacionMiddleware::verificarSesion()) {
        exit;
    }
}

/**
 * Protección de sesión para todas las operaciones de Citas.
 * Los permisos específicos se validarán en CitaController.
 */
if ($recurso === 'citas') {
    if (!AutenticacionMiddleware::verificarSesion()) {
        exit;
    }
}

// Protección del módulo Pagos.
if ($recurso === 'pagos') {
    if (!AutenticacionMiddleware::verificarSesion()) {
        exit;
    }

    $rolPago = $_SESSION['usuario']['nombre_rol'] ?? '';

    if ($rolPago === 'Administrador') {
        // El Administrador puede realizar todas las operaciones.
    } elseif (
        $rolPago === 'Cliente' &&
        in_array($metodo, ['GET', 'POST'], true)
    ) {
        // El Cliente puede consultar pagos y registrar
        // pagos pendientes de sus propias citas.
    } else {
        http_response_code(403);
        echo json_encode([
            'estado' => false,
            'mensaje' => 'No tiene permisos para realizar esta operación.'
        ]);
        exit;
    }
}

// Protección del módulo Perfil.
if ($recurso === 'perfil') {
    if (!AutenticacionMiddleware::verificarSesion()) {
        exit;
    }
}

if ($metodo === 'GET' && $recurso === 'estilistas') {
    $controller = new UsuarioController($conexion);
    $controller->obtenerEstilistasActivos();
}
elseif ($metodo === 'GET' && $recurso === 'usuarios') {
    $controller = new UsuarioController($conexion);
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $controller->obtenerPorId($id);
    } else {
        $controller->obtenerTodos();
    }
} elseif ($metodo === 'POST' && $recurso === 'usuarios') {
    $controller = new UsuarioController($conexion);
    $controller->crear();
} elseif ($metodo === 'PUT' && $recurso === 'usuarios') {
    $controller = new UsuarioController($conexion);
    $controller->actualizar((int) $_GET['id']);
} elseif ($metodo === 'DELETE' && $recurso === 'usuarios') {
    $controller = new UsuarioController($conexion);
    $controller->eliminar((int) $_GET['id']);

} elseif ($metodo === 'GET' && $recurso === 'servicios') {
    $controller = new ServicioController($conexion);
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $controller->obtenerPorId($id);
    } else {
        $controller->obtenerTodos();
    }
} elseif ($metodo === 'POST' && $recurso === 'servicios') {
    $controller = new ServicioController($conexion);
    $controller->crear();
} elseif ($metodo === 'PUT' && $recurso === 'servicios') {
    $controller = new ServicioController($conexion);
    $controller->actualizar((int) $_GET['id']);
} elseif ($metodo === 'DELETE' && $recurso === 'servicios') {
    $controller = new ServicioController($conexion);
    $controller->eliminar((int) $_GET['id']);

} elseif (
    $metodo === 'GET' &&
    $recurso === 'disponibilidad' &&
    isset($_GET['id_estilista'], $_GET['dia_semana'])
) {
    $controller = new DisponibilidadController($conexion);
    $controller->obtenerPorEstilistaYDia();
} elseif ($metodo === 'GET' && $recurso === 'disponibilidad') {
    $controller = new DisponibilidadController($conexion);
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $controller->obtenerPorId($id);
    } else {
        $controller->obtenerTodos();
    }
} elseif ($metodo === 'POST' && $recurso === 'disponibilidad') {
    $controller = new DisponibilidadController($conexion);
    $controller->crear();
} elseif ($metodo === 'PUT' && $recurso === 'disponibilidad') {
    $controller = new DisponibilidadController($conexion);
    $controller->actualizar((int) $_GET['id']);
} elseif ($metodo === 'DELETE' && $recurso === 'disponibilidad') {
    $controller = new DisponibilidadController($conexion);
    $controller->eliminar((int) $_GET['id']);

    } elseif (
    $metodo === 'GET' &&
    $recurso === 'citas' &&
    ($_GET['accion'] ?? '') === 'horarios'
) {
    $controller = new CitaController($conexion);
    $controller->obtenerHorariosDisponibles();
    } elseif ($metodo === 'GET' && $recurso === 'citas') {
    $controller = new CitaController($conexion);
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $controller->obtenerPorId($id);
    } else {
        $controller->obtenerTodos();
    }

} elseif (
    $metodo === 'POST' &&
    $recurso === 'citas' &&
    isset($_GET['accion']) &&
    $_GET['accion'] === 'cancelar' &&
    isset($_GET['id'])
) {
    $controller = new CitaController($conexion);
    $controller->cancelar((int) $_GET['id']);

} elseif ($metodo === 'POST' && $recurso === 'citas') {
    $controller = new CitaController($conexion);
    $controller->crear();
} elseif ($metodo === 'PUT' && $recurso === 'citas') {
    $controller = new CitaController($conexion);
    $controller->actualizar((int) $_GET['id']);

} elseif ($metodo === 'DELETE' && $recurso === 'citas') {
    $controller = new CitaController($conexion);
    $controller->eliminar((int) $_GET['id']);

} elseif ($metodo === 'GET' && $recurso === 'pagos') {
    $controller = new PagoController($conexion);
    if (isset($_GET['id'])) {
        $controller->obtenerPorId((int) $_GET['id']);
    } else {
        $controller->obtenerTodos();
    }
} elseif ($metodo === 'POST' && $recurso === 'pagos') {
    $controller = new PagoController($conexion);
    $controller->crear();
} elseif ($metodo === 'PUT' && $recurso === 'pagos') {
    $controller = new PagoController($conexion);
    $controller->actualizar((int) $_GET['id']);
} elseif ($metodo === 'DELETE' && $recurso === 'pagos') {
    $controller = new PagoController($conexion);
    $controller->eliminar((int) $_GET['id']);

} elseif ($metodo === 'POST' && $recurso === 'auth' && ($_GET['accion'] ?? '') === 'login') {
    $controller = new AutenticacionController($conexion);
    $controller->iniciarSesion();
} elseif (
    $metodo === 'POST' &&
    $recurso === 'auth' &&
    ($_GET['accion'] ?? '') === 'logout') {
    $controller = new AutenticacionController($conexion);
    $controller->cerrarSesion();
} elseif ($metodo === 'GET' && $recurso === 'dashboard') {
    $controller = new DashboardController($conexion);
    $controller->obtenerResumen();

    } elseif ($metodo === 'GET' && $recurso === 'perfil') {
    $controller = new PerfilController($conexion);
    $controller->obtenerPerfil();

    } elseif ($metodo === 'PUT' && $recurso === 'perfil') {
    $controller = new PerfilController($conexion);
    $controller->actualizarPerfil();

    } elseif ($metodo === 'POST' && $recurso === 'contacto') {

    if (!RateLimitMiddleware::verificar()) {
        exit;
    }

    $controller = new ContactoController();
    $controller->enviarMensaje();
    }

    else {
    echo json_encode([
        'mensaje' => 'API REST de YENJO 1.0 funcionando correctamente'
    ]);
}