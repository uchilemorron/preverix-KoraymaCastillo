# ADR-001: Dónde se hace cumplir INV-1 (una afirmación sin fuente no se guarda)

- Estado: Aceptada
- Fecha: 2026-12-05
- Autora: Castillo Canales Korayma Anais
- Requisitos relacionados: R-01, R-03, R-16
- Invariantes relacionados: INV-1, INV-7

## Contexto

PREVERIX registra afirmaciones sobre Minera Las Bambas (cargos, áreas, canales) que luego usa el agente estratega para proponer el plan R01. Si una sola afirmación entra sin fuente, el plan puede recomendar acudir a un cargo que nadie ha comprobado, y el expediente deja de ser confiable.

Las afirmaciones pueden llegar por tres caminos:

1. El formulario de la pantalla «Base de evidencias».
2. La aceptación de propuestas del extractor con IA (flujo de n8n que devuelve JSON a la aplicación PHP).
3. Scripts SQL de semillas o correcciones manuales en MySQL durante el desarrollo.

El requisito R-01 del D0 exige además que el rechazo se muestre al usuario y que se registre el motivo, sin que el directorio cambie.

## Decisión

INV-1 se hace cumplir **en ambas capas**, con responsabilidades distintas:

1. **Base de datos (garantía final).**
   - `afirmacion.fuente_id` es `NOT NULL` y tiene clave foránea a `fuente.id` con `ON DELETE RESTRICT`: no se puede borrar una fuente que respalda afirmaciones.
   - Cualquier INSERT sin fuente válida falla, venga de donde venga.

2. **Aplicación PHP (rechazo explicado).**
   - `ValidadorAfirmacion` comprueba, antes del INSERT, que `fuente_id` existe, que `texto_literal` no está vacío y que la fuente tiene `fecha_consulta`.
   - Si falla, `AfirmacionRepositorio::registrarRechazo()` inserta una fila en `registro_rechazo` con `entidad = 'afirmacion'`, el `motivo`, los `datos_intentados` (JSON) y el `origen` (`formulario` o `extractor`), y la vista muestra el mensaje de rechazo.
   - El INSERT de la afirmación y la escritura del rechazo nunca ocurren en la misma transacción exitosa: si hay rechazo, la tabla `afirmacion` no cambia.

3. **Integración.** n8n y el servidor MCP no escriben en MySQL. Toda propuesta del extractor vuelve a la aplicación PHP y pasa por `ValidadorAfirmacion`.

## Alternativas descartadas

| Alternativa | Por qué se descartó |
|---|---|
| Solo en la base de datos | MySQL rechazaría el INSERT, pero el usuario vería un error técnico y el motivo no quedaría en `registro_rechazo`. No cumple el criterio de aceptación de R-01. |
| Solo en la aplicación | Un script de semillas, una corrección manual o un error en otro controlador podría insertar afirmaciones sin fuente. La regla quedaría en manos de cada desarrollador. |
| Trigger que escriba en `registro_rechazo` al fallar | MySQL no permite que un trigger que lanza `SIGNAL` deje filas insertadas en otra tabla (la operación se revierte completa). Además, mezclaría reglas de presentación con la base de datos. |
| Permitir afirmaciones sin fuente con estado «Pendiente o en conflicto» | Contradice la Regla 1 del reto («No inventar»): el estado `pendiente_conflicto` exige igualmente una fuente. |

## Consecuencias

Positivas:

- La regla se cumple aunque falle una capa: la base de datos es la última barrera.
- El usuario recibe un mensaje claro y el registro de rechazos sirve como evidencia de prueba para R-01 y R-03.
- Las propuestas del extractor que intenten guardar datos sin fuente quedan registradas, lo que apoya INV-7.

Negativas o costos:

- La validación se duplica: si cambia la regla, hay que actualizar `ValidadorAfirmacion` y el esquema SQL.
- Las semillas de prueba deben crear primero las fuentes y luego las afirmaciones.
- Se necesitan pruebas PHPUnit para la capa de aplicación y una prueba SQL directa para la capa de base de datos.

## Verificación

- Prueba de aplicación: enviar el formulario sin fuente. Se espera el mensaje de rechazo, una fila nueva en `registro_rechazo` y ningún cambio en `v_afirmacion_vigente`.
- Prueba de base de datos: `INSERT INTO afirmacion (..., fuente_id, ...) VALUES (..., NULL, ...)` debe fallar.
