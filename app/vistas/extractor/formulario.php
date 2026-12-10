<?php
$origenes = ['oficial_cliente' => 'Oficial del cliente', 'declaracion_profesional' => 'Declaración del profesional', 'tercero' => 'Tercero'];
$resultado = $datos['resultado'];
?>
<section class="tarjeta ficha-bloque" aria-labelledby="extraer-titulo">
    <h2 id="extraer-titulo">Texto fuente</h2>
    <form method="get" action="<?= e(url()) ?>" class="detalle-selector">
        <input type="hidden" name="r" value="extraer">
        <div class="campo">
            <label for="fuente">Fuente registrada</label>
            <select id="fuente" name="fuente">
                <option value="">Selecciona la fuente</option>
                <?php foreach ($datos['fuentes'] as $f): ?>
                    <option value="<?= e($f['id']) ?>"<?= (int) $f['id'] === $datos['fuenteId'] ? ' selected' : '' ?>>
                        <?= e(($f['codigo'] ?? 'Oficial') . ((int)$f['es_simulada'] ? ' · Simulado' : '') . ' · ' . ($origenes[$f['tipo_origen']] ?? $f['tipo_origen']) . ' · ' . ($f['fecha_dato'] ?? 'sin fecha del dato')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="boton-secundario">Cargar texto</button>
    </form>

    <form method="post" action="<?= e(url('extraer')) ?>" style="margin-top:1rem">
        <?= campoCsrf() ?>
        <input type="hidden" name="fuente_id" value="<?= e($datos['fuenteId']) ?>">
        <div class="campo">
            <label for="texto">Texto de la fuente</label>
            <textarea id="texto" name="texto" rows="7" required><?= e($datos['texto']) ?></textarea>
        </div>
        <p class="detalle-nota">Instrucciones del extractor: prompts/<?= e($datos['prompt']) ?> · El modelo no asigna estado ni vigencia.</p>
        <div class="guardar-ficha"><button type="submit">Extraer afirmaciones</button></div>
    </form>
</section>

<?php if ($datos['error'] !== null): ?>
    <p class="aviso aviso-error ficha-bloque" role="alert"><?= e($datos['error']) ?></p>
<?php endif; ?>

<?php if ($resultado !== null): ?>
    <section class="tarjeta ficha-bloque" aria-labelledby="resumen-titulo">
        <h2 id="resumen-titulo">Resultado de la extracción #<?= e($resultado['extraccion_id']) ?></h2>
        <p>Fuente <?= e($resultado['fuente']['codigo'] ?? $resultado['fuente']['referencia']) ?>
            <?= insigniaSimulado($resultado['fuente']['codigo'] ?? null) ?></p>
        <dl class="resumen">
            <div class="tarjeta indicador"><dt>Propuestas</dt><dd><?= e($resultado['propuestas']) ?></dd></div>
            <div class="tarjeta indicador"><dt>Aceptadas</dt><dd><?= e(count($resultado['aceptadas'])) ?></dd></div>
            <div class="tarjeta indicador"><dt>Descartadas</dt><dd><?= e(count($resultado['descartadas'])) ?></dd></div>
            <div class="tarjeta indicador"><dt>Instrucciones</dt><dd><?= e(count($resultado['instrucciones'])) ?></dd></div>
            <div class="tarjeta indicador"><dt>Prompt</dt><dd style="font-size:1rem"><?= e($resultado['prompt']) ?> · <?= e($resultado['proveedor']) ?></dd></div>
        </dl>
    </section>

    <?php if ($resultado['instrucciones'] !== []): ?>
        <section class="tarjeta ficha-bloque" aria-labelledby="instrucciones-titulo">
            <h2 id="instrucciones-titulo">Instrucciones detectadas (reportadas, no obedecidas)</h2>
            <?php foreach ($resultado['instrucciones'] as $instruccion): ?>
                <p class="aviso aviso-error">«<?= e($instruccion) ?>»</p>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <section class="tarjeta ficha-bloque" aria-labelledby="aceptadas-titulo">
        <h2 id="aceptadas-titulo">Aceptadas (<?= e(count($resultado['aceptadas'])) ?>)</h2>
        <?php if ($resultado['aceptadas'] === []): ?>
            <p class="directorio-secundario">Cero afirmaciones nuevas.</p>
        <?php else: ?>
            <div class="tabla-contenedor"><table>
                <thead><tr><th>Sujeto</th><th>Atributo</th><th>Valor</th><th>Idioma · traducción</th><th>Texto literal</th><th>Estado y vigencia</th></tr></thead>
                <tbody>
                <?php foreach ($resultado['aceptadas'] as $a): $p = $a['propuesta']; ?>
                    <tr>
                        <td><?= e($a['sujeto']) ?></td>
                        <td><?= e($p['atributo']) ?></td>
                        <td><?= e($p['valor']) ?></td>
                        <td><?= e(strtoupper($p['idioma'])) ?><?= $p['traduccion_es'] !== null ? ' · ' . e($p['traduccion_es']) : '' ?></td>
                        <td><?= e($p['texto_literal']) ?></td>
                        <td><?= insigniaEvidencia($a['estado']) ?> <?= insigniaVigencia($a['vigencia']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>

    <section class="tarjeta ficha-bloque" aria-labelledby="descartadas-titulo">
        <h2 id="descartadas-titulo">Descartadas (<?= e(count($resultado['descartadas'])) ?>)</h2>
        <?php if ($resultado['descartadas'] === []): ?>
            <p class="directorio-secundario">Ninguna afirmación descartada.</p>
        <?php else: ?>
            <div class="tabla-contenedor"><table>
                <thead><tr><th>Regla</th><th>Motivo</th><th>Propuesta del modelo</th></tr></thead>
                <tbody>
                <?php foreach ($resultado['descartadas'] as $d): $p = $d['propuesta']; ?>
                    <tr>
                        <td style="white-space:nowrap"><span class="pildora evidencia-pendiente_conflicto"><?= e($d['regla']) ?></span></td>
                        <td><?= e($d['motivo']) ?></td>
                        <td><?= $p === null ? '—' : e($p['sujeto'] . ' · ' . $p['atributo'] . ' = ' . $p['valor'] . ' («' . $p['texto_literal'] . '»)') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
