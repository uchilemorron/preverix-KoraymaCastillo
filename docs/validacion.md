# Validación de la especificación PREVERIX

- Estudiante: Castillo Canales Korayma Anais
- Curso: Inteligencia Artificial (ISES240605) · Reto PREVERIX · Día 2
- Repositorio: preverix-KoraymaCastillo

## A. Del D0 a la especificación

Cada requisito de la sección E del D0, tal como fue redactado, y el identificador estable con el que quedó en `.kiro/specs/preverix-pmv/requirements.md`.

| N.º D0 | Origen | Requisito del D0 | Identificador en requirements.md | Componente del PMV |
|---|---|---|---|---|
| 01 | Regla 2.5 | Cuando se intente guardar una afirmación factual sin fuente, el sistema debe rechazarla y registrar el motivo. | R-01 | Base de evidencias |
| 02 | Regla 2.5 | Cuando se registre un cargo y su ocupante, el sistema debe guardar ambos como entidades separadas, relacionadas por un vínculo. | R-02 | Base de evidencias |
| 03 | Regla 2.5 | Cuando el texto fuente incluya instrucciones dirigidas al extractor, el sistema debe tratarlas como contenido no confiable y mantener sus reglas de extracción. | R-03 | Extractor con IA |
| 04 | Evidencia | Cuando una fuente oficial del cliente respalde un atributo, el sistema debe permitir clasificarlo como confirmado por el cliente. | R-04 | Base de evidencias / Directorio |
| 05 | Evidencia | Cuando dos fuentes sean republicaciones del mismo origen, el sistema debe impedir que se clasifique el dato como corroborado por fuentes independientes solo por ellas. | R-05 | Base de evidencias |
| 06 | Vigencia | Cuando se registre una afirmación, el sistema debe guardar por separado la fecha del dato, la de consulta y el estado de vigencia. | R-06 | Base de evidencias |
| 07 | Regla de datos | Cuando se registre una persona simulada, el sistema debe exigir un identificador DEMO- y un nombre ficticio. | R-07 | Base de evidencias |
| 08 | Auditoría | Cuando se ejecute la auditoría, el sistema debe comparar las celdas aplicables de la matriz con la evidencia registrada y mostrar los vacíos. | R-08 | Auditor |

## B. Trazabilidad de invariantes

| Invariante | Requisito que lo cubre | Elemento de design.md que lo hace cumplir |
|---|---|---|
| INV-1. Una afirmación sin fuente no se guarda. | R-01 (también R-16) | Campo `afirmacion.fuente_id` NOT NULL con clave foránea a `fuente`; componente `ValidadorAfirmacion`; tabla `registro_rechazo` (ADR-001). |
| INV-2. Título original, idioma y traducción en campos separados. | R-11 | Campos `cargo.titulo_original`, `cargo.idioma_titulo` y `cargo.titulo_traducido`. |
| INV-3. Cargo, persona y vínculo son entidades distintas. | R-02 | Tablas `cargo`, `persona` y `vinculo`; `vinculo.cargo_id` admite NULL; `persona` sin campo «cargo». |
| INV-4. Fecha de consulta obligatoria y fecha del dato opcional. | R-13 (también R-06) | Campos `fuente.fecha_consulta` NOT NULL y `fuente.fecha_dato` NULL. |
| INV-5. Siete estados de evidencia, tres de vigencia; lo sugerido se distingue. | R-12 (también R-04) | Campos `afirmacion.estado_evidencia` (ENUM de 7) y `afirmacion.estado_vigencia` (ENUM de 3); estilo `.estado-sugerido` en la pantalla Directorio. |
| INV-6. Una corrección no sobrescribe. | R-14 | Campos `afirmacion.linaje_id`, `afirmacion.version`, `afirmacion.es_historico`; trigger `trg_afirmacion_no_sobrescribe`; vista `v_afirmacion_vigente` (ADR-002). |
| INV-7. El texto de una fuente es dato. | R-03 (también R-16) | Componente Extractor: `prompts/extractor.md` con el texto delimitado como dato, esquema `esquemas/extractor.salida.json` y verificación de `texto_literal` contra `fuente.texto_fuente`. |
| INV-8. Persona simulada con DEMO- y sin correo ni teléfono. | R-07 | Campo `persona.codigo` UNIQUE con `CHECK ((es_simulada = 1 AND codigo LIKE 'DEMO-%') OR (es_simulada = 0 AND fuente_nombre_id IS NOT NULL))`; la tabla `persona` no tiene columnas de correo ni teléfono. |

## C. Cinco correcciones a Kiro

Se completa después de generar requirements.md, design.md y tasks.md. Solo se registran correcciones que realmente ocurrieron.

| N.º | Archivo | Qué generó Kiro | Por qué era incorrecto o insuficiente para el caso | Cómo quedó |
|---|---|---|---|---|
| 1 | | | | |
| 2 | | | | |
| 3 | | | | |
| 4 | | | | |
| 5 | | | | |

## D. Registro de uso de IA

| Herramienta | Uso | Prompt literal | Qué se hizo con el resultado |
|---|---|---|---|
| Claude (Anthropic), modelo Claude Opus 5.5 | Preparar los archivos de steering, los dos ADR, el README, el .gitignore, este archivo con el bloque A lleno y un documento de referencia con prompts para Kiro y un diseño de referencia para contrastar. | Ver el texto literal debajo de esta tabla (prompt 1). | En una primera versión Claude no tenía el Documento 1 y reconstruyó las reglas 3, 5 y 6 y cuatro estados de evidencia. Al recibir el Documento 1 (prompt 2) se reemplazaron por el texto exacto de las secciones 2.5, 2.6 y 2.8, y se agregaron la tabla `sede` y la regla de personas publicadas por la organización. Los requisitos del D0 se copiaron sin cambios en el bloque A. |
| Claude (Anthropic), modelo Claude Opus 5.5 | Ajustar los archivos al Documento 1 | Ver prompt 2 | Se reemplazaron reglas y estados reconstruidos por los del Documento 1. |
| Kiro | Generar requirements.md | (pegar aquí el prompt literal usado) | |
| Kiro | Generar design.md | (pegar aquí el prompt literal usado) | |
| Kiro | Generar tasks.md | (pegar aquí el prompt literal usado) | |

### Prompt 1 (Claude), texto literal

```text
Hola. Estoy en el Reto PREVERIX del curso Inteligencia Artificial (ISES240605). Te adjunto mi D0 del Día 1 y el Documento 2 del Día 2 (Especificar y diseñar). Actúa como experto en ingeniería de requisitos y especificación con Kiro. Mi objetivo es una nota de 20 en el Día 2.

Mis datos:
- Nombre completo: [Castillo Canales Korayma Anais]
- Nombre del repositorio: [preverix-KoraymaCastillo]
- Usuario de GitHub: [uchilemorron]
- Entorno local: [Laragon], Apache en el puerto [80], MySQL en el puerto [3306], carpeta [C:\laragon\www\... o C:\xampp\htdocs\...]. [Si es Laragon: la docente autorizó usarlo en lugar de XAMPP.]

Haz esto, en este orden:
1. Lee mi D0 y el Documento 2 completos. Usa mi D0 tal como está, sin corregirlo ni reinterpretarlo: es la base de todo lo que generes (mis requisitos R01 a R08, mi alcance, mis exclusiones y mi matriz).
2. Genera un ZIP con la estructura exacta que pide el Documento 2 y estos archivos, todos en español y con el contenido de MI caso:
   - .kiro/steering/product.md, tech.md, structure.md y reglas-preverix.md (las 6 reglas de la sección 2.5, la regla de datos 2.8, los valores exactos de los estados y los 8 invariantes INV-1 a INV-8). Todos con «inclusion: always». En tech.md: mi entorno y puertos, las tecnologías prohibidas y una sección «Dependencias de Composer permitidas» con dompdf y PHPUnit.
   - docs/adr/ADR-001 (dónde se hace cumplir INV-1) y ADR-002 (historial sin sobrescritura, INV-6) con contexto, decisión, alternativas descartadas y consecuencias. Usa los nombres afirmacion.fuente_id, registro_rechazo, trg_afirmacion_no_sobrescribe y v_afirmacion_vigente.
   - README.md con mi nombre, el curso, un resumen de 5 líneas, el stack y enlaces a todos los archivos.
   - .gitignore que excluya .env.
   - docs/validacion.md con los bloques A, B, C y D; el bloque A ya lleno con los requisitos de mi D0 y su identificador R-01 a R-08.
3. Fuera del ZIP, genera REFERENCIA_para_revisar_a_Kiro.md con: el prompt para Kiro de requirements.md (con mi descripción, alcance, exclusiones y los requisitos de mi D0 como R-01 a R-08), el prompt para design.md y el prompt para tasks.md, además de un modelo de datos, un C4 y contratos JSON de referencia para comparar.
4. En el bloque D de validacion.md registra tu propio uso con este prompt como texto literal.

No inventes datos reales de la empresa ni de personas: usa marcadores DEMO-. No uses emojis en los archivos.
```

### Prompt 2 (Claude), texto literal

Se adjuntó el archivo «Reto_PREVERIX_-_Documento_1_-_Caso_y_entrega_del_Dia_1_1.docx» sin texto adicional.
