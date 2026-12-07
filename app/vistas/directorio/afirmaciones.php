<?php if ($afirmaciones !== []): ?>
    <?php
    $atributos = [
        'razon_social' => 'Razón social',
        'tipo_operacion' => 'Tipo de operación',
        'proceso_evaluacion_proveedores' => 'Proceso de evaluación de proveedores',
        'area' => 'Área',
        'situacion' => 'Situación',
        'funcion' => 'Función',
    ];
    ?>
    <ul class="directorio-afirmaciones">
        <?php foreach ($afirmaciones as $afirmacion): ?>
            <li data-estado="<?= e($afirmacion['estado_evidencia']) ?>" data-vigencia="<?= e($afirmacion['estado_vigencia']) ?>">
                <span class="directorio-atributo"><?= e($atributos[$afirmacion['atributo']] ?? ucfirst(str_replace('_', ' ', $afirmacion['atributo']))) ?></span>
                <p><?= e($afirmacion['valor']) ?></p>
                <div class="directorio-estados">
                    <?= insigniaEvidencia($afirmacion['estado_evidencia']) ?>
                    <?= insigniaVigencia($afirmacion['estado_vigencia']) ?>
                </div>
                <p class="directorio-fuente">
                    Fuente: <?= e($afirmacion['fuente_referencia']) ?>
                    <?= insigniaSimulado($afirmacion['fuente_codigo']) ?>
                </p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
