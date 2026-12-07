<?php

declare(strict_types=1);

final class ExpedienteRepositorio
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function listarHastaDos(): array
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            SELECT e.id, e.pais, e.sector, e.oferta, e.relacion_actual, e.ruta, e.objetivo,
                   e.profundidad, e.modo, e.formato_reporte, e.estado_r00, e.areas_interes,
                   e.hitos, e.idiomas, e.fecha_cierre, o.id AS organizacion_id, o.razon_social
            FROM expediente e
            INNER JOIN organizacion o ON o.id = e.organizacion_id
            ORDER BY e.id
            LIMIT 2
            SQL);
        $consulta->execute();

        return $consulta->fetchAll();
    }

    public function buscarAlias(string $organizacionId): array
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            SELECT alias, idioma
            FROM organizacion_alias
            WHERE organizacion_id = :organizacion_id
            ORDER BY idioma, id
            SQL);
        $consulta->execute(['organizacion_id' => $organizacionId]);

        return $consulta->fetchAll();
    }

    public function listarClientes(): array
    {
        $consulta = $this->pdo->prepare('SELECT id, razon_social FROM organizacion ORDER BY razon_social, id');
        $consulta->execute();

        return $consulta->fetchAll();
    }

    public function existeCliente(string $id): bool
    {
        $consulta = $this->pdo->prepare('SELECT id FROM organizacion WHERE id = :id');
        $consulta->execute(['id' => $id]);

        return (string) $consulta->fetchColumn() === $id;
    }

    public function crear(string $organizacionId, array $campos): bool
    {
        // R-09.4: serializar la creación por base, incluso para clientes distintos.
        $bloqueo = $this->pdo->prepare("SELECT GET_LOCK(SHA2(CONCAT(DATABASE(), ':expediente'), 256), 5)");
        $bloqueo->execute();
        if ((int) $bloqueo->fetchColumn() !== 1) {
            throw new RuntimeException('No se pudo obtener el bloqueo para crear el expediente.');
        }

        try {
            $existente = $this->pdo->prepare('SELECT id FROM expediente LIMIT 1');
            $existente->execute();
            if ($existente->fetchColumn() !== false) {
                return false;
            }

            $consulta = $this->pdo->prepare(<<<'SQL'
                INSERT INTO expediente (
                    organizacion_id, pais, sector, oferta, relacion_actual, ruta, objetivo,
                    profundidad, modo, formato_reporte, estado_r00, areas_interes, hitos, idiomas
                ) VALUES (
                    :organizacion_id, :pais, :sector, :oferta, :relacion_actual, :ruta, :objetivo,
                    :profundidad, :modo, :formato_reporte, 'en_curso', :areas_interes, :hitos, :idiomas
                )
                SQL);
            $consulta->execute($campos + ['organizacion_id' => $organizacionId]);

            return true;
        } finally {
            $liberar = $this->pdo->prepare("SELECT RELEASE_LOCK(SHA2(CONCAT(DATABASE(), ':expediente'), 256))");
            $liberar->execute();
        }
    }

    public function guardar(string $id, array $campos): void
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            UPDATE expediente
            SET pais = :pais, sector = :sector, oferta = :oferta, relacion_actual = :relacion_actual,
                ruta = :ruta, objetivo = :objetivo, profundidad = :profundidad, modo = :modo,
                formato_reporte = :formato_reporte, areas_interes = :areas_interes, hitos = :hitos,
                idiomas = :idiomas
            WHERE id = :id
            SQL);
        $consulta->execute($campos + ['id' => $id]);
    }
}
