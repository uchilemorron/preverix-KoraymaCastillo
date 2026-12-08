"""E5 · Intenta un INSERT con el usuario del servidor MCP. Debe fallar por permisos (error 1142)."""
from servidor import conectar

try:
    with conectar() as conexion, conexion.cursor() as cursor:
        cursor.execute("SELECT CURRENT_USER() AS usuario")
        print("Conectado como:", cursor.fetchone()["usuario"])
        cursor.execute(
            "INSERT INTO fuente (tipo, referencia, codigo, es_simulada, autor, seccion, es_oficial_cliente, "
            "tipo_origen, fecha_consulta, texto_fuente) VALUES ('documento', 'DEMO', 'DEMO-F-MCP', 1, 'x', 'x', 0, "
            "'tercero', CURDATE(), 'x')"
        )
    print("ATENCIÓN: el INSERT se ejecutó. El usuario tiene permisos de escritura.")
except Exception as error:  # noqa: BLE001
    print("INSERT rechazado:", error)
