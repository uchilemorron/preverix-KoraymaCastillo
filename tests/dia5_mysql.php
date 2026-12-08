<?php
// Ejecutar en Laragon después de dia5.sql. No deja afirmaciones de prueba persistentes.
require __DIR__.'/../config/Conexion.php';
require __DIR__.'/../app/servicios/AuditorDia5.php';
require __DIR__.'/../app/servicios/ValidadorPlanR01.php';
$pdo=Conexion::abrir();
function comprobar(bool $ok,string $nombre):void {if(!$ok)throw new RuntimeException('FALLÓ: '.$nombre);echo "OK: $nombre\n";}
echo 'Servidor: '.$pdo->query('SELECT VERSION()')->fetchColumn().PHP_EOL;
$r=AuditorDia5::ejecutar($pdo);comprobar(count($r['celdas'])===9,'Nueve celdas');echo 'Vacíos actuales: '.$r['total_vacios'].PHP_EOL;
foreach($r['celdas'] as $c)echo $c['familia_funcional'].' / '.$c['nivel'].' → '.$c['estado'].PHP_EOL;
$cantidad=(int)$pdo->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn();
$sim=AuditorDia5::pruebaA2($pdo,true);comprobar($sim['total_vacios']===0&&$sim['mensaje']===AuditorDia5::CIERRE,'A2 simulación completa');
comprobar((int)$pdo->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn()===$cantidad,'Rollback sin afirmaciones extra');
comprobar(AuditorDia5::ejecutar($pdo)['total_vacios']===$r['total_vacios'],'Auditor vuelve al estado inicial');
$a=ValidadorPlanR01::cita($pdo,'AF-3');comprobar($a!==null&&$a['canal_oficial'],'Cita real de semilla AF-3 y canal');
comprobar(ValidadorPlanR01::destino($pdo,ValidadorPlanR01::CANAL)!==null,'Canal oficial registrado');
$pdo->query('SELECT id FROM plan_r01 LIMIT 1');$pdo->query('SELECT id FROM informe_auditoria LIMIT 1');comprobar(true,'Tablas Día 5 accesibles');
