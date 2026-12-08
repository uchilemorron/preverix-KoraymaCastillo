<?php
$sujeto = $datos['sujeto'];
$tipo = $datos['tipo'];
$seleccionActual = $sujeto === null ? null : $tipo . ':' . $sujeto['id'];
?>
<section class="tarjeta ficha-bloque">
    <form class="detalle-selector" method="get" action="<?= e(url()) ?>">
        <input type="hidden" name="r" value="detalle">
        <div class="campo">
            <label for="sujeto">Cargo o persona</label>
            <select name="sujeto" id="sujeto" required>
                <option value="">Elija un cargo o una persona</option>
                <?php foreach ($datos['tipos'] as $tipoOpcion => $etiqueta): ?>
                    <optgroup label="<?= e($etiqueta) ?>">
                        <?php foreach ($datos['opciones'][$tipoOpcion] as $opcion): ?>
                            <?php $clave = $tipoOpcion . ':' . $opcion['id']; ?>
                            <option value="<?= e($clave) ?>"<?= $clave === $seleccionActual ? ' selected' : '' ?>>
                                <?= e($opcion['codigo'] ? $opcion['codigo'] . ' · ' . $opcion['nombre'] : $opcion['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Ver detalle</button>
    </form>
</section>

<?php if ($datos['error'] !== null): ?>
    <p class="aviso aviso-error" role="alert"><?= e($datos['error']) ?></p>
<?php endif; ?>
<?php if ($datos['aviso'] !== null): ?>
    <p class="aviso aviso-exito ficha-bloque" role="status"><?= e($datos['aviso']) ?></p>
<?php endif; ?>
<?php if ($sujeto === null) { return; } ?>

<?php
$familias = [
    'compras_bienes' => 'Compras de bienes', 'contratos' => 'Contratos', 'materiales_almacenes' => 'Materiales y almacenes',
];
$niveles = [
    'gerencia' => 'Gerencia', 'jefatura_superintendencia' => 'Jefatura / superintendencia', 'profesional' => 'Profesional',
];
$esCargo = $tipo === 'cargo';
$tipoVinculado = $esCargo ? 'persona' : 'cargo';
?>

<section class="tarjeta ficha-bloque" aria-labelledby="ficha-sujeto-titulo">
    <div class="detalle-cabecera">
        <div>
            <h2 id="ficha-sujeto-titulo"><?= $esCargo ? 'Ficha del cargo' : 'Ficha de la persona' ?></h2>
            <?php if ($sujeto['codigo'] !== null): ?>
                <p class="detalle-nota">Código: <?= e($sujeto['codigo']) ?> <?= insigniaSimulado($sujeto['codigo']) ?></p>
            <?php endif; ?>
        </div>
        <a class="boton" href="<?= e(url('evidencias', ['sujeto' => $seleccionActual])) ?>">+ Registrar afirmación</a>
    </div>

    <dl class="ficha-meta">
        <?php if ($esCargo): ?>
            <div>
                <dt>Título original <span class="detalle-nota">INV-2 · campo separado</span></dt>
                <dd lang="<?= e($sujeto['idioma_titulo']) ?>"><?= e($sujeto['titulo_original']) ?></dd>
            </div>
            <div>
                <dt>Idioma <span class="detalle-nota">INV-2 · campo separado</span></dt>
                <dd><span class="pildora alias"><?= e(strtoupper($sujeto['idioma_titulo'])) ?></span></dd>
            </div>
            <div>
                <dt>Traducción <span class="detalle-nota">INV-2 · campo separado</span></dt>
                <dd><?= e($sujeto['titulo_traducido'] ?? '—') ?></dd>
            </div>
            <div><dt>Familia funcional</dt><dd><?= e($familias[$sujeto['familia_funcional']] ?? $sujeto['familia_funcional']) ?></dd></div>
            <div><dt>Nivel</dt><dd><?= e($niveles[$sujeto['nivel']] ?? $sujeto['nivel']) ?></dd></div>
            <div><dt>Área</dt><dd><?= e($sujeto['area']) ?></dd></div>
            <div><dt>Tipo de sede</dt><dd><?= datoDocumentado($sujeto['tipo_sede']) ?></dd></div>
        <?php else: ?>
            <div><dt>Nombre</dt><dd><?= e($sujeto['nombre']) ?></dd></div>
        <?php endif; ?>
        <div>
            <dt><?= $esCargo ? 'Titulares' : 'Cargos' ?></dt>
            <?php if ($datos['vinculados'] === []): ?>
                <dd><?= $esCargo ? 'Sin titular' : 'Sin cargo conocido' ?></dd>
            <?php endif; ?>
            <?php foreach ($datos['vinculados'] as $vinculado): ?>
                <dd>
                    <a href="<?= e(url('detalle', ['tipo' => $tipoVinculado, 'id' => $vinculado['id']])) ?>"><?= e($vinculado['nombre']) ?></a>
                    <?php if ($vinculado['codigo'] !== null): ?>
                        · <?= e($vinculado['codigo']) ?> <?= insigniaSimulado($vinculado['codigo']) ?>
                    <?php endif; ?>
                </dd>
            <?php endforeach; ?>
        </div>
    </dl>
</section>

<section class="tarjeta ficha-bloque" aria-labelledby="afirmaciones-titulo">
    <h2 id="afirmaciones-titulo">Afirmaciones por atributo</h2>
    <?php if ($datos['grupos'] === []): ?>
        <p>No hay afirmaciones vigentes para este registro.</p>
    <?php endif; ?>
    <?php foreach ($datos['grupos'] as $atributo => $afirmaciones): ?>
        <section class="detalle-atributo">
            <h3><?= e(etiquetaAtributo((string) $atributo)) ?></h3>
            <?php if (count(array_unique(array_column($afirmaciones, 'valor'), SORT_STRING)) > 1): ?>
                <p class="aviso directorio-aviso" role="status">Conflicto en «<?= e(etiquetaAtributo((string) $atributo)) ?>»: hay linajes vigentes con valores distintos.</p>
            <?php endif; ?>
            <?php foreach ($afirmaciones as $afirmacion): ?>
                <article class="detalle-evidencia">
                    <p class="detalle-valor"><?= e($afirmacion['valor']) ?></p>
                    <p class="detalle-nota">Texto literal</p>
                    <blockquote><?= e($afirmacion['texto_literal']) ?></blockquote>
                    <div class="directorio-estados">
                        <?= insigniaEvidencia($afirmacion['estado_evidencia']) ?>
                        <?= insigniaVigencia($afirmacion['estado_vigencia']) ?>
                    </div>
                    <h4>Fuente</h4>
                    <?php $fuente = $afirmacion; require __DIR__ . '/fuente.php'; ?>
                    <?php if (isset($datos['respaldos'][$afirmacion['id']])): ?>
                        <h4>Fuentes de respaldo</h4>
                        <?php foreach ($datos['respaldos'][$afirmacion['id']] as $fuente): ?>
                            <?php require __DIR__ . '/fuente.php'; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</section>

<?php if ($datos['linajes'] !== []): ?>
    <section class="tarjeta" aria-labelledby="historial-titulo">
        <h2 id="historial-titulo">Historial de versiones</h2>
        <p class="detalle-nota">Una versión histórica (<code>es_historico = 1</code>, INV-6) es una fila reemplazada. La vigencia «Histórico» describe el dato y puede aparecer en la versión vigente (ADR-002).</p>
        <?php foreach ($datos['linajes'] as $versiones): ?>
            <?php $ultima = $versiones[array_key_last($versiones)]; ?>
            <section class="detalle-atributo">
                <h3><?= e(etiquetaAtributo($ultima['atributo'])) ?></h3>
                <ol class="detalle-versiones">
                    <?php foreach ($versiones as $version): ?>
                        <?php $historica = (int) $version['es_historico'] === 1; ?>
                        <li class="detalle-version<?= $historica ? ' detalle-version-historica' : '' ?>">
                            <div class="detalle-cabecera">
                                <h4>v<?= e($version['version']) ?> · <?= $historica ? 'Versión histórica' : 'Versión vigente' ?></h4>
                                <?php if (!$historica): ?>
                                    <a class="boton boton-secundario" href="<?= e(url('evidencias', ['corregir' => $version['id']])) ?>">Corregir (crear v<?= e((int) $version['version'] + 1) ?>)</a>
                                <?php endif; ?>
                            </div>
                            <p class="detalle-valor">
                                <?php if ($historica): ?><del><?= e($version['valor']) ?></del><?php else: ?><?= e($version['valor']) ?><?php endif; ?>
                            </p>
                            <div class="directorio-estados">
                                <?= insigniaEvidencia($version['estado_evidencia']) ?>
                                <?= insigniaVigencia($version['estado_vigencia']) ?>
                            </div>
                            <?php if ($version['motivo_correccion'] !== null): ?>
                                <p><strong>Motivo de corrección:</strong> <?= e($version['motivo_correccion']) ?></p>
                            <?php endif; ?>
                            <h5>Fuente de la versión</h5>
                            <?php $fuente = $version; require __DIR__ . '/fuente.php'; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
