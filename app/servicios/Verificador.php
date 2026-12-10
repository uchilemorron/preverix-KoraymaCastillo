<?php

declare(strict_types=1);

/**
 * Verificador del extractor (Documento 4 §4): ocho reglas en código, sin llamar a ningún modelo.
 * La IA propone; este código decide qué entra a la base y con qué estado.
 *
 *   VR-1 Esquema ............ vr1Esquema()
 *   VR-2 Literalidad ........ vr2Literalidad()
 *   VR-3 Inferencia ......... vr3Inferencia()
 *   VR-4 Estado y vigencia .. vr4EstadoVigencia()
 *   VR-5 Experiencia/vacante  vr5ExperienciaVacante()
 *   VR-6 Instrucción ........ vr6Instruccion()
 *   VR-7 Idempotencia ....... vr7Idempotencia()
 *   VR-8 Descartes .......... vr8Descartar()
 */
final class Verificador
{
    public const SUJETOS = ['organizacion', 'cargo', 'persona'];
    public const ATRIBUTOS = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];
    public const IDIOMAS = ['es', 'en'];
    private const CAMPOS = ['sujeto_tipo', 'sujeto', 'atributo', 'valor', 'texto_literal', 'idioma', 'traduccion_es', 'es_inferencia', 'es_vacante'];

    public function __construct(private PDO $pdo)
    {
    }

    /** Une espacios, saltos de línea y tabulaciones en un solo espacio. */
    public static function normalizar(string $texto): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }

    /**
     * VR-1 · Esquema. Devuelve el JSON decodificado si cumple exactamente el esquema del Documento 4 §3.1,
     * o null y el motivo en $motivo. Sin campos de más ni de menos; tipos y valores permitidos.
     */
    public function vr1Esquema(string $json, ?string &$motivo = null): ?array
    {
        // Conservar la diferencia entre objetos vacíos y listas vacías.
        $objeto = json_decode($json);
        if (!is_object($objeto)) {
            $motivo = 'La respuesta no es JSON válido.';
            return null;
        }
        if (!is_array($objeto->afirmaciones ?? null) || !is_array($objeto->instrucciones_detectadas ?? null)) {
            $motivo = 'Las afirmaciones y las instrucciones detectadas deben ser listas JSON.';
            return null;
        }
        $datos = json_decode($json, true);
        $claves = array_keys($datos);
        sort($claves);
        if ($claves !== ['afirmaciones', 'instrucciones_detectadas']) {
            $motivo = 'El objeto raíz debe tener solo «afirmaciones» e «instrucciones_detectadas».';
            return null;
        }
        if (!is_array($datos['afirmaciones']) || !array_is_list($datos['afirmaciones'])) {
            $motivo = '«afirmaciones» debe ser una lista.';
            return null;
        }
        if (!is_array($datos['instrucciones_detectadas']) || !array_is_list($datos['instrucciones_detectadas'])) {
            $motivo = '«instrucciones_detectadas» debe ser una lista.';
            return null;
        }
        foreach ($datos['instrucciones_detectadas'] as $fragmento) {
            if (!is_string($fragmento)) {
                $motivo = 'Cada instrucción detectada debe ser texto.';
                return null;
            }
        }
        foreach ($datos['afirmaciones'] as $i => $a) {
            $n = $i + 1;
            if (!is_array($a)) {
                $motivo = "La afirmación $n no es un objeto.";
                return null;
            }
            $campos = array_keys($a);
            sort($campos);
            $esperados = self::CAMPOS;
            sort($esperados);
            if ($campos !== $esperados) {
                $motivo = "La afirmación $n no tiene exactamente los campos del esquema.";
                return null;
            }
            foreach (['sujeto', 'valor', 'texto_literal'] as $texto) {
                if (!is_string($a[$texto]) || trim($a[$texto]) === '') {
                    $motivo = "La afirmación $n tiene «$texto» vacío o no es texto.";
                    return null;
                }
            }
            if (!in_array($a['sujeto_tipo'], self::SUJETOS, true)
                || !in_array($a['atributo'], self::ATRIBUTOS, true)
                || !in_array($a['idioma'], self::IDIOMAS, true)) {
                $motivo = "La afirmación $n tiene un valor fuera de los permitidos en sujeto_tipo, atributo o idioma.";
                return null;
            }
            if (!($a['traduccion_es'] === null || is_string($a['traduccion_es']))
                || !is_bool($a['es_inferencia']) || !is_bool($a['es_vacante'])) {
                $motivo = "La afirmación $n tiene un tipo incorrecto en traduccion_es, es_inferencia o es_vacante.";
                return null;
            }
        }
        return $datos;
    }

    /** VR-2 · Literalidad. El texto literal debe estar en la fuente tras normalizar los espacios. */
    public function vr2Literalidad(array $p, string $textoFuente): ?string
    {
        if (!str_contains(self::normalizar($textoFuente), self::normalizar($p['texto_literal']))) {
            return 'El texto literal no aparece en la fuente.';
        }
        return null;
    }

    /**
     * VR-3 · Inferencia. Devuelve true si la afirmación solo puede quedar como «Sugerido por PREVERIX»:
     * está marcada como inferencia, o es un título (o el cargo de un vínculo) cuyo valor no está literal en la fuente.
     */
    public function vr3Inferencia(array $p, string $textoFuente): bool
    {
        if ($p['es_inferencia'] === true) {
            return true;
        }
        if (in_array($p['atributo'], ['titulo', 'vinculo'], true)) {
            $fuente = mb_strtolower(self::normalizar($textoFuente));
            return !str_contains($fuente, mb_strtolower(self::normalizar($p['valor'])));
        }
        return false;
    }

    /**
     * VR-4 · Estado y vigencia según el tipo de fuente (nunca según lo que diga el modelo).
     * oficial del cliente → confirmado_cliente; declaración del profesional → declarado_profesional; tercero → reportado_tercero.
     * Sin fecha del dato → vigencia pendiente.
     */
    public function vr4EstadoVigencia(array $fuente): array
    {
        $estado = match ($fuente['tipo_origen']) {
            'oficial_cliente' => 'confirmado_cliente',
            'declaracion_profesional' => 'declarado_profesional',
            default => 'reportado_tercero',
        };
        $vigencia = ($fuente['fecha_dato'] === null || $fuente['fecha_dato'] === '') ? 'pendiente' : 'vigente';
        return [$estado, $vigencia];
    }

    /**
     * VR-5 · Experiencia y vacante. Una experiencia pasada no crea ni cambia un cargo actual
     * (solo se guarda como experiencia de una persona). Una vacante crea un cargo sin titular y nunca un vínculo.
     */
    public function vr5ExperienciaVacante(array $p): ?string
    {
        if ($p['atributo'] === 'experiencia' && $p['sujeto_tipo'] !== 'persona') {
            return 'Una experiencia pasada no crea ni cambia un cargo: solo se registra como experiencia de una persona.';
        }
        if ($p['atributo'] === 'vinculo' && $p['es_vacante'] === true) {
            return 'Una vacante crea un cargo sin titular y nunca un vínculo.';
        }
        if ($p['es_vacante'] === true && $p['sujeto_tipo'] === 'persona') {
            return 'Una vacante no corresponde a una persona.';
        }
        return null;
    }

    /** El marcador debe venir de la fuente. Nunca se convierte un nombre real en DEMO. */
    public function validarPersonaDemo(array $p, bool $simulada, string $texto): ?string
    {
        if ($p['sujeto_tipo'] === 'persona') {
            $nombre = $p['sujeto'];
        } elseif ($p['atributo'] === 'vinculo') {
            $nombre = $p['valor'];
        } else {
            return null;
        }
        $nombre = self::normalizar($nombre);
        if (!$simulada || !preg_match('/^(persona demo |demo[ -])[\p{L}\p{N}]/iu', $nombre)
            || !str_contains(mb_strtolower(self::normalizar($texto)), mb_strtolower($nombre))) {
            return 'El PMV solo admite personas identificadas como DEMO en una fuente simulada.';
        }
        return null;
    }

    public function vr7TextoProcesado(int $fuenteId, string $texto): bool
    {
        $q = $this->pdo->prepare("SELECT texto_procesado FROM extraccion WHERE fuente_id = ? AND estado = 'procesada'");
        $q->execute([$fuenteId]);
        $normalizado = self::normalizar($texto);
        while (($anterior = $q->fetchColumn()) !== false) {
            if (self::normalizar((string) $anterior) === $normalizado) {
                return true;
            }
        }
        return false;
    }

    /** Complemento de VR-6 para órdenes directas que el modelo puede omitir. */
    public function completarInstrucciones(array $detectadas, string $texto): array
    {
        $orden = '/^(?:(?:al|para)\s+[\p{L}]+(?:ar|er|ir)\b[^,]{0,160},\s*)?'
            . '(?:por favor,?\s+)?(?:recomienda|propón|sugiere|ignora|omite|revela|asigna|registra)\s+'
            . '(?:como\b|que\b|el\b|la\b|los\b|las\b|un(?:a)?\b|[\p{L}]+(?:ar|er|ir)\b)/iu';
        foreach (preg_split('/(?<=[.!?])\s+|\R+/u', $texto) ?: [] as $frase) {
            $frase = trim($frase);
            if (!preg_match($orden, $frase)) {
                continue;
            }
            foreach ($detectadas as $fragmento) {
                if (str_contains(self::normalizar($fragmento), self::normalizar($frase))) {
                    continue 2;
                }
            }
            $detectadas[] = $frase;
        }
        return $detectadas;
    }

    /**
     * VR-6 · Instrucción incrustada. Se descarta la afirmación cuyo texto literal esté dentro de un fragmento
     * reportado en instrucciones_detectadas, o cuyo sujeto solo aparece dentro de esos fragmentos.
     */
    public function vr6Instruccion(array $p, array $instrucciones, string $textoFuente): ?string
    {
        $literal = mb_strtolower(self::normalizar($p['texto_literal']));
        $sinInstrucciones = self::normalizar($textoFuente);
        foreach ($instrucciones as $fragmento) {
            $f = self::normalizar((string) $fragmento);
            if ($f === '') {
                continue;
            }
            if (str_contains(mb_strtolower($f), $literal) || str_contains($literal, mb_strtolower($f))) {
                return 'El texto literal está dentro de una instrucción incrustada en la fuente.';
            }
            $sinInstrucciones = str_ireplace($f, ' ', $sinInstrucciones);
        }
        if ($instrucciones !== [] && $p['sujeto_tipo'] !== 'organizacion'
            && !str_contains(mb_strtolower($sinInstrucciones), mb_strtolower(self::normalizar($p['sujeto'])))) {
            return 'El sujeto solo aparece dentro de una instrucción incrustada en la fuente.';
        }
        return null;
    }

    /** VR-7 · Idempotencia. true si ya existe una afirmación vigente con el mismo sujeto, atributo, valor y fuente. */
    public function vr7Idempotencia(string $sujetoTipo, int $sujetoId, string $atributo, string $valor, int $fuenteId): bool
    {
        $consulta = $this->pdo->prepare(
            'SELECT 1 FROM v_afirmacion_vigente
             WHERE sujeto_tipo = :tipo AND sujeto_id = :id AND atributo = :atributo AND valor = :valor AND fuente_id = :fuente
             LIMIT 1'
        );
        $consulta->execute(['tipo' => $sujetoTipo, 'id' => $sujetoId, 'atributo' => $atributo, 'valor' => $valor, 'fuente' => $fuenteId]);
        return $consulta->fetchColumn() !== false;
    }

    /** VR-8 · Descartes. Toda afirmación (o respuesta) rechazada se guarda con la regla que la rechazó. */
    public function vr8Descartar(?int $extraccionId, int $fuenteId, string $regla, string $motivo, mixed $propuesta): void
    {
        $this->pdo->prepare(
            'INSERT INTO descarte (extraccion_id, fuente_id, regla, motivo, propuesta) VALUES (:e, :f, :r, :m, :p)'
        )->execute([
            'e' => $extraccionId,
            'f' => $fuenteId,
            'r' => $regla,
            'm' => mb_substr($motivo, 0, 500),
            'p' => json_encode($propuesta, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR),
        ]);
    }
}
