<?php

declare(strict_types=1);

final class RechazosControlador
{
    public function __construct(private readonly AfirmacionRepositorio $afirmaciones)
    {
    }

    public function atender(array $pagina): void
    {
        render('rechazos/lista', $pagina + [
            'titulo' => 'Registro de rechazos',
            'descripcion' => 'Consulta los intentos de guardado rechazados, del más reciente al más antiguo.',
            'rechazos' => $this->afirmaciones->listarRechazos(),
        ]);
    }
}
