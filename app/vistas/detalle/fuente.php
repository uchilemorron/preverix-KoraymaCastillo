<dl class="detalle-fuente ficha-meta">
    <div class="campo-ancho">
        <dt>Referencia</dt>
        <dd>
            <?php if (str_starts_with($fuente['referencia'], 'http://') || str_starts_with($fuente['referencia'], 'https://')): ?>
                <a href="<?= e($fuente['referencia']) ?>" target="_blank" rel="noopener noreferrer"><?= e($fuente['referencia']) ?></a>
            <?php else: ?>
                <?= e($fuente['referencia']) ?>
            <?php endif; ?>
        </dd>
    </div>
    <?php if ($fuente['codigo'] !== null): ?>
        <div><dt>Código</dt><dd><?= e($fuente['codigo']) ?> <?= insigniaSimulado($fuente['codigo']) ?></dd></div>
    <?php endif; ?>
    <div><dt>Autor</dt><dd><?= e($fuente['autor']) ?></dd></div>
    <div><dt>Sección</dt><dd><?= e($fuente['seccion']) ?></dd></div>
    <div><dt>Oficial del cliente</dt><dd><?= (int) $fuente['es_oficial_cliente'] === 1 ? 'Sí' : 'No' ?></dd></div>
    <div><dt>Fecha del dato <span class="detalle-nota">INV-4</span></dt><dd><?= e($fuente['fecha_dato'] ?? 'Sin fecha del dato') ?></dd></div>
    <div><dt>Fecha de consulta <span class="detalle-nota">INV-4</span></dt><dd><?= e($fuente['fecha_consulta']) ?></dd></div>
</dl>
