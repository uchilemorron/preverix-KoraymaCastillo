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

Los requisitos citan el número de criterio de `.kiro/specs/preverix-pmv/requirements.md` corregido. Los elementos de diseño se verificaron en `.kiro/specs/preverix-pmv/design.md` corregido; entre paréntesis, la sección donde aparecen.

| Invariante | Requisito que lo cubre | Elemento de design.md que lo hace cumplir |
|---|---|---|
| INV-1. Una afirmación sin fuente no se guarda. | R-01.1, R-01.3 (también R-14.1) | Campo `afirmacion.fuente_id` NOT NULL con clave foránea a `fuente` (Data Models 2.1 y 2.2); componente `ValidadorAfirmacion` (Components 4.3); tabla `registro_rechazo` (2.1) (ADR-001). |
| INV-2. Título original, idioma y traducción en campos separados. | R-02.4, R-11.2 | Campos `cargo.titulo_original`, `cargo.idioma_titulo` y `cargo.titulo_traducido` (Data Models 2.1 y 2.2). |
| INV-3. Cargo, persona y vínculo son entidades distintas. | R-02.2, R-02.3, R-11.4 | Tablas `cargo`, `persona` y `vinculo`; `vinculo.cargo_id` admite NULL (relación `CARGO \|o--o{ VINCULO`); `persona` sin campo «cargo» (Data Models 2.1 y 2.2). |
| INV-4. Fecha de consulta obligatoria y fecha del dato opcional. | R-06.3, R-13.4 (también R-06.1) | Campos `fuente.fecha_consulta` NOT NULL y `fuente.fecha_dato` NULL (Data Models 2.1 y 2.2); `ValidadorFuente` (Components 4.3). |
| INV-5. Siete estados de evidencia, tres de vigencia; lo sugerido se distingue. | R-04.4, R-12.1, R-12.2 | Campos `afirmacion.estado_evidencia` (ENUM de 7 valores) y `afirmacion.estado_vigencia` (ENUM de 3), listados en Data Models 2.1 y 2.2; estilo `.estado-sugerido` en la pantalla Directorio (Pantallas). |
| INV-6. Una corrección no sobrescribe. | R-14.3, R-15.4 (también R-06.4, R-14.4, R-14.5) | Campos `afirmacion.linaje_id`, `afirmacion.version`, `afirmacion.es_historico` y `linaje_vigente`; trigger `trg_afirmacion_no_sobrescribe`; vista `v_afirmacion_vigente` (Data Models 2.2) (ADR-002). |
| INV-7. El texto de una fuente es dato. | R-03.1, R-03.3, R-16.4, R-20.7 | `prompts/extractor.md` con el texto delimitado como dato, esquema `esquemas/extractor.salida.json` con `instrucciones_ignoradas`, verificación de `texto_literal` contra `fuente.texto_fuente` y `prompts/estratega.md` para el agente (Data Models 2.2; contratos 3.1 y 3.3). |
| INV-8. Persona simulada con DEMO- y sin correo ni teléfono. | R-07.2, R-07.5 (también R-07.4) | `CHECK ((es_simulada = 1 AND codigo LIKE 'DEMO-%') OR (es_simulada = 0 AND fuente_nombre_id IS NOT NULL))` sobre `persona.codigo`; la tabla `persona` no tiene columnas de correo ni teléfono (Data Models 2.1 y 2.2); `ValidadorPersona` (Components 4.3). |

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
| 21 | design.md, Architecture 1.1 y 1.2 (C4) | El sistema se llamaba `prevision` en el diagrama de contexto. Había tres `UpdateRelStyle` con un número (`3`, `0`) en el lugar de un color, y uno apuntaba a una relación de n8n a MySQL que no existe. | `prevision` no es el nombre del producto. Esos parámetros de `UpdateRelStyle` son colores, no textos, así que las notas no se mostraban; y estilizar una relación inexistente es un error. | El alias pasó a `preverix` y se quitaron los tres `UpdateRelStyle`. Lo que decían ya está en las notas de cada diagrama. Los cuatro diagramas se validaron con Mermaid 11. |
| 22 | design.md, Architecture 1.2 | La aplicación PHP se conectaba al servidor MCP por «stdio local». | El contrato 3.3 y `tech.md` dicen que Gemini se llama desde n8n: el agente estratega vive en n8n, así que quien usa el MCP es n8n, no la aplicación PHP. | La relación es `n8n → MCP` («Cliente MCP de n8n») y la nota aclara que la aplicación PHP no se conecta al MCP. |
| 23 | design.md, Architecture 1.2 | El contenedor MySQL decía «19 tablas». | El diagrama ER tiene 18 tablas. | «18 tablas». |
| 24 | design.md, Components 4.1 y 4.4, Pantallas | El directorio y la herramienta `consultar_directorio` agrupaban por `celda_matriz`. La pantalla Directorio citaba «R-03 (indirectamente)». | Contradice R-11.1 corregido: `celda_matriz` no tiene relación con `cargo`. R-03 pertenece al extractor, y la pantalla atiende también R-02.2 (indicador de vacante) y R-04.2. | Se agrupa por `cargo.familia_funcional` y `cargo.nivel`, con el área. La pantalla cita R-02.2, R-04.2, R-11 y R-12. |
| 25 | design.md, Data Models 2.1 (CARGO) | `CARGO` no tenía `organizacion_id` ni `area`; solo se unía a la organización a través de una sede opcional. | Un cargo sin sede quedaba sin organización. R-11.1 corregido y la sección C del D0 exigen mostrar el área. | Se agregaron `organizacion_id` y `area`, y la relación `ORGANIZACION \|\|--o{ CARGO`. |
| 26 | design.md, Data Models 2.1 (relaciones) | `SEDE \|\|--o{ CARGO` y `CARGO \|\|--o{ VINCULO` marcaban la sede y el cargo como obligatorios. Además, `FUENTE \|\|--o{ FUENTE` hacía obligatoria la fuente de origen, `PERSONA \|o--o\| FUENTE` limitaba una fuente a una sola persona y `AFIRMACION_RESPALDO` no se relacionaba con `AFIRMACION`. | El Documento 2 (5.2) exige que el cargo del vínculo sea opcional (INV-3), y `sede_id` y `fuente_origen_id` admiten NULL. Una fuente oficial puede publicar varios nombres. | `SEDE \|o--o{ CARGO`, `CARGO \|o--o{ VINCULO`, `FUENTE \|o--o{ FUENTE`, `FUENTE \|o--o{ PERSONA` y `AFIRMACION \|\|--o{ AFIRMACION_RESPALDO`. |
| 27 | design.md, Data Models 2.1 (EXPEDIENTE) | `EXPEDIENTE` no tenía `sector` ni `relacion_actual`. | R-09.1 obliga a guardarlos, y son campos de la ficha (sección B del D0). | Se agregaron `sector` y `relacion_actual`. |
| 28 | design.md, Data Models 2.1 (AFIRMACION) y 2.2 (INV-5) | `estado_evidencia` decía solo «7 valores». | El prompt y el Documento 2 (3.2 y 5.2) exigen los siete valores de `reglas-preverix.md`; sin listarlos no se puede comprobar el ENUM. | Se listan los siete valores de evidencia y los tres de vigencia. |
| 29 | design.md, Data Models 2.1 (ACCION) | `cargo_id` era obligatorio y no existía un campo para el resultado. | El hito R00 del D0 es «cargo o canal»: un paso puede ser solo un canal. R-21.4 exige registrar el resultado (máximo 1 000 caracteres). | `cargo_id` admite NULL (`CARGO \|o--o{ ACCION`) y se agregó `resultado`. |
| 30 | design.md, Data Models 2.1 (BUSQUEDA_CELDA) | Ningún campo permitía controlar el límite de tres fuentes oficiales por celda en la primera revisión, aunque Error Handling decía que se rechaza la cuarta. | Sin datos, R-18.2 (decisión 1 del D0) no se puede cumplir ni probar. | Se agregaron `revision` y `fuentes_oficiales` (máximo 3 en la primera revisión). |
| 31 | design.md, Data Models 2.2 (INV-7) y Testing Strategy | INV-7 solo cubría el extractor y no nombraba el archivo del esquema. | INV-7 alcanza también al agente (R-20.7), y R-16.1 nombra `esquemas/extractor.salida.json`. | Se citan `prompts/extractor.md`, `esquemas/extractor.salida.json` y `prompts/estratega.md`. |
| 32 | design.md, Data Models 2.2 (semilla) | Materiales/gerencia y Materiales/profesional quedaban como «`media` o `baja`», y `002_demo.sql` también cargaba la matriz. | La matriz del D0 fija Materiales/gerencia en baja y Materiales/profesional en media. Una semilla no puede ser ambigua, y `002_demo.sql` es solo para personas DEMO-. | Materiales/profesional `media`; Materiales/gerencia y Contratos/gerencia `baja`. `001_expediente_las_bambas.sql` carga el expediente y la matriz; `002_demo.sql`, solo personas `DEMO-`. |
| 33 | design.md, Correctness Properties | Pruebas basadas en propiedades con 100 iteraciones, sin decir con qué herramienta. | En PHP esas pruebas suelen requerir una biblioteca adicional, y `tech.md` solo permite `dompdf/dompdf` y `phpunit/phpunit`. | Se escriben con PHPUnit y generadores propios con semilla fija, sin bibliotecas adicionales. |
| 34 | design.md, contrato 3.3 (agente estratega) | El esquema tenía el `canal` como ENUM con `correo_institucional`, `telefono` y `visita`, `cargo_id` obligatorio y ningún campo con las afirmaciones de respaldo. | Contradice R-20.2 corregido (canal oficial documentado, no una lista cerrada que sugiere contacto). R-20.3 y R-21.1 exigen una afirmación en `accion_evidencia`, y el cargo puede faltar si el paso es un canal. | `canal` es texto libre, `cargo_id` admite null y se agregó `afirmacion_ids` (obligatorio). El ejemplo usa un canal oficial documentado y la sección explica la regla. |
| 35 | design.md, Testing Strategy | `ValidadorFuenteTest::conFechaConsulta()` se asociaba a R-06.3, y la prueba SQL de `persona` estaba escrita como `INSERT INTO persona (codigo = 'SIN-DEMO', es_simulada = 1)`. | R-06.3 es el rechazo sin fecha de consulta; la aceptación con `fecha_dato` vacía es R-13.4. La sentencia SQL no es válida y omitía `nombre`, que es obligatorio. | Se asocia a R-13.4, y la prueba es `INSERT INTO persona (codigo, nombre, es_simulada) VALUES ('SIN-DEMO', 'Nombre Ficticio', 1)`. |
| 36 | tasks.md, Fases 1, 2 y 7 | Siete tareas no citaban ningún requisito: `composer.json`, `.env.example`, la conexión, el enrutador, el layout, `003_usuario_lector.sql` y las dos del MCP. | El Overview del propio archivo y el prompt K3 dicen que cada tarea indica los requisitos que atiende; sin ese dato no hay trazabilidad hacia el Día 3. | Cada tarea cita al menos un criterio existente (por ejemplo R-20.1 para el usuario lector y el MCP, y R-22.1 para dompdf). |
| 37 | tasks.md, Fase 1 | Archivo `config/conexion.php` con la clase `Conexion`. | `structure.md` fija que el archivo PHP se llama igual que su clase. | `config/Conexion.php`. |
| 38 | tasks.md, Fase 2 (`001_esquema.sql`) | El esquema no tenía los campos del diseño corregido: `sector`, `relacion_actual` y `objetivo` del expediente; `organizacion_id` y `area` del cargo; `revision` y `fuentes_oficiales` de la búsqueda; `cargo_id` NULL, `canal` de texto y `resultado` de la acción. Además, los estados decían solo «7 valores». | La tarea debe crear lo que exige design.md (Data Models 2.1); si no, el Día 3 se construiría con un modelo que incumple R-09.1, R-11.1, R-18.2, R-20.2 y R-21.4. | Se agregaron esos campos y se remite a los valores exactos de `reglas-preverix.md`. |
| 39 | tasks.md, Fase 2 (`001_expediente_las_bambas.sql`) | La semilla del expediente no incluía sector, relación actual, objetivo, hitos ni idiomas, y dejaba el resto de prioridades como «`media` o `baja` según el D0». | R-09.1 exige esos campos. Una semilla no puede ser ambigua: la matriz del D0 fija cada prioridad. | Se listan los campos y cada prioridad: cuatro celdas `media` y dos `baja`, además de las tres críticas. |
| 40 | tasks.md, Fase 2 (`002_demo.sql`) | La semilla DEMO insertaba fuentes, un cargo inventado de la organización y un vínculo, además de la persona. El cargo tenía el `titulo_original` «en inglés», pero el título dado estaba en español. | Contradice design.md corregido (`002_demo.sql` carga solo personas `DEMO-`) y la regla 2.8: los cargos de la organización real solo se registran desde fuentes oficiales. Además, el idioma declarado del título no coincidía con el texto. | Solo inserta personas `DEMO-001` a `DEMO-003`; los cargos y vínculos de prueba los crean las pruebas o la pantalla de evidencias. |
| 41 | tasks.md, Fase 3 (`AfirmacionRepositorio`) | `corregir()` creaba la versión nueva sin `motivo_correccion` ni su propia `fuente_id`. | R-14.1 exige ambos, y R-06.4 y R-15.4 usan este mismo método. | Se agregaron los dos campos y los requisitos R-06.4 y R-15.4. |
| 42 | tasks.md, Fase 3 (pruebas) | `dosRepublicaciones()` se asociaba a R-05.1 y `conFechaConsulta()` a R-06.3. | El rechazo de `corroborado_independiente` está en R-05.3. R-06.3 es el rechazo sin fecha de consulta, mientras que la aceptación con `fecha_dato` vacía es R-13.4 (mismo error que se corrigió en design.md). | R-05.3 y R-13.4. |
| 43 | tasks.md, Fase 3 y grafo de dependencias | No había ninguna tarea para las seis propiedades de corrección de design.md ni para sus generadores. | design.md (Correctness Properties) las define como pruebas obligatorias de la capa de validación; sin tarea, no se construirían. | Se agregó la tarea `tests/Generadores.php` y `tests/PropiedadesTest.php`, sin bibliotecas adicionales, y se incluyó en la oleada 3 del grafo. |
| 44 | tasks.md, Fase 4 (directorio y formulario de cargo) | `DirectorioControlador` agrupaba por `celda_matriz` cargando los cargos desde `v_afirmacion_vigente`, y ni el formulario ni la vista tenían el área. | Contradice R-11.1 y design.md corregidos: los cargos se agrupan por `cargo.familia_funcional` y `cargo.nivel`, y la vista solo contiene afirmaciones, no cargos. | Los cargos se leen de `cargo`, con sus afirmaciones de `v_afirmacion_vigente`; se agregó `area` al formulario y a la vista. |
| 45 | tasks.md, Fase 5 (`ExtractorControlador`) | Validaba la respuesta contra el esquema «con `json_validate()` o manualmente». | `json_validate()` solo comprueba que el texto sea JSON válido, no los campos, tipos ni ENUM del esquema que exige R-16.1. Además, faltaba quitar los estados prohibidos (R-16.6) e incrementar `intentos` (R-17.2). | Validador propio de campos, tipos y ENUM; se quitan `corroborado_independiente` y `validado_usuario`, y se incrementa `intentos`. |
| 46 | tasks.md, Fase 6 (auditor) | `AuditoriaControlador` registraba él mismo las búsquedas en `busqueda_celda`, y la vista de vacíos citaba INV-5. | El auditor no busca: la búsqueda automática en internet está fuera de alcance (D0, sección C, y Documento 1, 2.7). Las búsquedas las hace y registra el usuario. INV-5 no tiene relación con la lista de vacíos. | El auditor solo lee las búsquedas registradas; la pantalla de la matriz tiene un formulario para registrarlas a mano, con el límite de 3 fuentes oficiales. La vista de vacíos cita R-19. |
| 47 | tasks.md, Fase 7 (MCP) | `consultar_directorio` agrupaba por `celda_matriz` y ninguna tarea comprobaba que el usuario del MCP no pudiera escribir. | Mismo error que en design.md corregido. R-20.1 y `tech.md` exigen que el MCP sea de solo lectura, y eso debe probarse. | Se agrupa por `cargo.familia_funcional` y `cargo.nivel`, y se comprueba que un INSERT con `preverix_lector` falla. |
| 48 | tasks.md, Fase 8 (agente estratega) | El prompt y el esquema usaban el contrato anterior: `canal` ENUM, sin `afirmacion_ids` y sin tratar las instrucciones de las fuentes. `PlanControlador` guardaba todos los pasos sin `es_sugerida` ni estado inicial, y la vista no tenía el resultado. | Contradice design.md corregido (contrato 3.3), R-20.2, R-20.3, R-20.7, R-21.1 y R-21.4. | `canal` de texto, `cargo_id` nullable y `afirmacion_ids` obligatorio; las instrucciones de las fuentes se tratan como datos; solo se registran pasos con respaldo, con `es_sugerida=1` y estado `pendiente`; la vista muestra el resultado. |
| 49 | tasks.md, Fase 9 (verificación) | La verificación de R-02 vinculaba DEMO-001 al cargo y después esperaba ver ese mismo cargo como vacante. La de R-06 esperaba que la vigencia `historico` apareciera sola. La de «R-14 y R-15» no probaba R-15, y la de R-20 no probaba R-20.7. | Un cargo con vínculo no puede estar vacante. R-06.2 permite asignar `historico`, no lo calcula. Faltaban pruebas de dos criterios del propio título de la tarea. | Se usa un segundo cargo sin vínculo; la vigencia `historico` se asigna; se prueban los dos títulos en `pendiente_conflicto` y la instrucción incrustada en una fuente. |

## D. Registro de uso de IA

| Herramienta | Uso | Prompt literal | Qué se hizo con el resultado |
|---|---|---|---|
| Claude (Anthropic), modelo Claude Opus 5.5 | Preparar los archivos de steering, los dos ADR, el README, el .gitignore, este archivo con el bloque A lleno y un documento de referencia con prompts para Kiro y un diseño de referencia para contrastar. | Ver el texto literal debajo de esta tabla (prompt 1). | En una primera versión Claude no tenía el Documento 1 y reconstruyó las reglas 3, 5 y 6 y cuatro estados de evidencia. Al recibir el Documento 1 (prompt 2) se reemplazaron por el texto exacto de las secciones 2.5, 2.6 y 2.8, y se agregaron la tabla `sede` y la regla de personas publicadas por la organización. Los requisitos del D0 se copiaron sin cambios en el bloque A. |
| Claude (Anthropic), modelo Claude Opus 5.5 | Ajustar los archivos al Documento 1 | Ver prompt 2 | Se reemplazaron reglas y estados reconstruidos por los del Documento 1. |
| Kiro | Generar requirements.md | Ver prompt K1 | Generó 22 requisitos (R-01 a R-22) con criterios EARS en español. Se revisaron contra el D0, los Documentos 1 y 2 y el steering; las correcciones están en el bloque C. |
| Claude (Anthropic), modelo Claude Opus 5.5 | Revisar y corregir requirements.md generado por Kiro, y actualizar los bloques B, C y D | Ver prompt 3 | Se cambiaron solo las líneas con errores, conservando el formato de Kiro. Se agregó un criterio (R-20.7). Cada cambio se registró en el bloque C. |
| Kiro | Generar design.md | Ver prompt K2 | Generó el C4 de contexto y de contenedores, el modelo ER con 18 tablas, seis propiedades de corrección, los tres contratos de IA, siete pantallas, el manejo de errores y la estrategia de pruebas. Se revisó contra los Documentos 1 y 2, requirements.md, el steering y los ADR; las correcciones son las filas 21 a 35 del bloque C. |
| Claude (Anthropic), modelo Claude Opus 5.5 | Revisar y corregir design.md generado por Kiro; ajustar ADR-002, tech.md y structure.md para que coincidan con el diseño, y actualizar los bloques B, C y D | Ver prompt 4 | Se cambiaron solo las líneas con errores, conservando el formato de Kiro, y se validaron los diagramas Mermaid. ADR-002 cita R-06.4 y R-15.4; tech.md aclara que el agente usa el MCP desde n8n y que las pruebas de propiedades se escriben con PHPUnit; structure.md agrega los campos nuevos del diseño. |
| Kiro | Generar tasks.md | Ver prompt K3 | Generó tasks.md completo: nueve fases, notas y grafo de dependencias. Al final se agotaron los créditos mensuales de Kiro («You've reached your monthly usage limit») mientras revisaba su propio formato, sin afectar el archivo. Las correcciones son las filas 36 a 49 del bloque C. |
| Claude (Anthropic), modelo Claude Opus 5.5 | Revisar y corregir tasks.md generado por Kiro, y actualizar los bloques C y D | Ver prompts 5 y 6 | Primero, al ver el error de créditos, Claude propuso un tasks.md propio como contingencia (Documento 2, sección 8). No se usó, porque el archivo de Kiro estaba completo. Se corrigió el de Kiro cambiando solo las líneas con errores; se verificó que todas las tareas citan criterios existentes y que el grafo JSON es válido. |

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

### Prompt K2 (Kiro, design.md), texto literal

```text
Genera design.md para la spec preverix-pmv a partir de requirements.md y de los archivos de steering. Redacta en español y usa solo el stack de tech.md (PHP sin frameworks y MySQL sobre Laragon, HTML/CSS/JS sin frameworks, API de Gemini con JSON estructurado, servidor MCP en Python de solo lectura, n8n). Todos los diagramas en Mermaid dentro del archivo, nunca como imagen.

Incluye exactamente estas secciones:

1. Arquitectura. Diagrama C4 nivel 1 (contexto): el responsable comercial, PREVERIX, la API de Gemini y las fuentes públicas oficiales del cliente consultadas manualmente (sin conexión automática con Minera Las Bambas). Diagrama C4 nivel 2 (contenedores) con al menos: aplicación web PHP, base de datos MySQL, servicio de IA (API de Gemini), servidor MCP en Python de solo lectura y flujo de n8n. Indica que n8n y el servidor MCP no escriben en MySQL: toda escritura pasa por la aplicación PHP, y el MCP usa el usuario preverix_lector con permiso SELECT.

2. Modelo de datos. Diagrama entidad-relación en Mermaid con los nombres de tablas y campos de structure.md, incluyendo como mínimo: organizacion (con organizacion_alias en es y en), sede, cargo, persona, vinculo, fuente, afirmacion, expediente, celda_matriz y accion, más registro_rechazo, afirmacion_respaldo, extraccion, busqueda_celda, auditoria, vacio y accion_evidencia. Después del diagrama, una tabla de restricciones que muestre para cada invariante INV-1 a INV-8 el campo, la restricción o el componente que lo hace cumplir. Restricciones obligatorias: cargo.titulo_original, cargo.idioma_titulo y cargo.titulo_traducido separados; vinculo.cargo_id, fecha_inicio y fecha_fin admiten NULL; persona con codigo, nombre, es_simulada y fuente_nombre_id, y CHECK ((es_simulada = 1 AND codigo LIKE 'DEMO-%') OR (es_simulada = 0 AND fuente_nombre_id IS NOT NULL)), sin columnas de correo, teléfono ni cargo; la autoridad de compra no es una columna sino una afirmación con fuente; fuente.fecha_consulta NOT NULL y fuente.fecha_dato NULL; afirmacion.fuente_id NOT NULL; afirmacion.estado_evidencia con los siete valores y afirmacion.estado_vigencia con los tres valores de reglas-preverix.md; afirmacion.linaje_id, version y es_historico, el trigger trg_afirmacion_no_sobrescribe y la vista v_afirmacion_vigente; expediente con profundidad, modo y formato_reporte; celda_matriz con aplica, prioridad y estado_investigacion; accion con los estados pendiente, en_gestion, completado, bloqueado, no_requerido y con pertinencia y confianza en campos separados. Carga la matriz del D0 (3 familias x 3 niveles) como semilla.

3. Contratos de los tres componentes de IA. Para el extractor, el auditor y el agente estratega: un ejemplo de JSON de entrada y otro de salida, el esquema de salida para Gemini (responseSchema) y la regla que cumple. Extractor: entrada texto de la fuente y fuente_id; salida lista de afirmaciones con sujeto, atributo, valor, texto_literal y estado_sugerido; no produce afirmaciones que no estén en el texto; cumple INV-1 e INV-7 e ignora instrucciones dentro del texto. Auditor: entrada celdas de la matriz y afirmaciones vigentes; salida lista de vacíos con celda, motivo y tarea_correctiva, y un campo de limitaciones; nunca declara cobertura total. Agente estratega: entrada expediente y directorio leídos por MCP; salida plan R01 con paso, cargo, canal, pertinencia, confianza y fuente; separa pertinencia de confianza y no inventa solicitudes de cotización. Usa solo datos DEMO en los ejemplos.

4. Componentes de la aplicación PHP: controladores, repositorios y servicios, incluidos ValidadorAfirmacion, ValidadorPersona, AfirmacionRepositorio::corregir(), ClienteN8n y ExportadorPdf (dompdf). Lista las herramientas del servidor MCP, todas de lectura.

5. Pantallas. Tabla con al menos siete pantallas (expediente, evidencias, directorio, extractor, auditoría, plan, rechazos), el propósito de cada una y los requisitos R-NN que atiende.

6. Manejo de errores y estrategia de pruebas, referida a los criterios de aceptación.

No agregues autenticación con roles, envío de correos, colas de mensajes, Docker obligatorio, ORM ni frameworks. Respeta los ADR de docs/adr.
```

### Prompt 4 (Claude), texto literal

Se adjuntaron design.md generado por Kiro, el prompt K2 y la versión anterior de este archivo, con este texto:

```text
Revisa en especial las nueve entidades contra las restricciones de la sección 5.2 (organización con alias en español e inglés y dominio; vínculo con cargo opcional; fuente con autor, sección y ambas fechas; afirmación con sujeto, atributo y valor; celda con aplicabilidad, prioridad y estado; acción con responsable, fecha y canal), que los tres contratos tengan entrada y salida con los campos de la sección 5.3, que el C4 muestre Gemini como sistema externo, y que los ADR y tech.md coincidan con el diseño. Si un ADR o tech.md necesita ajustarse, devuélvemelo también.

Te adjunto mi Design.md, validacion.md y el prompt utilizado.
```

### Prompt K3 (Kiro, tasks.md), texto literal

```text
Genera tasks.md para la spec preverix-pmv a partir de design.md. Redacta en español. Cada tarea es una casilla de verificación, pequeña (menos de 2 horas), con el archivo o carpeta que crea según structure.md y los requisitos R-NN que atiende. Ordénalas así:
1. Base: composer.json solo con dompdf/dompdf y phpunit/phpunit, .env.example sin valores reales, conexión PDO en config/.
2. Base de datos: database/migraciones/001_esquema.sql con todas las tablas y restricciones, 002_triggers_vistas.sql con trg_afirmacion_no_sobrescribe y v_afirmacion_vigente, 003_usuario_lector.sql con preverix_lector (solo SELECT), y semillas con el expediente de Minera Las Bambas, la matriz 3x3 del D0 y personas DEMO-.
3. Validadores y repositorios con pruebas PHPUnit para INV-1 a INV-8 (una prueba por invariante como mínimo).
4. Pantallas: expediente, evidencias, directorio, rechazos.
5. Extractor: prompts/extractor.md, esquemas/extractor.salida.json, flujo n8n, pantalla de revisión de propuestas, reintento manual y prueba con un texto que contiene una instrucción incrustada (R-03).
6. Auditor: busqueda_celda, prompts/auditor.md, esquema, flujo n8n y pantalla de vacíos.
7. Servidor MCP de solo lectura en mcp/servidor_preverix.py con sus herramientas.
8. Agente estratega: prompts/estratega.md, esquema, flujo n8n que usa el MCP, registro de acciones y exportación a PDF con dompdf.
9. Verificación final: recorrer los criterios de aceptación R-01 a R-22.
Hoy no se ejecuta ninguna tarea. No agregues tareas sobre autenticación con roles, correos, mensajería, despliegue en la nube ni tecnologías ajenas a tech.md.
```

### Prompt 5 (Claude), texto literal

Se adjuntó una captura de pantalla del editor, sin texto adicional. La captura mostraba el chat de Kiro detenido con el error «Error sending prompt: You've reached your monthly usage limit. Please return next month to continue building.»

### Prompt 6 (Claude), texto literal

Se adjuntó tasks.md generado por Kiro, con este texto:

```text
Esto es lo que dejó a medias Kiro
```