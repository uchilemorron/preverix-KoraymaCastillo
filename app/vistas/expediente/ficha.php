<?php
$familias = [
    'compras_bienes' => 'Compras de bienes',
    'contratos' => 'Contratos',
    'materiales_almacenes' => 'Materiales y almacenes',
];
$niveles = [
    'gerencia' => 'Gerencia',
    'jefatura_superintendencia' => 'Jefatura / superintendencia',
    'profesional' => 'Profesional',
];
$estadosInvestigacion = [
    'sin_iniciar' => 'Sin iniciar',
    'en_curso' => 'En curso',
    'con_evidencia' => 'Con evidencia',
    'vacio' => 'Vacío (investigada sin resultados)',
];
$estadosR00 = [
    'en_curso' => 'En curso',
    'cerrado_parcial' => 'Cerrado parcial',
    'cerrado_total' => 'Cerrado total',
];
$ficha = $datos['ficha'];
$creando = $datos['creando'];
?>
<?php if ($datos['mensaje'] !== null): ?>
    <p class="aviso aviso-error ficha-bloque" role="alert"><?= e($datos['mensaje']) ?></p>
<?php elseif ($datos['aviso'] !== null): ?>
    <p class="aviso aviso-exito ficha-bloque" role="status"><?= e($datos['aviso']) ?></p>
<?php endif; ?>

<?php if ($ficha !== null): ?>
    <section class="tarjeta ficha-bloque" aria-labelledby="cliente-titulo">
        <h2 id="cliente-titulo">Cliente</h2>
        <dl class="ficha-meta">
            <div>
                <dt>Razón social</dt>
                <dd><?= e($ficha['razon_social']) ?></dd>
            </div>
            <div>
                <dt>Alias</dt>
                <dd>
                    <?php foreach ($datos['alias'] as $alias): ?>
                        <span class="pildora alias" lang="<?= e($alias['idioma']) ?>"><?= e($alias['alias']) ?></span>
                    <?php endforeach; ?>
                    <?php if ($datos['alias'] === []): ?>—<?php endif; ?>
                </dd>
            </div>
            <div>
                <dt>Estado R00</dt>
                <dd><?= e($estadosR00[$ficha['estado_r00']]) ?></dd>
            </div>
            <div>
                <dt>Fecha de cierre</dt>
                <dd><?= e($ficha['fecha_cierre'] ?? '—') ?></dd>
            </div>
        </dl>
    </section>
<?php endif; ?>

<?php if ($ficha !== null || $creando): ?>
    <section class="tarjeta ficha-bloque" aria-labelledby="datos-titulo">
        <h2 id="datos-titulo">Datos del expediente</h2>
        <form method="post" action="<?= e(url('expediente')) ?>">
            <?= campoCsrf() ?>
            <div class="formulario-columnas">
                <?php if ($creando): ?>
                    <input type="hidden" name="accion" value="crear">
                    <?php
                    $cliente = $datos['valores']['organizacion_id'] ?? '';
                    $errorCliente = $datos['errores']['organizacion_id'] ?? null;
                    ?>
                    <div class="campo campo-ancho">
                        <label for="organizacion_id">Cliente</label>
                        <select id="organizacion_id" name="organizacion_id" required
                            <?php if ($errorCliente !== null): ?>aria-invalid="true" aria-describedby="organizacion_id-error"<?php endif; ?>>
                            <option value="">Selecciona el cliente</option>
                            <?php foreach ($datos['clientes'] as $opcionCliente): ?>
                                <option value="<?= e($opcionCliente['id']) ?>"<?= (string) $opcionCliente['id'] === $cliente ? ' selected' : '' ?>>
                                    <?= e($opcionCliente['razon_social']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($errorCliente !== null): ?>
                            <p class="error-campo" id="organizacion_id-error"><?= e($errorCliente) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php foreach ($datos['campos'] as $campo => $regla): ?>
                    <?php
                    $valor = $datos['valores'][$campo] ?? '';
                    $error = $datos['errores'][$campo] ?? null;
                    $multilinea = $regla['multilinea'] ?? false;
                    $obligatorio = $regla['obligatorio'] ?? false;
                    ?>
                    <div class="campo<?= $multilinea ? ' campo-ancho' : '' ?>">
                        <label for="<?= e($campo) ?>"><?= e($regla['etiqueta']) ?></label>
                        <?php if (isset($regla['opciones'])): ?>
                            <select id="<?= e($campo) ?>" name="<?= e($campo) ?>"<?= $obligatorio ? ' required' : '' ?>
                                <?php if ($error !== null): ?>aria-invalid="true" aria-describedby="<?= e($campo) ?>-error"<?php endif; ?>>
                                <option value="" disabled<?= !isset($regla['opciones'][$valor]) ? ' selected' : '' ?>>Selecciona una ruta</option>
                                <?php foreach ($regla['opciones'] as $opcion => $texto): ?>
                                    <option value="<?= e($opcion) ?>"<?= $opcion === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($multilinea): ?>
                            <textarea id="<?= e($campo) ?>" name="<?= e($campo) ?>" rows="3"<?= $obligatorio ? ' required' : '' ?>
                                <?php if (isset($regla['maximo'])): ?>maxlength="<?= e($regla['maximo']) ?>"<?php endif; ?>
                                <?php if ($error !== null): ?>aria-invalid="true" aria-describedby="<?= e($campo) ?>-error"<?php endif; ?>><?= "\n" . e($valor) ?></textarea>
                        <?php else: ?>
                            <input type="text" id="<?= e($campo) ?>" name="<?= e($campo) ?>" value="<?= e($valor) ?>"<?= $obligatorio ? ' required' : '' ?>
                                <?php if (isset($regla['maximo'])): ?>maxlength="<?= e($regla['maximo']) ?>"<?php endif; ?>
                                <?php if ($error !== null): ?>aria-invalid="true" aria-describedby="<?= e($campo) ?>-error"<?php endif; ?>>
                        <?php endif; ?>
                        <?php if ($error !== null): ?>
                            <p class="error-campo" id="<?= e($campo) ?>-error"><?= e($error) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="guardar-ficha" type="submit"><?= $creando ? 'Crear expediente' : 'Guardar cambios' ?></button>
        </form>
    </section>
<?php endif; ?>

<section class="tarjeta" aria-labelledby="matriz-titulo">
    <h2 id="matriz-titulo">Matriz de investigación</h2>
    <div class="tabla-contenedor" tabindex="0" role="region" aria-labelledby="matriz-titulo">
        <table class="matriz-expediente" aria-labelledby="matriz-titulo">
            <thead>
                <tr>
                    <th scope="col">Familia funcional</th>
                    <?php foreach ($niveles as $nombre): ?>
                        <th scope="col"><?= e($nombre) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($familias as $familia => $nombreFamilia): ?>
                    <tr>
                        <th scope="row"><?= e($nombreFamilia) ?></th>
                        <?php foreach ($niveles as $nivel => $nombreNivel): ?>
                            <?php $celda = $datos['matriz'][$familia][$nivel] ?? null; ?>
                            <td>
                                <?php if ($celda === null): ?>
                                    Sin registrar
                                <?php else: ?>
                                    <dl>
                                        <div><dt>Aplica</dt><dd><?= e((int) $celda['aplica'] === 1 ? 'Sí' : 'No') ?></dd></div>
                                        <div><dt>Prioridad</dt><dd><?= e(ucfirst($celda['prioridad'])) ?></dd></div>
                                        <div><dt>Orden crítico</dt><dd><?= e($celda['orden_critico'] ?? '—') ?></dd></div>
                                        <div><dt>Estado</dt><dd><?= e($estadosInvestigacion[$celda['estado_investigacion']]) ?></dd></div>
                                    </dl>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
