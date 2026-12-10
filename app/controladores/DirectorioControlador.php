<?php

declare(strict_types=1);

final class DirectorioControlador
{
    private const FAMILIAS = [
        'compras_bienes' => 'Compras de bienes',
        'contratos' => 'Contratos',
        'materiales_almacenes' => 'Materiales y almacenes',
    ];
    private const NIVELES = [
        'gerencia' => 'Gerencia',
        'jefatura_superintendencia' => 'Jefatura / superintendencia',
        'profesional' => 'Profesional',
    ];

    public function __construct(private readonly DirectorioRepositorio $directorio)
    {
    }

    public function atender(array $pagina, array $consulta): void
    {
        [$filtros, $invalido] = $this->validarFiltros($consulta);
        if ($invalido) {
            http_response_code(400);
            render('aviso', $pagina + [
                'titulo' => 'Filtro no válido',
                'descripcion' => 'Abre el directorio y selecciona una de las opciones disponibles.',
            ]);
            return;
        }
        $requiereAfirmacion = $filtros['estado'] !== [] || $filtros['vigencia'] !== [];
        $afirmaciones = [];
        foreach ($this->directorio->listarAfirmaciones($filtros['estado'], $filtros['vigencia']) as $afirmacion) {
            $afirmaciones[$afirmacion['sujeto_tipo']][$afirmacion['sujeto_id']][] = $afirmacion;
        }

        $historicas = [];
        $organizaciones = $filtros['brechas'] ? [] : $this->prepararSujetos(
            'organizacion', $this->directorio->listarOrganizaciones(), $afirmaciones, $requiereAfirmacion, $historicas
        );
        $cargos = $this->prepararSujetos(
            'cargo', $this->directorio->listarCargos($filtros), $afirmaciones, $requiereAfirmacion, $historicas
        );
        $personas = $this->prepararSujetos(
            'persona', $this->directorio->listarPersonas($filtros), $afirmaciones, $requiereAfirmacion, $historicas
        );

        $celdas = [];
        foreach ($cargos as $cargo) {
            $celdas[$cargo['familia_funcional']][$cargo['nivel']][] = $cargo;
        }
        $titulares = [];
        $cargosDePersona = [];
        foreach ($this->directorio->listarVinculosConCargo() as $vinculo) {
            $titulares[$vinculo['cargo_id']][] = $vinculo['nombre'];
            $cargosDePersona[$vinculo['persona_id']][] = $vinculo['titulo'];
        }
        $autoridad = [];
        foreach ($this->directorio->listarAutoridadDeCompra() as $afirmacion) {
            $autoridad[$afirmacion['sujeto_id']][] = $afirmacion;
        }

        render('directorio/mapa', $pagina + [
            'titulo' => 'Directorio',
            'descripcion' => 'Consulta cargos y personas por área, con la evidencia de cada dato.',
            'familias' => self::FAMILIAS,
            'niveles' => self::NIVELES,
            'filtros' => $filtros,
            'organizaciones' => $organizaciones,
            'celdas' => $celdas,
            'cantidadCargos' => count($cargos),
            'personas' => $personas,
            'historicas' => $historicas,
            'titulares' => $titulares,
            'cargosDePersona' => $cargosDePersona,
            'autoridad' => $autoridad,
        ]);
    }

    private function validarFiltros(array $consulta): array
    {
        $filtros = ['familia' => '', 'nivel' => '', 'estado' => [], 'vigencia' => [], 'brechas' => false];
        $invalido = false;
        foreach (['familia' => self::FAMILIAS, 'nivel' => self::NIVELES] as $nombre => $opciones) {
            $valor = $consulta[$nombre] ?? '';
            if (is_string($valor) && ($valor === '' || isset($opciones[$valor]))) {
                $filtros[$nombre] = $valor;
            } else {
                $invalido = true;
            }
        }
        foreach (['estado' => ESTADOS_EVIDENCIA, 'vigencia' => ESTADOS_VIGENCIA] as $nombre => $opciones) {
            $elegidos = [];
            foreach ((array) ($consulta[$nombre] ?? []) as $valor) {
                if (is_string($valor) && isset($opciones[$valor])) {
                    $elegidos[$valor] = true;
                } else {
                    $invalido = true;
                }
            }
            $filtros[$nombre] = array_keys($elegidos);
        }
        if (($consulta['brechas'] ?? null) === '1') {
            $filtros = ['familia' => '', 'nivel' => '', 'estado' => [], 'vigencia' => [], 'brechas' => true];
        } elseif (isset($consulta['brechas'])) {
            $invalido = true;
        }

        return [$filtros, $invalido];
    }

    private function prepararSujetos(
        string $tipo,
        array $registros,
        array $afirmaciones,
        bool $requiereAfirmacion,
        array &$historicas,
    ): array {
        $visibles = [];
        foreach ($registros as $registro) {
            $coincidencias = $afirmaciones[$tipo][$registro['id']] ?? [];
            if ($requiereAfirmacion && $coincidencias === []) {
                continue;
            }

            $registro['afirmaciones'] = [];
            $historico = [];
            foreach ($coincidencias as $afirmacion) {
                if ($afirmacion['estado_vigencia'] === 'historico') {
                    $historico[] = $afirmacion;
                } else {
                    $registro['afirmaciones'][] = $afirmacion;
                }
            }
            if ($historico !== []) {
                $historicas[] = [
                    'tipo' => $tipo,
                    'id' => $registro['id'],
                    'codigo' => $registro['codigo'] ?? null,
                    'nombre' => $registro['titulo_original'] ?? $registro['nombre'] ?? $registro['razon_social'],
                    'afirmaciones' => $historico,
                ];
            }
            $visibles[] = $registro;
        }

        return $visibles;
    }
}
