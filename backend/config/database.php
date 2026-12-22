
<?php

// Cargar dependencias de Composer.
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Dotenv\Dotenv;

// Cargar variables de entorno desde la raíz del proyecto.
$rutaProyecto = dirname(__DIR__, 2);

$dotenv = Dotenv::createImmutable($rutaProyecto);
$dotenv->safeLoad();

// Obtener configuración de la base de datos.
$host = $_ENV['DB_HOST'] ?? 'localhost';
$puerto = $_ENV['DB_PORT'] ?? '3307';
$dbname = $_ENV['DB_NAME'] ?? '';
$username = $_ENV['DB_USERNAME'] ?? '';
$password = $_ENV['DB_PASSWORD'] ?? '';

// Verificar configuración obligatoria.
if ($dbname === '' || $username === '') {
    error_log('Configuración de base de datos incompleta.');
    throw new RuntimeException(
        'No fue posible establecer la conexión con la base de datos.'
    );
}

try {
    $conexion = new PDO(
        "mysql:host=$host;port=$puerto;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $conexion->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {

    // Registrar el detalle técnico únicamente en el log del servidor.
    error_log('Error de conexión MySQL: ' . $e->getMessage());

    throw new RuntimeException(
        'No fue posible establecer la conexión con la base de datos.'
    );
}
