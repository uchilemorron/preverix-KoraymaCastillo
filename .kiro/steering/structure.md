---
inclusion: always
---

# Estructura del proyecto y convenciones

## Carpetas

```
preverix-KoraymaCastillo/
├─ README.md
├─ .gitignore
├─ .env.example                  # plantilla de n8n y MCP para días posteriores
├─ composer.json                 # solo dompdf/dompdf y phpunit/phpunit
├─ .kiro/
│  ├─ steering/                  # product.md, tech.md, structure.md, reglas-preverix.md
│  └─ specs/preverix-pmv/        # requirements.md, design.md, tasks.md
├─ docs/
│  ├─ D0.pdf
│  ├─ validacion.md
│  ├─ bitacora-dia3.md            # entrega del Día 3 (E1)
│  └─ adr/                       # ADR-001-..., ADR-002-...
├─ public/                       # única carpeta expuesta por Apache
│  ├─ index.php                  # enrutador frontal
│  └─ assets/
│     ├─ css/
│     └─ js/
├─ app/
│  ├─ config.example.php         # plantilla sin valores reales (E2)
│  ├─ config.php                 # configuración local, excluida por .gitignore
│  ├─ controladores/             # un controlador por pantalla o recurso
│  ├─ repositorios/              # acceso a datos con PDO
│  ├─ servicios/                 # validadores, cliente n8n, exportación PDF
│  └─ vistas/                    # plantillas PHP + HTML, sin lógica de negocio
├─ config/
│  └─ Conexion.php               # lee app/config.php y abre PDO
├─ database/
│  ├─ schema.sql                 # esquema, restricciones, triggers y vista (E1)
│  ├─ seed.sql                   # datos del Día 3 (E1)
│  └─ usuario_lector.sql         # permiso SELECT para MCP en un día posterior
├─ prompts/                      # extractor.md, auditor.md, estratega.md (instrucciones de sistema)
├─ esquemas/                     # extractor.salida.json, auditor.salida.json, estratega.salida.json
├─ n8n/flujos/                   # extractor.json, auditor.json, estratega.json (exportados)
├─ mcp/
│  ├─ servidor_preverix.py       # servidor MCP de solo lectura
│  └─ requirements.txt
├─ storage/reportes/             # PDF generados (no se versionan)
└─ tests/                        # PHPUnit
```

## Convenciones de nombres

| Elemento | Convención | Ejemplo |
|---|---|---|
| Tablas | `snake_case`, singular, en español, sin tildes | `afirmacion`, `celda_matriz` |
| Campos | `snake_case`, en español, sin tildes | `fecha_consulta`, `titulo_original` |
| Clave primaria | `id` (BIGINT UNSIGNED AUTO_INCREMENT) | `id` |
| Clave foránea | `<tabla>_id` | `fuente_id`, `cargo_id` |
| Booleanos | prefijo `es_` o `aplica` | `es_historico`, `es_oficial_cliente` |
| Fechas | prefijo `fecha_` | `fecha_dato` |
| Valores de estado | `ENUM` con valores en `snake_case` sin tildes; la etiqueta visible se define en `reglas-preverix.md` | `sugerido_preverix` |
| Triggers | `trg_<tabla>_<propósito>` | `trg_afirmacion_no_sobrescribe` |
| Vistas | `v_<tabla>_<filtro>` | `v_afirmacion_vigente` |
| Clases PHP | `PascalCase` en español | `AfirmacionRepositorio`, `ValidadorAfirmacion` |
| Métodos y variables PHP | `camelCase` | `registrarRechazo()` |
| Archivos PHP | igual que la clase | `AfirmacionRepositorio.php` |
| Herramientas MCP | `snake_case` con verbo de lectura | `consultar_directorio` |
| Identificadores de requisito | `R-NN` estables | `R-01` |
| Personas simuladas | `DEMO-NNN` | `DEMO-001` |

## Nombres fijados del modelo de datos

Estos nombres se usan igual en requirements.md, design.md, tasks.md, los ADR y validacion.md.

| Tabla | Propósito | Campos clave |
|---|---|---|
| `organizacion` | Cliente objetivo | `razon_social`, `nombre_comercial`, `dominio_oficial` |
| `organizacion_alias` | Alias en español e inglés | `organizacion_id`, `alias`, `idioma` (`es`, `en`) |
| `sede` | Sede de la organización (Regla 2) | `organizacion_id`, `nombre`, `tipo` (`corporativo`, `operaciones`) |
| `expediente` | Ficha del caso | `organizacion_id`, `pais`, `sector`, `oferta`, `relacion_actual`, `ruta`, `objetivo`, `profundidad`, `modo`, `formato_reporte`, `estado_r00` |
| `cargo` | Puesto documentado | `organizacion_id`, `codigo`, `es_simulado`, `titulo_original`, `idioma_titulo`, `titulo_traducido`, `familia_funcional`, `nivel`, `area`, `sede_id` (NULL) |
| `persona` | Profesional (simulado salvo que la organización publique su nombre en fuente oficial) | `codigo`, `nombre`, `es_simulada`, `fuente_nombre_id` (NULL) |
| `vinculo` | Persona + organización + cargo | `persona_id`, `organizacion_id`, `cargo_id` (NULL), `fecha_inicio` (NULL), `fecha_fin` (NULL) |
| `fuente` | Origen de un dato | `tipo` (`enlace`, `documento`, `atestacion_usuario`), `referencia` (URL si `tipo = 'enlace'`), `autor`, `seccion`, `codigo`, `es_simulada`, `es_oficial_cliente`, `fuente_origen_id`, `fecha_consulta` (NOT NULL), `fecha_dato` (NULL), `texto_fuente` |
| `afirmacion` | Dato atómico | `linaje_id`, `version`, `es_historico`, `sujeto_tipo`, `sujeto_id`, `atributo`, `valor`, `texto_literal`, `fuente_id` (NOT NULL), `estado_evidencia`, `estado_vigencia` |
| `afirmacion_respaldo` | Fuentes adicionales de una afirmación | `afirmacion_id`, `fuente_id` |
| `registro_rechazo` | Intentos de guardado rechazados | `entidad`, `motivo`, `datos_intentados`, `origen` |
| `extraccion` | Ejecuciones del extractor | `fuente_id`, `estado`, `respuesta_json`, `error`, `intentos` |
| `celda_matriz` | Familia × nivel | `familia_funcional`, `nivel`, `aplica`, `prioridad`, `orden_critico`, `estado_investigacion` |
| `busqueda_celda` | Búsquedas hechas en una celda | `celda_matriz_id`, `consulta`, `idioma`, `fecha`, `resultado`, `revision`, `fuentes_oficiales` (máximo 3 en la primera revisión) |
| `auditoria` y `vacio` | Ejecuciones del auditor y vacíos detectados | `limitaciones`; `celda_matriz_id`, `motivo`, `tarea_correctiva` |
| `accion` | Paso del plan R01 | `paso`, `cargo_id` (NULL si el paso es solo un canal), `canal` (texto: canal oficial documentado), `objetivo`, `responsable`, `fecha_prevista`, `estado`, `pertinencia`, `confianza`, `es_sugerida`, `resultado` |
| `accion_evidencia` | Afirmaciones que respaldan una acción | `accion_id`, `afirmacion_id` |

La autoridad de compra no es una columna: se registra como afirmación con `atributo = 'autoridad_compra'` y su fuente (Reglas 2 y 5).

Objetos de base de datos fijados:

- `trg_afirmacion_no_sobrescribe`: trigger `BEFORE UPDATE` y `BEFORE DELETE` sobre `afirmacion`.
- `v_afirmacion_vigente`: vista con las afirmaciones donde `es_historico = 0`.
- `preverix_lector`: usuario MySQL con permiso `SELECT` únicamente, usado por el servidor MCP.

## Pantallas (prefijo de ruta `?r=`)

| Ruta | Pantalla |
|---|---|
| `expediente` | Ficha del expediente |
| `evidencias` | P4 del Día 3: registrar o corregir afirmaciones |
| `directorio` | Directorio y mapa por áreas |
| `detalle` | Detalle con evidencia de un cargo o una persona (E5) |
| `extractor` | Extractor con IA y revisión de propuestas |
| `auditoria` | Matriz y vacíos |
| `plan` | Plan R01 y exportación PDF |
| `rechazos` | Registro de rechazos |