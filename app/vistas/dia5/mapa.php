<?php
$familias=['compras_bienes'=>'Compras de bienes','contratos'=>'Contratos','materiales_almacenes'=>'Materiales y almacenes'];
$niveles=['gerencia'=>'Gerencia','jefatura_superintendencia'=>'Jefatura / superintendencia','profesional'=>'Profesional'];
$clases=['No aplica'=>'na','Sin evidencia'=>'sin','Solo sugerida'=>'sugerida','Evidencia parcial'=>'parcial','Con evidencia del cliente'=>'fuerte'];
$matriz=[];foreach($datos['auditoria']['celdas'] as $c) $matriz[$c['familia_funcional']][$c['nivel']]=$c;
?>
<div class="d5-matriz-scroll"><table class="d5-matriz"><thead><tr><th>Familia / nivel</th><?php foreach($niveles as $n):?><th><?=e($n)?></th><?php endforeach;?></tr></thead><tbody>
<?php foreach($familias as $f=>$nombre):?><tr><th><?=e($nombre)?></th><?php foreach($niveles as $n=>$nivel):$c=$matriz[$f][$n]??null;?><td class="d5-<?=e($clases[$c['estado']??'No aplica'])?>">
<?php if($c):?><details <?= $datos['ruta']==='reporte'?'open':'' ?>><summary><strong><?=e($c['estado'])?></strong><br><?=e($c['cargos'])?> <?= (int)$c['cargos']===1?'cargo':'cargos' ?> · <?=e($c['afirmaciones'])?> <?= (int)$c['afirmaciones']===1?'afirmación':'afirmaciones' ?></summary>
<?php if($datos['simulacion']):?><p><small>Conteos de la simulación temporal. Vuelve a auditar para abrir los cargos reales de la base.</small></p><?php elseif($datos['ruta']!=='reporte'):?><ul><?php foreach($datos['cargos'] as $cargo):if($cargo['familia_funcional']!==$f||$cargo['nivel']!==$n)continue;?><li><a href="<?=e(url('detalle',['tipo'=>'cargo','id'=>$cargo['id']]))?>"><?=e($cargo['codigo'])?> · <?=e($cargo['titulo_original'])?></a> <?=insigniaSimulado($cargo['codigo'])?></li><?php endforeach;?></ul><small>Ver evidencia en P3.</small><?php endif;?></details><?php else:?>Sin celda registrada<?php endif;?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div>
