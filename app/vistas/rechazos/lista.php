<section class="tarjeta">
    <?php if ($datos['rechazos'] === []): ?>
        <p class="directorio-secundario">No hay rechazos registrados.</p>
    <?php else: ?>
        <div class="tabla-contenedor" tabindex="0" role="region" aria-label="Intentos rechazados">
            <table class="tabla-rechazos">
                <thead>
                    <tr>
                        <th scope="col">Entidad</th>
                        <th scope="col">Motivo</th>
                        <th scope="col">Datos intentados</th>
                        <th scope="col">Origen</th>
                        <th scope="col">Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos['rechazos'] as $rechazo): ?>
                        <?php
                        $datosIntentados = json_encode(json_decode($rechazo['datos_intentados']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        ?>
                        <tr>
                            <td><?= e($rechazo['entidad']) ?></td>
                            <td><?= e($rechazo['motivo']) ?></td>
                            <td><pre class="rechazo-datos"><?= e($datosIntentados !== false ? $datosIntentados : $rechazo['datos_intentados']) ?></pre></td>
                            <td><?= e($rechazo['origen']) ?></td>
                            <td><?= e($rechazo['creado_en']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
