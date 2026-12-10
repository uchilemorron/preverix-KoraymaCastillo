<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($datos['titulo']) ?> · PREVERIX</title>
    <link rel="stylesheet" href="./assets/css/app.css?v=7">
    <?php $panel = in_array($datos['ruta'], ['auditoria','reporte','informes'], true); if ($panel): ?>
    <link rel="stylesheet" href="./assets/css/panel.css?v=2">
    <?php endif; ?>
    <link rel="stylesheet" href="./assets/css/interfaz.css?v=1" media="screen">
</head>
<body<?= $panel ? ' class="pv pv-'.e($datos['ruta']).'"' : '' ?>>
    <a class="saltar" href="#contenido">Ir al contenido</a>
    <header class="cabecera">
        <div class="cabecera-contenido">
            <a class="marca" href="<?= e(url()) ?>"<?= $datos['ruta'] === null ? ' aria-current="page"' : '' ?>>
                PREVERIX
                <span class="marca-lema">Mejor prever que corregir</span>
            </a>
            <?php require __DIR__ . '/navegacion.php'; ?>
            <details class="menu-movil">
                <summary>Menú</summary>
                <?php require __DIR__ . '/navegacion.php'; ?>
            </details>
        </div>
    </header>
    <main class="contenedor" id="contenido">
        <header class="encabezado-pagina">
            <?php if ($datos['ruta'] === null && isset($datos['conteos']) && $datos['mensajeError'] === null): ?>
                <span class="portada-etiqueta">Investigación comercial</span>
                <h1>Panel de evidencias</h1>
                <p>Consulta el expediente, identifica qué falta por verificar y revisa las acciones del plan R01.</p>
                <div class="portada-enlaces">
                    <a href="<?= e(url('expediente')) ?>">Abrir expediente <span aria-hidden="true">→</span></a>
                    <a href="<?= e(url('auditoria')) ?>">Ver mapa de investigación</a>
                </div>
            <?php else: ?>
                <?php if ($panel): ?><span class="pv-kicker">PREVERIX &nbsp; / &nbsp; INVESTIGACIÓN COMERCIAL</span><?php endif; ?>
                <h1><?= e($datos['titulo']) ?></h1>
                <p class="pv-original"><?= e($datos['ruta'] === 'plan' ? 'Valida las citas y revisa cada acción antes de aceptar la propuesta.' : ($panel ? 'PREVERIX · Investigación comercial · Ruta B' : $datos['descripcion'])) ?></p>
                <?php if ($panel): ?><p class="pv-sub"><?= e(match($datos['ruta']){
                    'auditoria'=>'Explora la evidencia por familia y nivel, y revisa qué falta por investigar.',
                    'reporte'=>'Consulta el expediente, las acciones propuestas y la evidencia que las respalda.',
                    'informes'=>'Consulta los resultados de cada auditoría guardada por n8n.'
                }) ?></p><?php endif; ?>
            <?php endif; ?>
        </header>
        <?= $contenido ?>
    </main>
</body>
</html>
