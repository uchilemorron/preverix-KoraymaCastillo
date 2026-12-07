<?php

declare(strict_types=1);

final class FuenteRepositorio
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function listar(): array
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            SELECT id, codigo, es_oficial_cliente, seccion, fecha_dato
            FROM fuente
            ORDER BY es_oficial_cliente DESC, codigo, id
            SQL);
        $consulta->execute();

        return $consulta->fetchAll();
    }

    public function buscarPorId(string $id): ?array
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            SELECT id, es_simulada, es_oficial_cliente, tipo, fecha_dato, fecha_consulta,
                   COALESCE(fuente_origen_id, id) AS origen_id
            FROM fuente
            WHERE id = :id
            SQL);
        $consulta->execute(['id' => $id]);
        $fuente = $consulta->fetch();

        return $fuente === false ? null : $fuente;
    }
}
