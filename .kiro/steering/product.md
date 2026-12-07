---
inclusion: always
---

# Producto: PREVERIX (PMV)

## Qué es PREVERIX

Lema: «Mejor prever que corregir». Trabaja con cinco verbos: descubrir, verificar, auditar, orientar y actuar.

PREVERIX es una aplicación web que ayuda a un proveedor a conocer la organización de un cliente objetivo antes de intentar venderle. Registra cargos, personas, vínculos, afirmaciones y fuentes por separado; muestra qué está respaldado por evidencia y qué no; detecta los vacíos de la investigación y propone un plan de acción para conseguir la primera solicitud de cotización (RFQ) por una vía oficial.

PREVERIX no contacta a la empresa, no envía mensajes y no inventa datos: todo hecho registrado tiene una fuente.

## Problema que resuelve

Un proveedor puede tener productos útiles para una minera, pero no saber con qué área comunicarse ni cómo iniciar una relación comercial.

## Usuario

El responsable comercial de una empresa que ofrece productos de plástico reforzado con fibra de vidrio (FRP / PRFV) y quiere ingresar a Minera Las Bambas (Perú).

## Caso de trabajo (ficha del expediente, sección B del D0)

| Campo | Valor o decisión |
|---|---|
| Sector | Minería |
| Cliente objetivo | Minera Las Bambas (Perú): corporativo y operaciones |
| País | Perú (E3) |
| Oferta | Productos FRP / PRFV: rejillas, plataformas y tuberías |
| Relación actual | El proveedor nunca le ha vendido |
| Áreas de interés | Logística, compras, abastecimiento, contratos, materiales y almacenes |
| Ruta | R00: Conocer la organización. Luego R01: Conseguir mi primera cotización |
| Hitos | R00: cargo o canal pertinente identificado. R01: primera RFQ recibida por vía oficial |
| Idiomas | Español e inglés |
| Profundidad | Estándar |
| Modo | Desde cero (el expediente empieza sin registros) |
| Reporte | PDF |

## Criterio de éxito

- R00 se logra cuando se identifica un cargo o canal adecuado con evidencia.
- R01 se logra cuando se recibe una primera solicitud de cotización por un medio oficial.
- Encontrar nombres, enviar mensajes o registrarse como proveedor no equivale a haber conseguido una cotización, y recibirla tampoco garantiza una venta. El producto no debe presentar ninguno de esos hechos como éxito de R01.

## Los seis componentes del PMV (alcance único)

| N.º | Componente | Versión mínima |
|---|---|---|
| 1 | Ficha del expediente | Registrar cliente, oferta, ruta y objetivo; permitir su consulta |
| 2 | Base de evidencias | Guardar cargos, personas, vínculos, afirmaciones y fuentes por separado |
| 3 | Directorio y mapa | Mostrar cargos, áreas, estado de evidencia y vigencia |
| 4 | Extractor con IA | Procesar texto fuente y devolver afirmaciones en JSON |
| 5 | Auditor | Comparar la matriz con los registros y mostrar vacíos |
| 6 | Agente estratega | Proponer acciones R01 basadas en evidencia y exportar un PDF |

## Fuera del alcance (sección C del D0)

| Componente | Queda fuera | Razón |
|---|---|---|
| Ficha del expediente | Múltiples clientes | Se trabaja un solo caso |
| Base de evidencias | Importación masiva | No forma parte del reto |
| Directorio y mapa | Mapa geográfico interactivo | No es necesario para validar el PMV |
| Extractor con IA | Rastreo automático de internet | Está fuera del reto |
| Auditor | Investigación automática de los vacíos | Excede el alcance |
| Agente estratega | Enviar mensajes | El reto prohíbe contactar a la empresa |

Tampoco forman parte del PMV: búsqueda automática masiva en internet, extracción de datos de redes sociales, generación de correos, envío automático de mensajes, cuentas de varios clientes, pagos, inicio de sesión con varios roles y aplicaciones móviles. No se escriben requisitos, diseños ni tareas sobre estos temas.

## Matriz de investigación del caso (sección F del D0)

A = aplica; alta, media y baja indican el orden de investigación. Son propuestas de búsqueda, no cargos confirmados.

| Familia funcional | Gerencia | Jefatura / superintendencia | Profesional |
|---|---|---|---|
| Compras de bienes | A / Media | A / Alta (1) | A / Alta (2) |
| Contratos | A / Baja | A / Media | A / Media |
| Materiales y almacenes | A / Baja | A / Alta (3) | A / Media |

Celdas críticas, en orden: (1) Compras / jefatura, (2) Compras / profesional, (3) Materiales / jefatura.

## Decisiones del D0 que el producto respeta (sección D)

1. Hasta tres fuentes oficiales por celda en la primera revisión.
2. Si difieren dos títulos oficiales, se conservan ambos con el estado «Pendiente o en conflicto» hasta aclararlo.
3. Los cargos sin autoridad de compra confirmada se priorizan por función comercial, sin atribuirles autoridad.
4. Una evidencia se revisa antes de usarla en el plan R01; si no se confirma, su vigencia queda pendiente.
5. Si falla la extracción JSON, se registra el error y se permite un reintento manual.
6. Una celda investigada sin resultados se registra como vacío (con su búsqueda), no como inexistente.
7. Toda acción R01 lleva canal, objetivo, estado y la evidencia que la respalda.
8. R00 puede cerrarse de forma parcial si existe un cargo o canal pertinente respaldado; los vacíos restantes se declaran.
