-- PREVERIX Día 5. Importar una sola vez después de dia4.sql, sin reinstalar la base actual.
USE preverix;
SET NAMES utf8mb4;
CREATE TABLE plan_r01 (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 propuesta JSON NOT NULL,
 huella CHAR(64) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE accion ADD COLUMN plan_r01_id BIGINT UNSIGNED NULL,
 ADD COLUMN confianza_evidencia ENUM('confirmado_cliente','declarado_profesional','corroborado_independiente','reportado_tercero','sugerido_preverix','pendiente_conflicto','validado_usuario') NULL,
 ADD COLUMN es_verificacion TINYINT NOT NULL DEFAULT 0,
 ADD COLUMN simulado TINYINT NOT NULL DEFAULT 1,
 ADD CONSTRAINT fk_accion_plan_r01 FOREIGN KEY (plan_r01_id) REFERENCES plan_r01(id);
CREATE TABLE informe_auditoria (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 resumen VARCHAR(1000) NOT NULL,
 CHECK (CHAR_LENGTH(TRIM(resumen)) BETWEEN 1 AND 1000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Una sola clasificación compartida por PHP y el MCP. No cuenta versiones históricas.
-- Las consultas del D0 son previstas, no se registran falsamente como ejecutadas.
CREATE OR REPLACE SQL SECURITY INVOKER VIEW v_auditoria_dia5 AS
SELECT m.id AS celda_matriz_id,m.familia_funcional,m.nivel,m.aplica,m.prioridad,m.orden_critico,
 COUNT(DISTINCT c.id) AS cargos, COUNT(DISTINCT a.id) AS afirmaciones,
 CASE WHEN m.aplica=0 THEN 'No aplica'
      WHEN COUNT(a.id)=0 THEN 'Sin evidencia'
      WHEN SUM(CASE WHEN a.estado_evidencia IN ('confirmado_cliente','corroborado_independiente') AND a.estado_vigencia='vigente' THEN 1 ELSE 0 END)>0 THEN 'Con evidencia del cliente'
      WHEN SUM(CASE WHEN a.estado_evidencia NOT IN ('sugerido_preverix','pendiente_conflicto') THEN 1 ELSE 0 END)=0 THEN 'Solo sugerida'
      ELSE 'Evidencia parcial' END AS estado,
 CASE m.orden_critico
 WHEN 1 THEN 'ES: "Minera Las Bambas" jefe compras bienes; EN: "Minera Las Bambas" procurement head goods'
 WHEN 2 THEN 'ES: "Minera Las Bambas" comprador bienes abastecimiento; EN: "Minera Las Bambas" goods buyer procurement'
 WHEN 3 THEN 'ES: "Minera Las Bambas" superintendente materiales almacenes; EN: "Minera Las Bambas" materials warehouse superintendent'
 ELSE '' END AS consultas_d0,
 COALESCE((SELECT GROUP_CONCAT(DISTINCT b.consulta ORDER BY b.consulta SEPARATOR '; ') FROM busqueda_celda b WHERE b.celda_matriz_id=m.id),'') AS consultas_registradas
FROM celda_matriz m LEFT JOIN cargo c ON c.familia_funcional=m.familia_funcional AND c.nivel=m.nivel
LEFT JOIN afirmacion a ON a.sujeto_tipo='cargo' AND a.sujeto_id=c.id AND a.es_historico=0 AND a.estado_vigencia<>'historico'
GROUP BY m.id,m.familia_funcional,m.nivel,m.aplica,m.prioridad,m.orden_critico;
