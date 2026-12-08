<?php
// Ejercita el SELECT de la migración con filas sintéticas, sin escribir tablas.
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../config/Conexion.php';
$sql=explode('VIEW v_auditoria_dia5 AS',file_get_contents(__DIR__.'/../database/dia5.sql'),2)[1];
$datos=<<<'SQL'
WITH celda_matriz AS (
 SELECT n.id, 'compras_bienes' familia_funcional, n.id nivel, n.id<>1 aplica,'alta' prioridad,NULL orden_critico
 FROM (SELECT 1 id UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) n
), cargo AS (SELECT id,familia_funcional,nivel FROM celda_matriz),
busqueda_celda AS (SELECT 2 celda_matriz_id,'DEMO' consulta),
afirmacion AS (
 SELECT 1 id,'cargo' sujeto_tipo,1 sujeto_id,0 es_historico,'vigente' estado_vigencia,'confirmado_cliente' estado_evidencia
 UNION ALL SELECT 2,'cargo',2,1,'vigente','confirmado_cliente'
 UNION ALL SELECT 3,'cargo',3,0,'pendiente','sugerido_preverix'
 UNION ALL SELECT 4,'cargo',4,0,'vigente','reportado_tercero'
 UNION ALL SELECT 5,'cargo',5,0,'vigente','corroborado_independiente'
 UNION ALL SELECT 6,'cargo',6,0,'pendiente','confirmado_cliente'
 UNION ALL SELECT 7,'cargo',3,0,'vigente','pendiente_conflicto'
 UNION ALL SELECT 8,'cargo',2,0,'historico','confirmado_cliente'
)
SQL;
$filas=Conexion::abrir()->query($datos."\n".$sql)->fetchAll();
$estados=array_column($filas,'estado','celda_matriz_id');
ksort($estados);
if(array_values($estados)!==['No aplica','Sin evidencia','Solo sugerida','Evidencia parcial','Con evidencia del cliente','Evidencia parcial']) throw new RuntimeException('Clasificación incorrecta');
echo "OK: cinco estados SQL, históricos excluidos y confirmación pendiente parcial.\n";
