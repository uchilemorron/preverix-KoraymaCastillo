# ADR-002: Cómo se implementa el historial que no sobrescribe (INV-6)

- Estado: Aceptada
- Fecha: 2026-12-05
- Autora: Castillo Canales Korayma Anais
- Requisitos relacionados: R-06.4, R-14, R-15.4
- Invariantes relacionados: INV-5, INV-6

## Contexto

Durante la investigación de Minera Las Bambas un dato puede cambiar o resultar mal registrado: el título de una jefatura de compras cambia, una fuente oficial nueva contradice a otra o se descubre que un dato era histórico. El D0 decide que una evidencia se revisa antes de usarla en el plan R01 y que, si dos títulos oficiales difieren, se conservan ambos.

Si una corrección sobrescribe la fila original, se pierde qué se sabía, cuándo y con qué fuente, y el plan R01 ya exportado en PDF podría citar un dato que ya no existe en la base.

## Decisión

Las afirmaciones se versionan **en la misma tabla `afirmacion`**, con estos elementos:

1. **Campos de versión.**
   - `linaje_id` (CHAR(36), UUID generado por la aplicación): identifica todas las versiones del mismo dato.
   - `version` (INT, empieza en 1).
   - `es_historico` (TINYINT, 0 o 1).
   - `afirmacion_anterior_id` (NULL en la versión 1) y `motivo_correccion`.
   - Columna generada `linaje_vigente = IF(es_historico = 0, linaje_id, NULL)` con índice `UNIQUE`: solo puede haber una versión vigente por linaje.

2. **Corrección en una transacción de la aplicación.** `AfirmacionRepositorio::corregir()` hace, dentro de una transacción PDO:
   - `UPDATE afirmacion SET es_historico = 1 WHERE id = :anterior AND es_historico = 0`
   - `INSERT` de la nueva fila con el mismo `linaje_id`, `version + 1`, `afirmacion_anterior_id`, su propia `fuente_id` (INV-1) y `motivo_correccion`.

3. **Trigger `trg_afirmacion_no_sobrescribe`** (en realidad dos triggers con el mismo prefijo, `BEFORE UPDATE` y `BEFORE DELETE`):
   - `BEFORE UPDATE`: lanza `SIGNAL SQLSTATE '45000'` si cambia cualquier campo distinto de `es_historico`, o si `es_historico` pasa de 1 a 0. Lo único permitido es marcar una versión como histórica.
   - `BEFORE DELETE`: lanza `SIGNAL` siempre. Las afirmaciones no se borran.

4. **Vista `v_afirmacion_vigente`**: `SELECT ... FROM afirmacion WHERE es_historico = 0`. El directorio, el auditor y el servidor MCP leen de esta vista; la pantalla de detalle muestra además el historial completo del linaje.

## Alternativas descartadas

| Alternativa | Por qué se descartó |
|---|---|
| Tabla separada `afirmacion_historial` copiada por trigger | Duplica la estructura y las restricciones (INV-1, INV-5) en dos tablas, y un cambio de esquema obliga a modificar ambas. |
| Hacer todo el versionado dentro de un trigger | MySQL no permite que un trigger modifique la misma tabla que lo dispara, así que no puede marcar la versión anterior como histórica al insertar la nueva. |
| Borrado lógico con `fecha_fin` sin trigger | Depende solo de la disciplina de la aplicación: un `UPDATE` manual podría seguir sobrescribiendo valores. |
| Tablas temporales del sistema (system-versioned tables) | Son propias de MariaDB, no de MySQL 8, que es el motor del stack obligatorio. |

## Consecuencias

Positivas:

- Ninguna corrección destruye información: se conserva qué se sabía, con qué fuente y cuándo.
- La base de datos impide sobrescribir aunque alguien ejecute un `UPDATE` manual.
- El índice único sobre `linaje_vigente` garantiza como máximo una versión vigente por linaje. La transacción de `AfirmacionRepositorio::corregir()` garantiza que quede una al terminar cada corrección (E9).
- Los consumidores (directorio, auditor, MCP) solo ven datos vigentes porque leen de `v_afirmacion_vigente`.

Negativas o costos:

- La tabla crece con cada corrección; para un solo expediente el volumen es pequeño y aceptable.
- Las consultas deben recordar usar la vista y no la tabla, o filtrar por `es_historico = 0`.
- Corregir un error de tipeo también crea una versión nueva: es intencional, pero agrega filas. Lo mismo ocurre al cambiar la vigencia de un dato (R-06.4) y al resolver un conflicto de títulos (R-15.4): en ese caso las afirmaciones en conflicto de otros linajes también pasan a `es_historico = 1`, lo único que el trigger permite.
- La marca de histórico de versión (`es_historico`) es distinta del estado de vigencia `historico` (dato cierto en el pasado). La interfaz debe explicar la diferencia.

## Verificación

- Corregir una afirmación desde la interfaz: aparecen dos filas con el mismo `linaje_id`, versiones 1 y 2, y solo la 2 está en `v_afirmacion_vigente`.
- Ejecutar `UPDATE afirmacion SET valor = 'otro' WHERE id = 1`: debe fallar por `trg_afirmacion_no_sobrescribe`.
- Ejecutar `DELETE FROM afirmacion WHERE id = 1`: debe fallar.