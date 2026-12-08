# PREVERIX · Día 5 · Agentes y orquestación

- Equipo: preverix-KoraymaCastillo
- Integrante: Castillo Canales Korayma Anais (GitHub: uchilemorron)
- Curso: Inteligencia Artificial (ISES240605) · Escuela Profesional de Ingeniería de Sistemas · Universidad Nacional de Cañete · VI ciclo · 2026-II
- Docente: Dra. Amanda Durán Carhuamaca
- Entrega del Día 5 · Ruta B con GitHub Copilot, MCP y n8n

## Evidencias del Día 5

[Pruebas A1–A5 y transcripciones](docs/pruebas-dia5.md) · [Bitácora](docs/bitacora-dia5.md) · [Reporte R01 en PDF](docs/reporte-r01.pdf)

- Estratega [v1](prompts/estratega_v1.md) y [v2 vigente](prompts/estratega_v2.md).
- [Servidor MCP de lectura](mcp/README.md) y [flujo de auditoría n8n](n8n/flujo_auditoria.json).
- [Plan propuesto por Copilot](docs/plan-r01-copilot.json). El PDF corresponde a la ejecución documentada. Una instalación nueva empieza con la semilla, sin los planes ni los informes de la demostración.

## Resumen del PMV

1. PREVERIX ayuda al responsable comercial de un proveedor de productos FRP (rejillas, plataformas y tuberías) a conocer la organización de Minera Las Bambas, a la que nunca le ha vendido.
2. Registra cargos, personas simuladas (DEMO-), vínculos, afirmaciones y fuentes por separado; ningún dato se guarda sin fuente.
3. Un extractor con IA convierte el texto de fuentes oficiales en afirmaciones JSON que una persona revisa antes de guardarlas.
4. Un auditor compara la matriz de investigación (compras de bienes, contratos, materiales y almacenes) con la evidencia y declara los vacíos.
5. Un agente estratega propone el plan R01 para recibir una primera solicitud de cotización por el canal oficial registrado. La persona revisa el JSON, acepta el plan en la aplicación y exporta el reporte desde el navegador. No se contacta a la empresa.

El auditor y el validador del plan se ejecutan en código. El modelo consulta evidencias por MCP y propone acciones. En el flujo de n8n, el modelo resume los vacíos ya calculados.

## Stack

| Capa | Tecnología |
|---|---|
| Aplicación web | PHP y MySQL sobre Laragon (autorizado en lugar de XAMPP); HTML, CSS y JavaScript sin frameworks |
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

## Instalación del Día 5

**Si ya tienes datos, respalda la base antes de migrar.** Si la base ya tiene el Día 4, aplica únicamente `database/dia5.sql` una vez. Si ya tiene el Día 5, omite las importaciones. Ejecutar `schema.sql` elimina las tablas existentes.

1. Inicia Laragon con PHP 8.1 o posterior, PDO MySQL, cURL y MySQL 8. Apache debe escuchar en el puerto 80 y MySQL en el 3306.
2. Clona el repositorio en `C:\laragon\www`. Usa `preverix-KoraymaCastillo` como nombre de carpeta para que coincida con la URL local. Con XAMPP, clona en `C:\xampp\htdocs`; la URL local es la misma.
3. Solo en una instalación nueva, importa en orden [schema.sql](database/schema.sql), [seed.sql](database/seed.sql), [dia4.sql](database/dia4.sql) y [dia5.sql](database/dia5.sql).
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

La prueba de aceptación usa tablas temporales. A2 revierte las inserciones de ambas simulaciones. Las cantidades de la demostración pueden variar con la evidencia disponible. Consulta la [guía de entrega](docs/entrega-dia5.md) para el video.
