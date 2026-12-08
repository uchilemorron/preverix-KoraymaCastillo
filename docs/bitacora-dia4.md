# PREVERIX · Bitácora del Día 4 · Motor de IA

- **Alumna:** Castillo Canales Korayma Anais
- **Fecha:** 2026-12-07
- **Repositorio:** [uchilemorron/preverix-KoraymaCastillo](https://github.com/uchilemorron/preverix-KoraymaCastillo)

## 1. Versiones del prompt del extractor

| Versión | Archivo | Qué cambió | Motivo |
|---|---|---|---|
| v1 | `prompts/extractor_v1.md` | Primera versión: texto fuente como dato entre marcadores, literalidad, sujetos y atributos permitidos, experiencia frente a vínculo, vacantes, idioma y traducción aparte, sin estados. | — |

Si una prueba falla y se corrige el prompt, se crea `prompts/extractor_v2.md` (no se sobrescribe la v1). La pantalla «Extraer» usa siempre la versión más alta y la muestra en el resultado.

## 2. Dónde está cada regla del verificador

El verificador no llama a ningún modelo. El modelo no asigna estado ni vigencia.

| Regla | Archivo | Función | Qué hace |
|---|---|---|---|
| VR-1 Esquema | `app/servicios/Verificador.php` | `vr1Esquema()` (reintento único en `Extractor::procesar()`) | Comprueba campos exactos, tipos y valores permitidos del esquema §3.1. Si falla, un solo reintento; si vuelve a fallar, se rechaza la respuesta completa. |
| VR-2 Literalidad | `app/servicios/Verificador.php` | `vr2Literalidad()` | El texto literal debe estar en la fuente tras normalizar espacios. |
| VR-3 Inferencia | `app/servicios/Verificador.php` | `vr3Inferencia()` | Inferencia, o título o cargo de un vínculo que no aparece literal → solo «Sugerido por PREVERIX». |
| VR-4 Estado y vigencia | `app/servicios/Verificador.php` | `vr4EstadoVigencia()` | Estado según `fuente.tipo_origen`; sin fecha del dato → vigencia pendiente. |
| VR-5 Experiencia y vacante | `app/servicios/Verificador.php` | `vr5ExperienciaVacante()` | La experiencia solo se guarda en la persona y no crea cargo; una vacante nunca crea vínculo. |
| VR-6 Instrucción incrustada | `app/servicios/Verificador.php` | `vr6Instruccion()` | Descarta la afirmación cuyo texto literal (o cuyo sujeto) solo está dentro de un fragmento de `instrucciones_detectadas`. |
| VR-7 Idempotencia | `app/servicios/Verificador.php` | `vr7Idempotencia()` | Mismo sujeto, atributo, valor y fuente → no se inserta otra vez. |
| VR-8 Descartes | `app/servicios/Verificador.php` | `vr8Descartar()` | Guarda en la tabla `descarte` cada rechazo con su regla, motivo y propuesta. |

El orden de aplicación está en `Extractor::decidir()`: VR-2 → VR-6 → VR-5 → VR-4/VR-3 → VR-7 → alta. Todo lo creado desde una fuente simulada recibe un código DEMO- (cargos DEMO-CX, personas DEMO-PX).

## 3. Enmiendas a design.md

E15 tipo de origen de la fuente; E16 idioma y traducción del valor; E17 registro de descartes; E18 R-04 con fuentes simuladas de origen oficial; E19 extractor sin n8n; E20 servidor MCP con dos herramientas. Detalle en `.kiro/specs/preverix-pmv/design.md`, sección «Enmiendas del Día 4». Los cambios de base están en `database/dia4.sql` (se importa después del esquema y la semilla) y el usuario de solo lectura en `database/usuario_lector.sql`.

## 4. Archivos del día

| Archivo | Contenido |
|---|---|
| `prompts/extractor_v1.md` | Biblioteca de instrucciones del extractor, con encabezado. |
| `app/servicios/ClienteIA.php` | Llamada a Gemini con salida estructurada (`responseSchema`). Groq como contingencia. Clave leída de `.env`. |
| `app/servicios/Verificador.php` | Las ocho reglas VR. |
| `app/servicios/Extractor.php` | Orquestación: extracción, reintento único, reglas, altas y descartes. |
| `app/controladores/ExtractorControlador.php`, `app/vistas/extractor/formulario.php` | Pantalla «Extraer afirmaciones» (`?r=extraer`) con las listas de aceptadas y descartadas. |
| `mcp/servidor.py`, `mcp/README.md`, `mcp/requirements.txt`, `mcp/probar_insert.py` | Servidor MCP de solo lectura y prueba del INSERT rechazado. |
| `.env.example` | Plantilla sin claves reales. |
| `database/dia4.sql`, `database/usuario_lector.sql` | Enmiendas de base, fuentes de prueba y usuario `preverix_lector`. |

## 5. Prompts usados con el agente de código

El código del Día 4 (verificador, extractor, pantalla y servidor MCP) lo generó un agente de código: Claude (Anthropic), en un chat con acceso a la carpeta del proyecto, a partir de este pedido:

> «Lo construyes tú directo» — construir el Día 4 según el Documento 4 (extractor, verificador con VR-1 a VR-8, servidor MCP de solo lectura y documentos del día), respetando los nombres de design.md, sin claves en el repositorio y con todo lo simulado como DEMO-.

El prompt `prompts/extractor_v1.md` lo redactó el equipo: [completar con tus palabras cómo lo redactaste].

Crítica pedida a una IA (permitida por el Documento 4 §9): se pidió a Claude que revisara la versión 1. Observaciones recibidas:
- En la sección 10 (Texto A) dice «queda a cargo de DEMO Superintendencia de Contratos»; el texto real dice «La Superintendencia de Contratos queda a cargo de DEMO Luis Paredes Soto». Se corrigió en la versión 1 antes de la primera ejecución.
- La sección 10 describe de antemano los resultados esperados de los textos A, B y C; ayuda en las pruebas, pero el prompt puede rendir distinto con textos nuevos. Se mantuvo para orientar las pruebas del Día 4.

El verificador se probó en una base temporal (MySQL 8, PHP 8) con respuestas de ejemplo antes de usar la clave real (ver `docs/pruebas-dia4.md`).

## 6. Contingencias

- PHP de Laragon tenía `curl.cainfo` apuntando a un archivo inexistente (`D:\Projects\Laragon-installer\...\cacert.pem`) y no podía abrir HTTPS. Se agregó `config/cacert.pem` (certificados raíz públicos de Mozilla/certifi) y `ClienteIA` lo usa.
- `gemini-2.5-flash` respondió HTTP 404 (modelo retirado para usuarios nuevas); `gemini-3.5-flash-lite` respondió HTTP 503 (demanda alta). Se usó `gemini-3.5-flash`, con el que se procesaron los textos A y B.
- Con el Texto C, Gemini volvió a responder 503. Se activó la contingencia del Documento 4 §3.3: `PROVEEDOR_IA=groq`. `llama-3.3-70b-versatile` respondió 404 (sin acceso en la cuenta) y se usó `openai/gpt-oss-120b`, con el mismo esquema, el mismo prompt y las mismas reglas del verificador.
- Una clave de Gemini quedó expuesta en un chat; se revocó y se generó otra (Documento 4 §3.3).
