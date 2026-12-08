<?php
$anterior = $datos['anterior'];
$sujeto = $datos['sujeto'];
$errores = $datos['errores'];
$valores = $datos['valores'];
?>
<section class="tarjeta ficha-bloque" aria-labelledby="vigente-titulo">
    <h2 id="vigente-titulo">Versión vigente · v<?= e($anterior['version']) ?></h2>
    <dl class="ficha-meta">
        <div>
            <dt>Sujeto</dt>
            <dd>
                <a href="<?= e(url('detalle', ['tipo' => $anterior['sujeto_tipo'], 'id' => $anterior['sujeto_id']])) ?>">
                    <?= e($sujeto['titulo_original'] ?? $sujeto['nombre']) ?>
                </a>
                <?php if ($sujeto['codigo'] !== null): ?>
                    · <?= e($sujeto['codigo']) ?> <?= insigniaSimulado($sujeto['codigo']) ?>
                <?php endif; ?>
            </dd>
        </div>
        <div><dt>Atributo</dt><dd><?= e(etiquetaAtributo($anterior['atributo'])) ?></dd></div>
        <div><dt>Valor</dt><dd><?= e($anterior['valor']) ?></dd></div>
        <div><dt>Texto literal</dt><dd><?= e($anterior['texto_literal']) ?></dd></div>
        <div class="campo-ancho">
            <dt>Fuente</dt>
            <dd><?= e($anterior['referencia']) ?> <?= e($anterior['codigo']) ?> <?= insigniaSimulado($anterior['codigo']) ?></dd>
        </div>
        <div><dt>Evidencia</dt><dd><?= insigniaEvidencia($anterior['estado_evidencia']) ?></dd></div>
        <div><dt>Vigencia</dt><dd><?= insigniaVigencia($anterior['estado_vigencia']) ?></dd></div>
    </dl>
</section>

<section class="tarjeta" aria-labelledby="correccion-titulo">
    <h2 id="correccion-titulo">Nueva versión · v<?= e((int) $anterior['version'] + 1) ?></h2>
    <?php require __DIR__ . '/aviso_formulario.php'; ?>
    <form method="post" action="<?= e(url('evidencias', ['corregir' => $anterior['id']])) ?>" data-formulario-evidencia>
        <?= campoCsrf() ?>
        <div class="formulario-columnas">
            <?php require __DIR__ . '/campos_afirmacion.php'; ?>
            <div class="campo campo-ancho">
                <label for="motivo_correccion">Motivo de corrección</label>
                <textarea name="motivo_correccion" id="motivo_correccion" required maxlength="500" rows="3"
                    <?php if (isset($errores['motivo_correccion'])): ?>aria-invalid="true" aria-describedby="motivo_correccion-error"<?php endif; ?>><?= "\n" . e($valores['motivo_correccion'] ?? '') ?></textarea>
                <?php if (isset($errores['motivo_correccion'])): ?><p class="error-campo" id="motivo_correccion-error"><?= e($errores['motivo_correccion']) ?></p><?php endif; ?>
            </div>
        </div>
        <button class="guardar-ficha" type="submit">Guardar corrección</button>
    </form>
</section>
<script src="./assets/js/evidencias.js?v=1" defer></script>
