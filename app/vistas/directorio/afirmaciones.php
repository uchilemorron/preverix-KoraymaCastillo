<?php if ($afirmaciones !== []): ?>
    <ul class="directorio-afirmaciones<?= $compacta ? ' directorio-afirmaciones-compactas' : '' ?>">
        <?php foreach ($afirmaciones as $afirmacion): ?>
            <li data-estado="<?= e($afirmacion['estado_evidencia']) ?>" data-vigencia="<?= e($afirmacion['estado_vigencia']) ?>">
                <span class="directorio-atributo"><?= e(etiquetaAtributo($afirmacion['atributo'])) ?></span>
                <?php if (!$compacta): ?>
                    <p><?= e($afirmacion['valor']) ?></p>
                <?php endif; ?>
                <div class="directorio-estados">
                    <?= insigniaEvidencia($afirmacion['estado_evidencia']) ?>
                    <?= insigniaVigencia($afirmacion['estado_vigencia']) ?>
                </div>
                <?php if (!$compacta): ?>
                    <p class="directorio-fuente">
                        Fuente: <?= e($afirmacion['fuente_referencia']) ?>
                        <?= insigniaSimulado($afirmacion['fuente_codigo']) ?>
                    </p>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
