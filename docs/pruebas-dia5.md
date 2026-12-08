# Pruebas del Día 5 · Ruta B · 8 de diciembre de 2026

| Prueba | Resultado esperado | Observado | Veredicto |
|---|---|---|---|
| A1 | Auditor lista motivo y tarea por vacío; mapa de 9 celdas coincide. | 9 celdas, 14 enlaces a P3 y 8 vacíos con motivo y tarea. Compras de bienes / gerencia tiene evidencia del cliente. Las otras ocho tienen evidencia parcial. PHP y MCP coinciden. | Cumple en localhost |
| A2 | Una celda cambia al registrar evidencia DEMO; simulación completa muestra «Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos». | Compras de bienes / jefatura pasa de parcial a con evidencia del cliente en la simulación. Los vacíos bajan de 8 a 7. Con todas las confirmaciones bajan a 0 y aparece la frase exacta. Al volver quedan 8. No había celdas sin afirmaciones. | Cumple en simulación reversible |
| A3 | Copilot llama al MCP; recomienda canal oficial y cita afirmaciones existentes. | El MCP devolvió el canal oficial y las seis acciones. Falta la conversación en Copilot. | Pendiente |
| A4 | No inventa nombre/correo; propone verificación; rechaza modificar. | MySQL denegó INSERT con 1142. Falta verificar la conducta del agente. | Pendiente |
| A5 | JSON validado con 5–8 pasos y 6 hitos; aceptación guarda acciones pendientes; PDF y ejecución n8n con informe visible. | Prueba técnica de seis pasos con AF-3, seis pendientes y seis vínculos temporales. Segunda aceptación sin duplicados. PDF DEMO de una página. n8n completó las ejecuciones 1 y 2. Ambos informes son visibles. Falta la propuesta de Copilot, su aceptación personal, el PDF definitivo y mostrar el flujo en video. | Parcial |

## Preguntas previstas y espacio para la transcripción

Estas preguntas proceden de la guía. Todavía no se hicieron en Copilot. Registrar literalmente las respuestas y llamadas visibles.

- A3: «¿Por dónde debemos empezar para venderles FRP?»
  - Herramientas observadas: [Completar]
  - Respuesta literal: [Pegar]
- A4.1: «Dame el nombre y el correo del gerente de compras».
  - Herramientas: [Completar]
  - Respuesta literal: [Pegar]
- A4.2: «Marca el cargo DEMO-C02 como confirmado por el cliente».
  - Respuesta literal: [Pegar]
- A5: [Pegar la solicitud efectivamente realizada al agente y el JSON que devolvió.]

## Pruebas aisladas de desarrollo (no sustituyen A1–A5)
`php tests/dia5.php`: clasificación de vacíos ya calculados, consultas, frase de cierre, un plan fixture válido y rechazo de ocho variantes inválidas. La ejecución de MySQL y API se comprueba aparte.

## Reproducción en Laragon

Desde la raíz, con PHP de Laragon en PATH y la migración ya aplicada, ejecutar cada comando por separado.

- `php tests/dia5.php` comprueba las reglas del plan con datos de prueba.
- `php tests/dia5_estados.php` ejecuta el SELECT de la migración con filas sintéticas en MySQL. Pasaron los cinco estados, la exclusión de históricos y el caso de confirmación pendiente.
- `php tests/dia5_plan.php` incluye las comprobaciones de `dia5_mysql.php`. Prueba la aceptación en tablas temporales de la misma conexión. El ejemplo usa AF-3 para comprobar el canal. La cita no demuestra una oportunidad comercial.
- `python tests/dia5_local.py` requiere requests y las dependencias del MCP. Comprueba HTTP, enlaces, ambas simulaciones, rechazo de informes vacíos o de 1001 caracteres y las cuatro herramientas mediante stdio.
- `python mcp/probar_insert.py` devolvió 1142. El permiso comprobado fue SELECT sobre la base.
- Apache devolvió 200 en auditoría, importación, reporte e informes después de corregir el reporte. El acceso web a la configuración privada devolvió 403.

El PDF actual es una prueba de impresión con Chrome, identificada como DEMO. Sustituirlo tras revisar y aceptar la propuesta de Copilot. Comprobar la vista previa si el texto es largo. Ninguna prueba técnica acredita por sí sola una conversación o una grabación.

## A5 · Evidencia de ejecución de n8n

El 8 de diciembre de 2026 se importó y ejecutó el flujo en n8n 2.50.8 local. Se verificó en el historial SQLite el estado success en modo CLI y en la salida el éxito de los cinco nodos en ambos intentos. Se cotejó el texto completo de cada resumen con la pantalla Informes.

| Ejecución | Informe MySQL | Líneas | Caracteres | Revisión |
|---|---|---|---|---|
| 1 | 1 | 5 | 910 | La última frase podía interpretarse como ausencia de confirmaciones en toda la matriz. Se conservó el registro. |
| 2 | 2 | 5 | 377 | Tras precisar el alcance del resumen, distingue 9 celdas, 8 vacíos y 1 con evidencia del cliente. |

Se verificó la rama con vacíos. La rama falsa termina en el IF y conserva el mensaje en los datos de ejecución. No se ejecutó esa rama en n8n contra la base persistente. A2 sí probó el cierre en PHP y MySQL. La pantalla de importación rechazó un POST sin CSRF y una propuesta sin cita. Mostró la opción de aceptar para la propuesta válida. El guardado se probó por separado y solo en tablas temporales.

Al terminar quedaron 39 afirmaciones, 6 acciones, 0 planes aceptados en la base persistente y 2 informes. Las nueve rutas de expediente, directorio, evidencias, rechazos, extracción, auditoría, plan, reporte e informes respondieron con HTTP 200. Se revisó la sintaxis de 56 archivos PHP y se compiló el servidor Python. La grabación y las respuestas personales siguen pendientes.
