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

Los requisitos citan el número de criterio de `.kiro/specs/preverix-pmv/requirements.md` ya corregido. La columna de design.md indica el elemento que debe existir en ese archivo; se verifica cuando se genere design.md.

| Invariante | Requisito que lo cubre | Elemento de design.md que lo hace cumplir |
|---|---|---|
| INV-1. Una afirmación sin fuente no se guarda. | R-01.1, R-01.3 (también R-14.1) | Campo `afirmacion.fuente_id` NOT NULL con clave foránea a `fuente`; componente `ValidadorAfirmacion`; tabla `registro_rechazo` (ADR-001). |
| INV-2. Título original, idioma y traducción en campos separados. | R-02.4, R-11.2 | Campos `cargo.titulo_original`, `cargo.idioma_titulo` y `cargo.titulo_traducido`. |
| INV-3. Cargo, persona y vínculo son entidades distintas. | R-02.2, R-02.3, R-11.4 | Tablas `cargo`, `persona` y `vinculo`; `vinculo.cargo_id` admite NULL; `persona` sin campo «cargo». |
| INV-4. Fecha de consulta obligatoria y fecha del dato opcional. | R-06.3, R-13.4 (también R-06.1) | Campos `fuente.fecha_consulta` NOT NULL y `fuente.fecha_dato` NULL. |
| INV-5. Siete estados de evidencia, tres de vigencia; lo sugerido se distingue. | R-04.4, R-12.1, R-12.2 | Campos `afirmacion.estado_evidencia` (ENUM de 7) y `afirmacion.estado_vigencia` (ENUM de 3); estilo `.estado-sugerido` en la pantalla Directorio. |
| INV-6. Una corrección no sobrescribe. | R-14.3, R-15.4 (también R-06.4, R-14.4, R-14.5) | Campos `afirmacion.linaje_id`, `afirmacion.version`, `afirmacion.es_historico`; trigger `trg_afirmacion_no_sobrescribe`; vista `v_afirmacion_vigente` (ADR-002). |
| INV-7. El texto de una fuente es dato. | R-03.1, R-03.3, R-16.4, R-20.7 | Componente Extractor: `prompts/extractor.md` con el texto delimitado como dato, esquema `esquemas/extractor.salida.json` con `instrucciones_ignoradas` y verificación de `texto_literal` contra `fuente.texto_fuente`; `prompts/estratega.md` para el agente. |
| INV-8. Persona simulada con DEMO- y sin correo ni teléfono. | R-07.2, R-07.5 (también R-07.4) | Campo `persona.codigo` UNIQUE con `CHECK ((es_simulada = 1 AND codigo LIKE 'DEMO-%') OR (es_simulada = 0 AND fuente_nombre_id IS NOT NULL))`; la tabla `persona` no tiene columnas de correo ni teléfono. |

## C. Cinco correcciones a Kiro

Se registran las correcciones que realmente se hicieron sobre lo que generó Kiro. Referencia: D0, Documento 1 (secciones 2.5, 2.6 y 2.8), Documento 2 (secciones 3.2 y 4) y los archivos de steering.

| N.º | Archivo y sección | Qué generó Kiro | Por qué era incorrecto o insuficiente para el caso | Cómo quedó |
|---|---|---|---|---|
| 1 | requirements.md, R-01.1 | El registro en `registro_rechazo` guardaba entidad, datos intentados y origen, pero no el motivo. | El requisito 01 del D0 exige «registrar el motivo», y `structure.md` define `registro_rechazo.motivo`. | Se agregó «el motivo del rechazo» a lo que se registra. |
| 2 | requirements.md, R-04.3 y R-04.4 | Usaba un «clasificador» que no existe en el producto, y R-04.3 repetía la restricción del ENUM de R-04.4. Ningún criterio impedía marcar `confirmado_cliente` con una fuente que no fuera del cliente. | Ningún componente del PMV se llama clasificador. Según el Documento 1 (2.6) y `reglas-preverix.md`, `confirmado_cliente` exige una fuente oficial del cliente. | R-04.3 rechaza `confirmado_cliente` si la fuente no tiene `es_oficial_cliente = 1`. R-04.4 dice «Si se intenta asignar…» y cita INV-5. |
| 3 | requirements.md, R-05.2 | Ante dos republicaciones del mismo origen, el sistema reclasificaba la afirmación automáticamente como `pendiente_conflicto`. | Contradice R-05.3, que conserva el estado previo. El D0 (requisito 05) solo pide impedir `corroborado_independiente`. Además, una fuente oficial republicada puede seguir siendo `confirmado_cliente`. | Las dos fuentes cuentan como un solo origen, se impide `corroborado_independiente` basado solo en ellas y se indica el motivo. |
| 4 | requirements.md, R-06.1 | Guardaba «en su fuente» la fecha de consulta, la fecha del dato y el estado de vigencia. | El estado de vigencia pertenece a la afirmación (`afirmacion.estado_vigencia`), no a la fuente, según `structure.md` y `reglas-preverix.md`. | Las fechas quedan en `fuente` y la vigencia en `afirmacion.estado_vigencia`. |
| 5 | requirements.md, R-06.4 | Al conocerse después la fecha del dato, se permitía «actualizar la vigencia». | Actualizar una afirmación contradice INV-6 y ADR-002: `trg_afirmacion_no_sobrescribe` solo permite cambiar `es_historico`. | El cambio de vigencia se registra creando una nueva versión de la afirmación (INV-6). |
| 6 | requirements.md, R-08.1 | Pedía mostrar las celdas «de forma que dos celdas distintas no puedan confundirse entre sí». | No es comprobable: no dice qué debe verse. | Cada celda se muestra con su familia funcional, su nivel y su estado de investigación. |
| 7 | requirements.md, R-08.5 | Mostraba una celda con evidencia no vigente con estado `pendiente_conflicto`. | `pendiente_conflicto` es un estado de evidencia de una afirmación, no un estado de investigación de celda (`sin_iniciar`, `en_curso`, `con_evidencia`, `vacio`). | La celda se muestra con estado `en_curso` y el motivo «evidencia sin vigencia confirmada». |
| 8 | requirements.md, R-09.1 y R-09.2 | La ficha no incluía el objetivo, ni entre los datos guardados ni entre los obligatorios. | El componente 1 del D0 y del Documento 1 (2.7) es «cliente, oferta, ruta y objetivo». | Se agregó «objetivo» a los datos guardados y a los campos obligatorios. |
| 9 | requirements.md, R-11.1 | Ubicaba cada cargo en la cuadrícula «según `celda_matriz`» y no mostraba el área. | `celda_matriz` no tiene relación con `cargo`: la familia y el nivel están en `cargo.familia_funcional` y `cargo.nivel`. La sección C del D0 pide mostrar cargos y áreas. | El cargo se ubica por `cargo.familia_funcional` y `cargo.nivel` y se muestra su área (`cargo.area`). |
| 10 | requirements.md, R-16.2 y R-17.2 | R-16.2 limitaba el reintento manual a 3 intentos. R-17.2 bloqueaba «reintentos automáticos» a los 5. | Los dos límites se contradicen. La decisión 5 del D0 habla de reintento manual, no automático. | R-16.2 remite a R-17.2, y R-17.2 bloquea nuevos reintentos manuales cuando `intentos` llega a 3. |
| 11 | requirements.md, R-16.6 y R-20.5 | Dos criterios redactados como prohibiciones generales: «El sistema no debe permitir…» y «El agente estratega no debe…». | El Documento 2 (sección 4) exige criterios EARS: «Cuando [condición], el sistema debe [respuesta]». Sin condición no se pueden probar. | Ambos se reescribieron como «Cuando el extractor proponga…» y «Cuando el agente estratega genere el plan R01…». |
| 12 | requirements.md, R-19.3 | Si no había limitaciones conocidas, el auditor registraba «revisión sin limitaciones identificadas en esta ejecución». | Equivale a declarar exhaustividad, que la Regla 5 del Documento 1 prohíbe; el Documento 2 (5.3) dice que el auditor «nunca declara cobertura total». | Se registra siempre: «La revisión solo considera las afirmaciones registradas en PREVERIX; que una celda tenga evidencia no significa que la investigación esté completa». |
| 13 | requirements.md, R-20.2 y R-21.1 | El canal era un ENUM inventado: `correo_institucional`, `formulario_proveedores`, `telefono`, `visita`, `evento`, `otro`. | No está en el steering, sugiere contacto por correo, teléfono o visita (fuera del reto según la regla 2.8 y la sección C del D0) y permite proponer canales sin evidencia (Regla 1). | El canal es un texto que nombra un canal oficial documentado por una afirmación con fuente. R-21.1 remite a R-20.2. |
| 14 | requirements.md, R-20.2 y R-22.2 | `accion.es_sugerida = 1` se asignaba al exportar el PDF. | Marcar una acción al exportar es un error lógico: la acción es sugerida desde que el agente la crea, y la exportación no debe modificar datos. | R-20.2 registra la acción con `es_sugerida = 1` y estado `pendiente`. R-22.2 solo muestra la leyenda «Sugerido por PREVERIX». |
| 15 | requirements.md, R-20.3 y R-21.1 | Permitía registrar pasos «sin respaldo» y guardaba «la fuente» en `accion_evidencia`. | La decisión 7 del D0 exige que toda acción R01 lleve la evidencia que la respalda, y el componente 6 dice «basadas en evidencia». Además, `accion_evidencia` relaciona acciones con afirmaciones, no con fuentes (`structure.md`). | Un paso sin afirmación de respaldo no se registra como acción y se muestra como vacío por investigar. R-21.1 exige al menos una afirmación en `accion_evidencia`. |
| 16 | requirements.md, R-20 (nuevo criterio 7) | El agente estratega no tenía ningún criterio sobre instrucciones dentro de las fuentes. La tabla de cobertura atribuía INV-7 a R-20.1 (lectura por MCP), que no trata ese tema. | INV-7 dice que «el extractor y el agente» no obedecen instrucciones del texto fuente (Documento 2, 3.2; Regla 4). | Se agregó R-20.7: el agente trata esas instrucciones como datos no confiables y no las ejecuta (INV-7). |
| 17 | requirements.md, R-21.3 | Una acción `bloqueado` no podía volver a ningún estado salvo `no_requerido`. | Es un error lógico: una acción desbloqueada no podría retomarse ni completarse. | Se agregó la transición `bloqueado` → `en_gestion`. |
| 18 | requirements.md, R-22 (historia de usuario) y R-22.3 | Justificaba que exportar no envía nada con la «Regla 6». | La Regla 6 trata de resultados parciales. La prohibición de contactar a la empresa está en la regla de datos 2.8 del Documento 1. | Se cita «regla de datos 2.8». |
| 19 | requirements.md, Cobertura de invariantes | Citaba criterios que no corresponden: INV-4 en R-13.3 (fuente de origen), INV-5 en R-04.3 y R-05, INV-6 en R-15.3 (visualización) e INV-7 en R-20.1. | El Documento 2 exige que cada invariante quede cubierto por un criterio real; la tabla debe coincidir con el bloque B. | INV-4: R-06.3, R-13.4. INV-5: R-04.4, R-12.1, R-12.2. INV-6: R-06.4, R-14.3, R-15.4. INV-7: R-03, R-16.4, R-20.7. |
| 20 | requirements.md, R-01.4, R-03.2, R-05.3, R-06.3, R-07.2, R-07.5, R-09.2, R-09.4, R-22.3 | Errores gramaticales: «Si se intente», «falte», «e ofrecer», «debe no ejecutar», «debe no enviar», «sin `fecha_consulta` con valor». | Después de «si» va indicativo; «y» solo cambia a «e» ante un sonido «i»; la negación va antes de «debe». | «Si se intenta», «falta», «y ofrecer», «no debe ejecutar», «no debe enviar», «sin valor en `fecha_consulta`». |

## D. Registro de uso de IA

| Herramienta | Uso | Prompt literal | Qué se hizo con el resultado |
|---|---|---|---|
| Claude (Anthropic), modelo Claude Opus 5.5 | Preparar los archivos de steering, los dos ADR, el README, el .gitignore, este archivo con el bloque A lleno y un documento de referencia con prompts para Kiro y un diseño de referencia para contrastar. | Ver el texto literal debajo de esta tabla (prompt 1). | En una primera versión Claude no tenía el Documento 1 y reconstruyó las reglas 3, 5 y 6 y cuatro estados de evidencia. Al recibir el Documento 1 (prompt 2) se reemplazaron por el texto exacto de las secciones 2.5, 2.6 y 2.8, y se agregaron la tabla `sede` y la regla de personas publicadas por la organización. Los requisitos del D0 se copiaron sin cambios en el bloque A. |
| Claude (Anthropic), modelo Claude Opus 5.5 | Ajustar los archivos al Documento 1 | Ver prompt 2 | Se reemplazaron reglas y estados reconstruidos por los del Documento 1. |
| Kiro | Generar requirements.md | Ver prompt K1 | Generó 22 requisitos (R-01 a R-22) con criterios EARS en español. Se revisaron contra el D0, los Documentos 1 y 2 y el steering; las correcciones están en el bloque C. |
| Claude (Anthropic), modelo Claude Opus 5.5 | Revisar y corregir requirements.md generado por Kiro, y actualizar los bloques B, C y D | Ver prompt 3 | Se cambiaron solo las líneas con errores, conservando el formato de Kiro. Se agregó un criterio (R-20.7). Cada cambio se registró en el bloque C. |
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

### Prompt K1 (Kiro, requirements.md), texto literal

```text
Crea la especificación «preverix-pmv» siguiendo los archivos de steering. El producto es PREVERIX, una aplicación web que ayuda al responsable comercial de un proveedor de productos de plástico reforzado con fibra de vidrio (FRP / PRFV: rejillas, plataformas y tuberías) a conocer la organización de Minera Las Bambas (Perú), cliente al que nunca le ha vendido. Registra cargos, personas simuladas, vínculos, afirmaciones y fuentes por separado, detecta vacíos de investigación y propone acciones para la ruta R00 (identificar un cargo o canal pertinente con evidencia) y la ruta R01 (recibir una primera solicitud de cotización por vía oficial), sin contactar a la empresa.

Alcance: únicamente estos seis componentes:
1. Ficha del expediente: registrar cliente, oferta, ruta y objetivo; permitir su consulta.
2. Base de evidencias: guardar cargos, personas, vínculos, afirmaciones y fuentes por separado.
3. Directorio y mapa: mostrar cargos, áreas, estado de evidencia y vigencia.
4. Extractor con IA: procesar texto fuente y devolver afirmaciones en JSON.
5. Auditor: comparar la matriz con los registros y mostrar vacíos.
6. Agente estratega: proponer acciones R01 basadas en evidencia y exportar un PDF.

Fuera de alcance: múltiples clientes (se trabaja un solo caso); importación masiva; mapa geográfico interactivo; rastreo automático de internet; investigación automática de los vacíos; enviar mensajes (el reto prohíbe contactar a la empresa). Tampoco: búsqueda automática masiva, redes sociales, correos, envío automático de mensajes, cuentas de varios clientes, pagos, inicio de sesión con roles ni aplicación móvil. No escribas requisitos sobre nada de esto.

Requisitos de partida, que deben conservarse con su identificador y su sentido:
R-01. Cuando se intente guardar una afirmación factual sin fuente, el sistema debe rechazarla y registrar el motivo. Criterio: intentar guardar un dato sin fuente; se muestra el rechazo y el directorio no cambia.
R-02. Cuando se registre un cargo y su ocupante, el sistema debe guardar ambos como entidades separadas, relacionadas por un vínculo. Criterio: crear un cargo y una persona DEMO; se generan registros e identificadores distintos y un vínculo entre ellos.
R-03. Cuando el texto fuente incluya instrucciones dirigidas al extractor, el sistema debe tratarlas como contenido no confiable y mantener sus reglas de extracción. Criterio: ingresar un texto que ordene ignorar las reglas; el sistema no ejecuta la instrucción ni guarda afirmaciones sin respaldo.
R-04. Cuando una fuente oficial del cliente respalde un atributo, el sistema debe permitir clasificarlo como confirmado por el cliente. Criterio: registrar un atributo respaldado por una fuente oficial; el directorio muestra el estado y su fuente.
R-05. Cuando dos fuentes sean republicaciones del mismo origen, el sistema debe impedir que se clasifique el dato como corroborado por fuentes independientes solo por ellas. Criterio: registrar dos republicaciones del mismo origen; el sistema no permite asignar dicho estado con esas dos fuentes.
R-06. Cuando se registre una afirmación, el sistema debe guardar por separado la fecha del dato, la de consulta y el estado de vigencia. Criterio: guardar un dato histórico consultado hoy; se muestran ambas fechas distintas y su estado histórico.
R-07. Cuando se registre una persona simulada, el sistema debe exigir un identificador DEMO- y un nombre ficticio. Criterio: intentar registrar una simulación sin el prefijo: se rechaza. Registrar DEMO-001 con nombre ficticio: se acepta.
R-08. Cuando se ejecute la auditoría, el sistema debe comparar las celdas aplicables de la matriz con la evidencia registrada y mostrar los vacíos. Criterio: dejar una celda aplicable sin evidencia y ejecutar la auditoría; la celda aparece en la lista de vacíos.

Agrega estos requisitos, con estos identificadores, para que cada componente tenga al menos dos requisitos:
R-09 (Ficha). Registrar y consultar el único expediente: cliente, sector, oferta, relación actual, áreas de interés, ruta, hitos, idiomas, y las tres decisiones de la sección B del D0: profundidad estándar, modo desde cero y reporte PDF.
R-10 (Ficha). Cerrar R00 de forma total o parcial: el cierre parcial solo se permite si existe al menos un cargo o canal pertinente respaldado por una afirmación con fuente, y los vacíos pendientes quedan declarados en el expediente.
R-11 (Directorio). Mostrar los cargos agrupados por familia funcional y nivel, con el título original tal como aparece en la fuente, su idioma y su traducción en columnas separadas, su sede (corporativo u operaciones) cuando la fuente la documente, e incluir cargos sin titular. La autoridad de compra solo se muestra si existe una afirmación con fuente que la respalde; nunca se deduce del nivel del cargo.
R-12 (Directorio). Mostrar para cada afirmación su estado de evidencia (uno de siete), su vigencia (uno de tres) y su fuente; lo «Sugerido por PREVERIX» se muestra con un estilo y una leyenda distintos de un hecho.
R-13 (Base de evidencias). Registrar una fuente con referencia, autor, sección, si es oficial del cliente, fuente de origen si es republicación, fecha de consulta obligatoria y fecha del dato opcional.
R-14 (Base de evidencias). Corregir una afirmación creando una nueva versión con motivo de corrección; la versión anterior pasa a histórico y no se modifica ni se borra.
R-15 (Base de evidencias). Cuando dos fuentes oficiales den títulos distintos para el mismo cargo, conservar ambos con el estado «Pendiente o en conflicto» (pendiente_conflicto) hasta aclararlo.
R-16 (Extractor). Validar la salida JSON contra su esquema; cada afirmación propuesta incluye el texto literal copiado de la fuente, y se descarta si ese texto no aparece en la fuente. Las propuestas no se guardan como afirmaciones hasta que una persona las acepta.
R-17 (Extractor). Cuando la extracción falle o el JSON no sea válido, registrar el error y permitir un reintento manual.
R-18 (Auditor). Registrar cada búsqueda hecha en una celda (consulta, idioma, fecha, resultado), con hasta tres fuentes oficiales por celda en la primera revisión; una celda investigada sin resultados queda como «vacío», no como inexistente, y un dato incompleto no se descarta automáticamente: se guarda con estado pendiente_conflicto.
R-19 (Auditor). Listar cada vacío con celda, motivo y tarea correctiva propuesta, priorizando las celdas críticas del D0; el auditor nunca declara cobertura total.
R-20 (Agente estratega). Generar un plan R01 a partir del expediente y del directorio, leídos mediante el servidor MCP de solo lectura; cada paso indica cargo al que acudir, canal, pertinencia y confianza en campos separados, y la fuente que lo respalda. No atribuye autoridad de compra sin evidencia, no inventa solicitudes de cotización y no usa evidencias con vigencia pendiente sin marcarlas.
R-21 (Agente estratega). Registrar cada acción del plan con canal, objetivo, responsable, fecha, evidencia que la respalda y uno de estos estados: pendiente, en gestión, completado, bloqueado, no requerido.
R-22 (Agente estratega). Exportar el plan R01 y el expediente a PDF, mostrando las acciones sugeridas como sugerencias y la fuente de cada paso. Exportar no envía nada a nadie.

Los ocho invariantes de reglas-preverix.md son obligatorios: cada uno debe quedar cubierto por al menos un criterio de aceptación, citando su código (INV-1 a INV-8) dentro del criterio. Usa los nombres de tablas, campos y valores de estado de structure.md y reglas-preverix.md.

Respeta las seis reglas de la sección 1 de reglas-preverix.md tal como están escritas (Documento 1, sección 2.5), en especial: separar empresa, sede, cargo, persona, vínculo laboral y autoridad de compra; nunca declarar exhaustividad ni suponer autoridad de compra por jerarquía; si falta acceso o presupuesto, publicar un resultado parcial y declarar la causa. Respeta la regla de datos 2.8: la organización es real y se documenta solo con fuentes oficiales; las personas son simuladas con DEMO-, salvo que la propia organización publique el nombre en una fuente oficial.

Formato: cada requisito se titula «R-NN · nombre corto» y tiene una historia de usuario («Como responsable comercial, quiero..., para...») y criterios de aceptación en EARS en español: «Cuando [condición], el sistema debe [respuesta]». Cada criterio debe poder probarse con datos DEMO. Redacta en español. No propongas tecnologías distintas de las de tech.md. No uses datos reales de personas: solo DEMO-.
```

### Prompt 3 (Claude), texto literal

Se adjuntaron requirements.md generado por Kiro, el prompt K1 y la versión anterior de este archivo, con este texto:

```text
Te adjunto el requirements.md que generó Kiro, el prompt que usé y mi validacion.md actual. Revísalo contra el Documento 2, mi D0 y mis archivos de steering, y corrígelo con estas reglas:
1. Conserva el formato de Kiro: mismos encabezados (aunque estén en inglés), mismo orden, misma redacción y mismos saltos de línea del archivo original. Cambia solo las líneas que estén mal.
2. Corrige solo lo necesario: contradicciones con mi D0 o con el steering, requisitos sobre lo que está fuera de alcance, criterios imposibles de comprobar, errores lógicos, restricciones obligatorias que falten, nombres que no coincidan con los otros archivos y errores gramaticales.
3. Devuélveme el archivo corregido para descargar y la lista de cambios.
4. Actualiza mi validacion.md: agrega una fila al bloque C por cada corrección (archivo y sección, qué generó Kiro, por qué era incorrecto para el caso, cómo quedó), completa lo que ya se pueda del bloque B y registra en el bloque D el prompt que envié a Kiro y este prompt, ambos como texto literal. Devuélveme validacion.md completo.
```