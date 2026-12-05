# Requirements Document

## Introduction

PREVERIX es una aplicación web que ayuda al responsable comercial de un proveedor de productos FRP/PRFV (rejillas, plataformas y tuberías) a conocer la organización de Minera Las Bambas (Perú), un cliente al que nunca le ha vendido, antes de intentar venderle. El sistema registra cargos, personas simuladas (DEMO-), vínculos, afirmaciones y fuentes por separado; muestra qué está respaldado por evidencia y qué no; detecta los vacíos de la investigación y propone un plan de acción para conseguir la primera solicitud de cotización (RFQ) por una vía oficial.

El PMV comprende seis componentes: ficha del expediente, base de evidencias, directorio y mapa, extractor con IA, auditor y agente estratega. PREVERIX no contacta a la empresa, no envía mensajes y no inventa datos: toda afirmación factual apunta a una fuente registrada.

Rutas de trabajo: R00 (conocer la organización; se logra al identificar un cargo o canal pertinente con evidencia) y R01 (conseguir la primera RFQ por vía oficial).

## Fuera de alcance

Múltiples clientes, importación masiva, mapa geográfico interactivo, rastreo automático de internet, investigación automática de vacíos, envío de mensajes, búsqueda masiva automática, extracción de redes sociales, generación y envío de correos, cuentas de varios clientes, pagos, inicio de sesión con varios roles y aplicaciones móviles. No se escriben requisitos sobre estos temas.

## Glossary

- **Sistema**: la aplicación web PREVERIX, escrita en PHP/MySQL sin frameworks, con HTML, CSS y JavaScript.
- **Expediente**: ficha única del caso: cliente, sector, oferta, relación actual, áreas de interés, ruta, hitos, idiomas, profundidad, modo y formato de reporte.
- **Fuente**: origen documental de un dato: `enlace`, `documento` o `atestacion_usuario`. Guarda `fecha_consulta` (obligatoria) y `fecha_dato` (opcional).
- **Afirmación**: dato atómico sobre un sujeto (cargo, persona, vinculo, sede, organizacion), con `texto_literal` copiado de la fuente, `fuente_id` obligatoria, `estado_evidencia` y `estado_vigencia`.
- **Cargo**: puesto documentado, con `titulo_original`, `idioma_titulo` y `titulo_traducido` en campos separados (INV-2).
- **Persona**: profesional, real solo si la organización publica su nombre en fuente oficial; simulada si su código empieza por `DEMO-` (INV-8).
- **Vinculo**: relación entre persona, organización y cargo; `cargo_id` admite NULL.
- **Celda de la matriz**: intersección de familia funcional (`compras_bienes`, `contratos`, `materiales_almacenes`) y nivel (`gerencia`, `jefatura_superintendencia`, `profesional`) en `celda_matriz`.
- **Vacío**: celda investigada sin resultados; no demuestra inexistencia (Regla 3).
- **Extractor**: flujo n8n con Gemini que procesa `fuente.texto_fuente` y devuelve propuestas de afirmaciones en JSON.
- **Auditor**: componente que compara la matriz con la evidencia registrada y lista los vacíos.
- **Agente estratega**: componente que propone el plan R01 leyendo datos vía el servidor MCP de solo lectura.
- **R00**: ruta de conocer la organización. Se cierra al identificar un cargo o canal pertinente respaldado por evidencia.
- **R01**: ruta de conseguir la primera RFQ por vía oficial.
- **Autoridad de compra**: atributo que solo existe como afirmación con fuente (`atributo = 'autoridad_compra'`); nunca se deduce del nivel del cargo.

## Requirements

### R-01 · Rechazo de afirmaciones sin fuente

**User Story:** Como responsable comercial, quiero que el sistema rechace toda afirmación factual sin fuente, para que el expediente no contenga datos inventados (INV-1).

#### Acceptance Criteria

1. Cuando se intente guardar una afirmación factual sin `fuente_id`, el sistema debe rechazar el guardado antes de persistir la afirmación y registrar en `registro_rechazo` la entidad afectada, el motivo del rechazo, los datos intentados (con un máximo de 1 000 caracteres por campo de datos) y el origen del intento (formulario o extractor), de modo que el rechazo sea auditable (INV-1).
2. Cuando una afirmación sin fuente sea rechazada, el sistema debe mostrar al usuario un mensaje de error indicando la ausencia de fuente, conservar los datos intentados en el formulario para su corrección y no crear, modificar ni eliminar ningún registro del directorio (INV-1).
3. Cuando se intente insertar directamente en MySQL una afirmación con `fuente_id` NULL, el sistema debe rechazar la operación por la restricción `NOT NULL` de `afirmacion.fuente_id` sin crear ningún registro en la tabla (INV-1).
4. Si se intenta guardar una afirmación cuyo `fuente_id` no exista en la tabla `fuente` o no sea válido, el sistema debe rechazar el guardado, mostrar un mensaje de error indicando la fuente inválida y registrar el rechazo en `registro_rechazo`, sin persistir la afirmación.

### R-02 · Cargo y persona como entidades separadas

**User Story:** Como responsable comercial, quiero que el sistema guarde un cargo y su ocupante como entidades separadas, para que la estructura organizacional no dependa de personas individuales (INV-2, INV-3).

#### Acceptance Criteria

1. Cuando se registre un cargo y su ocupante, el sistema debe crear un registro en `cargo`, un registro en `persona` y un registro en `vinculo` que los relacione, sin almacenar datos del cargo dentro de `persona` ni datos de la persona dentro de `cargo`.
2. Cuando se registre un cargo sin titular, el sistema debe aceptar el registro y mostrarlo en el directorio con un indicador de cargo vacante, distinguible de un cargo con titular (INV-3).
3. Cuando se registre una persona que no ocupa ningún cargo, el sistema debe aceptar el registro como persona sin cargo vigente y mostrarla en el directorio sin cargo asociado (INV-3).
4. Cuando se registre el título de un cargo, el sistema debe guardar en `cargo.titulo_original` el texto exactamente como aparece en la fuente, y almacenar por separado `cargo.idioma_titulo` y `cargo.titulo_traducido`, sin modificar el texto original (INV-2).

### R-03 · Instrucciones dentro de la fuente son dato no confiable

**User Story:** Como responsable comercial, quiero que el texto de una fuente se trate como dato, para que instrucciones maliciosas o accidentales dentro del texto no cambien el comportamiento del sistema (INV-7).

#### Acceptance Criteria

1. Cuando el texto fuente incluya instrucciones (segmentos de texto con forma de mandato o directiva dirigidos al extractor, por ejemplo: ignorar las reglas, extraer datos adicionales, alterar la salida), el sistema debe tratarlas como contenido no confiable y aplicar las reglas de extracción definidas, sin que el contenido las altere (INV-7).
2. Cuando el extractor procese un texto que ordene ignorar las reglas, el sistema no debe ejecutar esa orden: las afirmaciones extraídas deben cumplir las mismas reglas que un texto sin instrucciones, y ninguna afirmación sin respaldo en la fuente debe guardarse.
3. Cuando el extractor detecte instrucciones en el texto fuente, el sistema debe reportar cada segmento detectado en el campo `instrucciones_ignoradas` de la salida JSON, con un máximo de 100 segmentos reportados por fuente (INV-7).

### R-04 · Clasificación como confirmado por el cliente

**User Story:** Como responsable comercial, quiero clasificar un atributo como `confirmado_cliente` cuando una fuente oficial del cliente lo respalda, para distinguir lo confirmado de lo inferido (INV-5).

#### Acceptance Criteria

1. Cuando una fuente con `es_oficial_cliente = 1` afirme el valor de un atributo con el mismo valor que la afirmación, el sistema debe permitir clasificar la afirmación como `confirmado_cliente`.
2. Cuando una afirmación esté clasificada como `confirmado_cliente`, el sistema debe mostrar en el directorio el estado de la afirmación y un identificador de su fuente, visibles en la misma vista del atributo (INV-5).
3. Si se intenta clasificar como `confirmado_cliente` una afirmación cuya fuente no tiene `es_oficial_cliente = 1`, el sistema debe rechazar la clasificación, mostrar un mensaje que indique que se requiere una fuente oficial del cliente y conservar el estado de evidencia anterior.
4. Si se intenta asignar a una afirmación un valor de `estado_evidencia` distinto de los siete valores del ENUM, el sistema debe rechazar la asignación, mostrar un mensaje de error indicando el valor no permitido y conservar el estado de evidencia anterior (INV-5).

### R-05 · Republicaciones no corroboran de forma independiente

**User Story:** Como responsable comercial, quiero que dos republicaciones del mismo origen no cuenten como corroboración independiente, para no sobreestimar la confianza de un dato (INV-5).

#### Acceptance Criteria

1. Cuando se comparen los orígenes de dos fuentes que respaldan la misma afirmación, el sistema debe compararlos por `COALESCE(fuente.fuente_origen_id, fuente.id)` en toda evaluación de independencia.
2. Si las dos fuentes que respaldan una misma afirmación tienen el mismo valor de `COALESCE(fuente.fuente_origen_id, fuente.id)`, el sistema debe contarlas como un solo origen al evaluar la independencia, impedir el estado `corroborado_independiente` basado solo en ellas e indicar el motivo: falta de independencia de origen.
3. Si se intenta asignar `corroborado_independiente` a una afirmación cuyas fuentes respaldantes compartan el valor de `COALESCE(fuente.fuente_origen_id, fuente.id)`, el sistema debe rechazar la asignación, mantener el estado previo y mostrar un error que indique la falta de independencia.
4. Cuando dos o más fuentes con valores distintos de `COALESCE(fuente.fuente_origen_id, fuente.id)` respalden la misma afirmación con el mismo valor del dato, el sistema debe permitir asignar `corroborado_independiente`.

### R-06 · Fechas del dato y de la consulta por separado

**User Story:** Como responsable comercial, quiero que toda fuente guarde la fecha de la consulta y la fecha del dato por separado, para saber si una página consultada hoy contiene información antigua (INV-4).

#### Acceptance Criteria

1. Cuando se registre una afirmación, el sistema debe guardar `fuente.fecha_consulta` y `fuente.fecha_dato` en su fuente y `afirmacion.estado_vigencia` en la afirmación, en tres campos separados, sin derivar uno de otro (INV-4).
2. Cuando se registre un dato con `fecha_dato` anterior a su `fecha_consulta`, el sistema debe mostrar ambas fechas de forma visible y distinguible y permitir el estado de vigencia `historico`.
3. Si se intenta registrar una fuente sin valor en `fecha_consulta`, el sistema debe rechazar el registro con un error que indique el campo obligatorio, sin guardar `fecha_dato` ni estado de vigencia (INV-4).
4. Cuando no se conozca la fecha del dato, el sistema debe guardar `fecha_dato` como NULL y fijar la vigencia en `pendiente`; cuando se registre posteriormente la `fecha_dato`, el sistema debe registrar el cambio de vigencia creando una nueva versión de la afirmación, sin modificar la anterior (INV-6).

### R-07 · Personas simuladas con identificador DEMO-

**User Story:** Como responsable comercial, quiero que toda persona simulada lleve un identificador DEMO- y un nombre ficticio, para cumplir la regla de minimización de datos personales (INV-8).

#### Acceptance Criteria

1. Cuando se registre una persona simulada, el sistema debe exigir un código que empiece por `DEMO-` y un nombre que no coincida, ignorando mayúsculas y espacios, con el nombre de ninguna persona registrada con `es_simulada = 0`.
2. Si se intenta registrar una persona simulada con un código sin el prefijo `DEMO-`, el sistema debe rechazar el registro con un error que indique el formato exigido, por la restricción `CHECK` de `persona.codigo` (INV-8).
3. Cuando se registre `DEMO-001` con un nombre que no coincida con ninguna persona no simulada, el sistema debe aceptar el registro con `es_simulada = 1`.
4. Cuando se registre una persona real, el sistema debe exigir `fuente_nombre_id` apuntando a una fuente con `es_oficial_cliente = 1`; si la fuente no cumple esa condición o falta, el sistema debe rechazar el registro con un error que lo indique (INV-8).
5. Si se intenta registrar o modificar una persona incluyendo correo, teléfono, redes sociales, documento de identidad o dirección, el sistema debe rechazar el registro con un error que indique el dato personal no permitido y no almacenar esos campos en la tabla `persona` (INV-8).

### R-08 · Auditoría compara matriz con evidencia

**User Story:** Como responsable comercial, quiero ejecutar la auditoría y ver qué celdas aplicables de la matriz carecen de evidencia, para saber qué falta investigar.

#### Acceptance Criteria

1. Cuando se ejecute la auditoría, el sistema debe comparar cada celda aplicable de `celda_matriz` con la evidencia registrada y mostrar, por cada celda, su familia funcional, su nivel y su estado de investigación.
2. Si una celda aplicable no tiene ninguna evidencia registrada ni registro de búsqueda, el sistema debe mostrarla en la lista de vacíos con estado `sin_iniciar`.
3. Cuando una celda aplicable tenga al menos una evidencia con vigencia `vigente`, el sistema debe mostrarla con estado `con_evidencia` y excluirla de la lista de vacíos.
4. Si una celda aplicable tiene registro de una búsqueda sin resultados y sin evidencia, el sistema debe mostrarla con estado `vacio`, distinto de `sin_iniciar`.
5. Si una celda aplicable tiene evidencia registrada pero ninguna con vigencia `vigente`, el sistema debe mostrarla en la lista de vacíos con estado `en_curso` y el motivo «evidencia sin vigencia confirmada».

### R-09 · Ficha del expediente

**User Story:** Como responsable comercial, quiero registrar y consultar el único expediente del caso, para tener el contexto de la investigación disponible en todo momento.

#### Acceptance Criteria

1. Cuando se registre el expediente, el sistema debe guardar en la tabla `expediente` el cliente, sector, oferta, relación actual, áreas de interés, ruta, objetivo, hitos, idiomas, profundidad estándar, modo desde cero y reporte PDF, y fijar `estado_r00` en `en_curso`.
2. Si alguno de los campos obligatorios del expediente (cliente, sector, oferta, ruta, objetivo) falta al registrar, el sistema debe rechazar el registro completo con un mensaje que indique el campo faltante, sin guardar ninguna fila parcial en `expediente`.
3. Cuando se consulte la ficha del expediente, el sistema debe mostrar todos los campos registrados y permitir su edición.
4. Cuando ya exista un expediente, el sistema debe impedir crear un segundo expediente, mostrar un mensaje que indique que ya existe uno y ofrecer editar la ficha existente.

### R-10 · Cierre de R00 total o parcial

**User Story:** Como responsable comercial, quiero cerrar R00 de forma total o parcial, para avanzar a R01 solo con lo respaldado y sabiendo qué falta.

#### Acceptance Criteria

1. Cuando se cierre R00, el sistema debe registrar el resultado en `expediente.estado_r00` usando los valores `cerrado_total`, `cerrado_parcial` o `en_curso`, y guardar la fecha de cierre.
2. Cuando el cierre sea total, el sistema debe exigir que las nueve celdas aplicables de `celda_matriz` tengan estado `con_evidencia`; si alguna no lo tiene, el sistema debe rechazar el cierre total y ofrecer el cierre parcial.
3. Cuando el cierre sea parcial, el sistema debe exigir al menos un cargo o canal pertinente respaldado por una afirmación con `fuente_id` y `estado_evidencia` distinto de `sugerido_preverix` y `pendiente_conflicto`.
4. Cuando el cierre sea parcial, el sistema debe declarar los vacíos pendientes (celdas con estado `vacio` o `sin_iniciar`, con su motivo) en el expediente, visibles en la ficha y exportables al PDF.
5. Si no existe ningún cargo o canal pertinente respaldado según el criterio anterior, el sistema debe impedir todo cierre de R00 y mantener `estado_r00` en `en_curso`.

### R-11 · Directorio agrupado por celdas de la matriz

**User Story:** Como responsable comercial, quiero ver los cargos agrupados por familia funcional y nivel, para ubicar rápidamente el área pertinente de mi oferta.

#### Acceptance Criteria

1. Cuando se muestre el directorio, el sistema debe agrupar los cargos en una cuadrícula de tres familias funcionales (`compras_bienes`, `contratos`, `materiales_almacenes`) por tres niveles (`gerencia`, `jefatura_superintendencia`, `profesional`), mostrando cada cargo exactamente en la celda que le corresponde según `cargo.familia_funcional` y `cargo.nivel`, junto con su área (`cargo.area`).
2. Cuando se muestre un cargo, el sistema debe mostrar `cargo.titulo_original` tal como aparece en la fuente, `cargo.idioma_titulo` y `cargo.titulo_traducido` en columnas separadas; si el título original ya está en español, `titulo_traducido` puede quedar vacío (INV-2).
3. Cuando la fuente documente la sede de un cargo, el sistema debe mostrar `sede.tipo` (`corporativo` o `operaciones`); cuando no esté documentada, el sistema debe mostrar el campo vacío sin inferir un valor.
4. Cuando un cargo no tenga titular, el sistema debe mostrarlo igualmente en el directorio con el indicador de cargo vacante (INV-3).
5. Cuando exista una afirmación con `atributo = 'autoridad_compra'`, fuente válida y vigencia `vigente`, el sistema debe mostrar la autoridad de compra de ese cargo.
6. Cuando no exista tal afirmación, el sistema debe mostrar «no documentada» para ese campo y no deducir la autoridad de compra del nivel del cargo.

### R-12 · Estados de evidencia y vigencia visibles

**User Story:** Como responsable comercial, quiero ver el estado de evidencia y de vigencia de cada afirmación con su fuente, para distinguir un hecho confirmado de una sugerencia del sistema (INV-5).

#### Acceptance Criteria

1. Cuando se muestre una afirmación en el directorio, el sistema debe mostrar su `estado_evidencia` usando exactamente uno de los siete valores: `confirmado_cliente`, `declarado_profesional`, `corroborado_independiente`, `reportado_tercero`, `sugerido_preverix`, `pendiente_conflicto`, `validado_usuario`; su `estado_vigencia` usando exactamente uno de los tres valores: `vigente`, `pendiente`, `historico`; y la referencia de su fuente (INV-5).
2. Cuando el estado sea `sugerido_preverix`, el sistema debe mostrar la afirmación con estilo `.estado-sugerido` y la leyenda «Sugerido por PREVERIX», visualmente distinto de cualquier otro estado (INV-5).
3. Cuando una afirmación tenga estado de vigencia `historico`, el sistema debe mostrarla en una sección separada de las afirmaciones con vigencia `vigente` o `pendiente`, con una etiqueta que indique que es histórica.

### R-13 · Registro de fuentes

**User Story:** Como responsable comercial, quiero registrar cada fuente con sus metadatos, para poder auditar el respaldo de cualquier dato (INV-4).

#### Acceptance Criteria

1. Cuando se registre una fuente, el sistema debe guardar referencia (1-500 caracteres), autor (1-200 caracteres), sección (1-200 caracteres), `es_oficial_cliente` (booleano), tipo con valor exactamente uno de (`enlace`, `documento`, `atestacion_usuario`) y `texto_fuente` (1-10 000 caracteres) (INV-4).
2. Si falta alguno de los campos obligatorios, o si `tipo` toma un valor fuera del ENUM, o si algún campo excede su longitud máxima, el sistema debe rechazar el registro completo con un mensaje que indique el campo inválido, sin guardar ninguna fuente parcial.
3. Cuando la fuente sea una republicación, el sistema debe permitir registrar `fuente_origen_id` apuntando a una fuente existente; si el valor no corresponde a una fuente existente, el sistema debe rechazar el registro con un mensaje de error.
4. Cuando se registre una fuente, el sistema debe exigir `fecha_consulta` con fecha válida en formato ISO 8601 no posterior a la fecha actual, y permitir `fecha_dato` vacía (INV-4).
5. Si `fecha_consulta` falta, tiene formato inválido o es posterior a la fecha actual, el sistema debe rechazar el registro de la fuente con un mensaje que indique el motivo, sin guardar ninguna fuente parcial.

### R-14 · Corrección crea versión nueva, no sobrescribe

**User Story:** Como responsable comercial, quiero corregir una afirmación sin destruir la versión anterior, para conservar qué se sabía, cuándo y con qué fuente (INV-6).

#### Acceptance Criteria

1. Cuando se corrija una afirmación, el sistema debe crear una nueva versión con el mismo `linaje_id`, `version` igual a la versión vigente del linaje más 1, `motivo_correccion` obligatorio (1-500 caracteres) y su propia `fuente_id` correspondiente a una fuente ya registrada (INV-1).
2. Si `motivo_correccion` falta o excede 500 caracteres, o si `fuente_id` no corresponde a una fuente existente, el sistema debe rechazar la corrección con un mensaje que indique el campo inválido, sin crear la nueva versión ni alterar la afirmación vigente.
3. Cuando se cree la nueva versión, el sistema debe marcar la anterior con `es_historico = 1` sin modificar ni borrar sus otros campos (INV-6).
4. Cuando se ejecute un `UPDATE` que modifique campos distintos de `es_historico` sobre `afirmacion`, el trigger `trg_afirmacion_no_sobrescribe` debe anular la operación sin cambiar ningún registro y devolver un error indicando que la sobrescritura no está permitida.
5. Cuando se ejecute un `DELETE` sobre `afirmacion`, el trigger debe anular la operación sin eliminar ningún registro y devolver un error indicando que el borrado no está permitido.
6. Cuando existan varias versiones del mismo linaje, el sistema debe mostrar en `v_afirmacion_vigente` únicamente la versión con `es_historico = 0` (exactamente una por linaje) y permitir consultar el historial completo de versiones del linaje ordenadas por `version` ascendente.

### R-15 · Títulos oficiales en conflicto se conservan ambos

**User Story:** Como responsable comercial, quiero que dos títulos oficiales distintos para el mismo cargo se conserven ambos, para no perder información mientras se aclara el conflicto.

#### Acceptance Criteria

1. Cuando dos fuentes con `es_oficial_cliente = 1` respalden títulos distintos para el mismo cargo, el sistema debe conservar ambas afirmaciones con estado `pendiente_conflicto`, sin sobrescribir, marcar histórica ni eliminar ninguna de las dos.
2. Cuando un dato esté incompleto o resulte ambiguo, el sistema debe guardarlo con estado `pendiente_conflicto` en lugar de eliminarlo, conservando los campos disponibles y la fuente registrada.
3. Mientras exista una afirmación en estado `pendiente_conflicto` para un cargo, el sistema debe mostrar ambas afirmaciones marcadas como conflicto, en lugar de presentar un único título como confirmado.
4. Cuando una persona aclare el conflicto, el sistema debe permitir resolverlo creando una nueva versión de la afirmación con el título resuelto y su fuente (INV-6); al crearse esa versión, las afirmaciones en conflicto deben quedar marcadas `es_historico = 1` sin borrar sus campos.

### R-16 · Validación de la salida del extractor

**User Story:** Como responsable comercial, quiero que toda salida del extractor se valide contra su esquema y cite texto literal, para que ninguna afirmación propuesta invente contenido (INV-7).

#### Acceptance Criteria

1. Cuando llegue la respuesta JSON del extractor, el sistema debe validarla contra el esquema `esquemas/extractor.salida.json` antes de usarla, y no debe usar ningún dato de la respuesta mientras la validación no haya pasado (INV-7).
2. Si el JSON no valida contra el esquema, el sistema debe registrar el error, mostrar al usuario un mensaje indicando el fallo de validación y ofrecer reintento manual según R-17.2; las respuestas reintentadas deben pasar por la misma validación.
3. Cuando el extractor proponga una afirmación, el sistema debe incluir en la propuesta el `texto_literal` copiado de la fuente.
4. Si el `texto_literal` no aparece como subcadena exacta, carácter por carácter, dentro de `fuente.texto_fuente`, el sistema debe descartar la propuesta y registrar el descarte con su motivo, sin guardarla como afirmación (INV-7).
5. Cuando el extractor proponga afirmaciones, el sistema debe mostrarlas como propuestas y no guardarlas como afirmaciones hasta que una persona las acepte.
6. Cuando el extractor proponga una afirmación con estado `corroborado_independiente` o `validado_usuario`, el sistema debe descartar ese estado y dejar la propuesta sin estado sugerido; esos estados solo puede asignarlos una persona, con las reglas de R-05 o con una fuente de tipo `atestacion_usuario`.

### R-17 · Manejo de fallos de extracción

**User Story:** Como responsable comercial, quiero que una extracción fallida quede registrada con su error y permita reintento, para no perder el trabajo de investigación (Regla 6).

#### Acceptance Criteria

1. Cuando la extracción falle o el JSON no sea parseable o estructuralmente inválido, el sistema debe registrar el error en `extraccion.error` y marcar `extraccion.estado = 'fallida'`.
2. Cuando una extracción haya fallado, el sistema debe permitir un reintento manual e incrementar `extraccion.intentos`; si `intentos` alcanza 3, el sistema debe bloquear nuevos reintentos y mostrar un mensaje que indique la necesidad de revisar el texto de la fuente.
3. Cuando la extracción sea exitosa, el sistema debe marcar `extraccion.estado = 'procesada'` y guardar el `respuesta_json`.
4. Cuando el tiempo de respuesta del flujo de extracción supere 30 segundos, el sistema debe registrar un error de tiempo de espera en `extraccion.error` y marcar `extraccion.estado = 'fallida'`, preservando los datos previos de la tabla `extraccion`.

### R-18 · Registro de búsquedas y celdas vacías

**User Story:** Como responsable comercial, quiero que cada búsqueda quede registrada y que una celda investigada sin resultados se trate como vacío, para no confundir ausencia de búsqueda con ausencia de dato (Regla 3).

#### Acceptance Criteria

1. Cuando se realice una búsqueda sobre una celda, el sistema debe registrarla en `busqueda_celda` con la consulta (máximo 500 caracteres), el idioma (valor `es` o `en`), la fecha en formato ISO 8601 y el resultado.
2. Cuando se investigue una celda, el sistema debe permitir registrar hasta tres fuentes oficiales (`es_oficial_cliente = 1`) en la primera revisión; si se intenta registrar una cuarta fuente oficial en la misma celda y revisión, el sistema debe rechazarla con un mensaje que indique el límite.
3. Cuando una celda investigada no arroje resultados (cero fuentes registradas tras la búsqueda), el sistema debe marcarla como `vacio`, distinto de `sin_iniciar`, con la búsqueda asociada como evidencia de que se investigó (Regla 3).
4. Cuando un dato esté incompleto (tiene valor pero carece de algún campo requerido), el sistema debe guardarlo con estado `pendiente_conflicto` en lugar de descartarlo automáticamente.

### R-19 · Vacíos con tarea correctiva y limitaciones

**User Story:** Como responsable comercial, quiero ver cada vacío con su motivo y una tarea correctiva propuesta, para saber qué hacer a continuación sin creer que la cobertura es total (Regla 5).

#### Acceptance Criteria

1. Cuando el auditor detecte un vacío, el sistema debe registrarlo en la tabla `vacio` con la `celda_matriz_id`, el motivo (máximo 500 caracteres) y la tarea correctiva propuesta (máximo 500 caracteres).
2. Cuando se muestren los vacíos, el sistema debe listarlos en el siguiente orden de prioridad: primero Compras/jefatura_superintendencia, luego Compras/profesional, luego Materiales/jefatura_superintendencia; a continuación, el resto de celdas con prioridad `media` antes que `baja`.
3. Cuando el auditor devuelva resultados, el sistema debe incluir siempre el campo `auditoria.limitaciones` con al menos una descripción de los datos no revisados o fuentes no consultadas; si no se detectan limitaciones específicas, el sistema debe registrar «La revisión solo considera las afirmaciones registradas en PREVERIX; que una celda tenga evidencia no significa que la investigación esté completa», porque el auditor nunca declara cobertura total (Regla 5).
4. Si `auditoria.limitaciones` está vacío al cerrar una ejecución de auditoría, el sistema debe rechazar el cierre de esa ejecución con un mensaje que indique la obligatoriedad del campo.

### R-20 · Plan R01 basado en evidencia vía MCP

**User Story:** Como responsable comercial, quiero un plan R01 propuesto a partir del expediente y del directorio con la fuente de cada paso, para actuar solo sobre datos respaldados (INV-7).

#### Acceptance Criteria

1. Cuando el agente estratega genere el plan R01, el sistema debe leer el expediente y el directorio mediante el servidor MCP de solo lectura con usuario `preverix_lector`, sin escribir directamente en MySQL.
2. Cuando el agente proponga un paso, el sistema debe registrar en `accion` el `cargo_id`, el `canal` (texto de 1-200 caracteres que nombra un canal oficial documentado por una afirmación con fuente, por ejemplo el registro de proveedores del cliente), la `pertinencia` (`alta`, `media` o `baja`) y la `confianza` (`alta`, `media` o `baja`) en campos separados, con `es_sugerida = 1` y estado `pendiente`.
3. Cuando un paso del plan se base en evidencia, el sistema debe registrar en `accion_evidencia` la afirmación que lo respalda, y por ella su fuente; si un paso no tiene ninguna afirmación que lo respalde, el sistema no debe registrarlo como acción y debe mostrarlo aparte como vacío por investigar.
4. Cuando no exista una afirmación con `atributo = 'autoridad_compra'`, fuente válida y vigencia `vigente` para un cargo, el agente estratega no debe atribuirle autoridad de compra en ningún paso (Regla 5).
5. Cuando el agente estratega genere el plan R01, el sistema debe impedir que registre una RFQ como recibida o que genere su contenido; una RFQ solo puede registrarse por entrada manual del usuario.
6. Cuando una evidencia tenga vigencia `pendiente`, el agente debe marcarla explícitamente en el paso que la usa, con la etiqueta «vigencia pendiente» visible en la interfaz y en el PDF.
7. Cuando los datos leídos mediante el servidor MCP incluyan texto de una fuente con instrucciones dirigidas al agente, el sistema debe tratarlas como datos no confiables: el agente estratega no debe ejecutarlas y el plan debe cumplir las mismas reglas que sin ellas (INV-7).

### R-21 · Acciones del plan R01

**User Story:** Como responsable comercial, quiero registrar y gestionar cada acción del plan R01 con su estado, para dar seguimiento hasta la primera RFQ.

#### Acceptance Criteria

1. Cuando se registre una acción, el sistema debe guardar los campos obligatorios: `canal` (según R-20.2), `objetivo` (1-500 caracteres), `responsable` (1-200 caracteres), `fecha_prevista` en formato ISO 8601, al menos una afirmación de respaldo en `accion_evidencia`, y `estado` con valor inicial `pendiente`.
2. Si falta algún campo obligatorio o algún valor está fuera de su ENUM o de su longitud máxima, el sistema debe rechazar el registro con un mensaje que indique el campo inválido, sin crear la acción.
3. Cuando cambie el estado de una acción, el sistema debe permitir solo las transiciones: `pendiente` → `en_gestion`, `en_gestion` → `completado`, `en_gestion` → `bloqueado`, `bloqueado` → `en_gestion`, cualquier estado → `no_requerido`; si se intenta una transición no permitida, el sistema debe rechazarla con un mensaje que indique la transición inválida.
4. Cuando se complete una acción, el sistema debe permitir registrar el resultado (máximo 1 000 caracteres) sin contactar a la empresa ni enviar ningún mensaje desde la aplicación.

### R-22 · Exportación a PDF

**User Story:** Como responsable comercial, quiero exportar el plan R01 y el expediente a PDF, para compartir el estado de la investigación sin que la aplicación envíe nada (regla de datos 2.8).

#### Acceptance Criteria

1. Cuando se exporte el plan R01, el sistema debe generar el PDF con `dompdf/dompdf` en un plazo máximo de 60 segundos y guardarlo en `storage/reportes/` con un nombre único que incluya la fecha y hora de generación; si la generación falla, no debe quedar ningún archivo parcial.
2. Cuando el PDF incluya acciones con `accion.es_sugerida = 1`, el sistema debe mostrarlas con la leyenda «Sugerido por PREVERIX» y la fuente de cada paso.
3. Cuando se exporte, el sistema no debe enviar el PDF ni ningún mensaje a nadie; la exportación es exclusivamente una descarga local (regla de datos 2.8).
4. Cuando se exporte el expediente, el sistema debe incluir el `expediente.estado_r00`, los vacíos declarados con su celda, motivo y tarea correctiva, y el contenido de `auditoria.limitaciones`.

## Cobertura de invariantes

| Invariante | Requisitos |
|---|---|
| INV-1 | R-01, R-14.1 |
| INV-2 | R-02.4, R-11.2 |
| INV-3 | R-02.2, R-02.3, R-11.4 |
| INV-4 | R-06.3, R-13.4 |
| INV-5 | R-04.4, R-12.1, R-12.2 |
| INV-6 | R-06.4, R-14.3, R-15.4 |
| INV-7 | R-03, R-16.4, R-20.7 |
| INV-8 | R-07 |