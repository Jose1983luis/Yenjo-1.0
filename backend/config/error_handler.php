
<?php

set_exception_handler(function (Throwable $exception): void {

    // Registrar el error real en el log del servidor.
    error_log(
        'Error no controlado en API YENJO 1.0: ' .
        $exception->getMessage() .
        ' | Archivo: ' . $exception->getFile() .
        ' | Línea: ' . $exception->getLine()
    );

    // Responder sin exponer información interna.
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }

    echo json_encode([
        'estado' => false,
        'mensaje' => 'Ha ocurrido un error interno en el servidor.'
    ]);
});
