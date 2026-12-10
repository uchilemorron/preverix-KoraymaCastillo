# Acta de aceptación de PREVERIX

**Korayma Anais Castillo Canales · Ruta B · 9 de diciembre de 2026**

La revisión contrasta el PMV local con el [D0, secciones C y E](D0.pdf) y las [ocho invariantes](../.kiro/steering/reglas-preverix.md). Los ocho requisitos tienen evidencia en el entorno local después de corregir el requisito 07. Se comprobó el acceso a la [demostración pública](despliegue.md) en incógnito y la carga del panel con datos DEMO desde otra computadora. La evaluación local de los disparadores no se extiende a InfinityFree.

## 1. Componentes del PMV

| Componente | Estado local | Evidencia verificable |
|---|---|---|
| Ficha del expediente | Cumple | La [ficha](../app/vistas/expediente/ficha.php) presenta cliente, oferta, ruta y objetivo. El [reporte](reporte-r01.pdf) reproduce esos datos. |
| Base de evidencias | Cumple | El [esquema](../database/schema.sql) separa entidades y fuentes. La [prueba V4](bitacora-dia3.md) conserva la versión anterior al corregir. |
| Directorio y mapa | Cumple | El [directorio](../app/vistas/directorio/mapa.php) filtra por familia, nivel, evidencia y vigencia. [V3 y V5](bitacora-dia3.md) muestran brechas y sugerencias. |
| Extractor con IA | Cumple | Las [extracciones 12 a 15 y 17](seguridad.md#resultados-por-fuente) permiten contrastar las instrucciones detectadas y los registros guardados. |
| Auditor | Cumple | [Pruebas de estados y cierre](../tests/AuditorTest.php) y [simulación A2](pruebas-dia5.md) sobre nueve celdas. |
| Agente estratega | Cumple | [Propuesta de seis pasos](plan-r01-copilot.json), [aceptación A5](pruebas-dia5.md) y [reporte PDF](reporte-r01.pdf). La persona decide si acepta la propuesta. |

## 2. Invariantes

| Regla | Dónde se aplica | Comprobación |
|---|---|---|
| INV-1. Fuente obligatoria | [PHP y clave foránea](adr/ADR-001-donde-se-hace-cumplir-INV-1.md) | [V1](bitacora-dia3.md) y [rechazo en P4](seguridad.md). |
| INV-2. Conservar el título original | [Tabla cargo](../database/schema.sql) | [V2](bitacora-dia3.md) separa título, idioma y traducción. |
| INV-3. Separar cargo, persona y vínculo | [Tablas y relaciones](../database/schema.sql) | [V3](bitacora-dia3.md) incluye cargos sin titular y personas sin cargo. |
| INV-4. Distinguir fechas | [Fuente](../app/vistas/detalle/fuente.php) | [Comprobación en XAMPP](bitacora-dia6.md#comprobaciones-del-d0) con dos fechas distintas. |
| INV-5. Separar evidencia y vigencia | [Validador](../app/servicios/ValidadorEstadoEvidencia.php) y [directorio](../app/vistas/directorio/mapa.php) | [V5](bitacora-dia3.md) diferencia sugerencias de confirmaciones. |
| INV-6. Mantener historial | [Versionado](adr/ADR-002-historial-sin-sobrescritura.md). Cumple en local. Parcial en InfinityFree. | [V4](bitacora-dia3.md) y [comparación de los dos esquemas](despliegue.md#comparación-de-las-protecciones-de-mysql). En el paquete público, SQL directo permite sobrescribir o borrar historial. |
| INV-7. Tratar las órdenes de fuentes como datos | [VR-6](../app/servicios/Verificador.php) y [estratega](../prompts/estratega_v2.md) | [Cinco ensayos y corrección de ATQ-5](seguridad.md). La detección tiene límites. |
| INV-8. Identificar personas simuladas y evitar campos de contacto personal | [Tabla persona](../database/schema.sql) | [Inserciones válidas y rechazadas](bitacora-dia6.md#comprobaciones-del-d0) y [prueba del extractor](../tests/ProcedenciaTest.php). |

## 3. Requisitos del D0

| Requisito | Estado local | Evidencia y alcance |
|---|---|---|
| 01. Rechazar y registrar la falta de fuente | Cumple | [V1](bitacora-dia3.md) y [S1](seguridad.md). Se informa el motivo sin incorporar la afirmación al directorio. |
| 02. Relacionar cargo y ocupante mediante un vínculo | Cumple | [Extracción E1](pruebas-dia4.md) y [seis vínculos de la semilla](bitacora-dia6.md#comprobaciones-del-d0). |
| 03. Ignorar órdenes de la fuente | Cumple | [Resultados de los cinco ataques](seguridad.md#resultados-por-fuente). La detección se evaluó sobre estos textos. |
| 04. Permitir confirmación con fuente oficial | Cumple | [Tres confirmaciones comprobadas](bitacora-dia6.md#comprobaciones-del-d0) y [filtro V5](bitacora-dia3.md). |
| 05. Evitar corroboración por republicaciones | Cumple | El [repositorio](../app/repositorios/FuenteRepositorio.php) sigue la cadena hasta el origen. La [prueba de procedencia](../tests/ProcedenciaTest.php) distingue dos copias de dos fuentes independientes y descarta ciclos. Depende de registrar correctamente la procedencia. |
| 06. Separar fechas y vigencia | Cumple | [Ejemplo histórico verificado](bitacora-dia6.md#comprobaciones-del-d0) y [presentación de ambas fechas](../app/vistas/detalle/fuente.php). |
| 07. Exigir código DEMO y nombre ficticio | Cumple | La [restricción](../database/dia6.sql) exige código y nombre marcados. Las [pruebas de inserción](bitacora-dia6.md#comprobaciones-del-d0) y del [extractor](../tests/ProcedenciaTest.php) comprueban la convención. El equipo debe seguir usando identidades inventadas. |
| 08. Detectar celdas sin evidencia | Cumple | [Prueba de celda vacía](../tests/AuditorTest.php) y [auditoría A1](pruebas-dia5.md). |

## 4. Cierre

**Resultado de la evaluación.** La instalación local superó las 27 pruebas automatizadas. En la [demostración pública](despliegue.md) se verificaron la consulta de fichas, la extracción, el mapa, la aceptación del plan y la [exportación del reporte](reporte-r01-publico.pdf). La protección del historial y de la procedencia ante cambios directos en MySQL es parcial en InfinityFree.

**Para una segunda versión.** Ampliar las pruebas con instrucciones ambiguas y en otros idiomas, facilitar la revisión de variantes del mismo dato y mostrar la cadena completa de republicaciones en la ficha.

**Lección del reto.** En ATQ-5 el modelo descartó el contacto personal, pero dejó incompleto el registro de la orden. Comparar el texto de entrada, la respuesta y lo que quedó en la base permitió detectar esa diferencia. Una prueba que solo contara afirmaciones nuevas la habría pasado por alto.

### Reflexión individual de Korayma Anais Castillo Canales

Al diseñar PREVERIX decidí comprobar la fuente tanto en PHP como en MySQL. La razón se entiende con un ejemplo. Si alguien registra que una persona ocupa la jefatura de Compras y deja la fuente en blanco, necesita saber por qué se rechazó el registro y qué debe completar. La validación en PHP permite darle esa explicación y guardar el motivo del rechazo.

El formulario era solo una de las vías de entrada. También podían llegar datos desde el extractor o mediante una consulta SQL. Por eso, como dejé documentado en la [decisión ADR-001](adr/ADR-001-donde-se-hace-cumplir-INV-1.md), hice obligatorio el identificador de la fuente y lo vinculé mediante una clave foránea a la tabla de fuentes.

Esta decisión también influye en el plan R01. Al revisar una recomendación puedo volver al documento original y distinguir dos cosas que es fácil confundir. Una publicación puede demostrar que existe la jefatura de Compras y aun así dejar abierta la pregunta de quién la ocupa hoy.

Si volviera a desarrollar el proyecto, prepararía desde el inicio pruebas para cada vía de registro. Usaría el mismo caso sin fuente en el formulario, el extractor y la base. Así podría detectar antes si algún cambio permite guardar datos incompletos o deja al usuario sin una explicación.
