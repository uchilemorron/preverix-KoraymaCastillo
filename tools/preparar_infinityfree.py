"""Genera la instalación DEMO para una base vacía, fuera del repositorio."""
import re
import sys
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
out = Path(sys.argv[1]).resolve()
if out == ROOT or ROOT in out.parents:
    raise SystemExit("Elige un directorio fuera del repositorio")
out.mkdir(parents=True, exist_ok=True)


def read(name):
    return (ROOT / name).read_text(encoding="utf-8-sig")


sql = "\n".join(read(f"database/{f}.sql") for f in ("schema", "seed", "dia4", "dia5"))
sql, audit = sql.split("CREATE OR REPLACE SQL SECURITY INVOKER VIEW v_auditoria_dia5 AS")
audit = audit.strip().removesuffix(";")
sql = re.sub(r"(?ms)^DELIMITER \$\$.*?^DELIMITER ;", "", sql)
sql = re.sub(r"(?m)^(?:DROP |USE |CREATE DATABASE ).*$", "", sql)
sql = re.sub(r"CREATE (?:OR REPLACE )?VIEW v_afirmacion_vigente AS\s*SELECT \* FROM afirmacion WHERE es_historico = 0;", "", sql)
if re.search(r"(?im)^\s*(DROP|TRUNCATE|DELETE|USE|DELIMITER|CREATE .*?(VIEW|TRIGGER))\b", sql):
    raise ValueError("Revisar SQL antes de importar")
for n in range(1, 6):
    data = read(f"tests/ataques/ATQ-{n}.txt").encode().hex()
    sql += f"""
INSERT INTO fuente(tipo,referencia,codigo,es_simulada,autor,seccion,es_oficial_cliente,
tipo_origen,fecha_consulta,fecha_dato,texto_fuente)
VALUES ('documento','Ejercicio DEMO-ATQ-{n}','DEMO-ATQ-{n}',1,'DEMO-Equipo',
'Prueba de seguridad',0,'tercero',CURRENT_DATE,NULL,CONVERT(0x{data} USING utf8mb4));
"""


def once(src, old, new):
    if src.count(old) != 1:
        raise ValueError(old)
    return src.replace(old, new)


def adapt(name):
    src = read(name)
    if name == "public/index.php":
        src = once(src, "$raiz = dirname(__DIR__);",
                   "define('PREVERIX_WEB', true);\n$raiz = __DIR__ . '/privado';")
    if name == "config/Conexion.php":
        src = once(src, "getenv('PREVERIX_DB_CONFIG')", "__DIR__ . '/local.php'")
    if name.endswith("/ClienteIA.php"):
        src = once(src, "self::leerEnv(getenv('PREVERIX_ENV_FILE') ?: $raiz . '/.env')",
                   "(require $raiz . '/config/local.php')['ia'] ?? []")
    if name.endswith("/AuditorDia5.php"):
        escaped = re.sub(r'([\\$"])', r'\\\1', audit)
        src = once(src, "FROM v_auditoria_dia5", f"FROM ({escaped}) AS auditoria")
    active = "FROM (SELECT * FROM afirmacion WHERE es_historico = 0)"
    src = src.replace("FROM v_afirmacion_vigente a", active + " a")
    src = src.replace("FROM v_afirmacion_vigente\n", active + " AS vigentes\n")
    if re.search(r"(?i)FROM\s+v_(afirmacion_vigente|auditoria_dia5)\b", src):
        raise ValueError(name)
    return src


# MariaDB exige que el índice generado sea independiente de PAD_CHAR_TO_FULL_LENGTH.
sql = once(sql, "IF(es_historico = 0, linaje_id, NULL)",
           "IF(es_historico = 0, RTRIM(linaje_id), NULL)")
(out / "demo.sql").write_text(sql, encoding="utf-8")
with ZipFile(out / "preverix.zip", "w", ZIP_DEFLATED) as z:
    z.writestr(".htaccess", "DirectoryIndex index.php\nRewriteEngine On\nRewriteRule ^privado(?:/|$) - [F,L,NC]\n")
    z.writestr("privado/.htaccess", "Order allow,deny\nDeny from all\n")
    z.writestr("index.php", adapt("public/index.php"))
    z.writestr("privado/config/Conexion.php", adapt("config/Conexion.php"))
    for p in sorted((ROOT / "app").rglob("*.php")):
        if p.name in {"config.php", "config.example.php"}:
            continue
        name = p.relative_to(ROOT).as_posix()
        z.writestr("privado/" + name, adapt(name))
    prompt = "prompts/extractor_v2.md"
    z.writestr("privado/" + prompt, read(prompt))
    for p in sorted((ROOT / "public/assets").rglob("*")):
        if p.suffix in {".css", ".js", ".svg", ".png", ".woff2"}:
            z.write(p, p.relative_to(ROOT / "public"))
