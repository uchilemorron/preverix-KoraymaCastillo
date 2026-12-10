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
    <?php require __DIR__ . '/dia5/iconos.php'; ?>
    <h2 class="titulo-resumen">Registros del expediente</h2>
    <dl class="resumen resumen-inicio">
        <?php foreach ($etiquetas as $clave => $etiqueta): ?>
            <div class="tarjeta indicador">
                <dt><?= $icono(match ($clave) {
                    'organizaciones' => 'mina', 'personas', 'cargos' => 'personas',
                    'vinculos', 'acciones' => 'ruta', 'celdas' => 'mapa',
                    'afirmaciones' => 'ok', 'rechazos' => 'alerta', default => 'documento',
                }) ?><?= e($etiqueta) ?></dt>
                <dd><?= e($datos['conteos'][$clave]) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <nav class="atajos" aria-label="Tareas del expediente">
        <a href="<?= e(url('extraer')) ?>"><?= $icono('documento') ?><span>Extraer afirmaciones<small>Analiza el texto de una fuente registrada.</small></span></a>
        <a href="<?= e(url('directorio')) ?>"><?= $icono('personas') ?><span>Consultar directorio<small>Revisa cargos, personas y sus fuentes.</small></span></a>
        <a href="<?= e(url('reporte')) ?>"><?= $icono('ruta') ?><span>Revisar reporte R01<small>Consulta las acciones y exporta el PDF.</small></span></a>
    </nav>
<?php endif; ?>
