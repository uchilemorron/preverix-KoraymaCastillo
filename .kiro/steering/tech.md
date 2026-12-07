---
inclusion: always
---

# Tecnología

El stack está fijado por el reto (Documento 2, sección 3.1). No se proponen tecnologías distintas. Si una tarea parece necesitar otra tecnología, se resuelve con las de esta lista o se deja fuera.

## Stack obligatorio

| Capa | Tecnología |
|---|---|
| Aplicación web | PHP y MySQL; HTML, CSS y JavaScript sin frameworks |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON (`responseMimeType: application/json` y `responseSchema`) |
| Acceso del agente a los datos | Servidor MCP en Python, de solo lectura |
| Orquestación | n8n |
| Versiones y diagramas | GitHub; diagramas en Mermaid dentro de los archivos .md |

## Entorno local

- Servidor local: **Laragon**. La docente autorizó usar Laragon en lugar de XAMPP; cumple el mismo papel (Apache + PHP + MySQL).
- Apache: puerto **80**. URL local: `http://localhost/preverix-KoraymaCastillo/public/`
- MySQL: puerto **3306**, base de datos `preverix`.
- Carpeta del proyecto: `C:\laragon\www\preverix-KoraymaCastillo`
- PHP: la versión 8.x incluida en Laragon. Acceso a datos con PDO y sentencias preparadas.
- Python 3.11 o superior para el servidor MCP, en un entorno virtual `mcp/.venv`.
- n8n en local, puerto por defecto 5678. Los flujos se exportan como JSON a `n8n/flujos/`.

## Reglas técnicas

- Arquitectura MVC simple escrita a mano en PHP: controladores, repositorios, servicios y vistas. Sin framework.
- Toda escritura en la base de datos pasa por la aplicación PHP. n8n y el servidor MCP no escriben directamente en MySQL.
- El servidor MCP se conecta con un usuario MySQL `preverix_lector` que solo tiene permiso `SELECT`.
- El agente estratega se ejecuta en el flujo de n8n y lee los datos con el cliente MCP de n8n. La aplicación PHP no se conecta al servidor MCP.
- Las llamadas a Gemini se hacen desde n8n. La aplicación PHP invoca los flujos de n8n mediante webhooks y recibe el JSON de vuelta.
- Toda respuesta de Gemini se valida contra su esquema JSON antes de usarse. Si no valida, se registra el error y se ofrece reintento manual.
- PHP lee las credenciales de MySQL desde `app/config.php`, excluido por `.gitignore`. Solo se versiona `app/config.example.php`, sin valores reales. `config/Conexion.php` abre PDO y ejecuta `SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'`. `database/schema.sql` y `database/seed.sql` fijan el mismo modo al inicio (E2, E7).
- `.env` queda para n8n y el servidor MCP de días posteriores. Su plantilla `.env.example` se versiona sin valores reales.
- Codificación UTF-8 (`utf8mb4` en MySQL) para conservar tildes y títulos originales en inglés.
- Fechas en formato ISO 8601 (`AAAA-MM-DD`).

## Tecnologías prohibidas

- Frameworks de PHP: Laravel, Symfony, CodeIgniter, Slim u otros.
- Frameworks y librerías de interfaz: React, Vue, Angular, Svelte, Next.js, jQuery, Bootstrap, Tailwind.
- Backends distintos de PHP: Node.js/Express, Django, Flask, FastAPI (excepto el servidor MCP, que es Python sin framework web).
- Bases de datos distintas de MySQL: PostgreSQL, SQLite, MongoDB, Firebase, Supabase.
- Modelos de IA distintos de Gemini: OpenAI, Claude, modelos locales.
- Orquestadores o frameworks de agentes distintos de n8n: LangChain, LlamaIndex, CrewAI, AutoGen.
- Rastreadores web, scraping automático y APIs de redes sociales o de correo.
- ORM (Eloquent, Doctrine): se usa PDO.

## Dependencias de Composer permitidas

Solo estas dos. No se agregan otras sin decisión registrada en un ADR.

| Paquete | Uso | Tipo |
|---|---|---|
| `dompdf/dompdf` | Exportar a PDF el plan R01 y el expediente (componente Agente estratega) | `require` |
| `phpunit/phpunit` | Pruebas unitarias, de base de datos y de propiedades de validadores y repositorios (INV-1 a INV-8). Las pruebas de propiedades usan generadores propios con PHPUnit, sin bibliotecas adicionales. | `require-dev` |

## Dependencias de Python permitidas (servidor MCP)

| Paquete | Uso |
|---|---|
| `mcp` | SDK oficial para exponer herramientas MCP de solo lectura |
| `PyMySQL` | Conexión de solo lectura a MySQL |
| `python-dotenv` | Leer credenciales desde `.env` |