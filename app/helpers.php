<?php

declare(strict_types=1);

function e(string|int|float|null $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(?string $ruta = null, array $parametros = []): string
{
    if ($ruta !== null) {
        $parametros = ['r' => $ruta] + $parametros;
    }

    $consulta = http_build_query($parametros, '', '&', PHP_QUERY_RFC3986);
    return './' . ($consulta !== '' ? '?' . $consulta : '');
}

function render(string $vista, array $datos): void
{
    $directorio = __DIR__ . '/vistas';
    ob_start();
    try {
        require $directorio . '/' . $vista . '.php';
        $contenido = (string) ob_get_contents();
    } finally {
        ob_end_clean();
    }
    require $directorio . '/layout.php';
}

function tokenCsrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(tokenCsrf()) . '">';
}

function validarCsrf(mixed $token): bool
{
    $esperado = $_SESSION['csrf'] ?? null;
    return is_string($esperado) && is_string($token) && hash_equals($esperado, $token);
}

const ESTADOS_EVIDENCIA = [
    'confirmado_cliente' => 'Confirmado por el cliente',
    'declarado_profesional' => 'Declarado por el profesional',
    'corroborado_independiente' => 'Corroborado por fuentes independientes',
    'reportado_tercero' => 'Reportado por tercero',
    'sugerido_preverix' => 'Sugerido por PREVERIX',
    'pendiente_conflicto' => 'Pendiente o en conflicto',
    'validado_usuario' => 'Validado por el usuario',
];

const ESTADOS_VIGENCIA = [
    'vigente' => 'Vigente con evidencia',
    'pendiente' => 'Vigencia pendiente',
    'historico' => 'Histórico',
];

function insigniaEvidencia(string $estado): string
{
    if (!isset(ESTADOS_EVIDENCIA[$estado])) {
        return '';
    }

    $clase = $estado === 'sugerido_preverix' ? 'estado-sugerido' : 'evidencia-' . $estado;
    $icono = match ($estado) {
        'confirmado_cliente' => '<span aria-hidden="true">✓</span> ',
        'sugerido_preverix' => '<span aria-hidden="true">◇</span> ',
        'pendiente_conflicto' => '<span aria-hidden="true">⚠</span> ',
        default => '',
    };

    return '<span class="pildora ' . e($clase) . '">' . $icono . e(ESTADOS_EVIDENCIA[$estado]) . '</span>';
}

function insigniaVigencia(string $estado): string
{
    if (!isset(ESTADOS_VIGENCIA[$estado])) {
        return '';
    }

    return '<span class="pildora vigencia-' . e($estado) . '">' . e(ESTADOS_VIGENCIA[$estado]) . '</span>';
}

function insigniaSimulado(?string $codigo): string
{
    return str_starts_with($codigo ?? '', 'DEMO-') ? '<span class="pildora simulado">Simulado</span>' : '';
}

function etiquetaAtributo(string $atributo): string
{
    $etiquetas = [
        'titulo_original' => 'Título original',
        'razon_social' => 'Razón social',
        'tipo_operacion' => 'Tipo de operación',
        'proceso_evaluacion_proveedores' => 'Proceso de evaluación de proveedores',
        'autoridad_compra' => 'Autoridad de compra',
        'tipo_sede' => 'Tipo de sede',
        'idioma_titulo' => 'Idioma del título',
        'titulo_traducido' => 'Traducción del título',
        'fecha_dato' => 'Fecha del dato',
        'fecha_consulta' => 'Fecha de consulta',
    ];
    $palabras = preg_split('/[\s_]+/u', trim($atributo), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $clave = strtolower(implode('_', $palabras));
    if (isset($etiquetas[$clave])) {
        return $etiquetas[$clave];
    }

    $acentos = [
        'ambito' => 'ámbito', 'area' => 'área', 'categoria' => 'categoría', 'codigo' => 'código',
        'descripcion' => 'descripción', 'evaluacion' => 'evaluación', 'funcion' => 'función',
        'homologacion' => 'homologación', 'identificacion' => 'identificación',
        'organizacion' => 'organización', 'operacion' => 'operación', 'pais' => 'país',
        'razon' => 'razón', 'relacion' => 'relación', 'situacion' => 'situación',
        'telefono' => 'teléfono', 'titulo' => 'título', 'traduccion' => 'traducción', 'ubicacion' => 'ubicación',
    ];
    $texto = implode(' ', array_map(static fn(string $palabra): string => $acentos[strtolower($palabra)] ?? $palabra, $palabras));
    return preg_replace_callback('/^\p{Ll}/u', static fn(array $letra): string => ucfirst(strtr($letra[0], [
        'á' => 'Á', 'é' => 'É', 'í' => 'Í', 'ó' => 'Ó', 'ú' => 'Ú', 'ü' => 'Ü', 'ñ' => 'Ñ',
    ])), $texto) ?? $texto;
}

function datoDocumentado(?string $valor): string
{
    return trim($valor ?? '') === '' ? '<span class="no-documentada">— no documentada</span>' : e($valor);
}
