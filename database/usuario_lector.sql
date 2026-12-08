-- PREVERIX · Día 4 · Usuario propio del servidor MCP, solo con SELECT (Documento 4 §5, R-20.1).
-- Ejecutar una vez como root en phpMyAdmin (pestaña SQL).
-- Antes de ejecutarlo, cambia la contraseña de ejemplo y escribe la misma en MCP_DB_PASSWORD del archivo .env (que no se sube a Git).
DROP USER IF EXISTS 'preverix_lector'@'localhost';
CREATE USER 'preverix_lector'@'localhost' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';
GRANT SELECT ON preverix.* TO 'preverix_lector'@'localhost';
FLUSH PRIVILEGES;

-- Comprobación: debe mostrar solo «GRANT SELECT ON `preverix`.*».
SHOW GRANTS FOR 'preverix_lector'@'localhost';
