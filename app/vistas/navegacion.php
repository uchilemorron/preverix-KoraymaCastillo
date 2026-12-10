<nav class="pestanas" aria-label="Navegación principal">
    <?php foreach ($datos['menu'] as $rutaMenu => $etiqueta): ?>
        <a href="<?= e(url($rutaMenu)) ?>"<?= $datos['ruta'] === $rutaMenu ? ' aria-current="page"' : '' ?>>
            <?= e($etiqueta) ?>
        </a>
    <?php endforeach; ?>
</nav>
