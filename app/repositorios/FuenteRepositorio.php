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
            SELECT id, codigo, es_simulada, es_oficial_cliente, seccion, fecha_dato
            FROM fuente
            ORDER BY es_oficial_cliente DESC, codigo, id
            SQL);
        $consulta->execute();

        return $consulta->fetchAll();
    }

    public function buscarPorId(string $id): ?array
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            SELECT id, es_simulada, es_oficial_cliente, tipo, tipo_origen, fecha_dato, fecha_consulta
            FROM fuente
            WHERE id = :id
            SQL);
        $consulta->execute(['id' => $id]);
        $fuente = $consulta->fetch();

        return $fuente === false ? null : $fuente;
    }

    /** Dos republicaciones de una misma nota cuentan como un solo origen, incluso en cadena. */
    public function origenOriginal(string $id): ?string
    {
        $consulta = $this->pdo->prepare('SELECT fuente_origen_id FROM fuente WHERE id = ?');
        $visitadas = [];
        while (!isset($visitadas[$id])) {
            $visitadas[$id] = true;
            $consulta->execute([$id]);
            $fila = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$fila) {
                return null;
            }
            if ($fila['fuente_origen_id'] === null) {
                return $id;
            }
            $id = (string)$fila['fuente_origen_id'];
        }
        return null;
    }
}
