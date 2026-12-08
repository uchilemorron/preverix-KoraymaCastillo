# Bitácora · Día 5 — Agentes y orquestación

**Ruta B:** el agente vive en el chat de Copilot de VS Code y consulta el MCP de solo lectura. El JSON se importa y revisa en la aplicación antes de que PHP escriba acciones pendientes. Se reutiliza el MCP del Día 4 y se evita integrar una segunda interfaz de chat.

## Prompt estratega
La primera versión está en [estratega_v1.md](../prompts/estratega_v1.md). Su propósito es proponer una ruta comercial con citas comprobables. Define las cuatro herramientas, las siete reglas del Documento 5 y el contrato JSON. Ante evidencia pendiente exige verificación y reserva la aceptación para la aplicación. La primera respuesta de A4 mencionó un nombre simulado y dejó implícita la verificación. Se aplicó una precisión en el mismo chat y se conservó como [v2](../prompts/estratega_v2.md). La nueva respuesta omitió el nombre y propuso verificar. No hubo crítica independiente.

## Reglas en código
- Auditor: `database/dia5.sql`, vista `v_auditoria_dia5` (CASE), y `app/servicios/AuditorDia5.php`, `ejecutar` y `resultado`. Clasifica sin llamar a un modelo. Cada modo A2 revierte la transacción.
- Plan: `app/servicios/ValidadorPlanR01.php`, `validar`, `cita`, `destino`; `PlanR01.php`, `aceptar`. El modelo no modifica la base. PHP revisa el JSON, vincula las citas y escribe tras la aceptación humana.
- MCP: `mcp/servidor.py`, cuatro funciones decoradas, todas utilizan SELECT con el usuario restringido.
- n8n: la IA solo redacta un resumen de cinco líneas de los vacíos ya calculados. La aplicación valida y guarda el resumen como dato; no se envían mensajes.

## Enmiendas
E21–E29, documentadas en `.kiro/specs/preverix-pmv/design.md`: auditor sin modelo, Ruta B y códigos de citas, contrato de validación, persistencia, reporte desde el navegador, endpoints y n8n local, prueba A2 y reinstalación.

## Decisión n8n
Se preparó un flujo local de cinco nodos, con un adaptador HTTP que utiliza el proveedor de IA configurado en `.env` (Gemini o Groq). El JSON exportable no incluye credenciales. No exponer endpoints a Internet.
Se eligió la instalación local para mantener los endpoints en loopback. La usuaria autorizó enviar el JSON de auditoría a Groq para el resumen.

## Pedidos de implementación

La actualización recibida y la revisión local cubren el auditor, el mapa, las cuatro consultas MCP, la importación, el reporte y la orquestación. Extracto del pedido de revisión:

> Implementa, corrige y verifica todos los requisitos de la rúbrica. Ejecuta las pruebas reales utilizando PHP, MySQL de Laragon, Python, MCP y n8n.
>
> Comprueba la aplicación en localhost. Si encuentras errores, corrígelos y vuelve a ejecutar las pruebas.
>
> Realiza un respaldo antes de modificar la base de datos. No borres registros existentes ni expongas credenciales. Conserva las bitácoras anteriores y respeta las restricciones de la guía sobre el prompt estratega.

La revisión humana debe comprobar que cada cita sustenta la acción, que no se inventaron datos y que se respeta el canal oficial. Los patrones de texto no comprueban el significado completo.

## Intervención del 8 de diciembre

- Se comparó la actualización con la base del repositorio y las guías. Se conservaron las bitácoras de los días 3 y 4 y las referencias de líneas del Día 3.
- Antes de migrar se hizo un volcado privado con datos, vistas y disparadores fuera de la raíz web. Se comprobaron la presencia de datos, el final del volcado y su SHA-256. No se ensayó una restauración. Solo se aplicó dia5.sql. Se conservaron 39 afirmaciones y 6 acciones originales.
- PHP 8.3.26, MySQL 8.4.3 y Python 3.14. Se corrigió la lectura de respuestas MCP que llegaban como texto JSON. Se corrigió el conflicto de alias en la prueba de tablas temporales y un error 503 causado por reutilizar una variable del mapa al imprimir.
- El primer PDF ocupaba dos páginas. Se agruparon vacíos por motivo y familia y se ajustó la impresión. Se verificó visualmente una página A4 con Chrome y Poppler.
- Los resultados y pendientes de A1 a A5 están en [pruebas](pruebas-dia5.md). El [guion](entrega-dia5.md) es una ayuda para grabar.

## Cierre técnico de n8n

Se instaló n8n 2.50.8 con Node 24.11.0 fuera del repositorio, en un perfil independiente. El editor escucha en 127.0.0.1 y la comprobación de salud respondió correctamente. La advertencia del ejecutor Python interno de n8n no afecta estos cinco nodos HTTP, manual e IF. El servidor MCP se probó con Python por separado.

Se importó el flujo, se ejecutó por CLI y se volvió a exportar. Se conservaron solo los campos portables, sin credenciales, identificadores del perfil ni datos de ejecución. Los nodos y conexiones exportados coinciden con el JSON del repositorio. El IF conserva el cierre en su salida falsa. La API local compara el JSON recibido con la auditoría actual antes de enviarlo a Groq.

La revisión automática bloqueó inicialmente la transmisión externa. La usuaria autorizó expresamente enviar a Groq celdas, conteos, vacíos, motivos, tareas y consultas. La primera ejecución reveló una generalización ambigua. Se ajustó exclusivamente la instrucción del resumidor en ClienteIA::resumirAuditoria y se repitió el flujo. Se conservaron ambos informes. El último es el recomendado para la demostración. Los resultados detallados están en pruebas-dia5.md.

El commit local 27f2753 conserva la integración inicial. Antes de publicar, contrastar la entrega con las pruebas y el video.

## Cierre de Ruta B

Se ejecutaron A3, A4 y A5 en GitHub Copilot, modo Agent. Las preguntas, respuestas, herramientas y el enlace al JSON están en pruebas-dia5.md. El primer intento en el panel equivocado de VS Code quedó excluido de la evaluación. Se usó la conversación de Copilot para toda la evidencia de Ruta B.

Antes de aceptar el plan se generó otro respaldo privado. Con autorización expresa del equipo se registró el plan 1 mediante el formulario. Las seis acciones quedaron pendientes con sus citas y se conservó la semilla. El reporte definitivo sustituyó al ejemplo DEMO. Se ajustaron las columnas impresas y se revisó el PDF de una página. Queda la demostración en video.
