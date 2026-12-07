<?php

declare(strict_types=1);

final class ExpedienteControlador
{
    private const CAMPOS = [
        'pais' => ['etiqueta' => 'País', 'maximo' => 100, 'obligatorio' => true],
        'sector' => ['etiqueta' => 'Sector', 'maximo' => 150, 'obligatorio' => true],
        'oferta' => ['etiqueta' => 'Oferta', 'maximo' => 500, 'obligatorio' => true, 'multilinea' => true],
        'relacion_actual' => ['etiqueta' => 'Relación actual', 'maximo' => 500, 'admite_nulo' => true],
        'areas_interes' => ['etiqueta' => 'Áreas de interés', 'multilinea' => true, 'admite_nulo' => true],
        'ruta' => ['etiqueta' => 'Ruta', 'opciones' => ['R00' => 'R00', 'R01' => 'R01'], 'obligatorio' => true],
        'objetivo' => ['etiqueta' => 'Objetivo', 'obligatorio' => true, 'multilinea' => true],
        'hitos' => ['etiqueta' => 'Hitos', 'obligatorio' => true, 'multilinea' => true],
        'idiomas' => ['etiqueta' => 'Idiomas', 'maximo' => 100, 'admite_nulo' => true],
        'profundidad' => ['etiqueta' => 'Profundidad', 'maximo' => 100],
        'modo' => ['etiqueta' => 'Modo', 'maximo' => 100],
        'formato_reporte' => ['etiqueta' => 'Formato de reporte', 'maximo' => 50],
    ];

    public function __construct(
        private readonly ExpedienteRepositorio $expedientes,
        private readonly CeldaMatrizRepositorio $celdas,
    ) {
    }

    public function atender(array $pagina, ?array $entrada): void
    {
        $filas = $this->expedientes->listarHastaDos();
        $ficha = count($filas) === 1 ? $filas[0] : null;
        $creando = $filas === [];
        $solicitaCrear = ($entrada['accion'] ?? null) === 'crear';
        $mensaje = null;
        $errores = [];
        $valores = $ficha ?? ['ruta' => 'R00', 'profundidad' => 'estándar', 'modo' => 'desde cero', 'formato_reporte' => 'PDF'];

        if ($solicitaCrear && !$creando) {
            http_response_code(409);
            $mensaje = 'Ya existe un expediente. Solo se puede editar.';
        } elseif (!$creando && $ficha === null) {
            http_response_code(409);
            $mensaje = 'Hay más de un expediente en la base. La edición requiere un expediente único.';
        } elseif ($entrada !== null) {
            [$valores, $normalizados, $errores] = $this->validar($entrada);
            if ($creando) {
                $this->validarCliente($entrada, $valores, $errores);
            }

            if ($errores !== []) {
                http_response_code(422);
                $mensaje = 'Corrige los campos indicados. Los cambios todavía no se han guardado.';
            } elseif ($creando && !$this->expedientes->crear($valores['organizacion_id'], $normalizados)) {
                http_response_code(409);
                $mensaje = 'Ya existe un expediente. Solo se puede editar.';
                $creando = false;
                $filas = $this->expedientes->listarHastaDos();
                $ficha = count($filas) === 1 ? $filas[0] : null;
                $valores = $ficha ?? [];
            } else {
                if (!$creando) {
                    $this->expedientes->guardar((string) $ficha['id'], $normalizados);
                }
                $_SESSION['expediente_aviso'] = $creando ? 'Expediente creado.' : 'Expediente guardado.';
                header('Location: ' . url('expediente'), true, 303);
                return;
            }
        }

        $aviso = $entrada === null && $ficha !== null ? ($_SESSION['expediente_aviso'] ?? null) : null;
        unset($_SESSION['expediente_aviso']);

        render('expediente/ficha', $pagina + [
            'titulo' => $creando ? 'Crear expediente' : 'Ficha del expediente',
            'descripcion' => $creando
                ? 'Selecciona el cliente y registra los datos del caso.'
                : 'Edita los datos del caso y consulta su matriz de investigación.',
            'ficha' => $ficha,
            'alias' => $ficha === null ? [] : $this->expedientes->buscarAlias((string) $ficha['organizacion_id']),
            'creando' => $creando,
            'clientes' => $creando ? $this->expedientes->listarClientes() : [],
            'campos' => self::CAMPOS,
            'valores' => $valores,
            'errores' => $errores,
            'mensaje' => $mensaje,
            'aviso' => $aviso,
            'matriz' => $this->celdas->listar(),
        ]);
    }

    private function validarCliente(array $entrada, array &$valores, array &$errores): void
    {
        $cliente = $entrada['organizacion_id'] ?? '';
        $valores['organizacion_id'] = is_string($cliente) ? trim($cliente) : '';

        if ($valores['organizacion_id'] === '') {
            $errores['organizacion_id'] = 'Cliente es un campo obligatorio.';
        } elseif (!preg_match('/^[1-9][0-9]{0,19}$/D', $valores['organizacion_id'])
            || !$this->expedientes->existeCliente($valores['organizacion_id'])) {
            $errores['organizacion_id'] = 'Selecciona un cliente existente.';
        }
    }

    private function validar(array $entrada): array
    {
        $valores = [];
        $normalizados = [];
        $errores = [];

        foreach (self::CAMPOS as $campo => $regla) {
            $recibido = $entrada[$campo] ?? '';
            $valores[$campo] = is_string($recibido) ? $recibido : '';
            $valor = is_string($recibido) ? preg_replace('/^[\p{Z}\s]+|[\p{Z}\s]+$/u', '', $recibido) : null;
            if ($valor === null) {
                $errores[$campo] = 'Introduce un valor de texto válido.';
                continue;
            }

            if (($regla['obligatorio'] ?? false) && $valor === '') {
                $errores[$campo] = $regla['etiqueta'] . ' es un campo obligatorio.';
            } elseif (isset($regla['opciones']) && !isset($regla['opciones'][$valor])) {
                $errores[$campo] = 'Selecciona una ruta válida.';
            } elseif (isset($regla['maximo']) && preg_match_all('/./us', $valor) > $regla['maximo']) {
                $errores[$campo] = 'Usa como máximo ' . $regla['maximo'] . ' caracteres.';
            } elseif (strlen($valor) > 65535) {
                $errores[$campo] = 'El texto supera el tamaño permitido.';
            }

            $normalizados[$campo] = $valor === '' && ($regla['admite_nulo'] ?? false) ? null : $valor;
        }

        return [$valores, $normalizados, $errores];
    }
}
