<?php

declare(strict_types=1);

final class AfirmacionRepositorio
{
    private const CAMPOS_AFIRMACION = <<<'SQL'
        SELECT a.id, a.version, a.es_historico, a.atributo, a.valor, a.texto_literal,
               a.estado_evidencia, a.estado_vigencia, a.motivo_correccion,
               f.referencia, f.codigo, f.autor, f.seccion, f.es_oficial_cliente,
               f.fecha_dato, f.fecha_consulta
        SQL;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function buscarVigentes(string $tipo, string $id): array
    {
        return $this->consultar(self::CAMPOS_AFIRMACION . "\n" . <<<'SQL'
            FROM v_afirmacion_vigente a
            JOIN fuente f ON f.id = a.fuente_id
            WHERE a.sujeto_tipo = :tipo AND a.sujeto_id = :id
            ORDER BY a.atributo, a.id
            SQL, ['tipo' => $tipo, 'id' => $id]);
    }

    public function listarLinajes(string $tipo, string $id): array
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            SELECT linaje_id
            FROM afirmacion
            WHERE sujeto_tipo = :tipo AND sujeto_id = :id
            GROUP BY linaje_id
            ORDER BY MIN(id)
            SQL);
        $consulta->execute(['tipo' => $tipo, 'id' => $id]);

        return $consulta->fetchAll(PDO::FETCH_COLUMN);
    }

    public function buscarPorLinaje(string $linajeId): array
    {
        return $this->consultar(self::CAMPOS_AFIRMACION . "\n" . <<<'SQL'
            FROM afirmacion a
            JOIN fuente f ON f.id = a.fuente_id
            WHERE a.linaje_id = :linaje_id
            ORDER BY a.version ASC
            SQL, ['linaje_id' => $linajeId]);
    }

    public function buscarRespaldosVigentes(string $tipo, string $id): array
    {
        $fuentes = $this->consultar(<<<'SQL'
            SELECT r.afirmacion_id, f.referencia, f.codigo, f.autor, f.seccion, f.es_oficial_cliente,
                   f.fecha_dato, f.fecha_consulta
            FROM v_afirmacion_vigente a
            JOIN afirmacion_respaldo r ON r.afirmacion_id = a.id
            JOIN fuente f ON f.id = r.fuente_id
            WHERE a.sujeto_tipo = :tipo AND a.sujeto_id = :id
            ORDER BY r.id
            SQL, ['tipo' => $tipo, 'id' => $id]);

        $respaldos = [];
        foreach ($fuentes as $fuente) {
            $respaldos[$fuente['afirmacion_id']][] = $fuente;
        }

        return $respaldos;
    }

    private function consultar(string $sql, array $parametros): array
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchAll();
    }
}
