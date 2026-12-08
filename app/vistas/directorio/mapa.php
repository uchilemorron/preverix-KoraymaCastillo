<?php
$filtros = $datos['filtros'];
$selecciones = [
    'familia' => ['Familia funcional', 'Todas las familias', $datos['familias']],
    'nivel' => ['Nivel', 'Todos los niveles', $datos['niveles']],
];
$gruposEstados = [
    'estado' => ['Estado de evidencia', ESTADOS_EVIDENCIA],
    'vigencia' => ['Vigencia', ESTADOS_VIGENCIA],
];
$cantidadCargos = $datos['cantidadCargos'];
$cantidadPersonas = count($datos['personas']);
?>

<section class="tarjeta directorio-bloque" aria-labelledby="filtros-titulo">
    <h2 id="filtros-titulo">Filtros</h2>
    <div class="directorio-acciones">
        <a class="boton boton-secundario" href="<?= e(url('directorio', ['brechas' => '1'])) ?>">Brechas: sin titular / sin cargo (V3)</a>
        <a class="boton boton-secundario" href="<?= e(url('directorio', ['estado' => ['confirmado_cliente', 'sugerido_preverix']])) ?>">Hecho vs. sugerido (V5)</a>
    </div>
    <form method="get" action="<?= e(url()) ?>">
        <input type="hidden" name="r" value="directorio">
        <div class="formulario-columnas">
            <?php foreach ($selecciones as $clave => [$etiqueta, $todas, $opciones]): ?>
                <div class="campo">
                    <label for="<?= e($clave) ?>"><?= e($etiqueta) ?></label>
                    <select id="<?= e($clave) ?>" name="<?= e($clave) ?>">
                        <option value=""><?= e($todas) ?></option>
                        <?php foreach ($opciones as $valor => $texto): ?>
                            <option value="<?= e($valor) ?>"<?= $filtros[$clave] === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
            <?php foreach ($gruposEstados as $clave => [$etiqueta, $opciones]): ?>
                <details class="directorio-filtro">
                    <summary><?= e($etiqueta) ?> <span class="pildora alias"><?= e(count($filtros[$clave])) ?></span></summary>
                    <fieldset>
                        <legend class="solo-lectores"><?= e($etiqueta) ?></legend>
                        <?php foreach ($opciones as $valor => $texto): ?>
                            <label>
                                <input type="checkbox" name="<?= e($clave) ?>[]" value="<?= e($valor) ?>"<?= in_array($valor, $filtros[$clave], true) ? ' checked' : '' ?>>
                                <?= e($texto) ?>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                </details>
            <?php endforeach; ?>
        </div>
        <div class="directorio-acciones directorio-acciones-final">
            <button type="submit">Aplicar filtros</button>
            <a href="<?= e(url('directorio')) ?>">Limpiar filtros</a>
        </div>
    </form>
</section>

<?php if ($datos['filtroInvalido']): ?>
    <p class="aviso directorio-aviso directorio-bloque" role="status">Se ignoraron uno o más valores de filtro no válidos.</p>
<?php endif; ?>

<p class="directorio-leyenda">
    <strong><?= e($cantidadCargos) ?> <?= $cantidadCargos === 1 ? 'cargo' : 'cargos' ?> · <?= e($cantidadPersonas) ?> <?= $cantidadPersonas === 1 ? 'persona' : 'personas' ?></strong>
    · ◇ Sugerido por PREVERIX indica una inferencia, no un hecho
</p>

<?php if ($datos['organizaciones'] !== []): ?>
    <section class="tarjeta directorio-bloque" aria-labelledby="organizacion-titulo">
        <h2 id="organizacion-titulo">Organización</h2>
        <?php foreach ($datos['organizaciones'] as $organizacion): ?>
            <h3><?= e($organizacion['razon_social']) ?></h3>
            <?php $afirmaciones = $organizacion['afirmaciones']; $compacta = false; require __DIR__ . '/afirmaciones.php'; ?>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<section class="directorio-bloque" aria-labelledby="cargos-titulo">
    <h2 id="cargos-titulo">Cargos</h2>
    <?php foreach ($datos['familias'] as $familia => $nombreFamilia): ?>
        <section class="directorio-familia" aria-labelledby="familia-<?= e($familia) ?>">
            <h3 id="familia-<?= e($familia) ?>"><?= e($nombreFamilia) ?></h3>
            <div class="directorio-cuadricula">
                <?php foreach ($datos['niveles'] as $nivel => $nombreNivel): ?>
                    <section class="tarjeta directorio-celda">
                        <h4><?= e($nombreNivel) ?></h4>
                        <?php $cargosCelda = $datos['celdas'][$familia][$nivel] ?? []; ?>
                        <?php if ($cargosCelda === []): ?>
                            <p class="directorio-secundario">Sin cargos en esta celda.</p>
                        <?php endif; ?>
                        <?php foreach ($cargosCelda as $cargo): ?>
                            <article class="directorio-registro" data-cargo-id="<?= e($cargo['id']) ?>">
                                <header>
                                    <h5>
                                        <span lang="<?= e($cargo['idioma_titulo']) ?>"><?= e($cargo['titulo_original']) ?></span>
                                        <span class="pildora alias"><?= e(strtoupper($cargo['idioma_titulo'])) ?></span>
                                    </h5>
                                    <?php if ($cargo['titulo_traducido'] !== null && $cargo['titulo_traducido'] !== ''): ?>
                                        <p class="directorio-secundario"><?= e($cargo['titulo_traducido']) ?></p>
                                    <?php endif; ?>
                                    <?php if ($cargo['codigo'] !== null): ?>
                                        <p class="directorio-secundario"><?= e($cargo['codigo']) ?> <?= insigniaSimulado($cargo['codigo']) ?></p>
                                    <?php endif; ?>
                                </header>
                                <dl class="directorio-metadatos">
                                    <div><dt>Área</dt><dd><?= datoDocumentado($cargo['area']) ?></dd></div>
                                    <div><dt>Tipo de sede</dt><dd><?= datoDocumentado($cargo['tipo_sede']) ?></dd></div>
                                    <div><dt>Titular</dt><dd><?= e(implode(' · ', $datos['titulares'][$cargo['id']] ?? ['Sin titular'])) ?></dd></div>
                                    <div>
                                        <dt>Autoridad de compra</dt>
                                        <?php foreach ($datos['autoridad'][$cargo['id']] ?? [] as $autoridad): ?>
                                            <dd><?= e($autoridad['valor']) ?> <?= insigniaEvidencia($autoridad['estado_evidencia']) ?></dd>
                                        <?php endforeach; ?>
                                        <?php if (!isset($datos['autoridad'][$cargo['id']])): ?><dd><?= datoDocumentado(null) ?></dd><?php endif; ?>
                                    </div>
                                </dl>
                                <?php $afirmaciones = $cargo['afirmaciones']; $compacta = true; require __DIR__ . '/afirmaciones.php'; ?>
                                <a class="directorio-enlace-detalle" href="<?= e(url('detalle', ['tipo' => 'cargo', 'id' => $cargo['id']])) ?>" aria-label="Ver evidencia (P3) de <?= e($cargo['titulo_original']) ?>">Ver evidencia (P3) →</a>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</section>

<section class="directorio-bloque" aria-labelledby="personas-titulo">
    <h2 id="personas-titulo">Personas</h2>
    <?php if ($datos['personas'] === []): ?>
        <p class="tarjeta directorio-secundario">No hay personas para estos filtros.</p>
    <?php else: ?>
        <div class="directorio-personas">
            <?php foreach ($datos['personas'] as $persona): ?>
                <article class="tarjeta directorio-registro" data-persona-id="<?= e($persona['id']) ?>">
                    <h3><?= e($persona['nombre']) ?></h3>
                    <p class="directorio-secundario"><?= e($persona['codigo']) ?> <?= insigniaSimulado($persona['codigo']) ?></p>
                    <dl class="directorio-metadatos">
                        <div><dt>Cargo</dt><dd><?= e(implode(' · ', $datos['cargosDePersona'][$persona['id']] ?? ['Sin cargo conocido'])) ?></dd></div>
                    </dl>
                    <?php $afirmaciones = $persona['afirmaciones']; $compacta = true; require __DIR__ . '/afirmaciones.php'; ?>
                    <a class="directorio-enlace-detalle" href="<?= e(url('detalle', ['tipo' => 'persona', 'id' => $persona['id']])) ?>" aria-label="Ver evidencia (P3) de <?= e($persona['nombre']) ?>">Ver evidencia (P3) →</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($datos['historicas'] !== []): ?>
    <section class="tarjeta directorio-bloque" aria-labelledby="historicas-titulo">
        <h2 id="historicas-titulo">Afirmaciones históricas</h2>
        <?php foreach ($datos['historicas'] as $sujeto): ?>
            <article class="directorio-registro">
                <h3>
                    <?= e($sujeto['nombre']) ?>
                    <?= insigniaSimulado($sujeto['codigo']) ?>
                </h3>
                <?php $afirmaciones = $sujeto['afirmaciones']; $compacta = $sujeto['tipo'] !== 'organizacion'; require __DIR__ . '/afirmaciones.php'; ?>
                <?php if ($compacta): ?>
                    <a class="directorio-enlace-detalle" href="<?= e(url('detalle', ['tipo' => $sujeto['tipo'], 'id' => $sujeto['id']])) ?>" aria-label="Ver evidencia (P3) de <?= e($sujeto['nombre']) ?>">Ver evidencia (P3) →</a>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
