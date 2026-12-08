<?php
// Solo CLI. Las tablas temporales ocultan las persistentes en esta conexión.
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/dia5_mysql.php';
require __DIR__.'/../app/servicios/PlanR01.php';
require __DIR__.'/../app/helpers.php';
foreach (['plan_r01','accion','accion_evidencia'] as $tabla) {
    $pdo->exec("CREATE TEMPORARY TABLE demo_$tabla LIKE $tabla");
    $pdo->exec("ALTER TABLE demo_$tabla RENAME TO $tabla");
}
$acciones=['Verificar registro de proveedor','Verificar categoría FRP','Identificar al interlocutor oficial','Preparar presentación técnica','Consultar criterios de evaluación','Verificar si existe una solicitud de cotización'];
$plan=['advertencia'=>ValidadorPlanR01::ADVERTENCIA,'vacios_que_limitan_el_plan'=>['DEMO · Falta verificar interlocutores.']];
foreach ($acciones as $i=>$accion) {
    $plan['plan_r01'][]=['paso'=>$i+1,'accion'=>$accion,'cargo_o_canal'=>ValidadorPlanR01::CANAL,'pertinencia'=>'alta','confianza'=>$a['estado_evidencia'],'afirmaciones_citadas'=>['AF-3'],'es_verificacion'=>true,'simulado'=>true];
}
$json=json_encode($plan,JSON_THROW_ON_ERROR);
$id=PlanR01::aceptar($pdo,$json);
comprobar(PlanR01::aceptar($pdo,$json)===$id,'Aceptación repetida sin duplicados');
$guardado=PlanR01::ultimo($pdo);
comprobar(count($guardado['acciones'])===6 && array_unique(array_column($guardado['acciones'],'estado'))===['pendiente'],'Seis pendientes en tablas temporales');
comprobar((int)$pdo->query('SELECT COUNT(*) FROM accion_evidencia WHERE afirmacion_id=3')->fetchColumn()===6,'Seis vínculos a AF-3');
if (isset($argv[1])) {
    $datos=['titulo'=>'PREVERIX · R01 · DEMO de prueba','descripcion'=>'Aceptación automática en tablas temporales. Sin aprobación del equipo ni intervención de Copilot.','ruta'=>'reporte','menu'=>[],'auditoria'=>$r,'simulacion'=>false,'plan'=>$guardado,'expediente'=>$pdo->query('SELECT e.*,o.razon_social FROM expediente e JOIN organizacion o ON o.id=e.organizacion_id LIMIT 1')->fetch()];
    ob_start();
    render('dia5/reporte',$datos);
    $html=preg_replace('~<link rel="stylesheet"[^>]+>~','<style>'.file_get_contents(__DIR__.'/../public/assets/css/app.css').'</style>',ob_get_clean());
    file_put_contents($argv[1],$html);
}
