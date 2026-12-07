<?php

declare(strict_types=1);

final class DetalleRepositorio
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function listarSujetos(): array
    {
        return [
            'cargo' => $this->consultar('SELECT id, codigo, titulo_original AS nombre FROM cargo ORDER BY codigo, nombre, id'),
            'persona' => $this->consultar('SELECT id, codigo, nombre FROM persona ORDER BY codigo, nombre, id'),
        ];
    }

    public function buscarSujeto(string $tipo, string $id): ?array
    {
        $sql = match ($tipo) {
            'cargo' => <<<'SQL'
                SELECT c.id, c.codigo, c.titulo_original, c.idioma_titulo, c.titulo_traducido,
                       c.familia_funcional, c.nivel, c.area, s.tipo AS tipo_sede
                FROM cargo c
                LEFT JOIN sede s ON s.id = c.sede_id
                WHERE c.id = :id
                SQL,
            'persona' => 'SELECT id, codigo, nombre FROM persona WHERE id = :id',
        };

        return $this->consultar($sql, ['id' => $id])[0] ?? null;
    }

    public function listarVinculados(string $tipo, string $id): array
    {
        $sql = match ($tipo) {
            'cargo' => <<<'SQL'
                SELECT DISTINCT p.id, p.codigo, p.nombre
                FROM vinculo v JOIN persona p ON p.id = v.persona_id
                WHERE v.cargo_id = :id
                ORDER BY p.nombre, p.id
                SQL,
            'persona' => <<<'SQL'
                SELECT DISTINCT c.id, c.codigo, c.titulo_original AS nombre
                FROM vinculo v JOIN cargo c ON c.id = v.cargo_id
                WHERE v.persona_id = :id
                ORDER BY nombre, c.id
                SQL,
        };

        return $this->consultar($sql, ['id' => $id]);
    }

    private function consultar(string $sql, array $parametros = []): array
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchAll();
    }
}
