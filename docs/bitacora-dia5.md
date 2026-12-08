# Bitácora · Día 5 — Agentes y orquestación

**Ruta B:** el agente vive en el chat de Copilot de VS Code y consulta el MCP de solo lectura. El JSON se importa y revisa en la aplicación antes de que PHP escriba acciones pendientes. Se reutiliza el MCP del Día 4 y se evita integrar una segunda interfaz de chat.

## Prompt estratega
- Versión: [Completar después de redactar personalmente prompts/estratega_v1.md.]
- Propósito y decisiones del equipo: [Escribir en palabras propias.]
- Crítica de IA, si se solicitó: [Copiar consulta literal y observaciones reales. No inventar.]
- Cambios entre versiones: [Registrar cambios efectivamente realizados, o indicar que solo existe v1.]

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

## Procedencia y uso de IA

La actualización recibida atribuye su generación a ChatGPT y recoge el pedido «no te detengas, haz todo lo que puedas hacer pue, y lo que no, me lo dices». Esa atribución procede del ZIP. [Confirmar autoría y agregar los pedidos originales que falten.]

En esta sesión Codex integró la actualización, corrigió el código y ejecutó pruebas. Extracto literal del pedido para esta revisión:

> Implementa, corrige y verifica todos los requisitos de la rúbrica. Ejecuta las pruebas reales utilizando PHP, MySQL de Laragon, Python, MCP y n8n.
>
> Comprueba la aplicación en localhost. Si encuentras errores, corrígelos y vuelve a ejecutar las pruebas.
>
> Realiza un respaldo antes de modificar la base de datos. No borres registros existentes ni expongas credenciales. Conserva las bitácoras anteriores y respeta las restricciones de la guía sobre el prompt estratega.

Codex no redactó ni criticó el estratega. [Añadir la experiencia personal, versiones y consultas efectivamente realizadas.] La revisión humana debe comprobar que cada cita sustenta la acción, que no se inventaron datos y que se respeta el canal oficial. Los patrones de texto no comprueban el significado completo.

## Intervención del 8 de diciembre

- Se comparó la actualización con la base del repositorio y las guías. Se conservaron las bitácoras de los días 3 y 4 y las referencias de líneas del Día 3.
- Antes de migrar se hizo un volcado privado con datos, vistas y disparadores fuera de la raíz web. Se comprobaron la presencia de datos, el final del volcado y su SHA-256. No se ensayó una restauración. Solo se aplicó dia5.sql. Se conservaron 39 afirmaciones y 6 acciones originales.
- PHP 8.3.26, MySQL 8.4.3 y Python 3.14. Se corrigió la lectura de respuestas MCP que llegaban como texto JSON. Se corrigió el conflicto de alias en la prueba de tablas temporales y un error 503 causado por reutilizar una variable del mapa al imprimir.
- El primer PDF ocupaba dos páginas. Se agruparon vacíos por motivo y familia y se ajustó la impresión. Se verificó visualmente una página A4 con Chrome y Poppler.
- Los resultados y pendientes de A1 a A5 están en [pruebas](pruebas-dia5.md). El [guion](entrega-dia5.md) es una ayuda para grabar.

## Cierre técnico de n8n

Se instaló n8n 2.50.8 con Node 24.11.0 fuera del repositorio, en un perfil independiente. El editor escucha en 127.0.0.1 y la comprobación de salud respondió correctamente. La advertencia del ejecutor Python interno de n8n no afecta estos cinco nodos HTTP, manual e IF. El servidor MCP se probó con Python por separado.

Se importó el flujo, se ejecutó por CLI y se volvió a exportar. Se conservaron solo los campos portables, sin credenciales, identificadores del perfil ni datos de ejecución. Los nodos y conexiones exportados coinciden con el JSON del repositorio. El IF conserva el cierre en su salida falsa. La API local compara el JSON recibido con la auditoría actual antes de enviarlo a Groq.

La revisión automática bloqueó inicialmente la transmisión externa. La usuaria autorizó expresamente enviar a Groq celdas, conteos, vacíos, motivos, tareas y consultas. La primera ejecución reveló una generalización ambigua. Codex ajustó exclusivamente la instrucción del resumidor en ClienteIA::resumirAuditoria y repitió el flujo. Se conservaron ambos informes. El último es el recomendado para la demostración. Los resultados detallados están en pruebas-dia5.md.

El commit local 27f2753 conserva la integración inicial. Falta incorporar el trabajo personal antes de publicar.
