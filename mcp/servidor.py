"""PREVERIX · Servidor MCP de solo lectura (Documento 4 §5).

Dos herramientas para los agentes del Día 5:
  - buscar_cargos(familia, nivel, solo_sin_titular)
  - ver_afirmaciones(codigo)

Se conecta con el usuario propio preverix_lector, que solo tiene permiso de SELECT.
Las credenciales se leen del archivo .env de la raíz del proyecto (no se sube a Git).
"""

from __future__ import annotations

import os
from datetime import date
from pathlib import Path

import pymysql
from dotenv import load_dotenv
from mcp.server.fastmcp import FastMCP

RAIZ = Path(__file__).resolve().parent.parent
load_dotenv(RAIZ / ".env")

FAMILIAS = {"compras_bienes", "contratos", "materiales_almacenes"}
NIVELES = {"gerencia", "jefatura_superintendencia", "profesional"}

mcp = FastMCP("preverix")


def conectar() -> pymysql.connections.Connection:
    return pymysql.connect(
        host=os.getenv("MCP_DB_HOST", "127.0.0.1"),
        port=int(os.getenv("MCP_DB_PORT", "3306")),
        user=os.getenv("MCP_DB_USER", "preverix_lector"),
        password=os.getenv("MCP_DB_PASSWORD", ""),
        database=os.getenv("MCP_DB_NAME", "preverix"),
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
        autocommit=True,
    )


def consultar(sql: str, parametros: tuple = ()) -> list[dict]:
    """Solo SELECT con parámetros; nunca se concatena lo que llega del cliente."""
    with conectar() as conexion, conexion.cursor() as cursor:
        cursor.execute(sql, parametros)
        filas = cursor.fetchall()
    return [{k: (v.isoformat() if isinstance(v, date) else v) for k, v in fila.items()} for fila in filas]


def normalizar(valor: str | None, permitidos: set[str]) -> str | None:
    if not valor:
        return None
    clave = valor.strip().lower().replace(" ", "_").replace("/", "_")
    clave = {"compras": "compras_bienes", "materiales": "materiales_almacenes", "almacenes": "materiales_almacenes",
             "jefatura": "jefatura_superintendencia", "superintendencia": "jefatura_superintendencia"}.get(clave, clave)
    if clave not in permitidos:
        raise ValueError(f"Valor no permitido: {valor}. Usa uno de: {', '.join(sorted(permitidos))}.")
    return clave


@mcp.tool()
def buscar_cargos(familia: str | None = None, nivel: str | None = None, solo_sin_titular: bool = False) -> list[dict]:
    """Busca cargos de la organización.

    familia: compras_bienes, contratos o materiales_almacenes (opcional).
    nivel: gerencia, jefatura_superintendencia o profesional (opcional).
    solo_sin_titular: true para devolver solo los cargos sin ninguna persona vinculada.
    Devuelve código, título original, idioma, traducción, familia, nivel, titulares y el estado de evidencia del título.
    """
    familia = normalizar(familia, FAMILIAS)
    nivel = normalizar(nivel, NIVELES)
    sql = """
        SELECT c.codigo, c.titulo_original, c.idioma_titulo, c.titulo_traducido,
               c.familia_funcional, c.nivel, c.area,
               (SELECT GROUP_CONCAT(p.nombre ORDER BY p.nombre SEPARATOR ' · ')
                  FROM vinculo v JOIN persona p ON p.id = v.persona_id
                 WHERE v.cargo_id = c.id) AS titulares,
               (SELECT GROUP_CONCAT(DISTINCT a.estado_evidencia SEPARATOR ', ')
                  FROM v_afirmacion_vigente a
                 WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id
                   AND a.atributo IN ('titulo', 'titulo_original')) AS estado_titulo
          FROM cargo c
         WHERE (%s IS NULL OR c.familia_funcional = %s)
           AND (%s IS NULL OR c.nivel = %s)
           AND (%s = 0 OR NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id))
         ORDER BY c.familia_funcional, c.nivel, c.codigo
    """
    filas = consultar(sql, (familia, familia, nivel, nivel, 1 if solo_sin_titular else 0))
    for fila in filas:
        fila["titulares"] = fila["titulares"] or "Sin titular"
        fila["estado_titulo"] = fila["estado_titulo"] or "sin afirmación de título"
    return filas


@mcp.tool()
def ver_afirmaciones(codigo: str) -> dict:
    """Devuelve las afirmaciones vigentes de un cargo o una persona por su código (por ejemplo DEMO-C03 o DEMO-001),
    con estado de evidencia, vigencia, fuente, fecha del dato y fecha de consulta."""
    codigo = codigo.strip()
    cargo = consultar("SELECT id, codigo, titulo_original AS nombre FROM cargo WHERE codigo = %s", (codigo,))
    persona = [] if cargo else consultar("SELECT id, codigo, nombre FROM persona WHERE codigo = %s", (codigo,))
    if not cargo and not persona:
        return {"codigo": codigo, "error": "No existe un cargo ni una persona con ese código."}

    tipo = "cargo" if cargo else "persona"
    sujeto = (cargo or persona)[0]
    sql = """
        SELECT a.atributo, a.valor, a.idioma_valor, a.traduccion_es, a.texto_literal,
               a.estado_evidencia, a.estado_vigencia, a.version,
               COALESCE(f.codigo, 'oficial') AS fuente_codigo, f.referencia AS fuente_referencia,
               f.fecha_dato, f.fecha_consulta
          FROM v_afirmacion_vigente a
          JOIN fuente f ON f.id = a.fuente_id
         WHERE (a.sujeto_tipo = %s AND a.sujeto_id = %s)
            OR (a.sujeto_tipo = 'vinculo' AND a.sujeto_id IN (
                   SELECT v.id FROM vinculo v WHERE (%s = 'cargo' AND v.cargo_id = %s) OR (%s = 'persona' AND v.persona_id = %s)))
         ORDER BY a.atributo, a.id
    """
    afirmaciones = consultar(sql, (tipo, sujeto["id"], tipo, sujeto["id"], tipo, sujeto["id"]))
    return {"tipo": tipo, "codigo": sujeto["codigo"], "nombre": sujeto["nombre"], "afirmaciones": afirmaciones}


if __name__ == "__main__":
    mcp.run()
