<?php

declare(strict_types=1);

final class DetalleControlador
{
    private const TIPOS = ['cargo' => 'Cargos', 'persona' => 'Personas'];

    public function __construct(
        private readonly DetalleRepositorio $detalle,
        private readonly AfirmacionRepositorio $afirmaciones,
    ) {
    }

    public function atender(array $pagina, array $consulta): void
    {
        $pagina += ['titulo' => 'Detalle con evidencia', 'descripcion' => 'Elija un cargo o una persona para ver su evidencia'];
        $desdeSelector = !isset($consulta['tipo']) && !isset($consulta['id']);
        $seleccion = $consulta['sujeto'] ?? '';
        $sujeto = null;
        $tipo = null;
        $error = null;
        $grupos = [];
        $linajes = [];
        $respaldos = [];
        $vinculados = [];

        if (!$desdeSelector || $seleccion !== '') {
            [$tipo, $id] = $desdeSelector
                ? $this->separarSeleccion($seleccion)
                : [$consulta['tipo'] ?? null, $consulta['id'] ?? null];

            $id = $this->validarId($id);
            if (!is_string($tipo) || !isset(self::TIPOS[$tipo]) || $id === null) {
                $error = 'Selección inválida. El tipo debe ser cargo o persona y el identificador debe ser numérico y positivo.';
            } else {
                $sujeto = $this->detalle->buscarSujeto($tipo, $id);
                if ($sujeto === null) {
                    $error = 'El cargo o la persona solicitados no existen.';
                } elseif ($desdeSelector) {
                    header('Location: ' . url('detalle', ['tipo' => $tipo, 'id' => $id]), true, 303);
                    return;
                } else {
                    foreach ($this->afirmaciones->buscarVigentes($tipo, $id) as $afirmacion) {
                        $grupos[$afirmacion['atributo']][] = $afirmacion;
                    }
                    foreach ($this->afirmaciones->listarLinajes($tipo, $id) as $linajeId) {
                        $linajes[] = $this->afirmaciones->buscarPorLinaje($linajeId);
                    }
                    $respaldos = $this->afirmaciones->buscarRespaldosVigentes($tipo, $id);
                    $vinculados = $this->detalle->listarVinculados($tipo, $id);
                    $pagina['descripcion'] = 'Consulte las fuentes, las fechas y las versiones de cada afirmación.';
                }
            }
        }

        if ($error !== null) {
            http_response_code(404);
        }
        $aviso = null;
        if ($sujeto !== null && ($_SESSION['evidencias_aviso']['sujeto'] ?? null) === $tipo . ':' . $sujeto['id']) {
            $aviso = $_SESSION['evidencias_aviso']['mensaje'];
            unset($_SESSION['evidencias_aviso']);
        }
        render('detalle/ficha', $pagina + [
            'tipos' => self::TIPOS,
            'opciones' => $this->detalle->listarSujetos(),
            'tipo' => $tipo,
            'sujeto' => $sujeto,
            'error' => $error,
            'aviso' => $aviso,
            'grupos' => $grupos,
            'linajes' => $linajes,
            'respaldos' => $respaldos,
            'vinculados' => $vinculados,
        ]);
    }

    private function separarSeleccion(mixed $seleccion): array
    {
        return is_string($seleccion) ? array_pad(explode(':', $seleccion, 2), 2, null) : [null, null];
    }

    private function validarId(mixed $id): ?string
    {
        if (!is_string($id) || !preg_match('/^[0-9]+$/D', $id)) {
            return null;
        }
        $id = ltrim($id, '0');
        if ($id === '' || strlen($id) > 20 || (strlen($id) === 20 && strcmp($id, '18446744073709551615') > 0)) {
            return null;
        }

        return $id;
    }
}
