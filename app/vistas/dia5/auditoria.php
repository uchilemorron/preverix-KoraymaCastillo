<?php
require __DIR__.'/iconos.php';
$celdas = $datos['auditoria']['celdas'];
$indicadores = [
    ['mapa','Celdas evaluadas',count($celdas),'azul'],
    ['personas','Cargos registrados',array_sum(array_column($celdas,'cargos')),'violeta'],
    ['ok','Con evidencia del cliente',count(array_keys(array_column($celdas,'estado'),'Con evidencia del cliente')),'verde'],
    ['alerta','Vacíos detectados',$datos['auditoria']['total_vacios'],'ambar'],
];
?>
<?php if($datos['mensaje']): ?>
<p class="pv-aviso" role="status"><strong>Simulación DEMO · </strong><?=e($datos['mensaje'])?> Los conteos son temporales.</p>
<?php endif; ?>
<div class="pv-metricas">
<?php foreach($indicadores as [$tipo,$nombre,$cantidad,$color]): ?>
    <div class="pv-metrica <?=$color?>"><span class="pv-icono"><?=$icono($tipo)?></span>
        <div><b><?=e($cantidad)?></b><span><?=e($nombre)?></span></div>
    </div>
<?php endforeach; ?>
</div>
<section class="pv-panel">
    <div class="pv-fila">
        <h2><span class="pv-icono azul"><?=$icono('mapa')?></span>Mapa de investigación</h2>
        <a class="boton" href="<?=e(url('auditoria'))?>">Volver a auditar base actual</a>
    </div>
    <p>Abre una celda para ver los cargos y consultar sus evidencias. Los registros DEMO son simulados.</p>
    <?php require __DIR__.'/mapa.php'; ?>
    <form method="post" class="pv-sim">
        <?=campoCsrf()?>
        <strong>Simulaciones A2</strong>
        <button name="modo" value="una">Simular una confirmación DEMO</button>
        <button name="modo" value="todas">Simular todas las celdas</button>
    </form>
</section>
<?php require __DIR__.'/vacios.php'; ?>
