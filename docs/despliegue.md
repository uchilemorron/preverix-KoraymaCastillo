# Despliegue de PREVERIX

La demostración usa [InfinityFree](https://preverix-castillo.infinityfreeapp.com/) con PHP y MySQL en una cuenta independiente. Laragon conserva la instalación completa. MCP y n8n se ejecutan localmente. La demostración solo admite datos simulados.

## Instalación reproducible

1. Desde la raíz, ejecutar `python tools/preparar_infinityfree.py "$HOME/preverix-hosting"` en PowerShell. Usar Python 3.9 o superior.
2. Crear una base vacía en el panel e importar `demo.sql` una sola vez con phpMyAdmin y UTF-8. El archivo reúne el esquema, la semilla, las ampliaciones y los cinco textos de prueba. No cargarlo en la carpeta web.
3. Extraer `preverix.zip` en `htdocs`. Verificar que el acceso directo a `privado/prompts/extractor_v2.md` devuelve 403 antes de introducir credenciales.
4. Crear únicamente en el servidor `privado/config/local.php`. El archivo debe rechazar el acceso si no está definida la constante `PREVERIX_WEB` y devolver un arreglo con `host`, `port`, `database`, `user`, `password` e `ia`. Usar la cuenta MySQL del alojamiento, nunca root. Para Groq, el arreglo interno admite `PROVEEDOR_IA`, `GROQ_MODEL` y `GROQ_API_KEY`. Mantener las claves fuera del ZIP, Git, capturas y videos.
5. Abrir por HTTPS en incógnito y desde otro equipo. Verificar ficha, extractor, auditoría, mapa, aceptación del plan R01 y salida PDF. Revisar el consumo del proveedor y retirar la clave al terminar la demostración.

## Compatibilidad y comprobaciones

El plan gratuito limita las vistas y los disparadores. El generador incorpora las consultas de las vistas en PHP y conserva las claves foráneas y los índices únicos. Las validaciones de la aplicación siguen activas. Una escritura directa en MySQL puede eludir controles de historial y procedencia que Laragon refuerza con disparadores. Para comprobar esas garantías se usa el esquema original.

La primera importación se detuvo con el error 1901. La expresión de la columna generada ahora aplica `RTRIM` al UUID para independizar el índice del relleno de espacios de MariaDB. Se retomó desde `afirmacion`, sin borrar tablas. phpMyAdmin confirmó las 53 consultas restantes.

El paquete se extrajo en el alojamiento y se comprobó el bloqueo HTTP 403 del directorio privado. La conexión PHP funciona con la cuenta del alojamiento. Las solicitudes directas a los dos archivos de configuración devolvieron 403 en incógnito. La configuración de Groq se carga desde un segundo archivo protegido en el mismo directorio. Cualquier visitante puede consumir cuota mediante el extractor y modificar la base compartida.

## Prueba del 9 de diciembre de 2026

Se abrió la portada por HTTPS en incógnito y se consultaron el directorio, una ficha y el mapa. La extracción 1 de DEMO-F-A con Groq aceptó tres afirmaciones y descartó dos. Se validó e importó el [plan del Día 5](plan-r01-copilot.json). El [reporte en línea](https://preverix-castillo.infinityfreeapp.com/?r=reporte) mostró el plan 1. El [PDF exportado](reporte-r01-publico.pdf) contiene el mapa, ocho vacíos y seis pasos en una página.

También se abrió la dirección pública desde una segunda computadora. El panel mostró una organización, un expediente, 12 cargos, 10 personas, 10 vínculos, 14 fuentes, 28 afirmaciones, 9 celdas, 12 acciones y ningún rechazo. Estos conteos corresponden al momento de la comprobación y pueden variar con el uso de la demostración.

## Comparación de las protecciones de MySQL

Se importaron dos bases en una instancia temporal de MariaDB 10.4.32 sin red. Una recibió el esquema completo y la otra el SQL generado para InfinityFree. Se ejecutó cada operación con acceso directo de escritura dentro de una transacción que se revirtió. Ninguna prueba modificó la web pública. Los resultados describen los esquemas y no demuestran que un visitante pueda realizar esas operaciones desde la interfaz.

| Operación | Esquema completo | Paquete InfinityFree |
|---|---|---|
| Sobrescribir el valor histórico de la afirmación 23 | Rechazada | Permitida |
| Borrar una afirmación de prueba sin dependencias | Rechazada | Permitida |
| Cambiar a oficial el origen de la fuente 5 ya utilizada | Rechazada | Permitida |
| Insertar una confirmación del cliente con una fuente de tercero | Rechazada | Permitida |
| Usar un identificador de fuente inexistente | Rechazada | Rechazada |
| Reactivar la versión 23 mientras la 24 sigue vigente | Rechazada | Rechazada |
| Insertar una versión cero | Rechazada | Rechazada |
| Archivar la versión vigente 24 | Permitida | Permitida |

El índice único conserva una sola versión activa por linaje. No impide borrar o sobrescribir el historial. Para comprobar la protección completa de INV-6 y la procedencia ante escrituras SQL directas se requiere la instalación con disparadores. La demostración pública ofrece protección parcial en esos casos.
