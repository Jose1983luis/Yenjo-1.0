
<?php

class Pago
{
    private PDO $conexion;
    private string $tabla = 'pago';

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    public function obtenerTodos(): array
    {
        $sql = "SELECT
                    p.id_pago,
                    p.id_cita,
                    p.valor,
                    p.fecha_pago,
                    p.metodo_pago,
                    p.estado,
                    c.fecha,
                    c.hora,
                    s.nombre_servicio,
                    CONCAT(u.nombre, ' ', u.apellido) AS nombre_cliente
                FROM {$this->tabla} p
                INNER JOIN cita c ON c.id_cita = p.id_cita
                INNER JOIN servicio s ON s.id_servicio = c.id_servicio
                INNER JOIN usuario u ON u.id_usuario = c.id_cliente
                ORDER BY p.id_pago DESC";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute();

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorCliente(int $idCliente): array
{
    $sql = "SELECT
                p.id_pago,
                p.id_cita,
                p.valor,
                p.fecha_pago,
                p.metodo_pago,
                p.estado
            FROM {$this->tabla} p
            INNER JOIN cita c ON c.id_cita = p.id_cita
            WHERE c.id_cliente = :id_cliente
            ORDER BY p.id_pago DESC";

    $consulta = $this->conexion->prepare($sql);
    $consulta->bindValue(':id_cliente', $idCliente, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

    public function obtenerPorIdCliente(int $idPago, int $idCliente): array|false
{
    $sql = $sql = "SELECT
                p.id_pago,
                p.id_cita,
                p.valor,
                p.fecha_pago,
                p.metodo_pago,
                p.estado
            FROM {$this->tabla} p
            INNER JOIN cita c ON c.id_cita = p.id_cita
            WHERE p.id_pago = :id_pago
            AND c.id_cliente = :id_cliente";

    $consulta = $this->conexion->prepare($sql);
    $consulta->bindValue(':id_pago', $idPago, PDO::PARAM_INT);
    $consulta->bindValue(':id_cliente', $idCliente, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->fetch(PDO::FETCH_ASSOC);
}

    public function obtenerPorId(int $id): array|false
    {
        $sql = "SELECT
                    id_pago,
                    id_cita,
                    valor,
                    fecha_pago,
                    metodo_pago,
                    estado
                FROM {$this->tabla}
                WHERE id_pago = :id";
        $consulta = $this->conexion->prepare($sql);
        $consulta->bindValue(':id', $id, PDO::PARAM_INT);
        $consulta->execute();

        return $consulta->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene una cita perteneciente a un cliente
     * junto con el precio y nombre del servicio.
     *
     * @return array|false
     */
    public function obtenerCitaParaPago(
        int $idCita,
        int $idCliente
    ): array|false {

        $sql = "SELECT
                    c.id_cita,
                    c.id_cliente,
                    c.estado AS estado_cita,
                    s.id_servicio,
                    s.nombre_servicio,
                    s.precio
                FROM cita c
                INNER JOIN servicio s
                    ON s.id_servicio = c.id_servicio
                WHERE c.id_cita = :id_cita
                AND c.id_cliente = :id_cliente
                AND s.estado = 'Activo'";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id_cita' => $idCita,
            ':id_cliente' => $idCliente
        ]);

        return $consulta->fetch(PDO::FETCH_ASSOC);
    }

    public function crear(array $datos): bool
    {
        $sql = "INSERT INTO {$this->tabla}
                (id_cita, valor, fecha_pago, metodo_pago, estado)
                VALUES
                (:id_cita, :valor, :fecha_pago, :metodo_pago, :estado)";

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id_cita' => $datos['id_cita'],
            ':valor' => $datos['valor'],
            ':fecha_pago' => $datos['fecha_pago'],
            ':metodo_pago' => $datos['metodo_pago'],
            ':estado' => $datos['estado'] ?? 'Pendiente'
        ]);
    }

    public function actualizar(int $id, array $datos): bool
{
    $sql = "UPDATE {$this->tabla}
            SET id_cita = :id_cita,
                valor = :valor,
                fecha_pago = :fecha_pago,
                metodo_pago = :metodo_pago,
                estado = :estado
            WHERE id_pago = :id";

    $consulta = $this->conexion->prepare($sql);

    $consulta->execute([
        ':id_cita' => $datos['id_cita'],
        ':valor' => $datos['valor'],
        ':fecha_pago' => $datos['fecha_pago'],
        ':metodo_pago' => $datos['metodo_pago'],
        ':estado' => $datos['estado'],
        ':id' => $id
    ]);

    return $consulta->rowCount() > 0;
}

    public function eliminar(int $id): bool
{
    $sql = "DELETE FROM {$this->tabla} WHERE id_pago = :id";
    $consulta = $this->conexion->prepare($sql);
    $consulta->bindValue(':id', $id, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->rowCount() > 0;
}
}
