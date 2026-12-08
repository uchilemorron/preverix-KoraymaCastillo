<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($datos['titulo']) ?> · PREVERIX</title>
    <link rel="stylesheet" href="./assets/css/app.css?v=3">
</head>
<body>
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
            <h1><?= e($datos['titulo']) ?></h1>
            <p><?= e($datos['descripcion']) ?></p>
        </header>
        <?= $contenido ?>
    </main>
</body>
</html>
