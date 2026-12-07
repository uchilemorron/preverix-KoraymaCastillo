<?php
$etiquetas = [
    'organizaciones' => 'Organizaciones',
    'expedientes' => 'Expedientes',
    'cargos' => 'Cargos',
    'personas' => 'Personas',
    'vinculos' => 'Vínculos',
    'fuentes' => 'Fuentes',
    'afirmaciones' => 'Afirmaciones',
    'celdas' => 'Celdas de la matriz',
    'acciones' => 'Acciones',
    'rechazos' => 'Rechazos',
];
?>
<?php if ($datos['mensajeError'] !== null): ?>
    <p class="aviso aviso-error" role="alert"><?= e($datos['mensajeError']) ?></p>
<?php else: ?>
    <dl class="resumen">
        <?php foreach ($etiquetas as $clave => $etiqueta): ?>
            <div class="tarjeta indicador">
                <dt><?= e($etiqueta) ?></dt>
                <dd><?= e($datos['conteos'][$clave]) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
<?php endif; ?>
