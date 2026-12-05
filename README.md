# PREVERIX · Especificación del PMV

- Equipo: preverix-KoraymaCastillo
- Integrante: Castillo Canales Korayma Anais (GitHub: uchilemorron)
- Curso: Inteligencia Artificial (ISES240605) · Escuela Profesional de Ingeniería de Sistemas · Universidad Nacional de Cañete · VI ciclo · 2026-II
- Docente: Dra. Amanda Durán Carhuamaca
- Entrega: Reto PREVERIX · Día 2 · Especificar y diseñar

## Resumen del PMV

1. PREVERIX ayuda al responsable comercial de un proveedor de productos FRP (rejillas, plataformas y tuberías) a conocer la organización de Minera Las Bambas, a la que nunca le ha vendido.
2. Registra cargos, personas simuladas (DEMO-), vínculos, afirmaciones y fuentes por separado; ningún dato se guarda sin fuente.
3. Un extractor con IA convierte el texto de fuentes oficiales en afirmaciones JSON que una persona revisa antes de guardarlas.
4. Un auditor compara la matriz de investigación (compras de bienes, contratos, materiales y almacenes) con la evidencia y declara los vacíos.
5. Un agente estratega propone el plan R01 para recibir una primera solicitud de cotización por vía oficial y lo exporta en PDF, sin contactar a la empresa.

## Stack

| Capa | Tecnología |
|---|---|
| Aplicación web | PHP y MySQL sobre Laragon (autorizado en lugar de XAMPP); HTML, CSS y JavaScript sin frameworks |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON |
| Acceso del agente a los datos | Servidor MCP en Python, de solo lectura |
| Orquestación | n8n |
| Versiones y diagramas | GitHub; diagramas en Mermaid |

Entorno local: Apache en el puerto 80, MySQL en el puerto 3306, carpeta `C:\laragon\www\preverix-KoraymaCastillo`.

## Documentos del repositorio

Steering de Kiro:

- [product.md](.kiro/steering/product.md): qué es PREVERIX, usuario, seis componentes y fuera de alcance
- [tech.md](.kiro/steering/tech.md): stack, entorno, tecnologías prohibidas y dependencias permitidas
- [structure.md](.kiro/steering/structure.md): carpetas y convenciones de nombres
- [reglas-preverix.md](.kiro/steering/reglas-preverix.md): seis reglas, regla de datos, estados e invariantes INV-1 a INV-8

Especificación (Kiro):

- [requirements.md](.kiro/specs/preverix-pmv/requirements.md): requisitos con criterios EARS
- [design.md](.kiro/specs/preverix-pmv/design.md): C4, modelo de datos, contratos de IA y pantallas
- [tasks.md](.kiro/specs/preverix-pmv/tasks.md): tareas de implementación para el Día 3

Documentación:

- [D0.pdf](docs/D0.pdf): documento base del Día 1
- [validacion.md](docs/validacion.md): trazabilidad del D0 y de los invariantes, correcciones a Kiro y registro de uso de IA
- [ADR-001](docs/adr/ADR-001-donde-se-hace-cumplir-INV-1.md): dónde se hace cumplir INV-1
- [ADR-002](docs/adr/ADR-002-historial-sin-sobrescritura.md): historial sin sobrescritura (INV-6)

## Seguridad

El repositorio no contiene claves de API. El archivo `.env` está excluido en [.gitignore](.gitignore).
