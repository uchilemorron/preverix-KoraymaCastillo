# PREVERIX · Bitácora del Día 3

Esta bitácora conserva las instrucciones y decisiones de esa jornada. Las referencias a tareas en curso dentro de las transcripciones corresponden a ese momento. El [acta de aceptación](acta-aceptacion.md) recoge el resultado final.

- **Alumna** Castillo Canales Korayma Anais
- **Fecha** 2026-12-07
- **Repositorio** [uchilemorron/preverix-KoraymaCastillo](https://github.com/uchilemorron/preverix-KoraymaCastillo)

## A. Prompts

El código lo generó Codex (OpenAI) en VS Code. Los prompts de corrección C1–C5 vinieron de una revisión externa en un chat de Claude. Los prompts de la semilla y de la bitácora se reprodujeron desde sus adjuntos.

| Prompt | Objetivo | Archivos cambiados | Resultado |
|---|---|---|---|
| 0 | Revisar Documento 3, steering, especificación y ADR. | Ninguno. | Alcance y discrepancias identificados antes de escribir. |
| 1 | Alinear la especificación con el Día 3. | Los cuatro archivos de steering, `design.md`, `tasks.md`, ADR-002 y `.gitignore`. | Enmiendas E1–E12 documentadas. |
| C1 | Precisar el modo SQL y la obligatoriedad de los estados. | `tech.md`, `reglas-preverix.md`, `design.md` y `tasks.md`. | E7 conserva los cinco modos. E8 exige `ENUM NOT NULL` sin `DEFAULT`. |
| 2 | Construir y probar el esquema MySQL. | `database/schema.sql`. | Importación de 18 tablas, restricciones, triggers y vista. Pruebas en base temporal. |
| C2 | Validar obligatorios del expediente y procedencia de afirmaciones simuladas. | `database/schema.sql` y `design.md`. | E13 aplicada. Se conservaron los rechazos ya comprobados. |
| 3 | Crear la semilla real y simulada. | `database/seed.sql`. | 25 afirmaciones, 9 celdas y 6 hitos. Diez cargos y seis vínculos con cargo dejan cuatro cargos sin titular. |
| 4 | Montar la base de la aplicación PHP. | `public/index.php`, `config/Conexion.php`, plantilla y configuración local de `app/`, `.htaccess`, helpers, repositorio de inicio, vistas comunes y CSS. | Entrada pública, lista blanca de rutas, PDO, CSRF y página de conteos. |
| 5 | Implementar P1 y la matriz en solo lectura. | Enrutador, `ExpedienteControlador.php`, repositorios de expediente y celdas, vista P1 y CSS. | Edición del expediente y validación por campo. |
| C3 | Agregar creación del expediente único. | Controlador, repositorio y vista de P1. | Cliente obligatorio y existente. Creación con 303 y conflicto 409 ante un segundo intento. |
| 6 | Implementar P2, los filtros y las demostraciones V3 y V5. | Enrutador, `DirectorioControlador.php`, `DirectorioRepositorio.php`, vistas del directorio y CSS. | V3 mostró cuatro cargos y dos personas sin vínculo con cargo. V5 mostró tres confirmaciones y dos sugerencias. |
| 7 | Implementar P3 con evidencia e historial. | Enrutador, `DetalleControlador.php`, repositorios de detalle y afirmaciones, vistas de P3 y CSS. | Selector sin JavaScript, fuentes y respaldos, conflictos, historial ordenado y 404. |
| 8 | Implementar P4 y el registro de rechazos. | Enrutador, controladores y vistas de evidencias y rechazos, repositorios de afirmación y fuente, validadores, JS y CSS. P3 recibió el aviso de sesión. | Rechazo sin fuente, corrección transaccional, 404 para versiones históricas y 403 sin CSRF. |
| 9 | Auditar los invariantes y V1–V5. | Ninguno. | Las cinco pruebas se comprobaron en una base temporal. Se detectaron faltantes de documentación y controles de procedencia. |
| C4 | Fortalecer la procedencia en MySQL. | `database/schema.sql` y `design.md`. | E14 añadió cuatro triggers. Se verificaron los nuevos rechazos y se conservaron las 25 afirmaciones de la semilla. |
| 10 | Actualizar la documentación de instalación y demostración. | `README.md`. | Instalación, pantallas, V1–V5 y reglas de datos documentadas. |
| C5 | Precisar XAMPP, configuración y V1 en phpMyAdmin. | `README.md`. | Se actualizaron seis líneas sin alterar las demás. |
| 11 | Consolidar la bitácora del Día 3. | `docs/bitacora-dia3.md`. | Se reúnen los cinco bloques y se verifican las referencias de línea. |

### Prompt 0

~~~~text
Lee C:\laragon\www\reto-docs\Documento3-Dia3.md: es el enunciado del Día 3 con la rúbrica; cuando cite «la sección 2», «la 3.1», «la 3.2» o «la 4» me refiero a ese documento. Lee también .kiro/steering/ (los 4 archivos), .kiro/specs/preverix-pmv/requirements.md, design.md y tasks.md, y docs/adr/.
Hoy es el Día 3: construir, sin IA dentro del producto, la base de datos y la aplicación PHP sin frameworks con las cuatro pantallas del Documento 3: P1 ficha de expediente (?r=expediente), P2 directorio (?r=directorio), P3 detalle con evidencia y P4 registrar o corregir afirmación (?r=evidencias). Los extractores, el auditor, el MCP y el plan quedan para los días siguientes.
Entorno: Laragon, Apache en el puerto 80, MySQL 8 en el 3306, usuario root sin contraseña, carpeta C:\laragon\www\preverix-KoraymaCastillo, URL http://localhost/preverix-KoraymaCastillo/public/. El cliente de MySQL está en C:\laragon\bin\mysql\[CARPETA-DE-MYSQL]\bin\mysql.exe: úsalo para todas las pruebas en bases temporales y bórralas al terminar.
No escribas nada todavía. Resume en 10 líneas qué tablas, invariantes y pantallas vas a construir hoy y qué tareas de tasks.md corresponden. Después lista toda discrepancia entre mi especificación y el Documento 3: nombres y rutas de archivos exigidos (sección 2), archivo de configuración, campos que P1 a P4 necesitan y no existen, la pantalla P3 y la regla de que todo lo simulado lleva DEMO-.
~~~~

### Prompt 1

~~~~text
Aplica en la especificación (steering, design.md, tasks.md y, si hace falta, ADR) las enmiendas necesarias para cumplir el Documento 3, sin cambiar nada más. Numéralas E1, E2… Si una ya se cumple, indícalo y no la cambies:
- Archivos y carpetas exigidos por la sección 2 del Documento 3 (por ejemplo database/schema.sql y database/seed.sql en lugar de migraciones/ y semillas/, y el archivo de configuración que indique). El archivo de configuración real nunca se versiona; se versiona solo una plantilla sin valores reales, y queda en .gitignore.
- expediente.pais VARCHAR(100) NOT NULL.
- cargo y fuente: codigo VARCHAR(30) NULL UNIQUE y es_simulado / es_simulada, con CHECK (marca = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%')). Una fuente simulada nunca tiene es_oficial_cliente = 1 (CHECK).
- Pantalla P3 Detalle con evidencia en ?r=detalle, con su controlador y vista.
- La tarea de la semilla: la organización y sus 3 fuentes oficiales son reales, con enlace y fecha de consulta; todo lo demás es simulado con DEMO- (sección 3.2).
- La conexión PDO ejecuta al conectar SET SESSION sql_mode con STRICT_ALL_TABLES, y el esquema lo fija al inicio.
- Restricciones que no dependan del modo estricto: CHECK (estado_evidencia <> '') y CHECK (estado_vigencia <> ''); CHECK (fecha_consulta >= '1900-01-01') y CHECK (fecha_dato IS NULL OR fecha_dato <= fecha_consulta); un trigger BEFORE INSERT en afirmacion que rechace estado_evidencia o estado_vigencia NULL (sin modo estricto una columna ENUM omitida llega NULL al trigger) y confirmado_cliente cuando la fuente no tiene es_oficial_cliente = 1 (R-04).
- Mantén el trigger de INV-6 tal como lo define ADR-002 (solo es_historico de 0 a 1; DELETE siempre rechazado), la columna generada linaje_vigente UNIQUE y la vista v_afirmacion_vigente.
Al terminar, dame una tabla con cada enmienda: archivo, qué decía, qué dice ahora y por qué. Después lista INV-1 a INV-8 con la restricción que usarás y espera mi confirmación antes de escribir el esquema. No hagas commit.
Incluye también estas enmiendas, con la misma numeración:
- Enlace de la fuente (P3): no agregues un campo nuevo. fuente.referencia guarda la URL cuando tipo = 'enlace', con CHECK (tipo <> 'enlace' OR referencia LIKE 'http://%' OR referencia LIKE 'https://%'). Decláralo en design.md (Data Models 2.1 y 2.2).
- Configuración: se versiona app/config.example.php sin valores reales; el archivo real es app/config.php y va en .gitignore. La clase de conexión sigue en config/Conexion.php y lee app/config.php. Quita de tech.md y structure.md la mención a .env para la conexión de PHP (el .env queda solo para n8n y el MCP de días posteriores) y agrega docs/bitacora-dia3.md, database/schema.sql y database/seed.sql a structure.md.
- linaje_vigente: en design.md, donde dice que el índice único garantiza «exactamente una» versión vigente por linaje, debe decir «como máximo una; la transacción de AfirmacionRepositorio::corregir() garantiza que siempre quede una».
- Formulario de corrección (tasks.md, formulario_correccion.php): además de motivo_correccion y fuente_id, pide el nuevo valor, el texto literal y los dos estados, y muestra la versión vigente en solo lectura.
- Personas reales: no cambies la regla de persona del diseño (es_simulada = 0 solo con fuente_nombre_id oficial, regla 2.8 del Documento 1). Declara como enmienda que en el Día 3 la semilla no contiene ninguna persona real y que P4 no registra personas (Documento 3, sección 3.3).
- Tarea de la semilla en tasks.md: agrega los 6 hitos R01 de la sección 3.2 (registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización), en estado pendiente, con es_sugerida = 0, canal de texto y al menos una fila en accion_evidencia cada uno (R-21.1).
~~~~

### Corrección C1

~~~~text
Antes de escribir el esquema, corrige dos enmiendas en la especificación. No toques ningún otro archivo ni ninguna otra enmienda.

1. E8 (reglas-preverix.md, design.md y tasks.md): elimina «DEFAULT NULL» de estado_evidencia y estado_vigencia. Las dos columnas quedan ENUM ... NOT NULL, sin DEFAULT, como dice design.md para INV-5. El trigger BEFORE INSERT de afirmacion sigue rechazando NULL y '' (en MySQL 8 el trigger recibe NULL al omitir una columna NOT NULL, también con sql_mode='') y exigiendo fuente oficial para confirmado_cliente. Corrige igual el punto INV-5 de tu lista de invariantes.

2. E7 (tech.md, design.md y tasks.md): el modo de sesión no puede ser solo 'STRICT_ALL_TABLES', porque eso desactiva NO_ZERO_DATE, NO_ZERO_IN_DATE, ERROR_FOR_DIVISION_BY_ZERO y NO_ENGINE_SUBSTITUTION. Debe ser:
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'
tanto al conectar con PDO como al inicio de schema.sql y seed.sql.

Al terminar, muéstrame solo las filas E7 y E8 de la tabla de enmiendas y el punto INV-5 de la lista, ya corregidos. No escribas el esquema todavía y no hagas commit.
~~~~

### Prompt 2

~~~~text
Confirmo la lista de invariantes. Escribe el esquema en el archivo que fija la enmienda (database/schema.sql): MySQL 8, utf8mb4, InnoDB; empieza con SET SESSION sql_mode estricto, CREATE DATABASE IF NOT EXISTS preverix y USE preverix; borra y recrea las tablas en orden de dependencias; incluye las 18 tablas de design.md con sus restricciones y enmiendas, los triggers y la vista. No incluyas todavía el usuario preverix_lector (es del Día 4). Comenta junto a cada restricción qué invariante o enmienda cumple. Pruébalo en una base temporal: importa sin errores; INSERT de afirmación con fuente_id NULL da 1048; UPDATE del valor y DELETE dan 1644; UPDATE de es_historico de 0 a 1 se acepta y de 1 a 0 no; dos versiones vigentes del mismo linaje fallan por linaje_vigente; con sql_mode='' un INSERT que omite estado_evidencia da 1644; confirmado_cliente con una fuente no oficial da 1644. Borra la base temporal. No hagas commit.
~~~~

### Corrección C2

~~~~text
Corrige solo database/schema.sql. No toques ningún otro archivo ni ninguna otra tabla, restricción o trigger.

1. En la tabla expediente, agrega:
   CONSTRAINT ck_expediente_obligatorios CHECK (CHAR_LENGTH(TRIM(pais)) > 0 AND CHAR_LENGTH(TRIM(oferta)) > 0 AND CHAR_LENGTH(TRIM(objetivo)) > 0) -- E3 / R-09: P1 no admite país, oferta ni objetivo vacíos.

2. En el trigger trg_afirmacion_valida_estados (BEFORE INSERT ON afirmacion), después del bloque de R-04, agrega este control (Documento 3, sección 3.3: nunca se atribuye un dato inventado a una fuente real):
   IF (NEW.sujeto_tipo = 'cargo' AND EXISTS (SELECT 1 FROM cargo WHERE id = NEW.sujeto_id AND es_simulado = 1))
      OR (NEW.sujeto_tipo = 'persona' AND EXISTS (SELECT 1 FROM persona WHERE id = NEW.sujeto_id AND es_simulada = 1)) THEN
       IF NOT EXISTS (SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND es_simulada = 1) THEN
           SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un sujeto simulado solo admite fuentes simuladas';
       END IF;
   END IF;
   Coméntalo como «INV-8 / E4 / Documento 3 §3.3».

Pruébalo en una base temporal con mysql.exe: importa sin errores; INSERT de expediente con pais '' da 3819; una afirmación sobre un cargo con es_simulado = 1 y una fuente con es_simulada = 0 da 1644; la misma afirmación con una fuente simulada se acepta; y siguen igual el 1048 de fuente_id NULL, el 1644 de UPDATE y DELETE, y el 1644 de confirmado_cliente con fuente no oficial. Borra la base temporal. Declara el cambio como enmienda E13 en design.md (Data Models 2.2, fila INV-8) y muéstrame solo las líneas cambiadas. No hagas commit.
~~~~

### Prompt 3

~~~~text
Genera la semilla en el archivo que fija la enmienda (database/seed.sql) para el esquema actual. Respeta todas las restricciones, los triggers y los nombres exactos de design.md.

Datos reales (solo estos; no inventes ningún otro dato real):
- organizacion: razon_social Minera Las Bambas S.A.; nombre_comercial Las Bambas; dominio_oficial lasbambas.com. organizacion_alias: «Minera Las Bambas» (es) y «Las Bambas» (en). Dos sedes sin datos inventados: «Sede corporativa» (corporativo) y «Unidad de operaciones» (operaciones).
- Fuente oficial 1: tipo enlace; referencia https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad; autor Minera Las Bambas; sección Política de privacidad; es_oficial_cliente 1; es_simulada 0; codigo NULL; fecha_consulta 2026-12-06; fecha_dato 2023-12-20; texto_fuente «Minera Las Bambas S.A.».
- Fuente oficial 2: tipo enlace; referencia https://www.lasbambas.com/index.php/menu-principal-2-about-las-bambas-our-operations; autor Minera Las Bambas; sección About Las Bambas · Our Operations; es_oficial_cliente 1; es_simulada 0; codigo NULL; fecha_consulta 2026-12-06; fecha_dato NULL; texto_fuente «Las Bambas is an open-pit mine».
- Fuente oficial 3: tipo enlace; referencia https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores; autor Minera Las Bambas; sección Registro para proveedores; es_oficial_cliente 1; es_simulada 0; codigo NULL; fecha_consulta 2026-12-06; fecha_dato NULL; texto_fuente «llevamos a cabo procesos de homologación de nuestros proveedores».
- Tres afirmaciones sobre la organización (sujeto_tipo organizacion), estado confirmado_cliente, cada una con su propio linaje_id (UUID), version 1, es_historico 0:
  A1: atributo razon_social, valor «Minera Las Bambas S.A.», texto_literal «Minera Las Bambas S.A.», fuente 1, estado_vigencia vigente.
  A2: atributo tipo_operacion, valor «open-pit mine», texto_literal «Las Bambas is an open-pit mine», fuente 2, estado_vigencia pendiente.
  A3: atributo proceso_evaluacion_proveedores, valor «Homologación», texto_literal «llevamos a cabo procesos de homologación de nuestros proveedores», fuente 3, estado_vigencia pendiente.

Expediente (de mi D0, sección B): organización anterior; país Perú; sector Minería; oferta «Productos de plástico reforzado con fibra de vidrio (FRP / PRFV): rejillas, plataformas y tuberías»; relación actual «El proveedor nunca le ha vendido»; áreas de interés «Logística, compras, abastecimiento, contratos, materiales y almacenes»; ruta R00; objetivo «Identificar un cargo o canal adecuado con evidencia (R00) y recibir una primera solicitud de cotización por un medio oficial (R01)»; hitos «R00: cargo o canal pertinente identificado. R01: primera RFQ recibida por vía oficial»; idiomas español e inglés; profundidad estándar; modo desde cero; reporte PDF; estado_r00 en_curso.

Matriz (de mi D0, sección F): 9 celdas, todas aplica 1 y estado sin_iniciar. compras_bienes: gerencia media; jefatura_superintendencia alta, orden crítico 1; profesional alta, orden 2. contratos: gerencia baja; jefatura_superintendencia media; profesional media. materiales_almacenes: gerencia baja; jefatura_superintendencia alta, orden 3; profesional media.

Mínimos de la sección 3.2 (y cualquier otro que esa sección exija):
- 6 fuentes: las 3 oficiales y 3 simuladas DEMO-F01 a DEMO-F03 (es_simulada 1, es_oficial_cliente 0, referencia https://demo.preverix.local/DEMO-F0N, autor evidentemente ficticio como «Autor Demo Uno», sin fuente_origen_id, así que son de origen independiente entre sí). DEMO-F01 y DEMO-F02 de tipo enlace; DEMO-F03 de tipo atestacion_usuario (la usan las afirmaciones validado_usuario, según reglas-preverix.md). fecha_dato: DEMO-F01 2025-09-15, DEMO-F02 2023-05-10, DEMO-F03 NULL. Su texto_fuente debe contener literalmente cada texto_literal de las afirmaciones que respaldan.
- 10 cargos simulados DEMO-C01 a DEMO-C10, todos con es_simulado 1 y organizacion_id de Las Bambas: cubren las 3 familias y los 3 niveles; 2 con título original en inglés (idioma_titulo en) y su traducción en titulo_traducido; los demás con idioma_titulo es y titulo_traducido NULL; 2 sin titular. Títulos genéricos de puesto, sin presentarlos como cargos reales de la empresa.
- 8 personas DEMO-001 a DEMO-008, es_simulada 1, fuente_nombre_id NULL, nombre evidentemente ficticio («Persona Demo Uno»…); 2 sin cargo. Ningún correo ni teléfono.
- 8 vínculos con la organización: 6 con cargo (en 6 cargos distintos, para que queden exactamente 2 cargos sin titular) y 2 con cargo_id NULL (las 2 personas sin cargo).
- 25 filas en afirmacion en total (incluidas A1 a A3 y las dos versiones del linaje corregido): cubren los 7 estados de evidencia y los 3 de vigencia (vigente, pendiente, historico; sin fecha_dato en la fuente → pendiente; historico solo con una fuente cuya fecha_dato sea antigua, como DEMO-F02); al menos dos sugerido_preverix sobre cargos; un pendiente_conflicto con dos valores distintos del mismo atributo del mismo cargo, en linajes distintos y con fuentes simuladas distintas; un corroborado_independiente cuya fuente_id sea DEMO-F01 y que tenga una fila en afirmacion_respaldo con DEMO-F02 (dos orígenes distintos, R-05); al menos un validado_usuario con DEMO-F03; un linaje con dos versiones (v1 con es_historico 1; v2 con afirmacion_anterior_id a la v1 y motivo_correccion). Las afirmaciones de cargos o personas simuladas usan solo fuentes DEMO- (el trigger lo exige); confirmado_cliente solo en A1 a A3.
- 6 acciones R01, todas en estado pendiente, es_sugerida 0, cargo_id NULL, paso 1 a 6 en este orden: registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización. Cada una con canal de texto («Registro de proveedores de Minera Las Bambas (canal oficial)»), objetivo propio, responsable «DEMO-Responsable», fecha_prevista futura, pertinencia y confianza, y al menos una fila en accion_evidencia que apunte a A3 (R-21.1).

Reglas: lo real se limita a la organización, sus alias y sedes, y sus 3 fuentes con A1 a A3; todo lo demás es simulado con DEMO-. El archivo empieza con SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' y USE preverix, e inserta en orden de claves foráneas. Para el linaje de dos versiones, inserta la v1 con es_historico 0, márcala con UPDATE es_historico = 1 y después inserta la v2 (el orden de ADR-002; el trigger solo permite ese cambio). Al final, comentarios con el conteo esperado por tabla.

Pruébalo en una base temporal con mysql.exe sobre database/schema.sql y dame una tabla con cada mínimo y su conteo real, más el resultado de estas consultas:
- estados de evidencia distintos (debe dar 7) y de vigencia distintos (3);
- afirmaciones cuyo texto_literal no aparece en el texto_fuente de su fuente (debe dar 0);
- afirmaciones de cargos o personas DEMO- con una fuente no simulada (debe dar 0);
- cargos sin vínculo (2) y personas sin vínculo con cargo (2);
- linajes con más de una versión vigente (0).
Borra la base temporal. No hagas commit.
~~~~

### Prompt 4

~~~~text
Crea la base de la aplicación según structure.md y las enmiendas, sin frameworks ni librerías: public/index.php como único punto de entrada con enrutador por ?r= y lista blanca (hoy: expediente, directorio, detalle, evidencias, rechazos; 404 para lo demás); la clase de conexión PDO (utf8mb4, ERRMODE_EXCEPTION, EMULATE_PREPARES false, SET SESSION sql_mode estricto al conectar, sentencias preparadas siempre) que lee el archivo de configuración de la enmienda; la plantilla versionada sin valores reales y el archivo real para mi Laragon (localhost, puerto 3306, base preverix, root sin contraseña), ignorado por Git; un .htaccess que impida servir desde la web todo lo que no esté en public/; helpers: e() con htmlspecialchars para toda salida, url(), render de vistas, token CSRF por sesión con campo oculto y validación, y las etiquetas visibles de los 7 estados de evidencia y los 3 de vigencia según reglas-preverix.md.

app/vistas/layout.php y public/assets/css/app.css (CSS propio, sin CDN ni fuentes externas), con variables CSS:
- Cabecera oscura fija con PREVERIX a la izquierda y el menú a la derecha (P1 Expediente, P2 Directorio, P3 Detalle, P4 Evidencias, Rechazos) como pestañas; la activa resaltada.
- Fondo gris muy claro; contenido centrado de 1200 px como máximo en tarjetas blancas con borde redondeado y sombra suave; título grande con una línea de descripción en gris debajo.
- Tablas con encabezado en MAYÚSCULAS pequeñas y gris, filas con separador fino y resaltado al pasar el mouse.
- Píldoras de colores para los 7 estados: confirmado_cliente verde con ✓; sugerido_preverix con la clase .estado-sugerido, fondo ámbar, BORDE PUNTEADO, ícono ◇ y la leyenda «Sugerido por PREVERIX»; pendiente_conflicto naranja con ⚠; los demás con colores propios. Vigencia con punto de color (vigente verde, pendiente ámbar, historico gris). Etiqueta «Simulado» morada para todo lo DEMO-.
- Formularios con campos de 42 px, asterisco rojo en obligatorios y error del campo en rojo; botones de color principal; avisos de éxito y error con ícono.
- Sin desplazamiento horizontal a 1366 px; una columna por debajo de 900 px. CSS enlazado con ?v=1.
Una página de inicio con los conteos de las tablas principales. No crees todavía las pantallas.
~~~~

### Prompt 5

~~~~text
Crea P1 en ExpedienteControlador y app/vistas/expediente/ficha.php (?r=expediente), con ExpedienteRepositorio y CeldaMatrizRepositorio: editar el único expediente (no se puede crear un segundo; R-09.4) con los campos de la tabla. Valida en el servidor que país, oferta, objetivo e hitos no estén vacíos ni sean solo espacios, con un mensaje por campo; si falla, no guardes nada y vuelve a mostrar los valores. Muestra la organización (razón social y alias) como cliente. Debajo, en solo lectura, la matriz de investigación 3 × 3 (familias × niveles) con aplica, prioridad, orden crítico y estado de cada celda. El cierre de R00 (R-10) queda para otro día. CSRF, sentencias preparadas y e(). Al terminar, indica archivo y líneas de cada validación y de la restricción de la base que la respalda.
~~~~

### Corrección C3

~~~~text
Corrige solo P1: app/controladores/ExpedienteControlador.php, app/repositorios/ExpedienteRepositorio.php y app/vistas/expediente/ficha.php (y, si hace falta, una regla nueva en public/assets/css/app.css). No toques ningún otro archivo.

El Documento 3 exige que P1 cree y edite el expediente y valide cliente, país, oferta y objetivo. Hoy, si no hay expediente, P1 responde 404 sin formulario.

1. Si la tabla expediente está vacía, P1 muestra el mismo formulario en modo «Crear expediente», con código 200 y sin el bloque «Cliente» de solo lectura. Agrega arriba un campo obligatorio «Cliente», un select con las organizaciones de la tabla organizacion (razón social), con la opción vacía «Selecciona el cliente».
2. Validación en el servidor al crear: cliente obligatorio y existente en organizacion (consulta preparada), con el mensaje «Cliente es un campo obligatorio.» bajo el campo. Además, las mismas validaciones actuales de país, oferta, objetivo, hitos y ruta. Si algo falla: 422, un mensaje por campo, valores conservados y nada guardado.
3. Al crear: INSERT con sentencia preparada en ExpedienteRepositorio::crear(), estado_r00 en_curso, después 303 a ?r=expediente y el aviso «Expediente creado.». Si al enviar ya existe un expediente (otra pestaña), no insertes: 409 y el mensaje «Ya existe un expediente. Solo se puede editar.» (R-09.4).
4. Si ya existe un expediente, todo sigue exactamente igual que hoy (modo edición; el cliente se muestra en solo lectura).

CSRF, sentencias preparadas y e() como en el resto. Al terminar, indica archivo y líneas de cada validación (cliente, país, oferta, objetivo) y de la restricción de la base que la respalda (expediente.organizacion_id NOT NULL con clave foránea y uq_expediente_organizacion; ck_expediente_obligatorios). No hagas commit.
~~~~

### Prompt 6

~~~~text
Crea P2 en DirectorioControlador y app/vistas/directorio/mapa.php (?r=directorio), leyendo afirmaciones de v_afirmacion_vigente:
- Arriba, «Organización» con sus afirmaciones vigentes (las confirmado_cliente de las fuentes oficiales).
- Cargos agrupados por familia_funcional y nivel (cuadrícula 3 × 3): título original con chip de idioma (EN/ES) y la traducción debajo, área, tipo de sede (vacío si no está documentada), titular o indicador «Sin titular» (vacante), autoridad de compra solo si existe una afirmación autoridad_compra con vigencia vigente y si no «no documentada», y sus afirmaciones con estado y vigencia.
- Personas: código DEMO-, nombre, cargo o «Sin cargo conocido», y sus afirmaciones.
- Las afirmaciones con vigencia historico, en una sección separada con etiqueta de históricas (R-12.3).
- Filtros combinables por familia, nivel, estado de evidencia y vigencia (lista blanca, sentencias preparadas), y dos botones de filtro rápido como enlaces GET: «Brechas: sin titular / sin cargo (V3)» y «Hecho vs. sugerido (V5)» (confirmado_cliente + sugerido_preverix).
- Leyenda «N cargos · M personas · ◇ Sugerido por PREVERIX indica una inferencia, no un hecho». Todo registro DEMO- con la etiqueta «Simulado»; sugerido_preverix con .estado-sugerido.
- Cada cargo y persona enlaza a ?r=detalle.
Al terminar, indica archivo y líneas donde se cumplen INV-2, INV-3, INV-5 e INV-8.
Precisiones (no cambian nada más del prompt):
- Los filtros de estado de evidencia y de vigencia se aplican también al bloque «Organización», para que el filtro «Hecho vs. sugerido (V5)» muestre las confirmado_cliente de la organización junto a las sugerido_preverix de los cargos.
- El filtro de estado de evidencia admite varios valores a la vez (estado[]=confirmado_cliente&estado[]=sugerido_preverix), siempre contra la lista blanca de los 7 valores; lo mismo la vigencia con sus 3 valores. Un valor fuera de la lista blanca se ignora y se muestra un aviso, sin error 500.
- Con filtros de estado o vigencia activos, solo se muestran los cargos, las personas y el bloque de organización que tengan al menos una afirmación que cumpla el filtro.
- Los filtros de familia y nivel se aplican a los cargos y a las personas a través del cargo de su vínculo; las personas sin cargo solo aparecen cuando no hay filtro de familia ni de nivel.
- «Brechas: sin titular / sin cargo (V3)» muestra solo los cargos sin ningún vínculo y las personas sin vínculo con cargo (en la semilla: 4 cargos y 2 personas), sin otros filtros.
- La sección de históricas de P2 es para estado_vigencia = 'historico' de v_afirmacion_vigente. Las versiones reemplazadas (es_historico = 1) no se muestran en P2: son del historial de P3.
- El bloque «Organización» es real: no lleva la etiqueta «Simulado».
~~~~

### Prompt 7

~~~~text
Crea P3 (enmienda E5) en DetalleControlador y app/vistas/detalle/ficha.php (?r=detalle&tipo=cargo|persona&id=N), con AfirmacionRepositorio::buscarPorLinaje() y un repositorio de detalle si hace falta:

- Arriba, un selector GET con lista agrupada (optgroup «Cargos»: código DEMO- y título; «Personas»: código y nombre) y un botón «Ver detalle». Puede cambiar con JS mínimo en public/assets/js, pero debe funcionar sin JS. Sin parámetros: solo el selector y el texto «Elija un cargo o una persona para ver su evidencia», con código 200. Parámetros inválidos (tipo distinto de cargo o persona, id no numérico) o registro inexistente: 404 con un mensaje claro.
- Ficha del cargo: título original, idioma y traducción en campos separados (con la nota «INV-2 · campo separado»), familia, nivel, área, tipo de sede (vacío si no está documentada) y titulares con su código DEMO- (o «Sin titular»). Ficha de la persona: código, nombre y cargos (o «Sin cargo conocido»). Todo registro DEMO- con la etiqueta «Simulado». Botón «+ Registrar afirmación» que lleve a ?r=evidencias&sujeto=cargo:N (o persona:N).
- Afirmaciones atributo por atributo (versiones vigentes, de v_afirmacion_vigente): valor, texto literal, estado de evidencia y vigencia con las insignias de los helpers (sugerido_preverix con .estado-sugerido), y su fuente: referencia (enlace clicable solo si empieza por http:// o https://, con rel="noopener noreferrer"), código y etiqueta «Simulado» si es DEMO-, autor, sección, si es oficial del cliente, y las dos fechas por separado: fecha del dato («Sin fecha del dato» si falta) y fecha de consulta (con la nota «INV-4»). Si la afirmación tiene filas en afirmacion_respaldo, muestra también esas fuentes como «Fuentes de respaldo» (R-05).
- Historial de cada linaje (AfirmacionRepositorio::buscarPorLinaje(), leyendo la tabla afirmacion y no la vista), en orden ascendente por version (v1, v2…), como pide R-14.6: «Versión vigente» y «Versión histórica» (tachada), con el motivo de corrección y la fuente de cada versión. Aclara en la interfaz que la versión histórica (INV-6, es_historico = 1) no es lo mismo que la vigencia «Histórico» del dato (ADR-002). Si hay dos linajes vigentes del mismo atributo con valores distintos, muestra un aviso de conflicto.
- Solo la versión vigente tiene el botón «Corregir (crear vN)», con N = versión siguiente, hacia ?r=evidencias&corregir=<id>.

Sentencias preparadas, e() en toda salida y lista blanca para tipo. Agrega «detalle» al enrutador de public/index.php sin cambiar las otras rutas. No toques P1 ni P2 salvo que haga falta para enlazar a P3.

Pruébalo contra la semilla: DEMO-C01 (Procurement Manager, EN) muestra original y traducción separados y su corroborado_independiente con DEMO-F01 y la fuente de respaldo DEMO-F02; DEMO-C05 muestra el linaje con v1 histórica («Control documental») y v2 vigente («Revisión de contratos») en ese orden; DEMO-C03 muestra el aviso de conflicto de «alcance»; una persona sin cargo (DEMO-007) se abre sin error; id=999 da 404. Al terminar, indica archivo y líneas donde se cumplen INV-2, INV-4 e INV-6. No hagas commit.
~~~~

### Prompt 8

~~~~text
Crea P4 en EvidenciasControlador (?r=evidencias), con ValidadorAfirmacion, ValidadorEstadoEvidencia y AfirmacionRepositorio (guardar, corregir, buscarPorLinaje, registrarRechazo). Hoy solo afirmaciones: las fuentes, cargos y personas vienen de la semilla.

Registrar (app/vistas/evidencias/formulario_afirmacion.php, en dos columnas): sujeto (cargo o persona de listas de la base; si llega ?sujeto=cargo:N válido y existente, precárgalo solo en GET), atributo, valor, texto literal, fuente (lista con código DEMO- u «oficial»), estado de evidencia (7 valores) y estado de vigencia (3 valores). Si la fuente no tiene fecha_dato, la vigencia queda en pendiente y el selector lo muestra (R-06.4). linaje_id nuevo (UUID), versión 1.

Corregir (?r=evidencias&corregir=<id>, formulario_correccion.php): muestra la versión vigente en solo lectura y pide valor, texto literal, fuente, estados y motivo_correccion obligatorio (1 a 500 caracteres). En una transacción, con SELECT ... FOR UPDATE y en el orden de ADR-002: UPDATE es_historico = 1 de la anterior y después INSERT de la nueva con el mismo linaje_id, version + 1 y afirmacion_anterior_id. Nunca UPDATE del valor. Si la afirmación no existe, ya es histórica o su sujeto no es cargo ni persona: 404 con mensaje claro y nada guardado, en GET y en POST. Si la corrección no cambia nada, rechazarla.

Validaciones en el servidor:
- INV-1: sin fuente o con una inexistente, el mensaje «La afirmación no se guardó por carecer de fuente», nada en afirmacion y una fila en registro_rechazo (entidad afirmacion, motivo, datos_intentados en JSON con máximo 1000 caracteres por campo, origen formulario). Si la base rechaza la fila, captura el error y muestra un mensaje claro sin detalles internos.
- R-04: confirmado_cliente solo con una fuente con es_oficial_cliente = 1.
- Documento 3, sección 3.3: un sujeto simulado (DEMO-) solo admite fuentes simuladas; nunca se atribuye un dato inventado a una fuente real.
- Atributo, valor y texto literal obligatorios, sin solo espacios; estados dentro de sus ENUM.
Al guardar, redirige a P3 del sujeto con un mensaje de éxito.

Crea también RechazosControlador y app/vistas/rechazos/lista.php (?r=rechazos): tabla de registro_rechazo, la más reciente primero (entidad, motivo, datos intentados, origen y fecha).
CSRF, sentencias preparadas y e(). Al terminar, indica archivo y líneas donde se cumplen INV-1, INV-5 e INV-6.

Precisiones (no cambian nada más del prompt):
- El selector de fuente de los dos formularios tiene una opción vacía «Selecciona una fuente» y NO lleva el atributo required, para que el rechazo de INV-1 lo haga el servidor (prueba V1): mensaje, nada en afirmacion y una fila en registro_rechazo. Los demás campos obligatorios pueden llevar required.
- AfirmacionRepositorio ya existe (lo usa P3): agrega guardar(), corregir() y registrarRechazo() sin cambiar ni borrar los métodos actuales (buscarVigentes, listarLinajes, buscarPorLinaje, buscarRespaldosVigentes).
- Si la fuente elegida no tiene fecha_dato, el servidor guarda estado_vigencia = 'pendiente' aunque llegue otro valor (R-06.4), y el formulario lo muestra así.
- Para mostrar el mensaje de éxito tras guardar, puedes tocar DetalleControlador y app/vistas/detalle/ficha.php solo para leer y mostrar un aviso de sesión; no cambies nada más de P3, P1 ni P2.
- Agrega las rutas evidencias y rechazos a public/index.php sin cambiar las demás.
- Pruébalo contra la semilla: registrar sin fuente sobre DEMO-C02 → mensaje y fila en registro_rechazo; registrar sobre DEMO-C02 con la fuente oficial 1 → rechazo «un sujeto simulado solo admite fuentes simuladas»; corregir la afirmación v1 de titulo_original de DEMO-C02 con motivo → v2 vigente y v1 histórica con el mismo linaje_id; corregir otra vez la v1 ya histórica → 404; un POST sin CSRF → 403.
~~~~

### Prompt 9

~~~~text
Revisa, sin modificar ningún archivo, que cada invariante del steering (INV-1 a INV-8) y cada enmienda se cumplan en el esquema, la semilla y la aplicación. Entrega una tabla con: invariante, dónde se cumple en la base (archivo y líneas), dónde se cumple en la aplicación (archivo y líneas), cómo demostrarlo en vivo (pantalla o consulta SQL exacta) y estado: cumple, cumple parcialmente o no cumple. Revisa también: que ninguna consulta concatene datos del usuario y que toda salida use e(); que ningún POST que escribe funcione sin CSRF; que la semilla no tenga correos, teléfonos ni personas reales y que ningún dato DEMO- esté atribuido a una fuente oficial; que el archivo de configuración real esté en .gitignore y no aparezca en git ls-files; y que las pruebas V1–V5 de la sección 5 del Documento 3 se puedan ejecutar, con la URL o consulta exacta de cada una. INV-7 (extractor) queda para el Día 4 por diseño. No corrijas nada: solo informa.
~~~~

### Corrección C4

~~~~text
Corrige solo database/schema.sql y declara el cambio como enmienda E14 en design.md (Data Models 2.2, filas INV-5 e INV-8). No toques tablas, columnas, restricciones existentes, la semilla ni la aplicación.

Agrega, dentro del bloque DELIMITER $$ existente y con comentarios «INV-5 / R-04» o «INV-8 / Documento 3 §3.3» según corresponda:

1. trg_fuente_protege_procedencia, BEFORE UPDATE ON fuente: SIGNAL SQLSTATE '45000' si cambia es_oficial_cliente o es_simulada y existe alguna afirmación (en afirmacion o en afirmacion_respaldo) que use esa fuente. Mensaje: 'No se puede cambiar la procedencia de una fuente con afirmaciones'.
2. trg_persona_valida_procedencia_ins y trg_persona_valida_procedencia_upd, BEFORE INSERT y BEFORE UPDATE ON persona: si es_simulada = 0, la fuente_nombre_id debe existir con es_oficial_cliente = 1 y es_simulada = 0; si no, SIGNAL con 'Una persona real requiere una fuente oficial del cliente'.
3. trg_respaldo_valida_procedencia, BEFORE INSERT ON afirmacion_respaldo: si la afirmación es sobre un cargo con es_simulado = 1 o una persona con es_simulada = 1, la fuente de respaldo debe tener es_simulada = 1; si no, SIGNAL con 'Un sujeto simulado solo admite fuentes simuladas'.

Pruébalo con mysql.exe en una base temporal con schema.sql y seed.sql: la importación no da errores y quedan 25 afirmaciones; UPDATE fuente SET es_oficial_cliente = 0 WHERE id = 1 da 1644; una persona con es_simulada = 0 y fuente_nombre_id de DEMO-F01 da 1644; INSERT INTO afirmacion_respaldo (afirmacion_id, fuente_id) VALUES (5, 1) da 1644; y siguen igual el 1048 de V1, el 1644 de UPDATE y DELETE sobre afirmacion, y el 1644 de confirmado_cliente con fuente no oficial. Borra la base temporal. Muéstrame solo los triggers nuevos y la línea de E14. No hagas commit.
~~~~

### Prompt 10

~~~~text
Actualiza README.md manteniendo su formato y lo que ya está bien: cambia «Entrega» a Día 3; en «Documentos» agrega el esquema, la semilla y docs/bitacora-dia3.md; corrige la sección «Seguridad» según el archivo de configuración de la enmienda; agrega «Instalación (Día 3)» (Laragon con PHP 8 y MySQL 8, Apache en el puerto 80 y MySQL en el 3306; clonar en C:\laragon\www; importar en phpMyAdmin primero el esquema y después la semilla, una sola vez y en ese orden; crear el archivo de configuración desde la plantilla; abrir http://localhost/preverix-KoraymaCastillo/public/), «Pantallas» (tabla de P1 a P4 y rechazos con su ruta), «Pruebas en vivo (V1–V5)» (qué se hace y qué debe verse, con las URL y consultas de tu informe) y «Datos» (lo DEMO- es simulado; lo único real es Minera Las Bambas S.A. con sus 3 fuentes oficiales; sin correos ni teléfonos). Muéstrame el README completo.
~~~~

### Corrección C5

~~~~text
Corrige solo README.md. No cambies su estructura, sus secciones ni ninguna otra línea fuera de estas:

1. Línea de bitacora-dia3.md en «Documentos del repositorio»: reemplaza «bitácora del Día 3, pendiente de incorporación.» por «bitácora del Día 3: prompts, tres explicaciones, tareas, enmiendas y fuentes oficiales.»
2. «Instalación (Día 3)», paso 2: agrega al final «Con XAMPP, clona en C:\xampp\htdocs; la URL local es la misma.»
3. «Instalación (Día 3)», paso 4: reemplaza «user y password con las credenciales de MySQL de tu instalación» por «user y password con tus credenciales de MySQL (en Laragon y XAMPP, por defecto: usuario root y contraseña vacía)». Agrega al final: «app/config.php no se sube al repositorio.»
4. «Pruebas en vivo»: en el párrafo de introducción, reemplaza «Usa una copia nueva de la semilla si necesitas repetir esa prueba.» por «Para repetir las pruebas, vuelve a importar database/schema.sql y después database/seed.sql.»
5. Fila V1, columna «Qué hacer»: reemplaza «Ejecuta también el INSERT de abajo en una copia de prueba con el cliente MySQL de Laragon.» por «Después, en phpMyAdmin (pestaña SQL, base preverix), ejecuta el INSERT de abajo.» En la columna «Qué debe verse», reemplaza «MySQL devuelve el error 1048 en el intento directo.» por «phpMyAdmin muestra #1048 - Column 'fuente_id' cannot be null y no se guarda nada.»
6. La línea bajo «Consulta SQL de V1»: reemplaza «Ejecútala con la base de prueba seleccionada.» por «Ejecútala en phpMyAdmin con la base preverix seleccionada: la base la rechaza y no guarda nada.»

Muéstrame el README completo. No hagas commit.
~~~~


### Prompt 11

~~~~text
Crea docs/bitacora-dia3.md con cinco bloques. No modifiques ningún otro archivo.

Encabezado: alumna Castillo Canales Korayma Anais, fecha 2026-12-07, repositorio https://github.com/uchilemorron/preverix-KoraymaCastillo.

## A. Prompts: todos los prompts que recibiste, en orden y textuales (prompt 0 a 11 y los de corrección numerados C1, C2…), con una tabla de objetivo, archivos cambiados y resultado. Indica que el código lo generó Codex (OpenAI) en VS Code y que los prompts de corrección vinieron de una revisión externa en un chat de Claude. Los de corrección son, en este orden: C1 (enmiendas E7 y E8: sql_mode completo y estados NOT NULL sin DEFAULT), C2 (schema.sql: ck_expediente_obligatorios y fuente simulada para sujetos simulados, E13), C3 (P1: modo crear expediente con cliente obligatorio), C4 (schema.sql: triggers de procedencia de fuente, persona y afirmacion_respaldo, E14) y C5 (README: XAMPP, credenciales por defecto y V1 en phpMyAdmin). Incluye también, dentro del prompt correspondiente, las precisiones que se agregaron a los prompts 1, 3, 6, 7 y 8. Si no tienes alguno, deja «[pegar prompt N]».

## B. Tres explicaciones: copia EXACTAMENTE el texto entre INICIO-B y FIN-B, sin corregir ni reformular (lo escribí yo); solo dale formato Markdown, con los bloques de código como ```sql o ```php. Comprueba que los números de línea coincidan con los archivos; si alguno no coincide, NO lo cambies: avísame.

INICIO-B
B. Tres explicaciones de código
Fragmento 1. Validación de una afirmación con fuente
Archivo: database/schema.sql
Líneas: 163 y 181.
Invariante: INV-1.
fuente_id BIGINT UNSIGNED NOT NULL,

CONSTRAINT fk_afirmacion_fuente
FOREIGN KEY (fuente_id) REFERENCES fuente (id)
ON DELETE RESTRICT,

Explicación:

Este código hace que sea obligatorio registrar una fuente cuando se agrega una afirmación. El NOT NULL evita que el campo quede vacío y la clave foránea comprueba que la fuente exista en la base de datos. Así se evita guardar información sin respaldo, incluso si se intenta ingresarla directamente desde MySQL. Con esto se cumple el invariante INV-1.
Fragmento 2. Separación de personas y cargos
Archivo: database/schema.sql
Líneas: 140-150.
Invariante: INV-3.
CREATE TABLE vinculo (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    persona_id BIGINT UNSIGNED NOT NULL,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    cargo_id BIGINT UNSIGNED NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    CONSTRAINT fk_vinculo_persona
        FOREIGN KEY (persona_id) REFERENCES persona (id),
    CONSTRAINT fk_vinculo_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_vinculo_cargo
        FOREIGN KEY (cargo_id) REFERENCES cargo (id)
);

Explicación:

Esta tabla permite relacionar a una persona con una organización y un cargo sin tener que guardar toda la información en una sola tabla. El campo cargo_id puede quedar vacío cuando todavía no se conoce el cargo de la persona. Esto permite manejar información incompleta sin eliminar registros y cumple con el invariante INV-3.
Fragmento 3. Historial de correcciones
Archivo: app/repositorios/AfirmacionRepositorio.php
Líneas: 135-157.
Invariante: INV-6.
$archivar = $this->pdo->prepare(
    'UPDATE afirmacion SET es_historico = 1 WHERE id = :id'
);
$archivar->execute(['id' => $id]);

$nueva = $this->pdo->prepare(<<<'SQL'
    INSERT INTO afirmacion (
        linaje_id, version, es_historico,
        sujeto_tipo, sujeto_id, atributo,
        valor, texto_literal, fuente_id,
        estado_evidencia, estado_vigencia,
        afirmacion_anterior_id, motivo_correccion
    ) VALUES (
        :linaje_id, :version, 0,
        :tipo, :sujeto_id, :atributo,
        :valor, :texto_literal, :fuente_id,
        :estado_evidencia, :estado_vigencia,
        :anterior_id, :motivo
    )
    SQL);

$nueva->execute($campos + [
    'linaje_id' => $anterior['linaje_id'],
    'version' => (int) $anterior['version'] + 1,
    'tipo' => $anterior['sujeto_tipo'],
    'sujeto_id' => $anterior['sujeto_id'],
    'atributo' => $anterior['atributo'],
    'anterior_id' => $id,
    'motivo' => $motivo,
]);

Explicación:

Este código permite corregir una afirmación sin perder la información que se tenía anteriormente. Primero marca el registro anterior como histórico y después guarda una nueva versión, aumentando su número de versión en uno. De esta manera se pueden consultar los cambios realizados y conservar los datos anteriores. Esto cumple con el invariante INV-6.
FIN-B

## C. Tareas: tabla con las tareas de tasks.md de las fases 1 a 4 (y las que correspondan al Día 3), en orden: tarea, estado (hecha hoy / pendiente / descartada) y razón. Las pruebas PHPUnit y de propiedad pueden quedar para el Día 6; el extractor, el auditor, el MCP y el plan son de los días 4 y 5.

## D. Enmiendas: tabla con cada enmienda E1 a E14 (qué decía, qué dice ahora, por qué y dónde está).

## E. Fuentes oficiales: tabla con las 3 fuentes de la semilla (enlace, sección, fecha de consulta, fecha del dato y qué afirmación respalda: A1, A2 y A3). Debajo, una línea aclarando que DEMO-F01 a DEMO-F03 son simuladas y que ningún dato simulado está atribuido a una fuente oficial (lo impiden los triggers de E13 y E14).

Muéstrame el archivo completo.
~~~~

## B. Tres explicaciones de código

### Fragmento 1. Validación de una afirmación con fuente

Archivo: database/schema.sql
Líneas: 163 y 181.
Invariante: INV-1.

```sql
fuente_id BIGINT UNSIGNED NOT NULL,

CONSTRAINT fk_afirmacion_fuente
FOREIGN KEY (fuente_id) REFERENCES fuente (id)
ON DELETE RESTRICT,
```

Explicación:

Este código hace que sea obligatorio registrar una fuente cuando se agrega una afirmación. El NOT NULL evita que el campo quede vacío y la clave foránea comprueba que la fuente exista en la base de datos. Así se evita guardar información sin respaldo, incluso si se intenta ingresarla directamente desde MySQL. Con esto se cumple el invariante INV-1.

### Fragmento 2. Separación de personas y cargos

Archivo: database/schema.sql
Líneas: 140-150.
Invariante: INV-3.

```sql
CREATE TABLE vinculo (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    persona_id BIGINT UNSIGNED NOT NULL,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    cargo_id BIGINT UNSIGNED NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    CONSTRAINT fk_vinculo_persona
        FOREIGN KEY (persona_id) REFERENCES persona (id),
    CONSTRAINT fk_vinculo_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_vinculo_cargo
        FOREIGN KEY (cargo_id) REFERENCES cargo (id)
);
```

Explicación:

Esta tabla permite relacionar a una persona con una organización y un cargo sin tener que guardar toda la información en una sola tabla. El campo cargo_id puede quedar vacío cuando todavía no se conoce el cargo de la persona. Esto permite manejar información incompleta sin eliminar registros y cumple con el invariante INV-3.

### Fragmento 3. Historial de correcciones

Archivo: app/repositorios/AfirmacionRepositorio.php
Líneas: 135-157.
Invariante: INV-6.

```php
$archivar = $this->pdo->prepare(
    'UPDATE afirmacion SET es_historico = 1 WHERE id = :id'
);
$archivar->execute(['id' => $id]);

$nueva = $this->pdo->prepare(<<<'SQL'
    INSERT INTO afirmacion (
        linaje_id, version, es_historico,
        sujeto_tipo, sujeto_id, atributo,
        valor, texto_literal, fuente_id,
        estado_evidencia, estado_vigencia,
        afirmacion_anterior_id, motivo_correccion
    ) VALUES (
        :linaje_id, :version, 0,
        :tipo, :sujeto_id, :atributo,
        :valor, :texto_literal, :fuente_id,
        :estado_evidencia, :estado_vigencia,
        :anterior_id, :motivo
    )
    SQL);

$nueva->execute($campos + [
    'linaje_id' => $anterior['linaje_id'],
    'version' => (int) $anterior['version'] + 1,
    'tipo' => $anterior['sujeto_tipo'],
    'sujeto_id' => $anterior['sujeto_id'],
    'atributo' => $anterior['atributo'],
    'anterior_id' => $id,
    'motivo' => $motivo,
]);
```

Explicación:

Este código permite corregir una afirmación sin perder la información que se tenía anteriormente. Primero marca el registro anterior como histórico y después guarda una nueva versión, aumentando su número de versión en uno. De esta manera se pueden consultar los cambios realizados y conservar los datos anteriores. Esto cumple con el invariante INV-6.

## C. Tareas

Las fases y su orden corresponden a [tasks.md](../.kiro/specs/preverix-pmv/tasks.md). Las verificaciones de esta bitácora documentan el estado al cierre del Día 3.

| Tarea | Estado | Razón |
|---|---|---|
| Fase 1 · Crear `composer.json` | pendiente | PHPUnit y dompdf corresponden a las etapas de pruebas y exportación. El núcleo del Día 3 funciona sin dependencias de Composer. |
| Fase 1 · Plantilla de configuración y exclusión del archivo local | hecha hoy | Se versionó la plantilla vacía. `app/config.php` quedó excluido por Git y la copia se documentó en el README. |
| Fase 1 · `config/Conexion.php` | hecha hoy | PDO usa `utf8mb4`, excepciones, consultas preparadas nativas y el modo de sesión acordado. |
| Fase 1 · Enrutador frontal `public/index.php` | hecha hoy | Lista blanca del núcleo, 404 para rutas desconocidas y validación de CSRF antes de despachar POST. |
| Fase 1 · `public/assets/css/app.css` | hecha hoy | Estilos de tablas, formularios, estados y etiqueta «Simulado», incluido el borde punteado de `.estado-sugerido`. |
| Fase 1 · `app/vistas/layout.php` | hecha hoy | Cabecera y menú de P1–P4 y Rechazos. P2 enlaza a los detalles; el pie previsto y las rutas de fases posteriores siguen pendientes. |
| Fase 2 · Crear `database/schema.sql` | hecha hoy | Las 18 tablas se importaron en MySQL 8 en una base temporal. |
| Fase 2 · Triggers de historial y vista `v_afirmacion_vigente` | hecha hoy | Se comprobaron el bloqueo de sobrescritura y borrado, el archivado y la unicidad del linaje activo. |
| Fase 2 · Restricciones de E4, E8 y E10 | hecha hoy | Se añadieron reglas de códigos, procedencia, fechas, estados y enlaces. E13 y E14 completaron controles de expediente y procedencia. |
| Fase 2 · Semilla de organización y expediente | hecha hoy | Se cargaron una organización real, sus fuentes oficiales, el expediente y las nueve celdas del D0. |
| Fase 2 · Semilla de datos simulados | hecha hoy | Se cargaron los códigos DEMO y 25 afirmaciones en total. La semilla deja cuatro cargos sin titular y dos personas sin cargo. |
| Fase 2 · Sembrar seis hitos de R01 | hecha hoy | Todos quedaron pendientes, con `es_sugerida = 0` y respaldo en A3. La gestión del plan es posterior. |
| Fase 3 · `ValidadorAfirmacion.php` | hecha hoy | Verifica fuente y contenido antes de escribir. La ausencia de fuente queda registrada. |
| Fase 3 · `ValidadorPersona.php` | pendiente | El núcleo usa personas de la semilla. Los triggers de E14 controlan la procedencia al insertar o actualizar personas reales en MySQL. |
| Fase 3 · `ValidadorFuente.php` | pendiente | El Día 3 consulta fuentes de la semilla. MySQL ya aplica las restricciones de metadatos y fechas implementadas. |
| Fase 3 · `ValidadorEstadoEvidencia.php` | hecha hoy | Controla los estados y sus requisitos de fuente oficial, atestación y corroboración. |
| Fase 3 · Clase separada `ValidadorRepublicacion.php` | descartada | El control de orígenes independientes se integró en `ValidadorEstadoEvidencia` usando el origen calculado por los repositorios. |
| Fase 3 · `AfirmacionRepositorio.php` | hecha hoy | Alta, historial, registro de rechazos y corrección transaccional. La resolución completa de conflictos sigue pendiente. |
| Fase 3 · `CargoRepositorio.php` | pendiente | P2 y P3 leen cargos mediante sus repositorios. El alta manual está fuera del núcleo del día. |
| Fase 3 · `PersonaRepositorio.php` | pendiente | Los repositorios del directorio y del detalle resuelven la lectura. Falta el alta manual. |
| Fase 3 · `FuenteRepositorio.php` | hecha hoy | Lista y busca fuentes para P4 y expone su origen. El alta de fuentes sigue pendiente. |
| Fase 3 · `VinculoRepositorio.php` | pendiente | La lectura de los vínculos está en P2 y P3. El alta de vínculos se difirió. |
| Fase 3 · `ExpedienteRepositorio.php` | hecha hoy | Permite crear y editar la ficha única. El cierre R00 se difirió. |
| Fase 3 · `CeldaMatrizRepositorio.php` | hecha hoy | P1 consulta las nueve celdas en solo lectura. La actualización de estados queda para el auditor. |
| Fase 3 · `AuditoriaRepositorio.php` | pendiente | Corresponde al módulo de auditoría. |
| Fase 3 · `AccionRepositorio.php` | pendiente | Corresponde a la gestión del plan R01. Hoy se cargaron los hitos de demostración. |
| Fase 3 · `ExtraccionRepositorio.php` | pendiente | Corresponde al extractor del Día 4. |
| Fase 3 · `tests/ValidadorAfirmacionTest.php` | pendiente | PHPUnit se deja para el Día 6. La prueba V1 se ejecutó en una base temporal. |
| Fase 3 · `tests/AfirmacionRepositorioTest.php` | pendiente | PHPUnit se deja para el Día 6. Se comprobaron V4 y la reversión de una corrección fallida. |
| Fase 3 · `tests/ValidadorPersonaTest.php` | pendiente | Suite propuesta para el Día 6. |
| Fase 3 · `tests/ValidadorRepublicacionTest.php` | pendiente | Suite propuesta para el Día 6. La semilla incluye un respaldo independiente verificable. |
| Fase 3 · `tests/ValidadorFuenteTest.php` | pendiente | Suite propuesta para el Día 6. Se probaron restricciones de fechas y procedencia en MySQL. |
| Fase 3 · Generadores y pruebas de propiedad | pendiente | Se dejan para el Día 6. |
| Fase 4 · `ExpedienteControlador.php` | hecha hoy | Atiende la creación y edición de P1. El cierre R00 sigue pendiente. |
| Fase 4 · `expediente/ficha.php` | hecha hoy | Valida los obligatorios y muestra la matriz en solo lectura. Los controles de cierre R00 quedan pendientes. |
| Fase 4 · `EvidenciasControlador.php` | hecha hoy | P4 registra y corrige afirmaciones con validación en servidor. |
| Fase 4 · `evidencias/formulario_fuente.php` | pendiente | El registro de fuentes se difirió al tramo posterior al Día 3. |
| Fase 4 · `evidencias/formulario_cargo.php` | pendiente | El registro de cargos se difirió al tramo posterior al Día 3. |
| Fase 4 · `evidencias/formulario_persona.php` | pendiente | El registro de personas se difirió al tramo posterior al Día 3. |
| Fase 4 · `evidencias/formulario_afirmacion.php` | hecha hoy | Alta manual de afirmaciones con selector de fuente y estados. |
| Fase 4 · `evidencias/formulario_correccion.php` | hecha hoy | Lectura de la versión vigente, motivo obligatorio y guardado de la siguiente versión. |
| Fase 4 · `DirectorioControlador.php` | hecha hoy | Lee la vista de afirmaciones vigentes y aplica filtros validados. |
| Fase 4 · `directorio/mapa.php` | hecha hoy | Cuadrícula 3 × 3, organización, personas, brechas, hechos y sugerencias. |
| Fase 4 · `DetalleControlador.php` | hecha hoy | Valida sujeto y muestra evidencias con sus linajes. |
| Fase 4 · `detalle/ficha.php` | hecha hoy | Separa el título de la traducción y las dos fechas. Muestra fuentes, respaldos e historial. |
| Fase 4 · `RechazosControlador.php` | hecha hoy | Consulta rechazos del más reciente al más antiguo. |
| Fase 4 · `rechazos/lista.php` | hecha hoy | Tabla de entidad, motivo, datos intentados, origen y fecha. |
| Fases 5–8 · Extractor, auditor, MCP y plan | pendiente | Se reservan para los días 4 y 5. El extractor y la prueba de INV-7 corresponden al Día 4. |
| Fase 9 · Verificaciones del núcleo R-01, R-02, R-04–R-07, R-09, R-11–R-15 | hecha hoy | Se verificó el alcance del núcleo con V1–V5, consultas SQL y el informe de revisión. Quedan pendientes las comprobaciones que dependen de altas de catálogos o de resolver conflictos de títulos. |
| Fase 9 · Verificaciones del extractor, cierre R00, auditor, MCP y plan | pendiente | Dependen de componentes diferidos. |
| Entrega · V1–V5 y rechazos de MySQL | hecha hoy | V1–V5 pasaron en las comprobaciones del núcleo. Se probaron los triggers con `mysql.exe` y se eliminaron las bases temporales. La grabación y publicación del video quedan pendientes de confirmación. |
| Entrega · Actualizar `README.md` | hecha hoy | Incluye instalación, rutas, V1–V5 y reglas de los datos simulados. |
| Entrega · Completar `docs/bitacora-dia3.md` | hecha hoy | Los cinco bloques se reúnen en este archivo. |

## D. Enmiendas

| Enmienda | Qué decía | Qué dice ahora | Por qué | Dónde está |
|---|---|---|---|---|
| **E1 · Entrega** | El esquema y los datos estaban repartidos en migraciones y semillas. La bitácora quedaba sin definir. | El Día 3 usa `database/schema.sql` y `database/seed.sql`, con instalación en el README y bitácora en `docs/`. La cuenta MCP se difiere. | Cumplir las rutas de entrega del Documento 3. | [structure.md](../.kiro/steering/structure.md), [schema.sql](../database/schema.sql), [seed.sql](../database/seed.sql) y [README.md](../README.md). |
| **E2 · Configuración** | PHP leía las credenciales de `.env`. | PHP lee `app/config.php`. Se versiona una plantilla vacía y Git excluye la configuración real. `.env` queda para n8n y MCP. | Mantener las credenciales locales fuera del repositorio. | [tech.md](../.kiro/steering/tech.md#reglas-técnicas), [config.example.php](../app/config.example.php), [.gitignore](../.gitignore) y [Conexion.php](../config/Conexion.php#L9). |
| **E3 · País obligatorio** | Perú figuraba como parte del caso. | `expediente.pais` es `VARCHAR(100) NOT NULL` y P1 lo valida. La semilla guarda Perú. | Cumplir los campos obligatorios de P1. | [design.md](../.kiro/specs/preverix-pmv/design.md#21-diagrama-er), [schema.sql](../database/schema.sql#L52) y [ExpedienteControlador.php](../app/controladores/ExpedienteControlador.php#L8). |
| **E4 · Identificación DEMO** | Solo persona tenía código de simulación. | Cargos y fuentes tienen código de hasta 30 caracteres, nullable y único, e indicador de simulación. Los simulados requieren `DEMO-` y una fuente simulada no puede ser oficial. | Extender INV-8 y hacer visible la procedencia. | [design.md](../.kiro/specs/preverix-pmv/design.md#22-restricciones-obligatorias), [schema.sql](../database/schema.sql#L74) y [helpers.php](../app/helpers.php#L91). |
| **E5 · P3** | Se mencionaba el historial sin definir su pantalla. | `?r=detalle` abre un cargo o persona con fuentes, fechas e historial. P2 enlaza a P3. | Hacer navegable y verificable el respaldo de cada afirmación. | [structure.md](../.kiro/steering/structure.md), [DetalleControlador.php](../app/controladores/DetalleControlador.php) y [ficha de detalle](../app/vistas/detalle/ficha.php). |
| **E6 · Semilla** | Se preveían tres personas DEMO y otros ejemplos dispersos. | `seed.sql` reúne los mínimos de la sección 3.2, los tres datos reales con fuentes oficiales y los seis hitos R01 de demostración. | Permitir una instalación reproducible para V1–V5. | [tasks.md](../.kiro/specs/preverix-pmv/tasks.md#fase-2--base-de-datos) y [seed.sql](../database/seed.sql). |
| **E7 · Modo SQL** | Al principio se propuso activar solo `STRICT_ALL_TABLES`. | PDO, esquema y semilla fijan `STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`. | Mantener las comprobaciones de fechas, división por cero y motor. | [tech.md](../.kiro/steering/tech.md#reglas-técnicas), [Conexion.php](../config/Conexion.php#L26), [schema.sql](../database/schema.sql#L1) y [seed.sql](../database/seed.sql#L1). |
| **E8 · Fechas y estados** | Los estados dependían del `ENUM`; se llegó a proponer `DEFAULT NULL`. | Los estados son `NOT NULL` sin `DEFAULT`, con dos `CHECK` contra el vacío y trigger de inserción. Hay controles explícitos de fecha mínima y orden. | Rechazar estados omitidos o vacíos y fechas inválidas aunque la sesión que inserta carezca de modo estricto. | [schema.sql](../database/schema.sql#L112), [estados de afirmación](../database/schema.sql#L164) y [trigger de inserción](../database/schema.sql#L292). |
| **E9 · Garantía del linaje** | Se atribuía al índice la garantía de exactamente una versión activa. | El índice permite como máximo una. La transacción de corrección deja una activa al terminar. Se preservaron los triggers de ADR-002 y la vista. | Precisar el alcance del índice y de la transacción. | [design.md](../.kiro/specs/preverix-pmv/design.md#L384), [schema.sql](../database/schema.sql#L171) y [AfirmacionRepositorio.php](../app/repositorios/AfirmacionRepositorio.php#L106). |
| **E10 · Enlace en la referencia** | `fuente.referencia` era genérica. | Cuando el tipo es enlace, `referencia` guarda la URL HTTP(S). P3 comprueba el prefijo antes de presentar el enlace. | Mostrar la procedencia con el campo existente. | [design.md](../.kiro/specs/preverix-pmv/design.md#L358), [schema.sql](../database/schema.sql#L114) y [fuente.php](../app/vistas/detalle/fuente.php#L5). |
| **E11 · Corrección en P4** | La tarea detallaba motivo y fuente. | La versión vigente queda en solo lectura y la corrección pide valor, literal, fuente, estados y motivo. | Poder demostrar V4 desde el formulario. | [tasks.md](../.kiro/specs/preverix-pmv/tasks.md#L66) y [formulario_correccion.php](../app/vistas/evidencias/formulario_correccion.php). |
| **E12 · Personas en el Día 3** | La regla general admitía personas reales con fuente oficial; el alcance del formulario de evidencias era más amplio. | Se conserva la regla general. La semilla usa solo personas ficticias y P4 registra y corrige únicamente afirmaciones. | Cumplir la regla de datos del Día 3. | [reglas-preverix.md](../.kiro/steering/reglas-preverix.md#L37), [seed.sql](../database/seed.sql#L101) y [EvidenciasControlador.php](../app/controladores/EvidenciasControlador.php). |
| **E13 · Obligatorios y fuente simulada** | País, oferta y objetivo admitían texto vacío en SQL. El trigger de afirmaciones carecía del control explícito para sujetos simulados. | `ck_expediente_obligatorios` exige contenido. El trigger exige fuente principal simulada para un cargo o persona simulados. | Reforzar E3, R-09 e INV-8 ante inserciones directas. | [design.md](../.kiro/specs/preverix-pmv/design.md#L373), [schema.sql](../database/schema.sql#L68) y [trigger de afirmaciones](../database/schema.sql#L309). |
| **E14 · Procedencia y respaldos** | SQL directo permitía desmarcar una fuente usada, asociar una fuente simulada a una persona real o añadir un respaldo oficial a un sujeto simulado. | Cuatro triggers protegen los indicadores de las fuentes usadas por afirmaciones, exigen fuente oficial y no simulada para personas reales al insertar o actualizar, y comprueban la procedencia al insertar respaldos. | Mantener INV-5 e INV-8 en las operaciones verificadas. | [design.md, INV-5](../.kiro/specs/preverix-pmv/design.md#L370), [design.md, INV-8](../.kiro/specs/preverix-pmv/design.md#L373) y [schema.sql](../database/schema.sql#L350). |

La corrección C3 aplicó R-09.4 en la ruta de creación de P1. La base limita a un expediente por organización y P1 evita crear otro expediente, incluso si dos solicitudes intentan crearlo para clientes distintos.

## E. Fuentes oficiales

| Enlace | Sección | Fecha de consulta | Fecha del dato | Afirmación respaldada |
|---|---|---|---|---|
| [Fuente oficial 1](https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad) | Política de privacidad | 2026-12-06 | 2023-12-20 | **A1.** `razon_social` = «Minera Las Bambas S.A.». |
| [Fuente oficial 2](https://www.lasbambas.com/index.php/menu-principal-2-about-las-bambas-our-operations) | About Las Bambas · Our Operations | 2026-12-06 | Sin fecha del dato | **A2.** `tipo_operacion` = «open-pit mine». |
| [Fuente oficial 3](https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores) | Registro para proveedores | 2026-12-06 | Sin fecha del dato | **A3.** `proceso_evaluacion_proveedores` = «Homologación». |

DEMO-F01 a DEMO-F03 son fuentes simuladas. Ningún dato simulado de la semilla está atribuido a una fuente oficial. Los triggers de E13 y E14 rechazan ese cruce al insertar una afirmación o su respaldo.
