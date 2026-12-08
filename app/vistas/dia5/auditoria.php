<section class="d5-box"><h2>Auditor de vacíos</h2><?php if($datos['mensaje']):?><p role="status"><strong><?=e($datos['mensaje'])?></strong></p><?php endif;?>
<?php if($datos['simulacion']):?><p><strong>Simulación DEMO · No representa el estado real de la base.</strong></p><?php endif;?>
<a class="boton" href="<?=e(url('auditoria'))?>">Volver a auditar base actual</a>
<form method="post" class="d5-controls"><?=campoCsrf()?><button name="modo" value="una">A2: simular una confirmación DEMO</button><button name="modo" value="todas" class="boton-secundario">A2: simular todas las celdas</button></form>
<?php require __DIR__.'/vacios.php';?></section>
<section class="d5-box"><h2>Mapa familia × nivel</h2><p>Abre cada celda para consultar los cargos y su evidencia.</p><?php require __DIR__.'/mapa.php';?></section>
