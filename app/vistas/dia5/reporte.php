<?php require __DIR__.'/iconos.php'; $f=$datos['expediente']; ?>
<div class="d5-box pv-reporte-contenido">
    <section class="pv-panel pv-ficha">
        <div class="pv-fila">
            <h2><span class="pv-icono turquesa"><?=$icono('mina')?></span>Ficha del expediente</h2>
            <button onclick="window.print()"><?=$icono('imprimir')?>Imprimir / Guardar como PDF</button>
        </div>
        <?php if($f): ?>
        <h3><?=e($f['razon_social'])?></h3>
        <div class="pv-tags"><span class="pv-chip azul"><?=e($f['pais'])?></span><span class="pv-chip ambar"><?=e($f['sector'])?></span><span class="pv-chip violeta">Ruta R01</span></div>
        <div class="pv-doble">
            <div class="turquesa"><strong>Oferta</strong><?=e($f['oferta'])?></div>
            <div class="azul"><strong>Objetivo</strong><?=e($f['objetivo'])?></div>
        </div>
        <?php endif; ?>
    </section>
    <section class="pv-panel">
        <div class="pv-fila">
            <h2><span class="pv-icono violeta"><?=$icono('ruta')?></span>Plan R01</h2>
            <?php if($datos['plan']): ?><span class="pv-chip verde">Aceptado · Plan #<?=e($datos['plan']['id'])?></span><?php endif; ?>
        </div>
        <?php if($datos['plan']): $propuesta=$datos['plan']['propuesta']; ?>
        <p>Acciones guardadas el <?=e($datos['plan']['creado_en'])?></p>
        <p class="pv-aviso"><?=e($propuesta['advertencia'])?></p>
        <ol class="pv-pasos">
        <?php foreach($propuesta['plan_r01'] as $i=>$paso): ?>
            <li>
                <span class="pv-num"><?=e($paso['paso'])?></span>
                <div>
                    <div class="pv-fila"><strong><?=e($paso['accion'])?></strong><span class="pv-chip ambar"><?=e($datos['plan']['acciones'][$i]['estado']??'')?></span></div>
                    <p class="pv-destino"><?=e($paso['cargo_o_canal'])?></p>
                    <div class="pv-tags">
                        <span class="pv-chip azul">Pertinencia <?=e($paso['pertinencia'])?></span>
                        <span>Confianza · <?=insigniaEvidencia($paso['confianza'])?></span>
                        <span class="pv-chip violeta">Citas · <?=e(implode(', ',$paso['afirmaciones_citadas']))?></span>
                        <span><?= $paso['es_verificacion']?'Verificación':'Acción propuesta' ?><?= $paso['simulado']?' · Simulado':'' ?></span>
                    </div>
                </div>
            </li>
        <?php endforeach; ?>
        </ol>
        <h3>Vacíos que limitan el plan</h3>
        <ul><?php foreach($propuesta['vacios_que_limitan_el_plan'] as $v): ?><li><?=e($v)?></li><?php endforeach; ?></ul>
        <?php else: ?><p>No hay un plan aceptado todavía.</p><a href="<?=e(url('plan'))?>">Importar plan</a><?php endif; ?>
    </section>
    <section class="pv-panel">
        <h2><span class="pv-icono azul"><?=$icono('mapa')?></span>Mapa de investigación</h2>
        <?php require __DIR__.'/mapa.php'; ?>
    </section>
    <?php require __DIR__.'/vacios.php'; ?>
</div>
<?php require __DIR__.'/impresion.php'; ?>
