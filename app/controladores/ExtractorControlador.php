<?php

declare(strict_types=1);

/** Pantalla «Extraer afirmaciones» (Documento 4 §2 y §4). */
final class ExtractorControlador
{
    public function __construct(private readonly Extractor $extractor)
    {
    }

    public function atender(array $pagina, array $consulta, ?array $envio): void
    {
        $fuenteId = (int) ($envio['fuente_id'] ?? $consulta['fuente'] ?? 0);
        $fuente = $fuenteId > 0 ? $this->extractor->fuente($fuenteId) : null;
        $texto = $envio !== null ? (string) ($envio['texto'] ?? '') : (string) ($fuente['texto_fuente'] ?? '');
        $resultado = null;
        $error = null;

        if ($envio !== null) {
            if ($fuente === null) {
                $error = 'Selecciona la fuente registrada del texto.';
            } elseif (trim($texto) === '' || mb_strlen($texto) > 10000) {
                $error = 'Pega el texto de la fuente (entre 1 y 10 000 caracteres).';
            } else {
                try {
                    $resultado = $this->extractor->procesar($fuenteId, $texto);
                    $error = $resultado['error'];
                } catch (InvalidArgumentException $e) {
                    $error = 'Vuelve a cargar el texto exacto de la fuente registrada.';
                } catch (RuntimeException $e) {
                    $error = 'La extracción no pudo completarse. Revisa el servicio e inténtalo de nuevo.';
                }
            }
            if ($error !== null) {
                http_response_code(422);
            }
        }

        [$prompt] = $this->extractor->promptVigente();
        render('extractor/formulario', $pagina + [
            'titulo' => 'Extraer afirmaciones',
            'descripcion' => 'La IA propone y el código decide: el verificador aplica las reglas VR-1 a VR-8.',
            'fuentes' => $this->extractor->fuentes(),
            'fuenteId' => $fuenteId,
            'texto' => $texto,
            'resultado' => $resultado,
            'error' => $error,
            'prompt' => $prompt,
        ]);
    }
}
