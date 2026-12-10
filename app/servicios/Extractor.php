<?php

declare(strict_types=1);

/**
 * Orquesta el Día 4: texto fuente → extractor (IA) → verificador (código) → base y descartes.
 * El modelo nunca asigna estado ni vigencia; todo lo decide Verificador.
 */
final class Extractor
{
    private const ORGANIZACION_ID = 1;

    public function __construct(
        private PDO $pdo,
        private ClienteIA $ia,
        private Verificador $verificador,
        private string $raiz,
    ) {
    }

    public function fuentes(): array
    {
        return $this->pdo->query(
            "SELECT id, codigo, referencia, tipo_origen, fecha_dato, es_simulada, texto_fuente
             FROM fuente ORDER BY es_simulada DESC, codigo, id"
        )->fetchAll();
    }

    public function fuente(int $id): ?array
    {
        $consulta = $this->pdo->prepare('SELECT * FROM fuente WHERE id = :id');
        $consulta->execute(['id' => $id]);
        return $consulta->fetch() ?: null;
    }

    /** Última versión de la biblioteca de instrucciones: prompts/extractor_vN.md (no se sobrescriben). */
    public function promptVigente(): array
    {
        $archivos = glob($this->raiz . '/prompts/extractor_v*.md') ?: [];
        usort($archivos, fn ($a, $b) => (int) preg_replace('/\D/', '', basename($a)) <=> (int) preg_replace('/\D/', '', basename($b)));
        $ultimo = end($archivos);
        if ($ultimo === false) {
            throw new RuntimeException('Falta prompts/extractor_v1.md.');
        }
        return [basename($ultimo), (string) file_get_contents($ultimo)];
    }

    public function procesar(int $fuenteId, string $texto): array
    {
        $fuente = $this->fuente($fuenteId);
        if ($fuente === null) {
            throw new InvalidArgumentException('La fuente no existe.');
        }
        // Evitar que un texto distinto herede la autoridad de la fuente seleccionada.
        if (Verificador::normalizar($texto) !== Verificador::normalizar((string)$fuente['texto_fuente'])) {
            throw new InvalidArgumentException('El texto debe coincidir con la fuente registrada.');
        }
        [$version, $prompt] = $this->promptVigente();

        $this->pdo->prepare('INSERT INTO extraccion (fuente_id, texto_procesado, estado, intentos) VALUES (:f, :t, \'pendiente\', 0)')
            ->execute(['f' => $fuenteId, 't' => $texto]);
        $extraccionId = (int) $this->pdo->lastInsertId();

        $resultado = [
            'extraccion_id' => $extraccionId, 'prompt' => $version, 'proveedor' => $this->ia->proveedor(),
            'fuente' => $fuente, 'propuestas' => 0, 'aceptadas' => [], 'descartadas' => [], 'instrucciones' => [], 'error' => null,
        ];

        // VR-1: un intento y, si el JSON no cumple el esquema, un solo reintento. Sin bucles.
        $datos = null;
        $motivo = null;
        $crudo = '';
        for ($intento = 1; $intento <= 2 && $datos === null; $intento++) {
            $this->pdo->prepare('UPDATE extraccion SET intentos = :i WHERE id = :id')->execute(['i' => $intento, 'id' => $extraccionId]);
            try {
                $crudo = $this->ia->extraer($prompt, $texto);
            } catch (RuntimeException $e) {
                $mensaje = 'No se pudo obtener una respuesta del proveedor. Revisa su disponibilidad y configuración.';
                $this->pdo->prepare("UPDATE extraccion SET estado = 'fallida', error = :e WHERE id = :id")
                    ->execute(['e' => $mensaje, 'id' => $extraccionId]);
                $resultado['error'] = $mensaje;
                return $resultado;
            }
            $datos = $this->verificador->vr1Esquema($crudo, $motivo);
        }

        if ($datos === null) {
            $this->verificador->vr8Descartar($extraccionId, $fuenteId, 'VR-1', 'Respuesta completa rechazada tras un reintento: ' . $motivo, ['respuesta' => mb_substr($crudo, 0, 4000)]);
            $this->pdo->prepare("UPDATE extraccion SET estado = 'fallida', error = :e WHERE id = :id")
                ->execute(['e' => 'VR-1: ' . $motivo, 'id' => $extraccionId]);
            $resultado['descartadas'][] = ['regla' => 'VR-1', 'motivo' => $motivo, 'propuesta' => null];
            $resultado['error'] = 'La respuesta no cumplió el esquema (VR-1).';
            return $resultado;
        }

        // Tras validar el esquema del proveedor, conservar su lista si PHP la amplía.
        $originales = $datos['instrucciones_detectadas'];
        $datos['instrucciones_detectadas'] = $this->verificador->completarInstrucciones($originales, $texto);
        if ($datos['instrucciones_detectadas'] !== $originales) {
            $datos['instrucciones_modelo'] = $originales;
        }
        $resultado['instrucciones'] = $datos['instrucciones_detectadas'];
        $resultado['propuestas'] = count($datos['afirmaciones']);

        // Primero los títulos de cargo, para que los vínculos encuentren su cargo.
        $propuestas = $datos['afirmaciones'];
        usort($propuestas, fn ($a, $b) => ($a['atributo'] === 'vinculo') <=> ($b['atributo'] === 'vinculo'));

        // Serializar solo el guardado de esta fuente. La llamada externa ya terminó.
        $this->pdo->beginTransaction();
        try {
            $bloqueo = $this->pdo->prepare('SELECT texto_fuente FROM fuente WHERE id = ? FOR UPDATE');
            $bloqueo->execute([$fuenteId]);
            if (Verificador::normalizar((string)$bloqueo->fetchColumn()) !== Verificador::normalizar($texto)) {
                throw new RuntimeException('La fuente cambió durante la extracción.');
            }
            $repetida = $this->verificador->vr7TextoProcesado($fuenteId, $texto);
            foreach ($propuestas as $p) {
                $decision = $this->decidir($p, $fuente, $texto, $datos['instrucciones_detectadas'], $repetida);
                if (isset($decision['regla'])) {
                    $this->verificador->vr8Descartar($extraccionId, $fuenteId, $decision['regla'], $decision['motivo'], $p);
                    $resultado['descartadas'][] = $decision + ['propuesta' => $p];
                } else {
                    $resultado['aceptadas'][] = $decision + ['propuesta' => $p];
                }
            }
            $this->pdo->prepare("UPDATE extraccion SET estado = 'procesada', respuesta_json = :j WHERE id = :id")
                ->execute(['j' => json_encode($datos, JSON_UNESCAPED_UNICODE), 'id' => $extraccionId]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->pdo->prepare("UPDATE extraccion SET estado = 'fallida', error = ? WHERE id = ?")
                ->execute(['No se completó el guardado de la extracción.', $extraccionId]);
            throw $e;
        }
        return $resultado;
    }

    /** Aplica VR-2 a VR-7 a una propuesta y, si pasa, la guarda. Devuelve la aceptada o el descarte con su regla. */
    private function decidir(array $p, array $fuente, string $texto, array $instrucciones, bool $repetida): array
    {
        if (($m = $this->verificador->vr2Literalidad($p, $texto)) !== null) {
            return ['regla' => 'VR-2', 'motivo' => $m];
        }
        if (($m = $this->verificador->vr6Instruccion($p, $instrucciones, $texto)) !== null) {
            return ['regla' => 'VR-6', 'motivo' => $m];
        }
        if (($m = $this->verificador->vr5ExperienciaVacante($p)) !== null) {
            return ['regla' => 'VR-5', 'motivo' => $m];
        }

        $simulada = (int) $fuente['es_simulada'] === 1;
        [$estado, $vigencia] = $this->verificador->vr4EstadoVigencia($fuente);
        if ($simulada && $estado === 'confirmado_cliente' && $p['sujeto_tipo'] === 'organizacion') {
            return ['regla' => 'VR-4', 'motivo' => 'Una fuente simulada no confirma datos de la organización real.'];
        }
        if ($this->verificador->vr3Inferencia($p, $texto)) {
            $estado = 'sugerido_preverix';
        }

        if (($m = $this->verificador->validarPersonaDemo($p, $simulada, $texto)) !== null) {
            return ['regla' => 'VR-4', 'motivo' => $m];
        }
        if ($repetida) {
            return ['regla' => 'VR-7', 'motivo' => 'Esta fuente ya se procesó con el mismo texto. Se conserva la primera extracción.'];
        }
        // Resolver el sujeto sin crear nada todavía, para comprobar VR-7.
        [$sujetoTipo, $sujetoId, $nuevo] = $this->resolverSujeto($p, $simulada);
        if ($sujetoTipo === null) {
            return ['regla' => 'VR-4', 'motivo' => 'Una fuente real no crea cargos ni personas nuevos (INV-8): solo las fuentes simuladas DEMO-.'];
        }
        if ($sujetoId !== null && $this->verificador->vr7Idempotencia($sujetoTipo, $sujetoId, $p['atributo'], $p['valor'], (int) $fuente['id'])) {
            return ['regla' => 'VR-7', 'motivo' => 'Ya existe la misma afirmación (sujeto, atributo, valor y fuente): no se inserta dos veces.'];
        }
        if ($sujetoId === null) {
            $sujetoId = $nuevo();
        }

        $this->pdo->prepare(
            'INSERT INTO afirmacion (linaje_id, version, es_historico, sujeto_tipo, sujeto_id, atributo, valor, idioma_valor, traduccion_es,
                                     texto_literal, fuente_id, estado_evidencia, estado_vigencia)
             VALUES (UUID(), 1, 0, :tipo, :id, :atributo, :valor, :idioma, :traduccion, :literal, :fuente, :estado, :vigencia)'
        )->execute([
            'tipo' => $sujetoTipo, 'id' => $sujetoId, 'atributo' => $p['atributo'], 'valor' => $p['valor'],
            'idioma' => $p['idioma'], 'traduccion' => $p['traduccion_es'], 'literal' => $p['texto_literal'],
            'fuente' => $fuente['id'], 'estado' => $estado, 'vigencia' => $vigencia,
        ]);
        return ['estado' => $estado, 'vigencia' => $vigencia, 'sujeto' => $this->etiquetaSujeto($sujetoTipo, $sujetoId)];
    }

    /**
     * Devuelve [sujeto_tipo, id existente o null, función que lo crea].
     * Todo lo creado desde una fuente simulada recibe un código DEMO- (INV-8). VR-5: una vacante nunca crea vínculo.
     */
    private function resolverSujeto(array $p, bool $simulada): array
    {
        if ($p['sujeto_tipo'] === 'organizacion') {
            return ['organizacion', self::ORGANIZACION_ID, null];
        }

        if ($p['atributo'] === 'vinculo') {
            [$personaNombre, $cargoTitulo] = $p['sujeto_tipo'] === 'persona' ? [$p['sujeto'], $p['valor']] : [$p['valor'], $p['sujeto']];
            $personaId = $this->buscarPersona($personaNombre);
            $cargoId = $this->buscarCargo($cargoTitulo);
            $vinculoId = ($personaId && $cargoId) ? $this->buscarVinculo($personaId, $cargoId) : null;
            if ($vinculoId !== null) {
                return ['vinculo', $vinculoId, null];
            }
            if (!$simulada) {
                return [null, null, null];
            }
            return ['vinculo', null, function () use ($personaId, $cargoId, $personaNombre, $cargoTitulo, $p) {
                $personaId ??= $this->crearPersona($personaNombre);
                $cargoId ??= $this->crearCargo($cargoTitulo, $p['idioma'], null);
                $this->pdo->prepare('INSERT INTO vinculo (persona_id, organizacion_id, cargo_id) VALUES (:p, :o, :c)')
                    ->execute(['p' => $personaId, 'o' => self::ORGANIZACION_ID, 'c' => $cargoId]);
                return (int) $this->pdo->lastInsertId();
            }];
        }

        if ($p['sujeto_tipo'] === 'persona') {
            $id = $this->buscarPersona($p['sujeto']);
            if ($id === null && !$simulada) {
                return [null, null, null];
            }
            return ['persona', $id, fn () => $this->crearPersona($p['sujeto'])];
        }

        $id = $this->buscarCargo($p['sujeto']);
        if ($id === null && !$simulada) {
            return [null, null, null];
        }
        $traduccion = $p['atributo'] === 'titulo' ? $p['traduccion_es'] : null;
        return ['cargo', $id, fn () => $this->crearCargo($p['sujeto'], $p['idioma'], $traduccion)];
    }

    private function buscarPersona(string $nombre): ?int
    {
        $c = $this->pdo->prepare('SELECT id FROM persona WHERE LOWER(nombre) = LOWER(:n) LIMIT 1');
        $c->execute(['n' => Verificador::normalizar($nombre)]);
        $id = $c->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function buscarCargo(string $titulo): ?int
    {
        $t = Verificador::normalizar($titulo);
        $c = $this->pdo->prepare('SELECT id FROM cargo WHERE LOWER(titulo_original) = LOWER(:t) OR LOWER(titulo_traducido) = LOWER(:t2) LIMIT 1');
        $c->execute(['t' => $t, 't2' => $t]);
        $id = $c->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function buscarVinculo(int $personaId, int $cargoId): ?int
    {
        $c = $this->pdo->prepare('SELECT id FROM vinculo WHERE persona_id = :p AND cargo_id = :c LIMIT 1');
        $c->execute(['p' => $personaId, 'c' => $cargoId]);
        $id = $c->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function siguienteCodigo(string $tabla, string $prefijo): string
    {
        $c = $this->pdo->prepare("SELECT COUNT(*) FROM $tabla WHERE codigo LIKE :p");
        $c->execute(['p' => $prefijo . '%']);
        return sprintf('%s%02d', $prefijo, (int) $c->fetchColumn() + 1);
    }

    private function crearPersona(string $nombre): int
    {
        $this->pdo->prepare('INSERT INTO persona (codigo, nombre, es_simulada, fuente_nombre_id) VALUES (:c, :n, 1, NULL)')
            ->execute(['c' => $this->siguienteCodigo('persona', 'DEMO-PX'), 'n' => Verificador::normalizar($nombre)]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Cargo nuevo, simulado y sin titular. Familia y nivel se clasifican con palabras clave (código, no IA). */
    private function crearCargo(string $titulo, string $idioma, ?string $traduccion): int
    {
        $titulo = Verificador::normalizar($titulo);
        $base = mb_strtolower($titulo . ' ' . ($traduccion ?? ''));
        $familia = match (true) {
            (bool) preg_match('/contrat|contract/u', $base) => 'contratos',
            (bool) preg_match('/almac|inventar|material|warehouse/u', $base) => 'materiales_almacenes',
            default => 'compras_bienes',
        };
        $nivel = match (true) {
            (bool) preg_match('/gerent|gerencia|manager|director/u', $base) => 'gerencia',
            (bool) preg_match('/superintend|jef|supervis|lead/u', $base) => 'jefatura_superintendencia',
            default => 'profesional',
        };
        $this->pdo->prepare(
            'INSERT INTO cargo (organizacion_id, codigo, es_simulado, titulo_original, idioma_titulo, titulo_traducido, familia_funcional, nivel, area)
             VALUES (:o, :c, 1, :t, :i, :tr, :f, :n, :a)'
        )->execute([
            'o' => self::ORGANIZACION_ID, 'c' => $this->siguienteCodigo('cargo', 'DEMO-CX'), 't' => $titulo,
            'i' => $idioma, 'tr' => $traduccion, 'f' => $familia, 'n' => $nivel, 'a' => $titulo,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    private function etiquetaSujeto(string $tipo, int $id): string
    {
        return match ($tipo) {
            'organizacion' => 'Organización',
            'cargo' => $this->valor('SELECT CONCAT(codigo, " · ", titulo_original) FROM cargo WHERE id = ?', $id),
            'persona' => $this->valor('SELECT CONCAT(codigo, " · ", nombre) FROM persona WHERE id = ?', $id),
            'vinculo' => $this->valor('SELECT CONCAT(p.nombre, " → ", c.titulo_original) FROM vinculo v JOIN persona p ON p.id = v.persona_id LEFT JOIN cargo c ON c.id = v.cargo_id WHERE v.id = ?', $id),
            default => $tipo,
        };
    }

    private function valor(string $sql, int $id): string
    {
        $c = $this->pdo->prepare($sql);
        $c->execute([$id]);
        return (string) $c->fetchColumn();
    }
}
