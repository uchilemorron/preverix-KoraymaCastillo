<?php

declare(strict_types=1);

final class CeldaMatrizRepositorio
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function listar(): array
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            SELECT familia_funcional, nivel, aplica, prioridad, orden_critico, estado_investigacion
            FROM celda_matriz
            SQL);
        $consulta->execute();

        $matriz = [];
        foreach ($consulta->fetchAll() as $celda) {
            $matriz[$celda['familia_funcional']][$celda['nivel']] = $celda;
        }

        return $matriz;
    }
}
