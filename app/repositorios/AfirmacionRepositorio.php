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

    public function buscarCorregible(string $id): ?array
    {
        return $this->consultar(<<<'SQL'
            SELECT a.id, a.version, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor, a.texto_literal,
                   a.fuente_id, a.estado_evidencia, a.estado_vigencia, f.codigo, f.referencia
            FROM v_afirmacion_vigente a
            JOIN fuente f ON f.id = a.fuente_id
            WHERE a.id = :id AND a.sujeto_tipo IN ('cargo', 'persona')
            SQL, ['id' => $id])[0] ?? null;
    }

    public function buscarFuentesDeRespaldo(string $id): array
    {
        return $this->consultar(<<<'SQL'
            SELECT f.id, f.es_simulada, COALESCE(f.fuente_origen_id, f.id) AS origen_id
            FROM afirmacion_respaldo r JOIN fuente f ON f.id = r.fuente_id
            WHERE r.afirmacion_id = :id
            SQL, ['id' => $id]);
    }

    public function guardar(string $tipo, string $id, string $atributo, array $campos): void
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            INSERT INTO afirmacion (
                linaje_id, version, es_historico, sujeto_tipo, sujeto_id, atributo,
                valor, texto_literal, fuente_id, estado_evidencia, estado_vigencia
            ) VALUES (
                UUID(), 1, 0, :tipo, :sujeto_id, :atributo,
                :valor, :texto_literal, :fuente_id, :estado_evidencia, :estado_vigencia
            )
            SQL);
        $consulta->execute($campos + ['tipo' => $tipo, 'sujeto_id' => $id, 'atributo' => $atributo]);
    }

    public function corregir(string $id, array $campos, string $motivo, array $respaldos): bool
    {
        $this->pdo->beginTransaction();
        try {
            // ADR-002: bloquear la versión seleccionada antes de archivarla.
            $bloqueo = $this->pdo->prepare(<<<'SQL'
                SELECT id, linaje_id, version, sujeto_tipo, sujeto_id, atributo,
                       valor, texto_literal, fuente_id, estado_evidencia, estado_vigencia
                FROM afirmacion
                WHERE id = :id AND es_historico = 0 AND sujeto_tipo IN ('cargo', 'persona')
                FOR UPDATE
                SQL);
            $bloqueo->execute(['id' => $id]);
            $anterior = $bloqueo->fetch();
            if ($anterior === false) {
                $this->pdo->rollBack();
                return false;
            }

            $comparacion = $campos;
            foreach (['valor', 'texto_literal'] as $campo) {
                // El navegador puede enviar los saltos de línea de un textarea como CRLF.
                $comparacion[$campo] = str_replace(["\r\n", "\r"], "\n", $comparacion[$campo]);
                $anterior[$campo] = str_replace(["\r\n", "\r"], "\n", $anterior[$campo]);
            }
            if (array_diff_assoc($comparacion, $anterior) === []) {
                throw new DomainException('Cambia al menos un dato de la afirmación antes de corregirla.');
            }

            $archivar = $this->pdo->prepare('UPDATE afirmacion SET es_historico = 1 WHERE id = :id');
            $archivar->execute(['id' => $id]);

            $nueva = $this->pdo->prepare(<<<'SQL'
                INSERT INTO afirmacion (
                    linaje_id, version, es_historico, sujeto_tipo, sujeto_id, atributo,
                    valor, texto_literal, fuente_id, estado_evidencia, estado_vigencia,
                    afirmacion_anterior_id, motivo_correccion
                ) VALUES (
                    :linaje_id, :version, 0, :tipo, :sujeto_id, :atributo,
                    :valor, :texto_literal, :fuente_id, :estado_evidencia, :estado_vigencia,
                    :anterior_id, :motivo
                )
                SQL);
            $nueva->execute($campos + [
                'linaje_id' => $anterior['linaje_id'],
                'version' => (int) $anterior['version'] + 1,
                'tipo' => $anterior['sujeto_tipo'],
                'sujeto_id' => $anterior['sujeto_id'],
                'atributo' => $anterior['atributo'],
                'anterior_id' => $id,
                'motivo' => $motivo,
            ]);

            if ($respaldos !== []) {
                $nuevaId = $this->pdo->lastInsertId();
                $respaldo = $this->pdo->prepare('INSERT INTO afirmacion_respaldo (afirmacion_id, fuente_id) VALUES (?, ?)');
                foreach ($respaldos as $fuente) {
                    $respaldo->execute([$nuevaId, $fuente['id']]);
                }
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $excepcion) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $excepcion;
        }
    }

    public function registrarRechazo(string $motivo, array $intento): void
    {
        $limitado = [];
        foreach ($intento as $campo => $valor) {
            // INV-1 / ADR-001: conservar hasta 1000 caracteres Unicode por campo.
            $limitado[$campo] = preg_match('/\A.{0,1000}/us', $valor, $coincidencia)
                ? $coincidencia[0] : substr($valor, 0, 1000);
        }
        $consulta = $this->pdo->prepare(<<<'SQL'
            INSERT INTO registro_rechazo (entidad, motivo, datos_intentados, origen)
            VALUES ('afirmacion', :motivo, :datos, 'formulario')
            SQL);
        $consulta->execute([
            'motivo' => $motivo,
            'datos' => json_encode($limitado, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function listarRechazos(): array
    {
        return $this->consultar(<<<'SQL'
            SELECT entidad, motivo, datos_intentados, origen, creado_en
            FROM registro_rechazo
            ORDER BY creado_en DESC, id DESC
            SQL, []);
    }

    private function consultar(string $sql, array $parametros): array
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchAll();
    }
}
