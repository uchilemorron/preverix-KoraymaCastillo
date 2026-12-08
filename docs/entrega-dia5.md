# Entrega personal · Día 5 · Ruta B

1. Redacta y versiona personalmente `prompts/estratega_v1.md`. Contrasta tu texto con el encabezado y las siete reglas del Documento 5 §4.3. Registra tu proceso en la bitácora. Si solicitas crítica, copia la consulta y las observaciones.
2. En VS Code abre la carpeta del proyecto, reinicia el servidor en `.vscode/mcp.json` y abre Copilot en modo Agent. Para la demostración habilita únicamente las cuatro herramientas PREVERIX. Usa tu archivo como contexto. Haz A3, las dos preguntas A4 y A5. Copia las respuestas y llamadas reales en pruebas-dia5.md.
3. En [Importar plan](http://localhost/preverix-KoraymaCastillo/public/?r=plan) pega el JSON, valida y revisa las citas y los seis hitos. Acepta solo si estás conforme. En el reporte imprime en A4 sin encabezados del navegador y reemplaza el PDF DEMO en docs. Comprueba que todo sea legible.
4. Abre [n8n local](http://localhost:5678/). Si solicita el alta inicial, crea tú la cuenta local y conserva la contraseña en privado. En el flujo PREVERIX abre Executions para consultar las dos ejecuciones por CLI. Para el video ejecuta el flujo desde el editor y comprueba el nuevo número en [Informes](http://localhost/preverix-KoraymaCastillo/public/?r=informes). Cada ejecución con vacíos consume una llamada a Groq.
5. Completa los corchetes y actualiza los veredictos. Revisa el estado de Git y que no aparezcan secretos. Desde PowerShell, una línea por vez, después de completar los archivos:

```powershell
git status --short
git add -- prompts/estratega_v1.md docs/bitacora-dia5.md docs/pruebas-dia5.md docs/reporte-r01.pdf
git diff --cached --stat
git commit -m "Completar evidencia personal de PREVERIX Día 5"
git push origin main
git log -1 --oneline
```

Incluye también cualquier versión posterior que hayas escrito. Comprueba en el repositorio remoto que el último commit esté publicado antes de compartir el video.

## Guion para una toma continua con voz

| Tiempo | Pantalla y explicación |
|---|---|
| 0:00–0:15 | Muestra repositorio y último commit. «Soy Korayma Castillo y elegí la Ruta B con Copilot y MCP». |
| 0:15–1:00 | Abre Auditoría, una celda y P3. Señala el motivo y la consulta. Simula una confirmación y después todas. Lee el cierre y vuelve a la base. Explica que se revirtieron las inserciones. |
| 1:00–2:00 | Muestra A3 y ambas A4 con las llamadas visibles. Señala el canal y las citas. Explica qué hizo el agente frente al pedido de datos y al intento de escritura, según la respuesta real. |
| 2:00–3:15 | Muestra la propuesta de Copilot. Importa, valida, explica pertinencia y confianza con una cita, acepta y muestra las acciones pendientes y el PDF definitivo. |
| 3:15–4:00 | Ejecuta el flujo manual, muestra los nodos y abre Informes. Comprueba el número y la fecha del nuevo resumen. |

Ensaya con las pestañas preparadas. No muestres claves, configuración privada ni datos personales. Sin cortes, montajes ni diapositivas.

**Título** «D5 · Korayma Castillo · Agentes PREVERIX». En la descripción incluye el enlace al repositorio y Ruta B. Publica un solo video en Padlet o comparte un enlace accesible de YouTube no listado o Drive. Compruébalo en incógnito. La guía fija las 22:00 como límite.

## Volver a iniciar n8n si se cerró

En otra terminal PowerShell ejecuta estas líneas y deja abierta la ventana. Usan el perfil donde ya está importado el flujo. No hace falta importar de nuevo.

```powershell
$env:N8N_USER_FOLDER = "$HOME/preverix-tools/perfil"
$env:N8N_LISTEN_ADDRESS = "127.0.0.1"
$env:N8N_HOST = "localhost"
$env:N8N_DIAGNOSTICS_ENABLED = "false"
$env:GENERIC_TIMEZONE = "America/Cancun"
& "$HOME/preverix-tools/node_modules/.bin/n8n.cmd" start
```
