<?php // Versión compacta para impresión. El detalle completo queda en pantalla. ?>
<section class="r01-papel">
<h2>Expediente · <?=e($datos['expediente']['razon_social'])?></h2>
<p><?=e($datos['expediente']['pais'])?> · <?=e($datos['expediente']['sector'])?> · <?=e($datos['expediente']['oferta'])?> · R01 · <?=e($datos['expediente']['objetivo'])?></p>
<h2>Mapa de investigación · Incluye registros simulados DEMO</h2>
<?php require __DIR__.'/mapa.php'; ?>
<h2><?=e($datos['auditoria']['mensaje'])?></h2>
<?php
$grupos=[];
foreach($datos['auditoria']['vacios'] as $v) {
    $grupos[$v['motivo']][$familias[$v['familia_funcional']]][]=$niveles[$v['nivel']];
}
foreach($grupos as $motivo=>$porFamilia): ?>
<p><strong><?=e($motivo)?></strong></p>
<?php foreach($porFamilia as $familia=>$lista): ?>
<div><?=e($familia)?> · <?=e(implode(', ',$lista))?></div>
<?php endforeach; ?>
<?php endforeach; ?>
<?php if($datos['plan']): ?>
<h2>Plan aceptado #<?=e($datos['plan']['id'])?> · <?=e($datos['plan']['creado_en'])?></h2>
<p>Portal oficial · <?=e(ValidadorPlanR01::CANAL)?></p>
<table><thead><tr><th>Paso y destino</th><th>Pertinencia</th><th>Confianza</th><th>Citas</th><th>Estado</th></tr></thead><tbody>
<?php foreach($propuesta['plan_r01'] as $i=>$s): ?>
<tr><td><?=e($s['paso'].'. '.$s['accion'])?><br><?=e($s['cargo_o_canal']===ValidadorPlanR01::CANAL?'Portal oficial':$s['cargo_o_canal'])?><?= $s['es_verificacion']?' · Verificación':'' ?><?= $s['simulado']?' · Simulado':'' ?></td>
<td><?=e($s['pertinencia'])?></td><td><?=e(str_replace('_',' ',$s['confianza']))?></td><td><?=e(implode(', ',$s['afirmaciones_citadas']))?></td><td><?=e($datos['plan']['acciones'][$i]['estado'])?></td></tr>
<?php endforeach; ?></tbody></table>
<p><strong><?=e($propuesta['advertencia'])?></strong></p>
<?php else: ?><p>Sin plan aceptado. El plan no garantiza una solicitud de cotización.</p><?php endif; ?>
<p><?=e($datos['auditoria']['limitaciones'])?></p>
</section>
