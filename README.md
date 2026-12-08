# PREVERIX · Especificación del PMV

- Equipo: preverix-KoraymaCastillo
- Integrante: Castillo Canales Korayma Anais (GitHub: uchilemorron)
- Curso: Inteligencia Artificial (ISES240605) · Escuela Profesional de Ingeniería de Sistemas · Universidad Nacional de Cañete · VI ciclo · 2026-II
- Docente: Dra. Amanda Durán Carhuamaca
- Entrega: Reto PREVERIX · Día 3 · Base de evidencias y aplicación núcleo

## Resumen del PMV

1. PREVERIX ayuda al responsable comercial de un proveedor de productos FRP (rejillas, plataformas y tuberías) a conocer la organización de Minera Las Bambas, a la que nunca le ha vendido.
2. Registra cargos, personas simuladas (DEMO-), vínculos, afirmaciones y fuentes por separado; ningún dato se guarda sin fuente.
3. Un extractor con IA convierte el texto de fuentes oficiales en afirmaciones JSON que una persona revisa antes de guardarlas.
4. Un auditor compara la matriz de investigación (compras de bienes, contratos, materiales y almacenes) con la evidencia y declara los vacíos.
5. Un agente estratega propone el plan R01 para recibir una primera solicitud de cotización por vía oficial y lo exporta en PDF, sin contactar a la empresa.

El Día 3 incluye el expediente, el directorio, el detalle con evidencia y el registro y corrección de afirmaciones. Los componentes de IA quedan para los días siguientes.

## Stack

| Capa | Tecnología |
|---|---|
| Aplicación web | PHP y MySQL sobre Laragon (autorizado en lugar de XAMPP); HTML, CSS y JavaScript sin frameworks |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON |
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

La aplicación lee las credenciales de MySQL desde `app/config.php`, excluido en [.gitignore](.gitignore). Se versiona solamente [app/config.example.php](app/config.example.php), sin valores reales. `.env` también está excluido y queda reservado para n8n y MCP en días posteriores. Apache restringe el acceso web a `public/` mediante [.htaccess](.htaccess).

## Instalación (Día 3)

1. Inicia Laragon con PHP 8 y MySQL 8. Apache debe escuchar en el puerto 80 y MySQL en el 3306.
2. Clona el repositorio en `C:\laragon\www`. Usa `preverix-KoraymaCastillo` como nombre de carpeta para que coincida con la URL local. Con XAMPP, clona en `C:\xampp\htdocs`; la URL local es la misma.
3. En phpMyAdmin, importa primero [database/schema.sql](database/schema.sql) y después [database/seed.sql](database/seed.sql), una sola vez y en ese orden. El esquema crea la base `preverix` y recrea sus tablas si ya existían.
4. Copia `app/config.example.php` a `app/config.php`. Completa `host` con `localhost`, `port` con `3306`, `database` con `preverix` y `user` y `password` con tus credenciales de MySQL (en Laragon y XAMPP, por defecto: usuario `root` y contraseña vacía). `app/config.php` no se sube al repositorio.
5. Abre [PREVERIX en Laragon](http://localhost/preverix-KoraymaCastillo/public/). El inicio muestra los conteos de las tablas principales.

## Pantallas

| Pantalla | Ruta | Qué permite |
|---|---|---|
| P1 · Expediente | `?r=expediente` | Crear o editar el expediente único y consultar la matriz de investigación. |
| P2 · Directorio | `?r=directorio` | Filtrar cargos, personas y afirmaciones por familia, nivel, evidencia y vigencia. |
| P3 · Detalle con evidencia | `?r=detalle` | Seleccionar un cargo o persona y consultar sus fuentes, fechas e historial. Para abrir un registro directamente, añade `&tipo=cargo&id=N` o `&tipo=persona&id=N`. |
| P4 · Evidencias | `?r=evidencias` | Registrar afirmaciones. Añade `&corregir=N` para crear una nueva versión de una afirmación vigente. |
| Rechazos | `?r=rechazos` | Consultar los intentos de guardado rechazados, del más reciente al más antiguo. |

## Pruebas en vivo (V1–V5)

Las URL e identificadores corresponden a una carga nueva de la semilla. V4 deja la v1 como histórica. Para repetir las pruebas, vuelve a importar `database/schema.sql` y después `database/seed.sql`.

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

## Día 5 · Ruta B

Si ya tienes el Día 4 instalado, **haz copia de seguridad** y ejecuta solo `database/dia5.sql` una vez. Para una instalación desde cero: `schema.sql`, `seed.sql`, `dia4.sql`, `dia5.sql`; el esquema elimina datos previos. Conserva tu `.env`, `app/config.php` y `.vscode/mcp.json` locales.

- Auditoría y mapa: `?r=auditoria`.
- Importar plan: `?r=plan`.
- Reporte R01: `?r=reporte` (guardar como `docs/reporte-r01.pdf`).
- Informes: `?r=informes`.
- MCP: detener y reiniciar `mcp/servidor.py` en VS Code; herramientas `buscar_cargos`, `ver_afirmaciones`, `ver_vacios`, `ver_expediente`.
- n8n local: importar `n8n/flujo_auditoria.json` (sin claves), ejecutar manualmente. Los tres endpoints están bajo `public/api/`; usan la configuración local de PHP. Si el proveedor falla, revisar la API y el `.env` sin mostrar secretos.
- Pruebas aisladas: `php tests/dia5.php`. [Pruebas](docs/pruebas-dia5.md) · [Bitácora](docs/bitacora-dia5.md).
## Comprobación local del Día 5

Consulta la [guía de entrega](docs/entrega-dia5.md) y los resultados en [pruebas-dia5.md](docs/pruebas-dia5.md). Ambos botones A2 revierten sus inserciones. El [estratega vigente](prompts/estratega_v2.md) y el [reporte del plan aceptado](docs/reporte-r01.pdf) están versionados.

El flujo manual lee el auditor. Si hay cero vacíos, la salida falsa del IF conserva el mensaje de cierre en la ejecución y termina sin llamar al modelo. Con vacíos, el adaptador vuelve a consultar la auditoría y exige que coincida antes de enviarla al proveedor configurado. El informe se guarda localmente. Mantén la aplicación y n8n en un entorno local de confianza.
