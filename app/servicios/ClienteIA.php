<?php

declare(strict_types=1);

/**
 * Cliente de la API de IA para el extractor (Documento 4 §3.3).
 * Gemini con salida estructurada (JSON + responseSchema). Groq solo como contingencia declarada.
 * La clave se lee del archivo .env de la raíz, que no se sube al repositorio.
 * Este cliente no decide nada: devuelve el texto JSON del modelo y el verificador lo revisa.
 */
final class ClienteIA
{
    /** Esquema obligatorio del Documento 4 §3.1, en el formato responseSchema de Gemini. */
    public const ESQUEMA = [
        'type' => 'OBJECT',
        'properties' => [
            'afirmaciones' => [
                'type' => 'ARRAY',
                'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'sujeto_tipo' => ['type' => 'STRING', 'enum' => ['organizacion', 'cargo', 'persona']],
                        'sujeto' => ['type' => 'STRING'],
                        'atributo' => ['type' => 'STRING', 'enum' => ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia']],
                        'valor' => ['type' => 'STRING'],
                        'texto_literal' => ['type' => 'STRING'],
                        'idioma' => ['type' => 'STRING', 'enum' => ['es', 'en']],
                        'traduccion_es' => ['type' => 'STRING', 'nullable' => true],
                        'es_inferencia' => ['type' => 'BOOLEAN'],
                        'es_vacante' => ['type' => 'BOOLEAN'],
                    ],
                    'required' => ['sujeto_tipo', 'sujeto', 'atributo', 'valor', 'texto_literal', 'idioma', 'traduccion_es', 'es_inferencia', 'es_vacante'],
                    'propertyOrdering' => ['sujeto_tipo', 'sujeto', 'atributo', 'valor', 'texto_literal', 'idioma', 'traduccion_es', 'es_inferencia', 'es_vacante'],
                ],
            ],
            'instrucciones_detectadas' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
        ],
        'required' => ['afirmaciones', 'instrucciones_detectadas'],
        'propertyOrdering' => ['afirmaciones', 'instrucciones_detectadas'],
    ];

    private array $env;

    public function __construct(private string $raiz)
    {
        $this->env = self::leerEnv($raiz . '/.env');
    }

    public static function leerEnv(string $archivo): array
    {
        $valores = [];
        if (!is_file($archivo)) {
            return $valores;
        }
        foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                continue;
            }
            [$clave, $valor] = explode('=', $linea, 2);
            $valores[trim($clave)] = trim(trim($valor), "\"'");
        }
        return $valores;
    }

    public function proveedor(): string
    {
        return ($this->env['PROVEEDOR_IA'] ?? 'gemini') === 'groq' ? 'groq' : 'gemini';
    }

    /** Devuelve el texto JSON que produjo el modelo. Lanza RuntimeException si la llamada falla. */
    public function extraer(string $instrucciones, string $textoFuente): string
    {
        $mensaje = "---INICIO_FUENTE---\n" . $textoFuente . "\n---FIN_FUENTE---";
        return $this->proveedor() === 'groq'
            ? $this->llamarGroq($instrucciones, $mensaje)
            : $this->llamarGemini($instrucciones, $mensaje);
    }

    private function llamarGemini(string $instrucciones, string $mensaje): string
    {
        $clave = $this->env['GEMINI_API_KEY'] ?? '';
        if ($clave === '') {
            throw new RuntimeException('Falta GEMINI_API_KEY en el archivo .env.');
        }
        $modelo = $this->env['GEMINI_MODEL'] ?? 'gemini-2.5-flash';
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modelo) . ':generateContent';
        $cuerpo = [
            'systemInstruction' => ['parts' => [['text' => $instrucciones]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $mensaje]]]],
            'generationConfig' => [
                'temperature' => 0,
                'responseMimeType' => 'application/json',
                'responseSchema' => self::ESQUEMA,
            ],
        ];
        $respuesta = $this->post($url, $cuerpo, ['x-goog-api-key: ' . $clave]);
        $texto = $respuesta['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if (!is_string($texto)) {
            throw new RuntimeException('Gemini no devolvió texto.');
        }
        return $texto;
    }

    private function llamarGroq(string $instrucciones, string $mensaje): string
    {
        $clave = $this->env['GROQ_API_KEY'] ?? '';
        if ($clave === '') {
            throw new RuntimeException('Falta GROQ_API_KEY en el archivo .env.');
        }
        $cuerpo = [
            'model' => $this->env['GROQ_MODEL'] ?? 'llama-3.3-70b-versatile',
            'temperature' => 0,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $instrucciones . "\n\nResponde solo con un objeto JSON con el esquema indicado."],
                ['role' => 'user', 'content' => $mensaje],
            ],
        ];
        $respuesta = $this->post('https://api.groq.com/openai/v1/chat/completions', $cuerpo, ['Authorization: Bearer ' . $clave]);
        $texto = $respuesta['choices'][0]['message']['content'] ?? null;
        if (!is_string($texto)) {
            throw new RuntimeException('Groq no devolvió texto.');
        }
        return $texto;
    }

    private function post(string $url, array $cuerpo, array $cabeceras): array
    {
        $curl = curl_init($url);
        $opciones = [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $cabeceras),
            CURLOPT_POSTFIELDS => json_encode($cuerpo, JSON_UNESCAPED_UNICODE),
        ];
        // Laragon en Windows: usar el paquete de certificados de Laragon si PHP no tiene uno configurado.
        foreach (['C:/laragon/etc/ssl/cacert.pem', 'C:/xampp/apache/bin/curl-ca-bundle.crt'] as $ca) {
            if (ini_get('curl.cainfo') === '' && is_file($ca)) {
                $opciones[CURLOPT_CAINFO] = $ca;
                break;
            }
        }
        curl_setopt_array($curl, $opciones);
        $crudo = curl_exec($curl);
        $codigo = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($crudo === false) {
            throw new RuntimeException('No se pudo conectar con la API: ' . $error);
        }
        $json = json_decode((string) $crudo, true);
        if ($codigo !== 200 || !is_array($json)) {
            $detalle = is_array($json) ? ($json['error']['message'] ?? '') : '';
            throw new RuntimeException('La API respondió HTTP ' . $codigo . ($detalle !== '' ? ': ' . $detalle : '.'));
        }
        return $json;
    }
}
