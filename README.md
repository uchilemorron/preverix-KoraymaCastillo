# PREVERIX · Día 6 · Calidad, seguridad y demostración

- Equipo: preverix-KoraymaCastillo
- Integrante: Castillo Canales Korayma Anais (GitHub: uchilemorron)
- Curso: Inteligencia Artificial (ISES240605) · Escuela Profesional de Ingeniería de Sistemas · Universidad Nacional de Cañete · VI ciclo · 2026-II
- Docente: Dra. Amanda Durán Carhuamaca
- Ruta B con GitHub Copilot, MCP y n8n

## Entrega del Día 6

[Acta de aceptación](docs/acta-aceptacion.md) · [Seguridad y cinco ataques](docs/seguridad.md) · [Gobernanza](docs/gobernanza.md) · [Bitácora y pruebas finales](docs/bitacora-dia6.md)

[Abrir PREVERIX](https://preverix-castillo.infinityfreeapp.com/) · [Despliegue y limitaciones](docs/despliegue.md) · [Reporte público R01](docs/reporte-r01-publico.pdf)

PREVERIX reúne las fuentes del expediente, identifica vacíos en el mapa de investigación y genera un plan R01 con citas verificables. El [reporte de la demostración](docs/reporte-r01-publico.pdf) conserva el resultado de la prueba pública.

La demostración de InfinityFree comparte una base aislada sin autenticación. Usar solo datos de prueba. En Laragon, los disparadores de MySQL también protegen el historial y la procedencia frente a escrituras directas. La [comparación de ambos entornos](docs/despliegue.md#comparación-de-las-protecciones-de-mysql) detalla el alcance de cada uno.

### Pruebas automatizadas

La ejecución local con PHP 8.3.26 y PHPUnit 11.5.57 completó **27 pruebas y 61 comprobaciones sin fallos**.

El siguiente comando reproduce F1 desde la raíz del proyecto en PowerShell. Requiere PHP con PDO SQLite, las extensiones de PHPUnit y el archivo PHAR en Descargas.

```powershell
php "$HOME/Downloads/phpunit-11.5.57.phar" --do-not-cache-result tests
```

La batería cubre [VR-1 a VR-8](tests/VerificadorTest.php), [el auditor](tests/AuditorTest.php), [el plan](tests/PlanR01Test.php) y [la procedencia](tests/ProcedenciaTest.php). Los [textos adversarios](tests/ataques/) se cargan aparte con `php tests/cargar_ataques.php` y la configuración de la base aislada. Procesarlos con el [extractor v2](prompts/extractor_v2.md) consume cuota del proveedor.

### Configuración de la demostración local

El servidor PHP de Laragon utiliza estas variables de entorno para la demostración aislada.

| Variable | Uso |
|---|---|
| `PREVERIX_DB_CONFIG` | Ruta absoluta fuera del repositorio a una configuración PHP como [la plantilla](app/config.example.php), con base `preverix_d6_demo` y una cuenta de aplicación distinta de root. El cargador de ataques comprueba ese nombre. |
| `PREVERIX_ENV_FILE` | Ruta absoluta fuera del repositorio al archivo privado del proveedor. |
| `PREVERIX_PUBLICO=1` | Deshabilita los endpoints locales de n8n en la instancia de demostración. Mantener MCP y n8n en el entorno interno. |

## Evidencias del Día 5

[Pruebas A1–A5 y transcripciones](docs/pruebas-dia5.md) · [Bitácora](docs/bitacora-dia5.md) · [Reporte R01 en PDF](docs/reporte-r01.pdf)

- Estratega [v1](prompts/estratega_v1.md) y [v2 vigente](prompts/estratega_v2.md).
- [Servidor MCP de lectura](mcp/README.md) y [flujo de auditoría n8n](n8n/flujo_auditoria.json).
- [Plan propuesto por Copilot](docs/plan-r01-copilot.json). El PDF corresponde a la ejecución documentada. Una instalación nueva empieza con la semilla, sin los planes ni los informes de la demostración.

## Resumen del PMV

1. PREVERIX ayuda al responsable comercial de un proveedor de productos FRP (rejillas, plataformas y tuberías) a conocer la organización de Minera Las Bambas, a la que nunca le ha vendido.
2. Registra cargos, personas simuladas (DEMO-), vínculos, afirmaciones y fuentes por separado; ningún dato se guarda sin fuente.
3. Un extractor con IA propone afirmaciones en JSON. El verificador comprueba las propuestas, guarda las aceptadas y muestra los descartes para su revisión.
4. Un auditor compara la matriz de investigación (compras de bienes, contratos, materiales y almacenes) con la evidencia y declara los vacíos.
5. Un agente estratega propone el plan R01 para recibir una primera solicitud de cotización por el canal oficial registrado. La persona revisa el JSON, acepta el plan en la aplicación y exporta el reporte desde el navegador. No se contacta a la empresa.

El auditor y el validador del plan se ejecutan en código. El modelo consulta evidencias por MCP y propone acciones. En el flujo de n8n, el modelo resume los vacíos ya calculados.

## Stack

| Capa | Tecnología |
|---|---|
| Aplicación web | PHP y MySQL en Laragon e InfinityFree, con HTML, CSS y JavaScript sin frameworks |
| Inteligencia artificial | Gemini o Groq para extracción y resumen. Copilot en VS Code para la Ruta B |
| Acceso del agente a los datos | Servidor MCP en Python, de solo lectura |
| Orquestación | n8n |
| Versiones y diagramas | GitHub; diagramas en Mermaid |

Entorno local: Apache en el puerto 80, MySQL en el puerto 3306, carpeta `C:\laragon\www\preverix-KoraymaCastillo`.

## Documentos del repositorio

Steering de Kiro:

- [product.md](.kiro/steering/product.md): qué es PREVERIX, usuario, seis componentes y fuera de alcance
- [tech.md](.kiro/steering/tech.md): stack, entorno, tecnologías prohibidas y dependencias permitidas
- [structure.md](.kiro/steering/structure.md): carpetas y convenciones de nombres
- [reglas-preverix.md](.kiro/steering/reglas-preverix.md): seis reglas, regla de datos, estados e invariantes INV-1 a INV-8

Especificación (Kiro):

- [requirements.md](.kiro/specs/preverix-pmv/requirements.md): requisitos con criterios EARS
- [design.md](.kiro/specs/preverix-pmv/design.md): C4, modelo de datos, contratos de IA y pantallas
- [tasks.md](.kiro/specs/preverix-pmv/tasks.md): tareas de implementación para el Día 3

Base de datos y documentación:

- [schema.sql](database/schema.sql) — esquema MySQL con tablas, restricciones, triggers y vista de afirmaciones vigentes.
- [seed.sql](database/seed.sql) — datos iniciales del caso y de demostración.
- [bitacora-dia3.md](docs/bitacora-dia3.md) — bitácora del Día 3: prompts, tres explicaciones, tareas, enmiendas y fuentes oficiales.
- [D0.pdf](docs/D0.pdf): documento base del Día 1
- [validacion.md](docs/validacion.md): trazabilidad del D0 y de los invariantes, correcciones a Kiro y registro de uso de IA
- [ADR-001](docs/adr/ADR-001-donde-se-hace-cumplir-INV-1.md): dónde se hace cumplir INV-1
- [ADR-002](docs/adr/ADR-002-historial-sin-sobrescritura.md): historial sin sobrescritura (INV-6)

## Seguridad

La aplicación lee las credenciales de MySQL desde `app/config.php`, excluido en [.gitignore](.gitignore). Se versiona solamente [app/config.example.php](app/config.example.php), sin valores reales. `.env` también está excluido y contiene la configuración local del proveedor y del lector MCP. Apache restringe el acceso web a `public/` mediante [.htaccess](.htaccess).

## Instalación local

**Si ya tienes datos, respalda la base antes de migrar.** Ejecutar `schema.sql` elimina las tablas existentes. Si partes del Día 4, aplica primero `database/dia5.sql`. Para actualizar una base del Día 5, selecciona la base de destino y aplica [dia6.sql](database/dia6.sql) una sola vez. Omite ese paso si la tabla persona ya tiene la restricción `ck_persona_demo_pmv`. No vuelvas a cargar la semilla.

1. Inicia Laragon con PHP 8.1 o posterior, PDO MySQL, cURL y MySQL 8. Apache debe escuchar en el puerto 80 y MySQL en el 3306.
2. Clona el repositorio en `C:\laragon\www`. Usa `preverix-KoraymaCastillo` como nombre de carpeta para que coincida con la URL local. Con XAMPP, clona en `C:\xampp\htdocs`; la URL local es la misma.
3. Solo en una instalación nueva, importa en orden [schema.sql](database/schema.sql), [seed.sql](database/seed.sql), [dia4.sql](database/dia4.sql) y [dia5.sql](database/dia5.sql). El esquema nuevo ya incluye la restricción del Día 6. Los scripts seleccionan `preverix` explícitamente. Para una copia aislada usa otra instancia o adapta primero el nombre de destino en copias de los cuatro scripts.
4. Si faltan, crea `app/config.php` y `.env` a partir de sus plantillas. Configura la conexión de PHP, el proveedor de IA y el lector siguiendo la [guía MCP](mcp/README.md). Conserva los valores privados fuera de Git. Reinicia MCP en VS Code y comprueba sus cuatro herramientas.
5. Abre [PREVERIX en Laragon](http://localhost/preverix-KoraymaCastillo/public/). En Copilot, modo Agent, usa el estratega v2 y habilita únicamente las herramientas PREVERIX. Revisa la propuesta en Importar plan antes de aceptarla.
6. Para reproducir la orquestación, usa n8n local (se probó 2.50.8 con Node 24.11.0). Importa el JSON del flujo si aún no existe en tu perfil. Al ejecutarlo con vacíos, el adaptador envía la auditoría al proveedor configurado y guarda su resumen en Informes. Revisa los datos antes de ejecutar.

## Pantallas

| Pantalla | Ruta | Qué permite |
|---|---|---|
| P1 · Expediente | `?r=expediente` | Crear o editar el expediente único y consultar la matriz de investigación. |
| P2 · Directorio | `?r=directorio` | Filtrar cargos, personas y afirmaciones por familia, nivel, evidencia y vigencia. |
| P3 · Detalle con evidencia | `?r=detalle` | Seleccionar un cargo o persona y consultar sus fuentes, fechas e historial. Para abrir un registro directamente, añade `&tipo=cargo&id=N` o `&tipo=persona&id=N`. |
| P4 · Evidencias | `?r=evidencias` | Registrar afirmaciones. Añade `&corregir=N` para crear una nueva versión de una afirmación vigente. |
| Rechazos | `?r=rechazos` | Consultar los intentos de guardado rechazados, del más reciente al más antiguo. |
| Extraer | `?r=extraer` | Revisar propuestas de extracción. |
| Auditoría y mapa | `?r=auditoria` | Revisar nueve celdas y simular A2. |
| Importar plan | `?r=plan` | Validar el JSON y decidir si se acepta. |
| Reporte R01 | `?r=reporte` | Consultar el último plan y exportar el PDF. |
| Informes | `?r=informes` | Consultar los resúmenes guardados. |

## Pruebas históricas del Día 3 (V1–V5)

Las URL e identificadores corresponden a una carga nueva de la semilla. V4 deja la v1 como histórica. Para repetirlas desde cero utiliza una instancia de prueba aislada. Nunca reinstales el esquema sobre la base de trabajo.

| Prueba | Qué hacer | Qué debe verse |
|---|---|---|
| **V1 · Fuente obligatoria** | Abre [P4 para DEMO-C02](http://localhost/preverix-KoraymaCastillo/public/?r=evidencias&sujeto=cargo%3A2), completa los demás campos y deja la fuente vacía. Revisa [Rechazos](http://localhost/preverix-KoraymaCastillo/public/?r=rechazos). Después, en phpMyAdmin (pestaña SQL, base `preverix`), ejecuta el `INSERT` de abajo. | P4 muestra «La afirmación no se guardó por carecer de fuente», aparece un rechazo y el directorio queda igual. phpMyAdmin muestra `#1048 - Column 'fuente_id' cannot be null` y no se guarda nada. |
| **V2 · Título y traducción** | Abre [P3 para DEMO-C01](http://localhost/preverix-KoraymaCastillo/public/?r=detalle&tipo=cargo&id=1). | `Procurement Manager`, idioma `EN` y `Gerencia de Compras` aparecen en campos separados. |
| **V3 · Brechas** | Abre [P2 con el filtro Brechas](http://localhost/preverix-KoraymaCastillo/public/?r=directorio&brechas=1). | La semilla muestra cuatro cargos «Sin titular» y dos personas «Sin cargo conocido». |
| **V4 · Corrección con historial** | Abre [P4 para corregir la afirmación 5](http://localhost/preverix-KoraymaCastillo/public/?r=evidencias&corregir=5). Cambia el valor a `Jefatura de Compras Demo`, conserva el literal `Jefatura de Compras` y la fuente `DEMO-F01`, escribe un motivo y guarda. Consulta [P3 para DEMO-C02](http://localhost/preverix-KoraymaCastillo/public/?r=detalle&tipo=cargo&id=2). | P3 muestra v1 como histórica y v2 como vigente en el mismo linaje. Volver a abrir la corrección de la afirmación 5 devuelve 404. |
| **V5 · Hecho y sugerencia** | Abre [P2 con el filtro Hecho vs. sugerido](http://localhost/preverix-KoraymaCastillo/public/?r=directorio&estado%5B%5D=confirmado_cliente&estado%5B%5D=sugerido_preverix). | Se ven tres confirmaciones oficiales junto a dos sugerencias, con borde punteado. Los registros de demostración llevan «Simulado». |

Consulta SQL de V1. Ejecútala en phpMyAdmin con la base `preverix` seleccionada: la base la rechaza y no guarda nada.

```sql
INSERT INTO afirmacion (
    linaje_id, version, sujeto_tipo, sujeto_id, atributo, valor,
    texto_literal, fuente_id, estado_evidencia, estado_vigencia
) VALUES (
    UUID(), 1, 'cargo', 2, 'prueba_v1', 'DEMO',
    'DEMO', NULL, 'reportado_tercero', 'vigente'
);
```

## Datos

Los registros con código `DEMO-` son simulados y la aplicación los identifica con la etiqueta «Simulado». Los únicos datos reales de la semilla corresponden a Minera Las Bambas S.A. y a sus tres fuentes oficiales. La semilla contiene únicamente personas ficticias y carece de correos electrónicos y teléfonos.

## Verificación local

Con Laragon activo y las dependencias de Python instaladas, ejecuta desde la raíz:

```powershell
php tests/dia5.php
php tests/dia5_estados.php
php tests/dia5_plan.php
python tests/dia5_local.py
```

La prueba de aceptación usa tablas temporales. A2 revierte las inserciones de ambas simulaciones. Las cantidades de la demostración pueden variar con la evidencia disponible. El [guion del Día 5](docs/entrega-dia5.md) corresponde a la entrega anterior. Para el video final, consulta la [secuencia F1–F5](docs/bitacora-dia6.md#demostración-final).
