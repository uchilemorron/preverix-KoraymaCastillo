<?php

declare(strict_types=1);

final class ValidadorAfirmacion
{
    public const SIN_FUENTE = 'La afirmación no se guardó por carecer de fuente';

    public function __construct(
        private readonly FuenteRepositorio $fuentes,
        private readonly AfirmacionRepositorio $afirmaciones,
    ) {
    }

    public function validarFuente(?string $id, array $intento): ?array
    {
        $fuente = $id === null ? null : $this->fuentes->buscarPorId($id);
        if ($fuente === null || empty($fuente['fecha_consulta'])) {
            $this->afirmaciones->registrarRechazo(self::SIN_FUENTE, $intento);
            return null;
        }

        return $fuente;
    }

    public function validarContenido(array $campos, bool $corrigiendo): array
    {
        $reglas = [
            'valor' => ['Valor', 0],
            'texto_literal' => ['Texto literal', 0],
        ] + ($corrigiendo ? ['motivo_correccion' => ['Motivo de corrección', 500]] : ['atributo' => ['Atributo', 150]]);
        $errores = [];
        foreach ($reglas as $campo => [$etiqueta, $limite]) {
            $texto = $campos[$campo];
            if (!preg_match('//u', $texto) || preg_match('/^[\p{Z}\s]*$/u', $texto)) {
                $errores[$campo] = $etiqueta . ' es un campo obligatorio.';
            } elseif ($limite > 0 && preg_match_all('/./us', $texto) > $limite) {
                $errores[$campo] = 'Usa como máximo ' . $limite . ' caracteres.';
            } elseif (strlen($texto) > 65535) {
                $errores[$campo] = 'El texto supera el tamaño permitido.';
            }
        }

        return $errores;
    }

    public function validarProcedencia(array $sujeto, array $fuente): ?string
    {
        return str_starts_with($sujeto['codigo'] ?? '', 'DEMO-') && (int) $fuente['es_simulada'] !== 1
            ? 'Un sujeto simulado solo admite fuentes simuladas' : null;
    }
}
