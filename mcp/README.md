# Servidor MCP de PREVERIX (solo lectura)

Expone la base `preverix` a los agentes del Día 5 con dos herramientas:

| Herramienta | Recibe | Devuelve |
|---|---|---|
| `buscar_cargos` | `familia` (compras_bienes, contratos, materiales_almacenes), `nivel` (gerencia, jefatura_superintendencia, profesional) y `solo_sin_titular` | Cargos con código, título original, idioma, traducción, titulares y estado del título |
| `ver_afirmaciones` | `codigo` de un cargo o una persona (por ejemplo DEMO-C03) | Afirmaciones vigentes con estado, vigencia, fuente, fecha del dato y fecha de consulta |

Se conecta con el usuario **`preverix_lector`**, que solo tiene permiso de `SELECT`. Nunca se usa `root`.

## Instalación (Windows, una sola vez)

1. Crear el usuario: en phpMyAdmin (pestaña SQL), abrir `database/usuario_lector.sql`, cambiar `CAMBIA_ESTA_CLAVE` por una contraseña propia y ejecutarlo.
2. En la raíz del proyecto, copiar `.env.example` como `.env` y escribir esa contraseña en `MCP_DB_PASSWORD`. El `.env` no se sube a Git.
3. En la terminal de VS Code, dentro de la carpeta del proyecto:

```
python -m pip install -r mcp/requirements.txt
```

## Cliente: Visual Studio Code

Crear el archivo `.vscode/mcp.json` en la raíz del proyecto (la carpeta `.vscode/` está en `.gitignore`):

```json
{
  "servers": {
    "preverix": {
      "type": "stdio",
      "command": "python",
      "args": ["${workspaceFolder}/mcp/servidor.py"]
    }
  }
}
```

Abrir el archivo y pulsar **Start** sobre `"preverix"`. En el chat de Copilot, en modo **Agent**, las herramientas aparecen en el botón de herramientas.

## Prueba E5

1. En el chat: «¿Qué cargos de la familia contratos no tienen titular? Usa la herramienta buscar_cargos.» Se ve la llamada a `buscar_cargos` con `familia = contratos` y `solo_sin_titular = true`.
2. En la terminal: `python mcp/probar_insert.py`. Debe responder `INSERT rechazado: (1142, "INSERT command denied to user 'preverix_lector'@'localhost' …")`.

## Día 5
Importar `database/dia5.sql` y reiniciar el servidor en VS Code. Se exponen `ver_vacios()` (auditor determinista) y `ver_expediente()` (ficha, seis acciones base y evidencias oficiales) además de las dos herramientas del Día 4. Las citas son `AF-id` o `DEMO-AF-id`. Se conserva el usuario `preverix_lector` con SELECT únicamente; `python mcp/probar_insert.py` debe seguir rechazando INSERT.
