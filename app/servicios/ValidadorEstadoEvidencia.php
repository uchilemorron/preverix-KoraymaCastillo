<?php

declare(strict_types=1);

final class ValidadorEstadoEvidencia
{
    public function validar(string $estado, string $vigencia, ?array $fuente, array $respaldos): array
    {
        $errores = [];
        if (!isset(ESTADOS_EVIDENCIA[$estado])) {
            $errores['estado_evidencia'] = 'Selecciona un estado de evidencia válido.';
        }
        if (!isset(ESTADOS_VIGENCIA[$vigencia])) {
            $errores['estado_vigencia'] = 'Selecciona un estado de vigencia válido.';
        }
        if ($fuente === null || isset($errores['estado_evidencia'])) {
            return $errores;
        }

        // Mismo criterio que el trigger del Día 4 para el Texto A de la demostración.
        $oficialDemo = !empty($fuente['es_simulada']) && ($fuente['tipo_origen'] ?? '') === 'oficial_cliente';
        if ($estado === 'confirmado_cliente' && (int) ($fuente['es_oficial_cliente'] ?? 0) !== 1 && !$oficialDemo) {
            $errores['estado_evidencia'] = 'Confirmado por el cliente requiere una fuente oficial del cliente.';
        } elseif ($estado === 'validado_usuario' && $fuente['tipo'] !== 'atestacion_usuario') {
            $errores['estado_evidencia'] = 'Validado por el usuario requiere una fuente de tipo atestación de usuario.';
        } elseif ($estado === 'corroborado_independiente') {
            $origenes = array_unique(array_filter(array_column([$fuente, ...$respaldos], 'origen_id')));
            if (empty($fuente['origen_id']) || count($origenes) < 2) {
                $errores['estado_evidencia'] = 'La corroboración independiente requiere respaldo de dos orígenes distintos.';
            }
        }

        return $errores;
    }
}
