# Gobernanza de PREVERIX

**Alcance:** demostración con datos simulados de personas · Ruta B

## A. Finalidad y usuarios

El equipo comercial usa PREVERIX para preparar una investigación sobre Minera Las Bambas. Puede consultar qué se sabe de un cargo, de dónde salió el dato y qué falta verificar antes de plantear una solicitud de cotización de productos FRP. El plan R01 ordena esas verificaciones. La aplicación no contacta a nadie ni garantiza una venta.

## B. Datos personales

La demostración utiliza identidades simuladas para poder mostrar nombres, vínculos con cargos y antecedentes profesionales sin exponer a personas reales. Esta precaución también debe aplicarse a los textos que se pegan como fuentes y a los informes que se comparten.

Antes de incorporar datos reales, el equipo tendría que definir e informar la finalidad, obtener el consentimiento cuando corresponda o documentar otra base legal aplicable y recoger solo lo indispensable. También tendría que limitar los accesos, proteger los respaldos, fijar plazos de conservación y revisar qué información reciben los proveedores externos. El responsable debería ofrecer un canal para ejercer los derechos de acceso, rectificación, cancelación y oposición conforme a la [Ley N.º 29733](https://www.leyes.congreso.gob.pe/Documentos/Leyes/29733.pdf).

## C. Decisiones y uso responsable de la IA

El extractor propone afirmaciones. PHP comprueba el texto literal y aplica las reglas de evidencia y vigencia. MySQL exige una fuente válida. El auditor calcula los vacíos y n8n coordina la generación de un resumen. Si el resumen contradice el mapa, se revisan las celdas y sus fuentes.

En la Ruta B, Copilot consulta la base mediante MCP con permisos de lectura y propone seis acciones. La aplicación valida el plan. La persona revisa las citas y decide si lo acepta. Por ejemplo, puede rechazar una recomendación si la fuente acredita la existencia del cargo, pero deja dudas sobre quién lo ocupa. Esta revisión humana contribuye al uso responsable de la IA promovido por la [Ley N.º 31814](https://www.gob.pe/institucion/congreso-de-la-republica/normas-legales/4565760-31814).

## D. Matriz de riesgos

Las valoraciones son estimaciones cualitativas para la demostración.

| Riesgo | Probabilidad | Impacto | Control existente |
|---|---|---|---|
| El modelo inventa una cita | Media | Alto | El [verificador](../app/servicios/Verificador.php) busca el fragmento en la fuente. El [validador del plan](../app/servicios/ValidadorPlanR01.php) comprueba las referencias. |
| Un cargo antiguo aparece como actual | Media | Alto | Se conserva el historial y el auditor distingue la vigencia de la evidencia. |
| Una fuente contiene órdenes | Media | Alto | VR-6 descarta propuestas basadas en instrucciones detectadas. El código asigna el estado. |
| Se privilegian áreas con más información publicada | Media | Medio | El [auditor](../app/servicios/AuditorDia5.php) identifica las celdas sin respaldo y propone consultas para investigarlas. |
| Falla el proveedor de IA | Media | Medio | El [extractor](../app/servicios/Extractor.php) limita los intentos. El equipo puede cambiar de proveedor en la configuración. |

## E. Límites conocidos

Una cita fiel puede proceder de una fuente equivocada. Una orden puede pasar inadvertida si el extractor no la identifica. El mapa permite reconocer vacíos, pero no investiga por cuenta propia. La versión trabaja con un solo caso y requiere revisión humana antes de usar el plan. La demostración pública debe mantenerse separada de cualquier expediente real.
