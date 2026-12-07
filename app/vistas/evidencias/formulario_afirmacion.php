<?php $errores = $datos['errores']; $valores = $datos['valores']; ?>
<section class="tarjeta">
    <?php require __DIR__ . '/aviso_formulario.php'; ?>
    <form method="post" action="<?= e(url('evidencias')) ?>" data-formulario-evidencia>
        <?= campoCsrf() ?>
        <div class="formulario-columnas">
            <div class="campo">
                <label for="sujeto">Sujeto</label>
                <select name="sujeto" id="sujeto" required
                    <?php if (isset($errores['sujeto'])): ?>aria-invalid="true" aria-describedby="sujeto-error"<?php endif; ?>>
                    <option value="">Selecciona un cargo o una persona</option>
                    <?php foreach (['cargo' => 'Cargos', 'persona' => 'Personas'] as $tipo => $etiqueta): ?>
                        <optgroup label="<?= e($etiqueta) ?>">
                            <?php foreach ($datos['opciones'][$tipo] as $opcion): ?>
                                <?php $clave = $tipo . ':' . $opcion['id']; ?>
                                <option value="<?= e($clave) ?>"<?= ($valores['sujeto'] ?? '') === $clave ? ' selected' : '' ?>>
                                    <?= e($opcion['codigo'] ? $opcion['codigo'] . ' · ' . $opcion['nombre'] : $opcion['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errores['sujeto'])): ?><p class="error-campo" id="sujeto-error"><?= e($errores['sujeto']) ?></p><?php endif; ?>
            </div>
            <div class="campo">
                <label for="atributo">Atributo</label>
                <input name="atributo" id="atributo" type="text" required maxlength="150" value="<?= e($valores['atributo'] ?? '') ?>"
                    <?php if (isset($errores['atributo'])): ?>aria-invalid="true" aria-describedby="atributo-error"<?php endif; ?>>
                <?php if (isset($errores['atributo'])): ?><p class="error-campo" id="atributo-error"><?= e($errores['atributo']) ?></p><?php endif; ?>
            </div>
            <?php require __DIR__ . '/campos_afirmacion.php'; ?>
        </div>
        <button class="guardar-ficha" type="submit">Guardar afirmación</button>
    </form>
</section>
<script src="./assets/js/evidencias.js?v=1" defer></script>
