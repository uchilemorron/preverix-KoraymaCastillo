<?php

declare(strict_types=1);

final class EvidenciasControlador
{
    private const CAMPOS = ['valor', 'texto_literal', 'fuente_id', 'estado_evidencia', 'estado_vigencia'];

    public function __construct(
        private readonly DetalleRepositorio $detalle,
        private readonly FuenteRepositorio $fuentes,
        private readonly AfirmacionRepositorio $afirmaciones,
        private readonly ValidadorAfirmacion $validador,
        private readonly ValidadorEstadoEvidencia $estados,
    ) {
    }

    public function atender(array $pagina, array $consulta, ?array $entrada): void
    {
        $corrigiendo = array_key_exists('corregir', $consulta);
        $anterior = null;
        $sujeto = null;
        $errores = [];
        if ($corrigiendo) {
            $id = $this->identificador($consulta['corregir']);
            $anterior = $id === null ? null : $this->afirmaciones->buscarCorregible($id);
            if ($anterior !== null) {
                $sujeto = $this->detalle->buscarSujeto($anterior['sujeto_tipo'], (string) $anterior['sujeto_id']);
            }
            if ($sujeto === null) {
                $this->responderNoCorregible($pagina);
                return;
            }
        }

        if ($entrada === null) {
            $valores = $anterior === null ? [] : array_intersect_key($anterior, array_flip(self::CAMPOS));
            if (!$corrigiendo) {
                [$tipo, $id] = $this->separarSujeto($consulta['sujeto'] ?? null);
                if ($id !== null && $this->detalle->buscarSujeto($tipo, $id) !== null) {
                    $valores['sujeto'] = "$tipo:$id";
                }
            }
        } else {
            $valores = [];
            $claves = [...self::CAMPOS, ...($corrigiendo ? ['motivo_correccion'] : ['sujeto', 'atributo'])];
            foreach ($claves as $clave) {
                $valores[$clave] = is_string($entrada[$clave] ?? null) ? $entrada[$clave] : '';
            }

            if ($anterior === null) {
                [$tipo, $id] = $this->separarSujeto($valores['sujeto']);
                $sujeto = $id === null ? null : $this->detalle->buscarSujeto($tipo, $id);
                if ($sujeto === null) {
                    $errores['sujeto'] = 'Selecciona un cargo o una persona que exista.';
                }
            } else {
                $tipo = $anterior['sujeto_tipo'];
                $id = (string) $anterior['sujeto_id'];
            }

            $datosIntentados = $anterior === null ? $valores : $valores + ['corregir' => (string) $anterior['id'], 'sujeto' => "$tipo:$id"];
            $idFuente = $this->identificador($valores['fuente_id']);
            $fuente = $this->validador->validarFuente($idFuente, $datosIntentados);
            if ($fuente === null) {
                $errores['fuente_id'] = ValidadorAfirmacion::SIN_FUENTE;
            } elseif ($sujeto !== null) {
                $errorProcedencia = $this->validador->validarProcedencia($sujeto, $fuente);
                if ($errorProcedencia !== null) {
                    $errores['fuente_id'] = $errorProcedencia;
                }
            }

            $respaldos = $fuente !== null && $anterior !== null && $anterior['valor'] === $valores['valor']
                ? $this->respaldosAplicables($anterior, $fuente, $sujeto) : [];
            $campoTexto = $corrigiendo ? 'motivo_correccion' : 'atributo';
            $normalizados = $valores;
            $normalizados[$campoTexto] = preg_replace('/^[\p{Z}\s]+|[\p{Z}\s]+$/u', '', $valores[$campoTexto]) ?? '';
            // R-06.4: sin fecha del dato, la vigencia efectiva es siempre pendiente.
            if ($fuente !== null && $fuente['fecha_dato'] === null) {
                $normalizados['estado_vigencia'] = $valores['estado_vigencia'] = 'pendiente';
            }
            $errores += $this->validador->validarContenido($normalizados, $corrigiendo);
            if ($fuente !== null && $normalizados['estado_evidencia'] === 'corroborado_independiente') {
                $fuente['origen_id'] = $this->fuentes->origenOriginal((string)$fuente['id']);
                foreach ($respaldos as $i => $respaldo) {
                    $respaldos[$i]['origen_id'] = $this->fuentes->origenOriginal((string)$respaldo['id']);
                }
            }
            $errores += $this->estados->validar($normalizados['estado_evidencia'], $normalizados['estado_vigencia'], $fuente, $respaldos);
            if ($normalizados['estado_evidencia'] === 'confirmado_cliente'
                && !empty($fuente['es_simulada']) && !str_starts_with($sujeto['codigo'] ?? '', 'DEMO-')) {
                $errores['estado_evidencia'] = 'Una confirmación simulada solo puede aplicarse a un sujeto DEMO.';
            }

            if ($errores === []) {
                $campos = array_intersect_key($normalizados, array_flip(self::CAMPOS));
                $campos['fuente_id'] = $idFuente;
                try {
                    if ($anterior === null) {
                        $this->afirmaciones->guardar($tipo, $id, $normalizados['atributo'], $campos);
                    } elseif (!$this->afirmaciones->corregir((string) $anterior['id'], $campos, $normalizados['motivo_correccion'], $respaldos)) {
                        $this->responderNoCorregible($pagina);
                        return;
                    }

                    $_SESSION['evidencias_aviso'] = [
                        'sujeto' => "$tipo:$id",
                        'mensaje' => $corrigiendo ? 'Corrección guardada.' : 'Afirmación guardada.',
                    ];
                    header('Location: ' . url('detalle', ['tipo' => $tipo, 'id' => $id]), true, 303);
                    return;
                } catch (DomainException $excepcion) {
                    $errores['envio'] = $excepcion->getMessage();
                } catch (PDOException $excepcion) {
                    if ($this->validador->validarFuente($idFuente, $datosIntentados) === null) {
                        $errores['fuente_id'] = ValidadorAfirmacion::SIN_FUENTE;
                    } else {
                        $errores['envio'] = 'La base de datos rechazó la afirmación. Revisa los campos y la fuente antes de volver a intentarlo.';
                    }
                }
            }
            http_response_code(422);
        }

        render($corrigiendo ? 'evidencias/formulario_correccion' : 'evidencias/formulario_afirmacion', $pagina + [
            'titulo' => $corrigiendo ? 'Corregir afirmación' : 'Registrar afirmación',
            'descripcion' => $corrigiendo ? 'Guarda una nueva versión y conserva la evidencia anterior.' : 'Registra un dato de un cargo o una persona con su fuente.',
            'anterior' => $anterior,
            'sujeto' => $sujeto,
            'opciones' => $corrigiendo ? [] : $this->detalle->listarSujetos(),
            'fuentes' => $this->fuentes->listar(),
            'valores' => $valores,
            'errores' => $errores,
        ]);
    }

    private function respaldosAplicables(array $anterior, array $fuente, array $sujeto): array
    {
        $simulado = str_starts_with($sujeto['codigo'] ?? '', 'DEMO-');
        return array_values(array_filter(
            $this->afirmaciones->buscarFuentesDeRespaldo((string) $anterior['id']),
            static fn(array $respaldo): bool => (string) $respaldo['id'] !== (string) $fuente['id']
                && (!$simulado || (int) $respaldo['es_simulada'] === 1),
        ));
    }

    private function separarSujeto(mixed $seleccion): array
    {
        [$tipo, $id] = is_string($seleccion) ? array_pad(explode(':', $seleccion, 2), 2, null) : [null, null];
        return in_array($tipo, ['cargo', 'persona'], true) ? [$tipo, $this->identificador($id)] : [null, null];
    }

    private function identificador(mixed $id): ?string
    {
        if (!is_string($id) || !preg_match('/^[0-9]+$/D', $id)) {
            return null;
        }
        $id = ltrim($id, '0');
        return $id === '' || strlen($id) > 20 || (strlen($id) === 20 && strcmp($id, '18446744073709551615') > 0)
            ? null : $id;
    }

    private function responderNoCorregible(array $pagina): void
    {
        http_response_code(404);
        render('aviso', $pagina + [
            'titulo' => 'Afirmación no disponible para corregir',
            'descripcion' => 'La afirmación no existe, es una versión histórica o no pertenece a un cargo o una persona.',
        ]);
    }
}
