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
</head>
<body<?= $panel ? ' class="pv pv-'.e($datos['ruta']).'"' : '' ?>>
    <a class="saltar" href="#contenido">Ir al contenido</a>
    <header class="cabecera">
        <div class="cabecera-contenido">
            <a class="marca" href="<?= e(url()) ?>"<?= $datos['ruta'] === null ? ' aria-current="page"' : '' ?>>
                PREVERIX
                <span class="marca-lema">Mejor prever que corregir</span>
            </a>
            <nav class="pestanas" aria-label="Navegación principal">
                <?php foreach ($datos['menu'] as $rutaMenu => $etiqueta): ?>
                    <a href="<?= e(url($rutaMenu)) ?>"<?= $datos['ruta'] === $rutaMenu ? ' aria-current="page"' : '' ?>>
                        <?= e($etiqueta) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>
    <main class="contenedor" id="contenido">
        <header class="encabezado-pagina">
            <?php if ($panel): ?><span class="pv-kicker">PREVERIX &nbsp; / &nbsp; DÍA 5 &nbsp; / &nbsp; RUTA B</span><?php endif; ?>
            <h1><?= e($datos['titulo']) ?></h1>
            <p class="pv-original"><?= e($datos['descripcion']) ?></p>
            <?php if ($panel): ?><p class="pv-sub"><?= e(match($datos['ruta']){
                'auditoria'=>'Explora la evidencia por familia y nivel, y revisa qué falta por investigar.',
                'reporte'=>'Consulta el expediente, las acciones propuestas y la evidencia que las respalda.',
                'informes'=>'Consulta los resultados de cada auditoría guardada por n8n.'
            }) ?></p><?php endif; ?>
        </header>
        <?= $contenido ?>
    </main>
</body>
</html>
