<?php

declare(strict_types=1);

final class InicioRepositorio
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function contar(): array
    {
        $consulta = $this->pdo->prepare(<<<'SQL'
            SELECT
                (SELECT COUNT(*) FROM organizacion) AS organizaciones,
                (SELECT COUNT(*) FROM expediente) AS expedientes,
                (SELECT COUNT(*) FROM cargo) AS cargos,
                (SELECT COUNT(*) FROM persona) AS personas,
                (SELECT COUNT(*) FROM vinculo) AS vinculos,
                (SELECT COUNT(*) FROM fuente) AS fuentes,
                (SELECT COUNT(*) FROM afirmacion) AS afirmaciones,
                (SELECT COUNT(*) FROM celda_matriz) AS celdas,
                (SELECT COUNT(*) FROM accion) AS acciones,
                (SELECT COUNT(*) FROM registro_rechazo) AS rechazos
            SQL);
        $consulta->execute();

        return $consulta->fetch();
    }
}
