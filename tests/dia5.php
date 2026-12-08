<?php
// Pruebas locales aisladas: no dependen de MySQL ni de una API. Los datos de este archivo son fixtures.
require __DIR__.'/../app/servicios/AuditorDia5.php';
require __DIR__.'/../app/servicios/ValidadorPlanR01.php';
function comprobar(bool $ok,string $nombre): void {if(!$ok)throw new RuntimeException('FALLÓ: '.$nombre);echo "OK: $nombre\n";}
$estados=['No aplica','Sin evidencia','Solo sugerida','Evidencia parcial','Con evidencia del cliente'];
$celdas=[];foreach($estados as $i=>$s)$celdas[]=['celda_matriz_id'=>$i+1,'estado'=>$s,'familia_funcional'=>'compras_bienes','nivel'=>'profesional','cargos'=>1,'afirmaciones'=>1,'consultas_d0'=>'Consulta DEMO','consultas_registradas'=>''];
$r=AuditorDia5::resultado($celdas);comprobar($r['total_vacios']===3,'Tres estados generan vacío');comprobar(str_contains($r['vacios'][0]['tarea_correctiva'],'Consulta DEMO'),'Tarea incluye consulta D0');
$r=AuditorDia5::resultado([$celdas[0],$celdas[4]]);comprobar($r['mensaje']===AuditorDia5::CIERRE,'Frase de cierre textual');
$acciones=['Registro: verificar requisitos de registro','Categoría: verificar categoría de FRP','Interlocutor: verificar interlocutor oficial','Presentación: preparar presentación','Evaluación: verificar evaluación','Solicitud de cotización: verificar eventual solicitud de cotización'];
$plan=['plan_r01'=>[],'vacios_que_limitan_el_plan'=>['DEMO: fixture'],'advertencia'=>ValidadorPlanR01::ADVERTENCIA];foreach($acciones as $i=>$accion)$plan['plan_r01'][]=['paso'=>$i+1,'accion'=>$accion,'cargo_o_canal'=>ValidadorPlanR01::CANAL,'pertinencia'=>'alta','confianza'=>'confirmado_cliente','afirmaciones_citadas'=>['AF-3'],'es_verificacion'=>true,'simulado'=>false];
$cita=fn($r)=>$r==='AF-3'?['estado_evidencia'=>'confirmado_cliente','estado_vigencia'=>'pendiente','simulado'=>0,'sujeto_tipo'=>'organizacion','sujeto_id'=>1,'canal_oficial'=>true]:null;
$destino=fn($d)=>$d===ValidadorPlanR01::CANAL?['simulado'=>false]:null;
$validar=fn($p)=>ValidadorPlanR01::validar(json_encode($p,JSON_UNESCAPED_UNICODE),$cita,$destino);
comprobar(count($validar($plan)['plan_r01'])===6,'Plan fixture válido, seis hitos');
$casos=['sin cita'=>fn(&$p)=>$p['plan_r01'][0]['afirmaciones_citadas']=[], 'cita falsa'=>fn(&$p)=>$p['plan_r01'][0]['afirmaciones_citadas']=['AF-9999'],'confianza inventada'=>fn(&$p)=>$p['plan_r01'][0]['confianza']='alta','sin verificación'=>fn(&$p)=>$p['plan_r01'][0]['es_verificacion']=false,'canal no oficial'=>fn(&$p)=>$p['plan_r01'][0]['cargo_o_canal']='Red social','advertencia errónea'=>fn(&$p)=>$p['advertencia']='Garantizado','hito ausente'=>fn(&$p)=>$p['plan_r01'][5]['accion']='DEMO: revisar archivos','pasos fuera de rango'=>fn(&$p)=>$p['plan_r01']=array_slice($p['plan_r01'],0,4)];
foreach($casos as $nombre=>$cambiar){$p=$plan;$cambiar($p);try{$validar($p);$ok=false;}catch(InvalidArgumentException){$ok=true;}comprobar($ok,'Rechazo: '.$nombre);}
