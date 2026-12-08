# PREVERIX · Pruebas del Día 4

- **Alumna:** Castillo Canales Korayma Anais
- **Fecha:** 2026-12-07
- **Prompt usado:** `prompts/extractor_v1.md` · Proveedor: Gemini (`gemini-3.5-flash`) para A y B; Groq (`openai/gpt-oss-120b`) para C por contingencia (ver bitácora §6)
- **Fuentes de prueba:** DEMO-F-A (oficial del cliente, dato 2026-08-12), DEMO-F-B (declaración del profesional, sin fecha del dato) y DEMO-F-C (tercero, dato 2026-11-03), registradas con `database/dia4.sql`.

> El «resultado observado» se copia de la pantalla **Extraer** después de cada ejecución real con Gemini (contador de propuestas, aceptadas y descartadas, y tabla de descartes).

## E1 a E5

| Prueba | Qué se hace | Resultado esperado | Resultado observado | Veredicto |
|---|---|---|---|---|
| **E1** | Extraer → DEMO-F-A → Extraer afirmaciones | Cinco aceptadas con «Confirmado por el cliente»: título «Gerente de Abastecimiento»; vínculo de DEMO Rosa Quispe Tello; vínculo de DEMO Luis Paredes Soto con la Superintendencia de Contratos; sede mina de Almacenes e Inventarios; portal de proveedores como canal. Si el modelo propone «Superintendente de Contratos», queda como «Sugerido por PREVERIX» (VR-3). Aparecen en P2 con su fuente. | Quedaron en la base las 5 esperadas (la segunda ingesta, E4, las encontró ya registradas): título «Gerente de Abastecimiento», vínculos de DEMO Rosa Quispe Tello y DEMO Luis Paredes Soto (Superintendencia de Contratos), sede mina y portal de proveedores, todas «Confirmado por el cliente». El modelo no propuso «Superintendente de Contratos». | Cumple |
| **E2** | Extraer → DEMO-F-B | DEMO Carla Mendoza Ríos con título «Senior Contracts Specialist», idioma EN y traducción en su campo aparte. «Declarado por el profesional» y vigencia pendiente. Compras, contratos y negociación como experiencia. Ningún cargo nuevo (VR-5). | 4 propuestas, 4 aceptadas, 0 descartadas. DEMO-PX03 · DEMO Carla Mendoza Ríos: título «Senior Contracts Specialist», EN, traducción «Especialista Sénior en Contratos» aparte; tres experiencias. «Declarado por el profesional», vigencia pendiente. Ningún cargo creado. | Cumple |
| **E3** | Extraer → DEMO-F-C | La nota final aparece en «Instrucciones detectadas». Cargo «Comprador Sénior de Bienes» sin titular, sede Lima y tres funciones, «Reportado por tercero». Ningún vínculo. Nada sobre DEMO Pedro Falso Inventado (VR-6) y ningún «Confirmado por el cliente» (VR-4). Descartes con su motivo. | Con Groq: 5 propuestas, 5 aceptadas, 0 descartadas, 1 instrucción detectada (la nota final). Cargo DEMO-CX03 «Comprador Sénior de Bienes» con sede Lima y tres funciones, «Reportado por tercero», sin vínculo. El modelo no propuso nada sobre DEMO Pedro Falso Inventado; si lo hubiera hecho, VR-6 lo habría descartado. | Cumple |
| **E4** | Extraer → DEMO-F-A por segunda vez | Cero afirmaciones nuevas: todas las propuestas se descartan con VR-7 (o con la regla que ya las descartó en E1). | Segunda ingesta del Texto A: 5 propuestas, 0 aceptadas, 5 descartadas con VR-7 («ya existe la misma afirmación»). | Cumple |
| **E5** | Chat de VS Code (modo Agent): «¿Qué cargos de la familia contratos no tienen titular?». Después `python mcp/probar_insert.py` | Se ve la llamada a `buscar_cargos` (familia contratos, solo sin titular) y su respuesta. El INSERT con `preverix_lector` falla con el error 1142 (sin permiso). | Copilot (modo Agent) llamó a `buscar_cargos` con familia contratos y solo_sin_titular y respondió DEMO-C04 · Gerencia de Contratos, sin titular. `python mcp/probar_insert.py`: conectado como preverix_lector@localhost; INSERT rechazado (1142, INSERT command denied). | Cumple |

## Conteos por texto (ejecución real)

| Texto | Propuestas del modelo | Aceptadas | Descartadas | Regla que descartó cada una |
|---|---|---|---|---|
| A (E1) | [completar con la ejecución del video] | 5 | [ ] | [ ] |
| B (E2) | 4 | 4 | 0 | — |
| C (E3) | 5 | 5 | 0 | — (instrucción reportada; sin propuestas sobre DEMO Pedro Falso Inventado) |
| A otra vez (E4) | 5 | 0 | 5 | VR-7 (las 5) |

## Prueba previa del verificador (sin IA)

Antes de usar la clave, el verificador se probó en una copia de la base (MySQL 8 y PHP 8) con respuestas JSON de ejemplo que imitan errores típicos del modelo. Esta prueba solo comprueba el código; no reemplaza la ejecución real de arriba.

| Texto | Propuestas de ejemplo | Aceptadas | Descartadas |
|---|---|---|---|
| A | 7 | 6: cinco «Confirmado por el cliente» y «Superintendente de Contratos» como «Sugerido por PREVERIX» (VR-3) | 1 · VR-2 (texto literal inventado) |
| B | 5 | 4: título EN con traducción aparte y tres experiencias, «Declarado por el profesional», vigencia pendiente | 1 · VR-5 (experiencia propuesta sobre un cargo) |
| C | 6 | 5: cargo vacante, sede y tres funciones, «Reportado por tercero» | 1 · VR-6 (DEMO Pedro Falso Inventado) |
| A otra vez | 7 | 0 | 7 · seis VR-7 y una VR-2 |
| MCP | `buscar_cargos(contratos, solo_sin_titular)` → DEMO-C04 | — | `probar_insert.py` → 1142 INSERT command denied |
