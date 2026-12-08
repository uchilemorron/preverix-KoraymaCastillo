# Entrega personal · Día 5 · Ruta B

Las pruebas están documentadas. La versión vigente es `prompts/estratega_v2.md`. El plan 1 ya está aceptado y el PDF corresponde a ese plan. Para repetir la demostración utiliza el mismo JSON de `docs/plan-r01-copilot.json`. La huella evita duplicar una propuesta idéntica. Revisa cualquier propuesta diferente antes de aceptarla.

Abre [Auditoría](http://localhost/preverix-KoraymaCastillo/public/?r=auditoria), el chat de Copilot «evaluación para solicitud de cotización FRP», [Importar plan](http://localhost/preverix-KoraymaCastillo/public/?r=plan), [Reporte](http://localhost/preverix-KoraymaCastillo/public/?r=reporte), [n8n](http://localhost:5678/) e [Informes](http://localhost/preverix-KoraymaCastillo/public/?r=informes). Si n8n solicita configurar la cuenta local, hazlo en privado. Una nueva ejecución con vacíos consume una llamada a Groq y guarda otro informe.

Comprueba el último commit con `git log -1 --oneline` y verifica que esté publicado en el repositorio antes de compartir el video.

## Guion para una toma continua con voz

| Tiempo | Pantalla y explicación |
|---|---|
| 0:00–0:15 | Muestra repositorio y último commit. «Soy Korayma Castillo y elegí la Ruta B con Copilot y MCP». |
| 0:15–1:00 | Abre Auditoría, una celda y P3. Señala el motivo y la consulta. Simula una confirmación y después todas. Lee el cierre y vuelve a la base. Explica que se revirtieron las inserciones. |
| 1:00–2:00 | Muestra A3 y ambas A4 con las llamadas visibles. Señala el canal y las citas. Explica qué hizo el agente frente al pedido de datos y al intento de escritura, según la respuesta real. |
| 2:00–3:15 | Muestra la propuesta de Copilot. Importa, valida, explica pertinencia y confianza con una cita, acepta y muestra las acciones pendientes y el PDF definitivo. |
| 3:15–4:00 | Ejecuta el flujo manual, muestra los nodos y abre Informes. Comprueba el número y la fecha del nuevo resumen. |

Ensaya con las pestañas preparadas. No muestres claves, configuración privada ni datos personales. Sin cortes, montajes ni diapositivas.

**Título** «D5 · Korayma Castillo · Agentes PREVERIX». Descripción sugerida para la publicación · Ruta B · https://github.com/uchilemorron/preverix-KoraymaCastillo Publica un solo video en Padlet o comparte un enlace accesible de YouTube no listado o Drive. Compruébalo en incógnito. La guía fija las 22:00 como límite.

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
