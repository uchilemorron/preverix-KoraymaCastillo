<?php require __DIR__.'/iconos.php'; ?>
<section class="pv-historial">
    <div class="pv-fila">
        <h2><span class="pv-icono violeta"><?=$icono('reloj')?></span>Historial de auditorías</h2>
        <span class="pv-chip violeta"><?=count($datos['informes'])?> en pantalla</span>
    </div>
    <?php if(!$datos['informes']): ?>
        <p class="pv-panel">Aún no hay informes. Ejecuta el flujo con vacíos reales en la base.</p>
    <?php endif; ?>
    <?php foreach($datos['informes'] as $indice=>$informe): ?>
    <article class="pv-panel pv-informe <?=$indice===0?'turquesa':'violeta'?>">
        <header class="pv-fila">
            <h3><span class="pv-icono"><?=$icono('archivo')?></span>Informe #<?=e($informe['id'])?>
                <?php if($indice===0): ?><span class="pv-chip verde">Más reciente</span><?php endif; ?>
            </h3>
            <time datetime="<?=e(str_replace(' ','T',$informe['creado_en']))?>"><?=$icono('reloj')?><?=e($informe['creado_en'])?></time>
        </header>
        <ul class="pv-resumen">
        <?php foreach(preg_split('/\R/u',$informe['resumen'],-1,PREG_SPLIT_NO_EMPTY) as $linea): ?>
            <li><?=e($linea)?></li>
        <?php endforeach; ?>
        </ul>
    </article>
    <?php endforeach; ?>
</section>
