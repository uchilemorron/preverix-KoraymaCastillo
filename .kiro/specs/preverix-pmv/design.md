# Design Document

## Overview

Este documento traduce los requisitos del PMV de PREVERIX (`.kiro/specs/preverix-pmv/requirements.md`) a un diseño técnico completo, dentro del stack fijado en `tech.md` y de las reglas de `reglas-preverix.md`. Toma como decisiones ya aceptadas los ADR-001 (INV-1 se hace cumplir en dos capas: validador PHP + restricción de base de datos) y ADR-002 (historial de afirmaciones sin sobrescritura: `linaje_id`, `version`, `es_historico`, columna generada `linaje_vigente`, trigger `trg_afirmacion_no_sobrescribe` y vista `v_afirmacion_vigente`).

PREVERIX es una aplicación web en PHP y MySQL, sin frameworks, que se ejecuta en Laragon local. Tiene seis componentes: ficha del expediente, base de evidencias, directorio y mapa, extractor con IA, auditor y agente estratega. Toda la escritura en MySQL pasa por la aplicación PHP; el flujo n8n y el servidor MCP (Python, solo `SELECT` con el usuario `preverix_lector`) no escriben nunca en la base de datos. La IA (Gemini) se invoca desde n8n con salida estructurada JSON, validada contra esquemas antes de usarse. PREVERIX no contacta a la empresa, no envía mensajes y no inventa datos: toda afirmación factual apunta a una fuente registrada.

El documento se organiza en: arquitectura (C4 contexto y contenedores), modelo de datos (ER, restricciones por invariante, semillas), propiedades de corrección (para la capa de validación, sometida a pruebas basadas en propiedades), contratos JSON de los tres componentes de IA, componentes de la aplicación PHP (controladores, repositorios, servicios, herramientas MCP), pantallas, y manejo de errores con estrategia de pruebas.

---

## Architecture

### 1.1 Diagrama C4 nivel 1 — Contexto

El usuario único es el responsable comercial del proveedor FRP/PRFV. Consulta manualmente las fuentes públicas oficiales de Minera Las Bambas (sitio institucional, memorias, reportes PDF) y registra lo que encuentra. PREVERIX no tiene ninguna conexión automática con la empresa: no hay rastreo, scraping ni envío de mensajes.

```mermaid
C4Context
    title PREVERIX — Diagrama de contexto (C4 nivel 1)

    Person(responsable, "Responsable comercial", "Proveedor de productos FRP/PRFV<br/>Usuario único del sistema")

    System(preverix, "PREVERIX", "Aplicación web PHP + MySQL sobre Laragon.<br/>Registra fuentes, cargos, personas, vínculos y afirmaciones;<br/>audita vacíos y propone el plan R01.<br/>No contacta a la empresa ni envía mensajes.")

    System_Ext(gemini, "API de Gemini", "Modelo de IA con salida estructurada JSON<br/>(responseMimeType: application/json, responseSchema).<br/>Se invoca únicamente desde el flujo n8n, vía webhook.")

    System_Ext(fuentes, "Fuentes públicas oficiales del cliente", "Sitio web de Minera Las Bambas,<br/>memorias y reportes PDF publicados.<br/>Consultadas MANUALMENTE por el responsable comercial.")

    Rel(responsable, preverix, "Registra expediente, fuentes, cargos, personas,<br/>vínculos y afirmaciones; ejecuta auditoría;<br/>revisa propuestas y gestiona el plan R01", "HTTP (navegador)")
    Rel(responsable, fuentes, "Consulta manualmente (copiar/pegar texto<br/>y registrar la fuente con fecha de consulta)", "Navegación humana")
    Rel(preverix, gemini, "Envía texto fuente delimitado como dato;<br/>recibe propuestas de afirmaciones en JSON", "Webhook n8n → API Gemini")
```

Reglas de contexto que el diagrama deja claras:

- PREVERIX no contacta a la empresa ni envía mensajes: la única relación con el exterior es la llamada a la API de Gemini desde n8n. Las flechas hacia las fuentes públicas son del usuario, no del sistema.
- La única vía de entrada de datos factuales es el registro manual de fuentes y afirmaciones por el responsable comercial, con `fuente_id` obligatorio (INV-1).

### 1.2 Diagrama C4 nivel 2 — Contenedores

```mermaid
C4Container
    title PREVERIX — Diagrama de contenedores (C4 nivel 2)

    Person(usuario, "Responsable comercial", "Usuario único")

    Container_Boundary(web, "Estación local Laragon") {
        Container(navegador, "Navegador", "HTML, CSS y JavaScript sin frameworks", "Formularios de registro, directorio,<br/>revisión de propuestas, plan R01")
        Container(app, "Aplicación web PHP", "MVC escrito a mano: controladores,<br/>repositorios, servicios, vistas. PDO.<br/>Apache, puerto 80", "Toda la lógica de negocio y<br/>toda la escritura en MySQL")
        Container(db, "Base de datos MySQL", "MySQL 8, puerto 3306,<br/>base 'preverix', utf8mb4", "18 tablas, triggers y vistas<br/>(INV-1 a INV-8)")
        Container(n8n, "Flujo de n8n", "n8n local, puerto 5678<br/>(extractor, auditor, estratega)", "Recibe webhooks de la app PHP,<br/>llama a la API de Gemini.<br/>NO escribe en MySQL")
        Container(mcp, "Servidor MCP Python", "Python 3.11+ en mcp/.venv,<br/>SDK oficial mcp + PyMySQL", "Solo SELECT con el usuario<br/>'preverix_lector'. Lo usa el agente estratega")
    }

    Container_Ext(gemini, "API de Gemini", "Servicio externo", "responseMimeType: application/json<br/>y responseSchema por componente")

    Rel(usuario, navegador, "Usa", "HTTP")
    Rel(navegador, app, "Peticiones", "HTTP a http://localhost/preverix-KoraymaCastillo/public/")
    Rel(app, db, "Lee y escribe (único escritor)", "PDO MySQL")
    Rel(app, n8n, "Invoca flujos (texto fuente, matriz, directorio)", "Webhook HTTP POST")
    Rel(n8n, gemini, "Pide salida estructurada", "HTTPS, clave en .env")
    Rel(n8n, app, "Devuelve JSON validable", "Respuesta HTTP del webhook")
    Rel(mcp, db, "Solo SELECT", "Usuario 'preverix_lector' (sin INSERT/UPDATE/DELETE)")
    Rel(n8n, mcp, "El agente estratega lee expediente<br/>y directorio vía MCP", "Cliente MCP de n8n")
```

Notas: no existe flecha de n8n a MySQL. El agente estratega se ejecuta en el flujo n8n y lee los datos con el cliente MCP de n8n; la aplicación PHP no se conecta al servidor MCP. El servidor MCP se conecta con el usuario `preverix_lector`, creado en `database/usuario_lector.sql` en un día posterior con permiso `SELECT` únicamente. Para PHP, `config/Conexion.php` lee `app/config.php`, excluido en `.gitignore`. Se versiona `app/config.example.php` sin valores reales. `.env` queda para n8n y MCP en días posteriores (E2).

Flujo de los componentes de IA:

```mermaid
sequenceDiagram
    participant U as Responsable comercial
    participant A as App PHP
    participant N as Flujo n8n
    participant G as API Gemini
    participant D as MySQL

    U->>A: Pega texto fuente y envía
    A->>D: Guarda fuente (fecha_consulta obligatoria)
    A->>N: Webhook POST {fuente_id, texto_fuente}
    N->>G: Prompt con texto delimitado como DATO + responseSchema
    G-->>N: JSON de propuestas (afirmaciones, instrucciones_ignoradas)
    N-->>A: JSON de vuelta
    A->>A: Validar contra esquemas/extractor.salida.json
    A->>A: Descartar propuestas cuyo texto_literal ∉ texto_fuente
    A->>D: Guardar extraccion (estado=procesada)
    A-->>U: Muestra propuestas (no afirmaciones)
    U->>A: Acepta una propuesta
    A->>A: ValidadorAfirmacion (fuente_id existe, INV-1)
    A->>D: INSERT afirmacion (fuente_id NOT NULL)
    A-->>U: Confirmación
```

---

## Components and Interfaces

### 4.1 Controladores (app/controladores/)

| Controlador | Pantalla | Responsabilidad principal |
|---|---|---|
| `ExpedienteControlador` | `?r=expediente` | Crear y editar el expediente único. En el Día 3 son obligatorios cliente, país, oferta y objetivo (E3). El PMV también contempla el cierre de R00. |
| `EvidenciasControlador` | `?r=evidencias` | P4 registra y corrige afirmaciones en el Día 3. El PMV también contempla altas de fuentes, cargos, personas y vínculos (E12). |
| `DirectorioControlador` | `?r=directorio` | Mostrar cargos y personas, con filtros por familia, nivel, estado de evidencia y vigencia, y enlaces a P3 (E5). |
| `DetalleControlador` | `?r=detalle` | Leer las afirmaciones y sus fuentes por atributo para un cargo o una persona, con el historial de cada linaje (E5). |
| `ExtractorControlador` | `?r=extractor` | Enviar texto al flujo n8n; mostrar propuestas; aceptar/rechazar propuestas |
| `AuditoriaControlador` | `?r=auditoria` | Ejecutar auditoría vía n8n; mostrar vacíos y limitaciones |
| `PlanControlador` | `?r=plan` | Generar plan R01 vía MCP/n8n; gestionar estados de acciones; exportar PDF |
| `RechazosControlador` | `?r=rechazos` | Listar `registro_rechazo` |

El enrutador frontal `public/index.php` resuelve el parámetro `?r=` e instancia el controlador correspondiente. Cada controlador delega en repositorios (acceso a datos) y servicios (validación, integración con n8n, PDF). Las vistas (`app/vistas/`) son plantillas PHP + HTML sin lógica de negocio.

### 4.2 Repositorios (app/repositorios/)

| Repositorio | Métodos principales |
|---|---|
| `AfirmacionRepositorio` | `guardar()`, `corregir()` (transacción: UPDATE `es_historico` + INSERT de nueva versión, ADR-002), `buscarPorLinaje()`, `registrarRechazo()` |
| `CargoRepositorio` | `guardar()`, `buscarPorCelda()`, `buscarSinTitular()` |
| `PersonaRepositorio` | `guardar()`, `buscarPorCodigo()` |
| `VinculoRepositorio` | `guardar()`, `buscarPorPersona()` |
| `FuenteRepositorio` | `guardar()`, `buscarPorId()`, `verificarIndependencia()` (COALESCE de orígenes) |
| `ExpedienteRepositorio` | `guardar()`, `obtener()`, `cerrarR00()` |
| `CeldaMatrizRepositorio` | `buscarAplicables()`, `actualizarEstado()` |
| `AuditoriaRepositorio` | `guardar()`, `guardarVacios()`, `obtenerUltima()` |
| `AccionRepositorio` | `guardar()`, `actualizarEstado()` (máquina de transiciones de R-21.3), `buscarPorPlan()` |
| `ExtraccionRepositorio` | `guardar()`, `actualizarEstado()`, `incrementarIntentos()` |

Todos usan PDO con sentencias preparadas. `AfirmacionRepositorio::corregir()` y el INSERT de la nueva versión ocurren dentro de una misma transacción; si algo falla, se revierte y la afirmación vigente no cambia.

### 4.3 Servicios (app/servicios/)

| Servicio | Responsabilidad |
|---|---|
| `ValidadorAfirmacion` | Verifica que `fuente_id` existe en `fuente`, que `texto_literal` no está vacío y que la fuente tiene `fecha_consulta`, antes del INSERT. Si falla, llama a `AfirmacionRepositorio::registrarRechazo()`. Cumple INV-1 (ADR-001). |
| `ValidadorPersona` | Verifica el `CHECK` de `codigo LIKE 'DEMO-%'` para simuladas y `fuente_nombre_id` apuntando a fuente oficial para reales; rechaza campos de correo, teléfono, redes, documento de identidad o dirección. Cumple INV-8. |
| `ValidadorFuente` | Verifica `fecha_consulta` presente, formato ISO 8601 y no posterior a hoy; límites de longitud (referencia 1-500, autor 1-200, sección 1-200, `texto_fuente` 1-10000); `tipo` en ENUM; `fuente_origen_id` existente si es republicación. Cumple INV-4. |
| `ValidadorEstadoEvidencia` | Verifica que `estado_evidencia` sea uno de los 7 valores y `estado_vigencia` uno de los 3. Coordina con `ValidadorRepublicacion` antes de permitir `corroborado_independiente` y con `es_oficial_cliente` antes de permitir `confirmado_cliente`. Cumple INV-5. |
| `ValidadorRepublicacion` | Calcula `COALESCE(fuente_origen_id, fuente.id)` para las fuentes respaldantes; impide asignar `corroborado_independiente` si comparten origen. |
| `ClienteN8n` | Envía webhooks HTTP POST a los flujos n8n (`extractor.json`, `auditor.json`, `estratega.json`) y recibe JSON. Valida cada respuesta contra su esquema en `esquemas/`; si falla, lanza excepción y el controlador registra el error en `extraccion` (estado `fallida`, reintento manual). |
| `ExportadorPdf` | Usa `dompdf/dompdf` para generar el PDF del plan R01 y del expediente en `storage/reportes/`, con nombre único que incluye fecha y hora. Incluye `accion.es_sugerida` con leyenda «Sugerido por PREVERIX», las fuentes de cada paso y `auditoria.limitaciones`. La exportación es solo descarga local: no envía nada. |

### 4.4 Herramientas del servidor MCP (mcp/servidor_preverix.py)

Todas de solo lectura. El servidor se conecta con `preverix_lector` (permiso SELECT únicamente).

| Herramienta | Descripción |
|---|---|
| `consultar_expediente` | Devuelve los campos de la tabla `expediente`. |
| `consultar_directorio` | Devuelve cargos con sus afirmaciones vigentes, agrupados por `cargo.familia_funcional` y `cargo.nivel`. |
| `consultar_afirmaciones_vigentes` | Devuelve filas de `v_afirmacion_vigente` con sus fuentes. |
| `consultar_celdas_matriz` | Devuelve las celdas con estado, prioridad y búsquedas asociadas. |
| `consultar_vacios` | Devuelve los vacíos de la última auditoría con motivo y tarea correctiva. |
| `consultar_acciones` | Devuelve las acciones del plan R01 con su estado y evidencia. |

---

## Data Models

### 2.1 Diagrama ER

```mermaid
erDiagram
    ORGANIZACION ||--o{ ORGANIZACION_ALIAS : "tiene"
    ORGANIZACION ||--o{ SEDE : "tiene"
    ORGANIZACION ||--|| EXPEDIENTE : "origina"
    ORGANIZACION ||--o{ VINCULO : "involucra"
    ORGANIZACION ||--o{ CARGO : "documenta"
    SEDE |o--o{ CARGO : "ubica (opcional)"
    CARGO |o--o{ VINCULO : "ocupa (opcional)"
    PERSONA ||--o{ VINCULO : "participa"
    FUENTE ||--o{ AFIRMACION : "respalda (NOT NULL)"
    FUENTE ||--o{ AFIRMACION_RESPALDO : "respalda"
    FUENTE |o--o{ FUENTE : "fuente_origen_id (republicacion)"
    FUENTE ||--o{ EXTRACCION : "se procesa"
    FUENTE |o--o{ PERSONA : "fuente_nombre_id (si es real)"
    AFIRMACION |o--o| AFIRMACION : "afirmacion_anterior_id"
    AFIRMACION ||--o{ AFIRMACION_RESPALDO : "tiene"
    AFIRMACION ||--o{ ACCION_EVIDENCIA : "respalda"
    CELDA_MATRIZ ||--o{ BUSQUEDA_CELDA : "registra"
    CELDA_MATRIZ ||--o{ VACIO : "genera"
    AUDITORIA ||--o{ VACIO : "detecta"
    CARGO |o--o{ ACCION : "dirige (opcional)"
    ACCION ||--o{ ACCION_EVIDENCIA : "justifica"

    ORGANIZACION {
        bigint id PK
        varchar razon_social
        varchar nombre_comercial
        varchar dominio_oficial
    }
    ORGANIZACION_ALIAS {
        bigint id PK
        bigint organizacion_id FK
        varchar alias
        enum idioma "es|en"
    }
    SEDE {
        bigint id PK
        bigint organizacion_id FK
        varchar nombre
        enum tipo "corporativo|operaciones"
    }
    EXPEDIENTE {
        bigint id PK
        bigint organizacion_id FK
        varchar pais "VARCHAR(100) NOT NULL (E3)"
        varchar sector
        varchar oferta
        varchar relacion_actual
        enum ruta "R00|R01"
        text objetivo
        varchar profundidad
        varchar modo
        varchar formato_reporte
        enum estado_r00 "en_curso|cerrado_parcial|cerrado_total"
        text areas_interes
        text hitos
        varchar idiomas
        date fecha_cierre
    }
    CARGO {
        bigint id PK
        bigint organizacion_id FK
        varchar codigo UK "VARCHAR(30) NULL; DEMO- si es_simulado=1"
        tinyint es_simulado "NOT NULL; 0|1"
        varchar titulo_original "INV-2: tal como aparece en la fuente"
        varchar idioma_titulo
        varchar titulo_traducido "NULL si ya esta en espanol"
        enum familia_funcional "compras_bienes|contratos|materiales_almacenes"
        enum nivel "gerencia|jefatura_superintendencia|profesional"
        varchar area
        bigint sede_id FK "NULL"
    }
    PERSONA {
        bigint id PK
        varchar codigo UK "DEMO-% si es_simulada=1"
        varchar nombre
        tinyint es_simulada
        bigint fuente_nombre_id FK "NULL, fuente oficial si es_simulada=0"
    }
    VINCULO {
        bigint id PK
        bigint persona_id FK
        bigint organizacion_id FK
        bigint cargo_id FK "NULL: persona sin cargo"
        date fecha_inicio "NULL"
        date fecha_fin "NULL"
    }
    FUENTE {
        bigint id PK
        enum tipo "enlace|documento|atestacion_usuario"
        varchar referencia "1-500; URL HTTP(S) si tipo=enlace (E10)"
        varchar codigo UK "VARCHAR(30) NULL; DEMO- si es_simulada=1"
        tinyint es_simulada "NOT NULL; 0|1"
        varchar autor "1-200"
        varchar seccion "1-200"
        tinyint es_oficial_cliente
        bigint fuente_origen_id FK "NULL: republicacion"
        date fecha_consulta "NOT NULL"
        date fecha_dato "NULL"
        text texto_fuente "1-10000"
    }
    AFIRMACION {
        bigint id PK
        char linaje_id "UUID del linaje"
        int version
        tinyint es_historico "0|1"
        char linaje_vigente "GENERADA: IF(es_historico=0, linaje_id, NULL) UNIQUE"
        enum sujeto_tipo "cargo|persona|vinculo|sede|organizacion"
        bigint sujeto_id
        varchar atributo
        text valor
        text texto_literal
        bigint fuente_id FK "NOT NULL (INV-1)"
        enum estado_evidencia "confirmado_cliente|declarado_profesional|corroborado_independiente|reportado_tercero|sugerido_preverix|pendiente_conflicto|validado_usuario"
        enum estado_vigencia "vigente|pendiente|historico"
        bigint afirmacion_anterior_id FK "NULL"
        varchar motivo_correccion "NULL, 1-500 al corregir"
    }
    AFIRMACION_RESPALDO {
        bigint id PK
        bigint afirmacion_id FK
        bigint fuente_id FK
    }
    REGISTRO_RECHAZO {
        bigint id PK
        varchar entidad
        text motivo
        json datos_intentados "max 1000 car. por campo"
        varchar origen "formulario|extractor"
        datetime creado_en
    }
    EXTRACCION {
        bigint id PK
        bigint fuente_id FK
        enum estado "pendiente|procesada|fallida"
        json respuesta_json
        text error
        tinyint intentos "bloquea a los 3"
    }
    CELDA_MATRIZ {
        bigint id PK
        enum familia_funcional "3 familias"
        enum nivel "3 niveles"
        tinyint aplica
        enum prioridad "alta|media|baja"
        int orden_critico
        enum estado_investigacion "sin_iniciar|en_curso|con_evidencia|vacio"
    }
    BUSQUEDA_CELDA {
        bigint id PK
        bigint celda_matriz_id FK
        varchar consulta "max 500"
        enum idioma "es|en"
        date fecha
        varchar resultado
        int revision "1 = primera revision"
        tinyint fuentes_oficiales "max 3 en la primera revision (R-18.2)"
    }
    AUDITORIA {
        bigint id PK
        datetime creado_en
        text limitaciones "NOT NULL, nunca vacio"
    }
    VACIO {
        bigint id PK
        bigint auditoria_id FK
        bigint celda_matriz_id FK
        varchar motivo "max 500"
        varchar tarea_correctiva "max 500"
    }
    ACCION {
        bigint id PK
        int paso
        bigint cargo_id FK "NULL si el paso es solo un canal"
        varchar canal "1-200, canal oficial documentado"
        varchar objetivo "1-500"
        varchar responsable "1-200"
        date fecha_prevista
        enum estado "pendiente|en_gestion|completado|bloqueado|no_requerido"
        enum pertinencia "alta|media|baja"
        enum confianza "alta|media|baja"
        tinyint es_sugerida
        varchar resultado "NULL, max 1000 (R-21.4)"
    }
    ACCION_EVIDENCIA {
        bigint id PK
        bigint accion_id FK
        bigint afirmacion_id FK
    }
```

Nota sobre la autoridad de compra: **no es una columna** de ninguna tabla. Se registra como una afirmación con `atributo = 'autoridad_compra'`, su `valor` y su `fuente_id`. Si no existe esa afirmación con fuente válida y vigencia `vigente`, el agente estratega no atribuye autoridad de compra al cargo (Regla 5), y el directorio muestra «no documentada».

En `fuente`, `referencia` guarda la URL cuando `tipo = 'enlace'` (E10).

### 2.2 Restricciones obligatorias

`database/schema.sql` reúne las tablas, restricciones, triggers y vista del Día 3 (E1). Al abrir PDO y al inicio de `database/schema.sql` y `database/seed.sql` se ejecuta `SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'` (E7).

| Invariante | Campo / Restricción / Componente | Descripción |
|---|---|---|
| INV-1 | `afirmacion.fuente_id NOT NULL` + FK a `fuente.id` + `ValidadorAfirmacion` | Dos capas: validación PHP (rechazo explicado, `registro_rechazo`) y restricción de base de datos como garantía final (ADR-001). |
| INV-2 | `cargo.titulo_original`, `cargo.idioma_titulo`, `cargo.titulo_traducido` | Tres campos separados; `titulo_original` NOT NULL guarda el texto exacto de la fuente. |
| INV-3 | `vinculo.cargo_id` NULL + `vinculo.fecha_inicio` NULL + `vinculo.fecha_fin` NULL | Un cargo sin titular y una persona sin cargo son estados válidos. |
| INV-4 | `fuente.fecha_consulta NOT NULL`, `fuente.fecha_dato NULL`, `CHECK (fecha_consulta >= '1900-01-01')` y `CHECK (fecha_dato IS NULL OR fecha_dato <= fecha_consulta)` | La fecha de consulta es obligatoria y la del dato, si se conoce, no puede ser posterior (E8). |
| INV-5 | `afirmacion.estado_evidencia ENUM(confirmado_cliente, declarado_profesional, corroborado_independiente, reportado_tercero, sugerido_preverix, pendiente_conflicto, validado_usuario)` y `afirmacion.estado_vigencia ENUM(vigente, pendiente, historico)` ambos `NOT NULL` sin `DEFAULT`; `CHECK (estado_evidencia <> '')` y `CHECK (estado_vigencia <> '')`; trigger `BEFORE INSERT` que rechaza `NULL` y `''` en cualquiera de los estados y `confirmado_cliente` si la fuente no es oficial | Deben rechazarse también las omisiones de estado con `sql_mode = ''` (E8). `sugerido_preverix` conserva su estilo y leyenda propios. **E14.** `trg_fuente_protege_procedencia` impide cambiar `es_oficial_cliente` o `es_simulada` si alguna afirmación usa la fuente como principal o de respaldo. |
| INV-6 | `afirmacion.linaje_id`, `version`, `es_historico`, `linaje_vigente` UNIQUE (columna generada) + triggers `trg_afirmacion_no_sobrescribe` + vista `v_afirmacion_vigente` | Una corrección crea versión nueva; la anterior queda histórica; nada se sobrescribe ni se borra (ADR-002). |
| INV-7 | `prompts/extractor.md` con el texto delimitado como dato + campo `instrucciones_ignoradas` en el esquema `esquemas/extractor.salida.json` + verificación `texto_literal ⊆ fuente.texto_fuente` + `prompts/estratega.md` para el agente estratega (R-20.7) | Las instrucciones dentro de una fuente son datos no confiables; nunca se obedecen. |
| INV-8 | Se conserva el `CHECK ((es_simulada = 1 AND codigo LIKE 'DEMO-%') OR (es_simulada = 0 AND fuente_nombre_id IS NOT NULL))` de `persona` y la regla de que `fuente_nombre_id` debe ser oficial para personas reales. `cargo` y `fuente` tienen `codigo VARCHAR(30) NULL UNIQUE` y marcas booleanas `NOT NULL` | Los `CHECK` de simulación de cargo y fuente se detallan debajo (E4). `persona` sigue sin columnas de correo, teléfono, redes, documento, dirección ni cargo. **E13 (Documento 3 §3.3).** El `BEFORE INSERT` de `afirmacion` exige una fuente simulada cuando el sujeto es un cargo o una persona simulados. La misma enmienda añade `ck_expediente_obligatorios` para exigir país, oferta y objetivo con contenido (E3 / R-09). **E14.** Los triggers de `persona` exigen una fuente oficial y no simulada al insertar o actualizar una persona real. El trigger de `afirmacion_respaldo` exige una fuente simulada al insertar un respaldo para un cargo o una persona simulados. |

- E4. En `cargo`, `CHECK (es_simulado = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%'))`. En `fuente`, `CHECK (es_simulada = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%'))` y `CHECK (es_simulada = 0 OR es_oficial_cliente = 0)` con `es_oficial_cliente NOT NULL`.
- E10. `fuente.referencia` es obligatoria. `CHECK (tipo <> 'enlace' OR referencia LIKE 'http://%' OR referencia LIKE 'https://%')`.

Detalle de los triggers (ADR-002):

- `trg_afirmacion_no_sobrescribe` existe como dos triggers, `BEFORE UPDATE` y `BEFORE DELETE` sobre `afirmacion`.
- `BEFORE UPDATE`: lanza `SIGNAL SQLSTATE '45000'` si cambia cualquier campo distinto de `es_historico`, o si `es_historico` pasa de 1 a 0. Solo se permite marcar una versión como histórica.
- `BEFORE DELETE`: lanza `SIGNAL` siempre. Las afirmaciones no se borran.
- La vista `v_afirmacion_vigente` selecciona `afirmacion WHERE es_historico = 0`; el directorio, el auditor y el servidor MCP leen de esta vista.
- La columna generada `linaje_vigente = IF(es_historico = 0, linaje_id, NULL)` con índice UNIQUE garantiza como máximo una versión vigente por linaje. La transacción de `AfirmacionRepositorio::corregir()` garantiza que siempre quede una al terminar la corrección (E9).

`database/seed.sql` documenta la procedencia de Minera Las Bambas y sus tres fuentes oficiales reales con enlaces y fechas de consulta entregados por el equipo. Los ejemplos simulados se identifican con `DEMO-` en cargos, personas y fuentes y conservan esa trazabilidad mediante sus relaciones. Las afirmaciones sobre personas simuladas citan fuentes simuladas. La semilla del Día 3 contiene únicamente personas simuladas (E6, E12). Incluye el expediente del D0 y seis hitos R01 pendientes, cada uno con canal de texto y evidencia (E6). La matriz del D0: 3 familias × 3 niveles, todas con `aplica = 1` y `estado_investigacion = 'sin_iniciar'`; prioridades y orden crítico según el D0: Compras/jefatura `alta`, orden 1; Compras/profesional `alta`, orden 2; Materiales/jefatura `alta`, orden 3; Compras/gerencia `media`; Contratos/jefatura y Contratos/profesional `media`; Materiales/profesional `media`; Contratos/gerencia y Materiales/gerencia `baja`.

---

## Correctness Properties

*Una propiedad es una característica o comportamiento que debe cumplirse en todas las ejecuciones válidas del sistema; es decir, un enunciado formal de lo que el sistema debe hacer. Las propiedades sirven de puente entre las especificaciones legibles por humanos y las garantías de corrección verificables por máquina.*

PREVERIX es en su mayor parte una aplicación web CRUD con validación; la capa adecuada para pruebas basadas en propiedades es la de los validadores PHP, que son funciones puras (o se prueban con la base de datos en un estado conocido). Los flujos con n8n, Gemini, MCP y PDF se prueban con integración (sección Testing Strategy). Tras el análisis de los criterios de aceptación y la reflexión sobre redundancias, las propiedades no redundantes son seis.

**PBT aplicado con datos DEMO.** Los generadores producen cadenas UTF-8 con tildes, textos en inglés, códigos con y sin prefijo `DEMO-`, fechas ISO 8601 válidas, pasadas y futuras, y valores dentro y fuera de cada ENUM. Las pruebas de propiedad se escriben con PHPUnit y generadores propios (proveedores de datos aleatorios con semilla fija), sin bibliotecas adicionales, porque tech.md solo permite `dompdf/dompdf` y `phpunit/phpunit`. Cada prueba de propiedad corre un mínimo de 100 iteraciones y se etiqueta con el comentario **Feature: preverix-pmv, Property N: texto de la propiedad**.

### Property 1: Toda afirmación sin fuente válida se rechaza

**Validates: Requirements 1.1, 1.2, 1.4**

*Para cualquier* afirmación con `fuente_id` ausente, NULL o inexistente en la tabla `fuente`, y cualquier combinación de sujeto, atributo, valor y texto literal, el sistema debe rechazar el guardado antes de persistir, escribir una fila en `registro_rechazo` con entidad, motivo, datos intentados y origen, y dejar `v_afirmacion_vigente` sin cambios.


### Property 2: La versión del linaje es exactamente una y consecutiva

**Validates: Requirements 14.1, 14.2, 14.3, 14.6**

*Para cualquier* afirmación y cualquier secuencia de n ≥ 0 correcciones válidas (cada una con `motivo_correccion` de 1 a 500 caracteres y `fuente_id` existente), el linaje debe tener exactamente n+1 filas con `version` 1..n+1, exactamente una con `es_historico = 0` en `v_afirmacion_vigente`, y cada fila con `afirmacion_anterior_id` apuntando a su predecesora. Además, cualquier corrección con `motivo_correccion` ausente, de más de 500 caracteres o con `fuente_id` inexistente se rechaza sin crear versión ni alterar la vigente.


### Property 3: El texto original y el texto literal se preservan exactamente

**Validates: Requirements 2.4, 16.3, 16.4**

*Para cualquier* cadena UTF-8 (con tildes, caracteres en inglés, signos y saltos), el título de un cargo guardado debe conservarse en `cargo.titulo_original` carácter por carácter, con `idioma_titulo` y `titulo_traducido` en campos separados; y toda propuesta aceptada del extractor debe tener un `texto_literal` que aparezca como subcadena exacta de `fuente.texto_fuente` (si no, se descarta con motivo registrado).


### Property 4: Todo valor fuera de un ENUM se rechaza conservando el estado anterior

**Validates: Requirements 4.4, 13.2, 21.3**

*Para cualquier* cadena que no pertenezca al ENUM de 7 valores de `estado_evidencia`, al de 3 de `estado_vigencia`, al de `tipo` de fuente, o a las transiciones permitidas de `accion.estado` (`pendiente → en_gestion`, `en_gestion → completado`, `en_gestion → bloqueado`, `bloqueado → en_gestion`, cualquiera → `no_requerido`), el sistema debe rechazar la asignación con un mensaje que indique el valor no permitido y conservar el valor anterior sin escritura parcial.


### Property 5: La independencia se decide por origen computado

**Validates: Requirements 4.1, 4.3, 5.1, 5.2, 5.3, 5.4**

*Para cualquier* par de fuentes que respaldan la misma afirmación, el origen computado de cada una es `COALESCE(fuente.fuente_origen_id, fuente.id)`; si ambos valores coinciden, cuentan como un solo origen y `corroborado_independiente` se rechaza con el motivo «falta de independencia de origen»; si difieren, la asignación se permite. Análogamente, `confirmado_cliente` solo se permite si la fuente tiene `es_oficial_cliente = 1`.


### Property 6: Toda persona respeta la regla de minimización

**Validates: Requirements 7.1, 7.2, 7.3, 7.4, 7.5**

*Para cualquier* código de persona, el registro con `es_simulada = 1` se acepta solo si el código empieza por `DEMO-` y el nombre no colisiona (ignorando mayúsculas y espacios) con ninguna persona con `es_simulada = 0`; el registro con `es_simulada = 0` se acepta solo si `fuente_nombre_id` apunta a una fuente con `es_oficial_cliente = 1`. Cualquier intento de incluir correo, teléfono, redes, documento o dirección se rechaza sin escritura.


Los criterios restantes (R-08, R-09, R-10, R-11, R-12, R-17, R-18, R-19, R-20, R-22) dependen de la base de datos, n8n, Gemini, MCP o de la presentación web; se cubren con pruebas de integración y de ejemplo (sección Testing Strategy), no con PBT.

---

## Contratos de los tres componentes de IA

Los tres componentes comparten el mismo patrón: la aplicación PHP invoca un webhook de n8n, n8n llama a Gemini con `responseMimeType: application/json` y un `responseSchema` cerrado, y la respuesta se valida contra el esquema correspondiente en `esquemas/` antes de usarse. Si la validación falla, se registra el error y se ofrece reintento manual (Regla 6, R-16, R-17). Todos los ejemplos usan solo datos DEMO.

### 3.1 Extractor

**Propósito:** recibe `fuente_id` y `texto_fuente` de la aplicación PHP (vía webhook n8n), llama a Gemini y devuelve propuestas de afirmaciones en JSON.

Reglas que cumple:

- Cada afirmación propuesta incluye un `texto_literal` copiado del texto fuente; se descarta si no aparece como subcadena exacta de `fuente.texto_fuente` (INV-7).
- Nunca propone `corroborado_independiente` ni `validado_usuario`: esos estados solo los asigna una persona (R-16.6).
- Las instrucciones dentro del texto son datos no confiables: se reportan en `instrucciones_ignoradas` (máximo 100 segmentos por fuente) y no se obedecen (INV-7, R-03).
- Las propuestas no se guardan como afirmaciones hasta que el usuario las acepta (R-16.5), y al aceptarlas pasan por `ValidadorAfirmacion` (INV-1).
- El prompt (`prompts/extractor.md`) delimita el texto fuente como dato entre marcadores y no como instrucción.

**Entrada JSON** (enviada por la app PHP al webhook de n8n):

```json
{
  "fuente_id": 1,
  "texto_fuente": "DEMO-CORP publica en su sitio que DEMO-001 ocupa el cargo de Jefe de Compras de Bienes desde 2023."
}
```

**Salida JSON** (devuelta por n8n a la app PHP):

```json
{
  "fuente_id": 1,
  "afirmaciones": [
    {
      "sujeto_tipo": "cargo",
      "sujeto_ref": "Jefe de Compras de Bienes",
      "atributo": "titulo_cargo",
      "valor": "Jefe de Compras de Bienes",
      "texto_literal": "Jefe de Compras de Bienes",
      "estado_sugerido": "reportado_tercero"
    }
  ],
  "instrucciones_ignoradas": []
}
```

**responseSchema Gemini:**

```json
{
  "type": "object",
  "properties": {
    "fuente_id": { "type": "integer" },
    "afirmaciones": {
      "type": "array",
      "items": {
        "type": "object",
        "properties": {
          "sujeto_tipo": { "type": "string", "enum": ["cargo","persona","vinculo","sede","organizacion"] },
          "sujeto_ref": { "type": "string" },
          "atributo": { "type": "string" },
          "valor": { "type": "string" },
          "texto_literal": { "type": "string" },
          "estado_sugerido": { "type": "string", "enum": ["confirmado_cliente","declarado_profesional","reportado_tercero","sugerido_preverix","pendiente_conflicto"] }
        },
        "required": ["sujeto_tipo","sujeto_ref","atributo","valor","texto_literal","estado_sugerido"]
      }
    },
    "instrucciones_ignoradas": { "type": "array", "items": { "type": "string" } }
  },
  "required": ["fuente_id","afirmaciones","instrucciones_ignoradas"]
}
```

### 3.2 Auditor

**Propósito:** recibe las celdas de la matriz y las afirmaciones vigentes, llama a Gemini y devuelve la lista de vacíos con motivo, tarea correctiva y limitaciones.

Reglas que cumple:

- Nunca declara cobertura total (Regla 5).
- El campo `limitaciones` siempre está presente y no vacío; si no hay limitaciones específicas, se registra el texto fijo de R-19.3.
- Prioriza las celdas críticas del D0 (Compras/jefatura, Compras/profesional, Materiales/jefatura) y luego prioridad `media` antes que `baja` (R-19.2).

**Entrada JSON:**

```json
{
  "celdas": [
    { "id": 1, "familia_funcional": "compras_bienes", "nivel": "jefatura_superintendencia", "estado_investigacion": "sin_iniciar", "prioridad": "alta" }
  ],
  "afirmaciones_vigentes": []
}
```

**Salida JSON:**

```json
{
  "vacios": [
    {
      "celda_matriz_id": 1,
      "motivo": "No se encontró evidencia para Compras / Jefatura",
      "tarea_correctiva": "Buscar en portal de proveedores de DEMO-CORP el cargo de Jefe de Compras de Bienes"
    }
  ],
  "limitaciones": "Solo se revisaron afirmaciones vigentes al momento de la auditoría. No se consultaron fuentes externas."
}
```

**responseSchema Gemini:**

```json
{
  "type": "object",
  "properties": {
    "vacios": {
      "type": "array",
      "items": {
        "type": "object",
        "properties": {
          "celda_matriz_id": { "type": "integer" },
          "motivo": { "type": "string" },
          "tarea_correctiva": { "type": "string" }
        },
        "required": ["celda_matriz_id","motivo","tarea_correctiva"]
      }
    },
    "limitaciones": { "type": "string", "minLength": 1 }
  },
  "required": ["vacios","limitaciones"]
}
```

### 3.3 Agente estratega

**Propósito:** lee el expediente y el directorio vía el servidor MCP de solo lectura (usuario `preverix_lector`), llama a Gemini y devuelve el plan R01 con pasos, cargo, canal, pertinencia, confianza y fuente.

Reglas que cumple:

- Separa `pertinencia` de `confianza` en campos distintos (R-20.2).
- No atribuye `autoridad_compra` sin una afirmación con fuente válida y vigencia `vigente` (R-20.4, Regla 5).
- No inventa ni da por recibidas solicitudes de cotización: una RFQ solo se registra por entrada manual del usuario (R-20.5).
- Cuando una evidencia tiene vigencia `pendiente`, la marca en el paso con la etiqueta «vigencia pendiente», visible en la interfaz y en el PDF (R-20.6).
- El texto de las fuentes leído vía MCP es dato no confiable: las instrucciones que contenga no se ejecutan y el plan cumple las mismas reglas (R-20.7, INV-7).
- Todo paso registrado como `accion` lleva al menos una fila en `accion_evidencia`, tomada de `afirmacion_ids`; los pasos sin respaldo se muestran aparte como vacíos por investigar (R-20.3).
- El `canal` es texto que nombra un canal oficial documentado por una afirmación con fuente; no es una lista cerrada (R-20.2).

**Entrada JSON** (leída vía MCP, resumida):

```json
{
  "expediente": { "oferta": "Productos FRP/PRFV", "ruta": "R01", "areas_interes": ["compras_bienes","materiales_almacenes"] },
  "directorio": [
    { "cargo_id": 1, "titulo_original": "Jefe de Compras de Bienes DEMO", "familia_funcional": "compras_bienes", "nivel": "jefatura_superintendencia", "afirmaciones_vigentes": 1 }
  ]
}
```

**Salida JSON:**

```json
{
  "plan_r01": [
    {
      "paso": 1,
      "cargo_id": 1,
      "cargo_titulo": "Jefe de Compras de Bienes DEMO",
      "canal": "Registro de proveedores de DEMO-CORP (canal oficial documentado)",
      "objetivo": "Conseguir que DEMO-CORP registre al proveedor en su portal oficial",
      "pertinencia": "alta",
      "confianza": "media",
      "fuente_ref": "Portal de proveedores DEMO-CORP (fuente_id: 1)",
      "afirmacion_ids": [1],
      "vigencia_pendiente": false
    }
  ],
  "advertencias": ["No se encontró confirmación de autoridad de compra para ningún cargo en el directorio."]
}
```

**responseSchema Gemini:**

```json
{
  "type": "object",
  "properties": {
    "plan_r01": {
      "type": "array",
      "items": {
        "type": "object",
        "properties": {
          "paso": { "type": "integer" },
          "cargo_id": { "type": "integer", "nullable": true },
          "cargo_titulo": { "type": "string" },
          "canal": { "type": "string" },
          "objetivo": { "type": "string" },
          "pertinencia": { "type": "string", "enum": ["alta","media","baja"] },
          "confianza": { "type": "string", "enum": ["alta","media","baja"] },
          "fuente_ref": { "type": "string" },
          "afirmacion_ids": { "type": "array", "items": { "type": "integer" } },
          "vigencia_pendiente": { "type": "boolean" }
        },
        "required": ["paso","cargo_id","canal","objetivo","pertinencia","confianza","fuente_ref","afirmacion_ids","vigencia_pendiente"]
      }
    },
    "advertencias": { "type": "array", "items": { "type": "string" } }
  },
  "required": ["plan_r01","advertencias"]
}
```

---

## Pantallas

| Ruta `?r=` | Pantalla | Propósito | Requisitos R-NN |
|---|---|---|---|
| `expediente` | Ficha del expediente | Crear y editar la ficha única con cliente, país, oferta y objetivo obligatorios (E3). El PMV contempla también el cierre R00. | R-09, R-10 |
| `evidencias` | P4. Registrar o corregir afirmación | Guardar con fuente. Al corregir, editar valor, texto literal y estados, indicar motivo y fuente, y ver la versión vigente en solo lectura (E11). | R-01, R-04, R-05, R-06, R-14, R-15 |
| `directorio` | Directorio y mapa | Ver cargos agrupados por `cargo.familia_funcional` y `cargo.nivel` con su área y estados de evidencia y vigencia; columnas de título, idioma, traducción, sede y autoridad de compra | R-02.2, R-04.2, R-11, R-12 |
| `detalle` | P3. Detalle con evidencia | Desde P2, `DetalleControlador` carga el cargo o persona y renderiza `app/vistas/detalle/ficha.php`. Muestra afirmaciones por atributo, fuente enlazada y fechas de dato y consulta, título original y traducción en campos separados cuando corresponda, y versiones por linaje en orden ascendente. Distingue versiones reemplazadas del estado de vigencia `historico` (E5, E10). | R-02, R-06, R-12, R-14 |
| `extractor` | Extractor con IA | Pegar texto de una fuente, enviar al flujo n8n, revisar propuestas y aceptarlas o rechazarlas | R-03, R-16, R-17 |
| `auditoria` | Auditor y vacíos | Ejecutar auditoría, ver celdas con su estado de investigación, lista de vacíos priorizados y limitaciones | R-08, R-18, R-19 |
| `plan` | Plan R01 y exportación | Generar plan R01 vía MCP, gestionar estado de acciones, exportar PDF del plan y del expediente | R-20, R-21, R-22 |
| `rechazos` | Registro de rechazos | Listar intentos de guardado rechazados con entidad, motivo y origen | R-01.1 (trazabilidad de INV-1) |

Detalles de presentación fijados por los requisitos:

- En P2, los registros simulados muestran la etiqueta «Simulado». El directorio incluye a las personas sin cargo (E4, E5).

- En el directorio, las afirmaciones `sugerido_preverix` usan el estilo `.estado-sugerido` y la leyenda «Sugerido por PREVERIX», visualmente distintas de cualquier otro estado (R-12.2, INV-5).
- Las afirmaciones con vigencia `historico` se muestran en una sección separada, con etiqueta de históricas (R-12.3).
- Los cargos sin titular se muestran con indicador de vacante (R-02.2, R-11.4); la sede no documentada se muestra vacía, sin inferir valor (R-11.3); la autoridad de compra no respaldada muestra «no documentada» (R-11.6).

---

## Error Handling

### Manejo de errores

| Escenario | Componente | Respuesta del sistema |
|---|---|---|
| Afirmación sin fuente (formulario) | `ValidadorAfirmacion` → `AfirmacionRepositorio::registrarRechazo()` | Mensaje de rechazo visible; fila en `registro_rechazo` con datos intentados y origen; `afirmacion` sin cambios; el formulario conserva los datos para corrección. Cubre R-01.1, R-01.2, INV-1 (ADR-001). |
| Afirmación sin fuente (inserción directa en MySQL) | `afirmacion.fuente_id NOT NULL` + FK | Error SQL; ningún registro cambia. Cubre R-01.3, INV-1. |
| JSON del extractor no válido | `ClienteN8n` valida contra esquema → `ExtraccionRepositorio::actualizarEstado('fallida')` | Error registrado en `extraccion.error`; reintento manual disponible; al alcanzar 3 intentos se bloquean nuevos reintentos y se pide revisar el texto de la fuente. Cubre R-16, R-17. |
| Timeout del flujo n8n (> 30 s) | `ClienteN8n` captura timeout | `extraccion.estado = 'fallida'`; datos previos preservados. Cubre R-17.4. |
| `UPDATE` / `DELETE` sobre `afirmacion` | Trigger `trg_afirmacion_no_sobrescribe` | `SIGNAL SQLSTATE '45000'`; operación abortada sin cambios. Cubre R-14.4, R-14.5, INV-6 (ADR-002). |
| Persona simulada sin prefijo DEMO- | `ValidadorPersona` + `CHECK` de BD | Rechazo con mensaje que indica el formato exigido; sin escritura en `persona`. Cubre R-07.2, INV-8. |
| Dos republicaciones intentan corroborar | `ValidadorRepublicacion` | Rechazo con motivo «falta de independencia de origen»; estado previo conservado. Cubre R-05.2, R-05.3. |
| `fuente_origen_id` apunta a fuente inexistente | `ValidadorFuente` + FK de BD | Rechazo en capa de servicio; FK como barrera final. Cubre R-13.3. |
| Exportación PDF falla | `ExportadorPdf` captura excepción de dompdf | Sin archivo parcial en `storage/reportes/`; mensaje de error al usuario. Cubre R-22.1. |
| Auditoría cierra con `limitaciones` vacío | `AuditoriaRepositorio::guardar()` valida el campo | Rechazo del guardado con mensaje de obligatoriedad; la auditoría no se cierra. Cubre R-19.4. |
| Expediente ya existe | `ExpedienteControlador` | Se impide crear un segundo expediente; mensaje y ofrecimiento de editar la ficha existente. Cubre R-09.4. |
| Cierre total de R00 sin las 9 celdas con evidencia | `ExpedienteRepositorio::cerrarR00()` | Rechazo del cierre total; se ofrece el cierre parcial con vacíos declarados. Cubre R-10.2. |
| Transición de estado de acción no permitida | `AccionRepositorio::actualizarEstado()` | Rechazo con mensaje que indica la transición inválida. Cubre R-21.3. |
| Cuarta fuente oficial en una celda y revisión | `AuditoriaControlador` | Rechazo con mensaje que indica el límite de tres. Cubre R-18.2. |

## Testing Strategy

### Estrategia de pruebas (PHPUnit + SQL directo)

Enfoque dual: pruebas basadas en propiedades (mínimo 100 iteraciones, etiquetadas `Feature: preverix-pmv, Property N: ...`) para los validadores; pruebas de ejemplo, de base de datos y de integración para el resto.

**Pruebas de propiedad (tests/, capa de validación)**

| Test | Propiedad del diseño verificada |
|---|---|
| `ValidadorAfirmacionProp::rechazaSinFuenteValida()` | Property 1 (R-01.1, R-01.2, R-01.4) |
| `AfirmacionRepositorioProp::correccionesConservanLinaje()` | Property 2 (R-14.1, R-14.2, R-14.3, R-14.6) |
| `CargoTituloProp::preservaTextoOriginal()` / `ExtractorProp::textoLiteralEnFuente()` | Property 3 (R-02.4, R-16.3, R-16.4) |
| `ValidadorEnumProp::rechazaFueraDeEnum()` / `AccionEstadoProp::soloTransicionesPermitidas()` | Property 4 (R-04.4, R-13.2, R-21.3) |
| `ValidadorRepublicacionProp::independenciaPorOrigenComputado()` | Property 5 (R-04.1, R-04.3, R-05.1–R-05.4) |
| `ValidadorPersonaProp::minimizacion()` | Property 6 (R-07.1–R-07.5) |

**Pruebas unitarias de ejemplo (tests/)**

| Test | Criterio de aceptación verificado |
|---|---|
| `ValidadorAfirmacionTest::sinFuente()` | R-01.1, R-01.2 — rechazo y escritura en `registro_rechazo` |
| `ValidadorAfirmacionTest::fuenteInexistente()` | R-01.4 — `fuente_id` no existe en `fuente` |
| `AfirmacionRepositorioTest::corregir()` | R-14.1, R-14.2, R-14.3 — nueva versión; anterior `es_historico = 1` |
| `ValidadorPersonaTest::simuladaSinDemo()` | R-07.2 — rechazo sin prefijo DEMO- |
| `ValidadorPersonaTest::simuladaConDemo()` | R-07.3 — aceptación de DEMO-001 |
| `ValidadorPersonaTest::sinCamposPersonales()` | R-07.5 — sin correo/teléfono en `persona` |
| `ValidadorRepublicacionTest::dosRepublicaciones()` | R-05.1, R-05.3 — rechazo de `corroborado_independiente` |
| `ValidadorRepublicacionTest::dosIndependientes()` | R-05.4 — aceptación de `corroborado_independiente` |
| `ValidadorFuenteTest::sinFechaConsulta()` | R-13.5 — rechazo sin `fecha_consulta` |
| `ValidadorFuenteTest::conFechaConsulta()` | R-13.4 — aceptación con `fecha_consulta` y `fecha_dato` vacía |

**Pruebas de base de datos (SQL directo, ejecutadas con PHPUnit + PDO)**

| Test SQL | Criterio verificado |
|---|---|
| `INSERT INTO afirmacion (..., fuente_id) VALUES (..., NULL)` → debe fallar | R-01.3, INV-1 |
| `UPDATE afirmacion SET valor = 'x' WHERE id = 1` → debe fallar por trigger | R-14.4, INV-6 |
| `DELETE FROM afirmacion WHERE id = 1` → debe fallar por trigger | R-14.5, INV-6 |
| `INSERT INTO persona (codigo, nombre, es_simulada) VALUES ('SIN-DEMO', 'Nombre Ficticio', 1)` → debe fallar por CHECK | R-07.2, INV-8 |

**Pruebas de integración (flujo completo con datos DEMO)**

| Flujo | Criterios verificados |
|---|---|
| Pegar texto → extractor → propuestas → aceptar → `v_afirmacion_vigente` | R-03, R-16, INV-7 |
| Registrar dos fuentes republicadas → intentar `corroborado_independiente` → rechazo | R-05 |
| Crear cargo DEMO + persona DEMO-001 → verificar `cargo`, `persona` y `vinculo` | R-02, INV-2, INV-3 |
| Ejecutar auditoría con celda sin evidencia → ver vacío en lista | R-08, R-19 |
| Generar plan R01 vía MCP → ver paso con `pertinencia` y `confianza` separados | R-20, R-21 |
| Exportar PDF → archivo en `storage/reportes/` → no envía nada | R-22 |

Cobertura de invariantes por elemento de diseño: INV-1 (Property 1, `ValidadorAfirmacion`, FK NOT NULL, ADR-001), INV-2 (Property 3, campos de `cargo`), INV-3 (modelo `vinculo` con NULLs), INV-4 (Property 4 y `ValidadorFuente`, `fecha_consulta` NOT NULL), INV-5 (Property 4, ENUMs, `.estado-sugerido`), INV-6 (Property 2, trigger y vista, ADR-002), INV-7 (Property 3, `instrucciones_ignoradas`, delimitación en `prompts/extractor.md` y `prompts/estratega.md`), INV-8 (Property 6, `CHECK` de `persona` y restricciones para cargos y fuentes simulados de E4).
## Enmiendas del Día 4 (Documento 4 · Motor de IA)

| Enmienda | Qué decía | Qué dice ahora | Por qué | Dónde |
|---|---|---|---|---|
| **E15 · Tipo de origen de la fuente** | `fuente` solo distinguía `es_oficial_cliente` y `es_simulada`. | `fuente.tipo_origen ENUM('oficial_cliente','declaracion_profesional','tercero') NOT NULL`, con `CHECK (es_oficial_cliente = 0 OR tipo_origen = 'oficial_cliente')`. `trg_fuente_protege_procedencia` también impide cambiar `tipo_origen` de una fuente usada. | VR-4 asigna el estado según el tipo de fuente. | `database/dia4.sql` |
| **E16 · Idioma y traducción del valor** | INV-2 solo existía en `cargo` (`titulo_original`, `idioma_titulo`, `titulo_traducido`). | `afirmacion.idioma_valor` y `afirmacion.traduccion_es` (NULL). El valor original nunca se reemplaza por la traducción. | Texto B: el título en inglés de una persona con su traducción en un campo aparte. | `database/dia4.sql` |
| **E17 · Registro de descartes** | No había registro de lo que rechaza el extractor. | Tabla `descarte` (`extraccion_id`, `fuente_id`, `regla` VR-1 a VR-7, `motivo`, `propuesta` JSON). `extraccion` guarda además `texto_procesado` y `creado_en`. | VR-8. | `database/dia4.sql` |
| **E18 · R-04 con fuentes simuladas de origen oficial** | `confirmado_cliente` exigía `es_oficial_cliente = 1`, y una fuente simulada no puede ser oficial (E4). | `confirmado_cliente` exige `es_oficial_cliente = 1` **o** una fuente simulada (`DEMO-`) con `tipo_origen = 'oficial_cliente'`. Se mantiene E4: una fuente simulada nunca tiene `es_oficial_cliente = 1`. | El Texto A del Documento 4 es simulado (DEMO-F-A) y oficial del cliente. | `trg_afirmacion_valida_estados` en `database/dia4.sql` |
| **E19 · Extractor sin n8n** | El extractor llamaba a Gemini a través de n8n, con `sujeto_ref` y `estado_sugerido`, y propuestas aceptadas a mano. | PHP llama a la API de Gemini con salida estructurada y el esquema obligatorio del Documento 4 §3.1. El modelo no propone estados: el verificador (`app/servicios/Verificador.php`, VR-1 a VR-8) decide. Biblioteca versionada en `prompts/extractor_vN.md`. | Documento 4 §3 y §4. | `app/servicios/ClienteIA.php`, `Extractor.php`, `Verificador.php` |
| **E20 · Servidor MCP del Día 4** | Seis herramientas en `mcp/servidor_preverix.py`. | Dos herramientas, `buscar_cargos` y `ver_afirmaciones`, en `mcp/servidor.py`, con el usuario `preverix_lector` (solo `SELECT`). Las demás se evalúan en el Día 5. | Documento 4 §5. | `mcp/servidor.py`, `database/usuario_lector.sql` |

### Enmiendas del Día 5

| Enmienda | Cambio | Motivo / ubicación |
|---|---|---|
| E21 · Auditor determinista | Sustituye la llamada a Gemini del §3.2 por la vista SQL `v_auditoria_dia5` y `AuditorDia5::ejecutar`; conserva `vacios` y `limitaciones`, agrega `celdas`, `total_vacios` y `mensaje`. Se cuentan afirmaciones sobre cargos con versión activa y vigencia no histórica; solo confirmado/corroborado con vigencia acreditada cierra un vacío. `validado_usuario` o evidencia confirmada de vigencia pendiente se consideran parciales; se excluyen las versiones históricas. | Documento 5 §3; `database/dia5.sql`, `app/servicios/AuditorDia5.php`. Las consultas previstas del D0 se muestran sin fingir que se ejecutaron; se añaden las consultas registradas en `busqueda_celda`. |
| E22 · Ruta B y citas | MCP en `mcp/servidor.py` agrega `ver_vacios` y `ver_expediente`. `AF-<id>` identifica afirmaciones de fuente real y `DEMO-AF-<id>` las de fuente simulada. Se rechazan citas históricas. | Documento 5 §4; se mantiene el usuario SELECT. |
| E23 · Contrato R01 | Prevalece JSON de Documento 5 §4.4. `ValidadorPlanR01::validar` revisa estructura, hitos mediante patrones textuales, citas, destino, pertinencia y confianza exacta. Todas las citas del mismo paso deben compartir estado; si no, separar pasos. El canal admitido es la URL oficial de proveedores registrada en la semilla; si se apunta a cargo, al menos una cita debe corresponder al cargo. La vigencia pendiente obliga a verificar. | `app/servicios/ValidadorPlanR01.php`. La revisión humana comprueba pertinencia semántica y no invención; los patrones de texto no prueban por sí solos que una acción sea útil. |
| E24 · Aceptación e informe | `plan_r01` conserva la propuesta aceptada con huella; `accion.plan_r01_id` agrupa pasos; `confianza_evidencia` conserva el estado exacto y `confianza` anterior queda como compatibilidad (confirmado/corroborado=alta; profesional/tercero/usuario=media; sugerida/conflicto=baja). `es_verificacion` y `simulado` se guardan. El plan se guarda en transacción, solo tras validación y aceptación con CSRF. Las seis acciones iniciales no se sobrescriben. | `database/dia5.sql`, `PlanR01::aceptar`, `Dia5Controlador`. |
| E25 · Reporte | Reporte imprimible en navegador, no dompdf: ficha, mapa, vacíos actuales, propuesta y acciones pendientes. Guardar el PDF manualmente en `docs/reporte-r01.pdf`. | Documento 5 §4.5; `app/vistas/dia5/reporte.php`. |
| E26 · n8n | Cinco nodos en n8n local. Endpoints `public/api/auditoria.php`, `resumen.php`, `informe.php` porque `.htaccess` bloquea `app/`. La tercera URL es un adaptador HTTP de Gemini/Groq que usa `.env` local. Solo loopback; no exponer con ngrok. `informe_auditoria` guarda resumen y fecha, máximo 1000 caracteres. | `n8n/flujo_auditoria.json`; Documento 5 §5. |
| E27 · A2 | Una evidencia DEMO confirmada se registra en la primera celda con vacío; si no existe cargo simulado, se crea un cargo DEMO de prueba. Ambos botones usan transacciones que se revierten después de calcular el resultado. No atribuye datos a fuentes reales. | `AuditorDia5::pruebaA2`. La simulación no es cobertura real. |
| E28 · Reinstalación | Se añaden los DROP de objetos Día 5 a las mismas líneas 6 y 8 de `schema.sql`, sin desplazar las referencias del Día 3; la migración Día 5 se importa al final. | `database/schema.sql`, `database/dia5.sql`. |
| E29 · Pruebas e impresión | A2 revierte también la confirmación individual. El reporte agrupa vacíos al imprimir y mantiene el detalle en pantalla. La prueba de aceptación usa tablas temporales y el ejemplo se identifica como DEMO. | Evita alterar la base o atribuir al equipo una aprobación de prueba. |

## Enmiendas del Día 6

| Cambio | Decisión y comprobación |
|---|---|
| E30 · Identidades simuladas | El alcance del Documento 3 §3.3 restringe el PMV a personas simuladas. El esquema y la migración [dia6.sql](../../../database/dia6.sql) exigen un código DEMO y un nombre marcado. El extractor comprueba que el nombre figure en la fuente simulada. |
| E31 · Procedencia | P4 sigue la cadena de republicaciones hasta el origen. Un ciclo no cuenta como respaldo independiente. Una fuente oficial simulada solo puede respaldar una confirmación simulada. |
| E32 · Instrucciones | El contrato de salida del proveedor conserva las dos listas. Después de validar la respuesta, PHP puede completar las instrucciones detectadas. Solo entonces añade al registro interno la lista original en `instrucciones_modelo`. |
| E33 · Repetición | El extractor bloquea la fila de la fuente durante el guardado y registra en una transacción las altas, los descartes y el resultado. Si ya se procesó el mismo texto normalizado de la misma fuente, VR-7 evita nuevas altas. Una ejecución fallida puede repetirse. |
| E34 · Demostración | La [bitácora](../../../docs/bitacora-dia6.md) y la [revisión de seguridad](../../../docs/seguridad.md) distinguen la base DEMO del expediente de trabajo. La conexión y el proveedor admiten configuración externa. La instancia con `PREVERIX_PUBLICO=1` bloquea la API local de n8n. |
