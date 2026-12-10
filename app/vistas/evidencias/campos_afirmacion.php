<?php foreach (['valor' => 'Valor', 'texto_literal' => 'Texto literal'] as $campo => $etiqueta): ?>
    <div class="campo">
        <label for="<?= e($campo) ?>"><?= e($etiqueta) ?></label>
        <textarea name="<?= e($campo) ?>" id="<?= e($campo) ?>" required rows="4"
            <?php if (isset($errores[$campo])): ?>aria-invalid="true" aria-describedby="<?= e($campo) ?>-error"<?php endif; ?>><?= "\n" . e($valores[$campo] ?? '') ?></textarea>
        <?php if (isset($errores[$campo])): ?><p class="error-campo" id="<?= e($campo) ?>-error"><?= e($errores[$campo]) ?></p><?php endif; ?>
    </div>
<?php endforeach; ?>

<?php $sinFecha = false; ?>
<div class="campo campo-ancho">
    <label for="fuente_id">Fuente <span class="obligatorio" aria-hidden="true">*</span></label>
    <select name="fuente_id" id="fuente_id" aria-describedby="fuente-nota<?= isset($errores['fuente_id']) ? ' fuente_id-error' : '' ?>"
        <?php if (isset($errores['fuente_id'])): ?>aria-invalid="true"<?php endif; ?>>
        <option value="">Selecciona una fuente</option>
        <?php foreach ($datos['fuentes'] as $fuente): ?>
            <?php
            $seleccionada = (string) $fuente['id'] === (string) ($valores['fuente_id'] ?? '');
            if ($seleccionada) {
                $sinFecha = $fuente['fecha_dato'] === null;
            }
            $etiqueta = $fuente['codigo'] ?? ((int) $fuente['es_oficial_cliente'] === 1 ? 'Oficial' : 'Fuente ' . $fuente['id']);
            if ((int)$fuente['es_simulada'] === 1) {
                $etiqueta .= ' · Simulado';
            }
            ?>
            <option value="<?= e($fuente['id']) ?>" data-sin-fecha="<?= $fuente['fecha_dato'] === null ? '1' : '0' ?>"<?= $seleccionada ? ' selected' : '' ?>>
                <?= e($etiqueta . ' · ' . $fuente['seccion']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <p class="detalle-nota" id="fuente-nota">INV-1 · obligatoria: sin fuente la afirmación no se guarda</p>
    <?php if (isset($errores['fuente_id'])): ?><p class="error-campo" id="fuente_id-error"><?= e($errores['fuente_id']) ?></p><?php endif; ?>
</div>

<?php foreach (['estado_evidencia' => ['Estado de evidencia', ESTADOS_EVIDENCIA], 'estado_vigencia' => ['Vigencia', ESTADOS_VIGENCIA]] as $campo => [$etiqueta, $opciones]): ?>
    <?php
    $esVigencia = $campo === 'estado_vigencia';
    $seleccion = $esVigencia && $sinFecha ? 'pendiente' : ($valores[$campo] ?? '');
    ?>
    <div class="campo evidencia-estado">
        <label for="<?= e($campo) ?>"><?= e($etiqueta) ?></label>
        <select name="<?= e($campo) ?>" id="<?= e($campo) ?>" required
            <?php if (isset($errores[$campo])): ?>aria-invalid="true"<?php endif; ?>
            <?php if ($esVigencia || isset($errores[$campo])): ?>aria-describedby="<?= e(implode(' ', array_filter([$esVigencia ? 'vigencia-nota' : null, isset($errores[$campo]) ? "$campo-error" : null]))) ?>"<?php endif; ?>>
            <option value="">Selecciona una opción</option>
            <?php foreach ($opciones as $valor => $texto): ?>
                <option value="<?= e($valor) ?>"<?= $seleccion === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($esVigencia): ?>
            <p class="detalle-nota" id="vigencia-nota" role="status">Las fuentes sin fecha del dato se guardan con vigencia pendiente.</p>
        <?php endif; ?>
        <?php if (isset($errores[$campo])): ?><p class="error-campo" id="<?= e($campo) ?>-error"><?= e($errores[$campo]) ?></p><?php endif; ?>
    </div>
<?php endforeach; ?>
