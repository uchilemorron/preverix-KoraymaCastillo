<?php

declare(strict_types=1);

final class DirectorioRepositorio
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function listarOrganizaciones(): array
    {
        return $this->consultar('SELECT id, razon_social FROM organizacion ORDER BY razon_social, id');
    }

    public function listarCargos(array $filtros): array
    {
        [$condiciones, $parametros] = $this->condicionesCargo($filtros);
        if ($filtros['brechas']) {
            $condiciones[] = 'NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id)';
        }

        $sql = <<<'SQL'
            SELECT c.id, c.codigo, c.titulo_original, c.idioma_titulo, c.titulo_traducido,
                   c.familia_funcional, c.nivel, c.area, s.tipo AS tipo_sede
            FROM cargo c
            LEFT JOIN sede s ON s.id = c.sede_id
            SQL;

        return $this->consultar($sql . $this->clausulaWhere($condiciones) . ' ORDER BY c.titulo_original, c.id', $parametros);
    }

    public function listarPersonas(array $filtros): array
    {
        [$condicionesCargo, $parametros] = $this->condicionesCargo($filtros);
        $condiciones = [];
        if ($filtros['brechas']) {
            $condiciones[] = 'NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.persona_id = p.id AND v.cargo_id IS NOT NULL)';
        }
        if ($condicionesCargo !== []) {
            $condiciones[] = 'EXISTS (SELECT 1 FROM vinculo v JOIN cargo c ON c.id = v.cargo_id '
                . 'WHERE v.persona_id = p.id AND ' . implode(' AND ', $condicionesCargo) . ')';
        }

        return $this->consultar('SELECT p.id, p.codigo, p.nombre FROM persona p'
            . $this->clausulaWhere($condiciones) . ' ORDER BY p.nombre, p.id', $parametros);
    }

    public function listarVinculosConCargo(): array
    {
        return $this->consultar(<<<'SQL'
            SELECT DISTINCT c.id AS cargo_id, c.titulo_original AS titulo, p.id AS persona_id, p.nombre
            FROM vinculo v
            JOIN cargo c ON c.id = v.cargo_id
            JOIN persona p ON p.id = v.persona_id
            ORDER BY p.nombre, c.titulo_original, p.id, c.id
            SQL);
    }

    public function listarAfirmaciones(array $estados, array $vigencias): array
    {
        $condiciones = [<<<'SQL'
            (a.sujeto_tipo IN ('cargo', 'persona') OR (
                a.sujeto_tipo = 'organizacion'
                AND a.estado_evidencia = 'confirmado_cliente' AND f.es_oficial_cliente = 1
            ))
            SQL];
        $parametros = [];
        foreach (['a.estado_evidencia' => $estados, 'a.estado_vigencia' => $vigencias] as $columna => $valores) {
            if ($valores !== []) {
                $marcadores = implode(', ', array_fill(0, count($valores), '?'));
                $condiciones[] = "$columna IN ($marcadores)";
                array_push($parametros, ...$valores);
            }
        }

        $sql = <<<'SQL'
            SELECT a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor, a.estado_evidencia, a.estado_vigencia,
                   f.referencia AS fuente_referencia, f.codigo AS fuente_codigo
            FROM v_afirmacion_vigente a
            JOIN fuente f ON f.id = a.fuente_id
            SQL;

        return $this->consultar($sql . $this->clausulaWhere($condiciones) . ' ORDER BY a.atributo, a.id', $parametros);
    }

    public function listarAutoridadDeCompra(): array
    {
        return $this->consultar(<<<'SQL'
            SELECT a.sujeto_id, a.valor, a.estado_evidencia
            FROM v_afirmacion_vigente a
            JOIN fuente f ON f.id = a.fuente_id
            WHERE a.sujeto_tipo = 'cargo' AND a.atributo = 'autoridad_compra' AND a.estado_vigencia = 'vigente'
            ORDER BY a.id
            SQL);
    }

    private function condicionesCargo(array $filtros): array
    {
        $condiciones = [];
        $parametros = [];
        foreach (['familia' => 'c.familia_funcional', 'nivel' => 'c.nivel'] as $filtro => $columna) {
            if ($filtros[$filtro] !== '') {
                $condiciones[] = "$columna = ?";
                $parametros[] = $filtros[$filtro];
            }
        }

        return [$condiciones, $parametros];
    }

    private function clausulaWhere(array $condiciones): string
    {
        return $condiciones === [] ? '' : ' WHERE ' . implode(' AND ', $condiciones);
    }

    private function consultar(string $sql, array $parametros = []): array
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchAll();
    }
}
