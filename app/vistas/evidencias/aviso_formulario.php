<?php if ($errores !== []): ?>
    <p class="aviso aviso-error ficha-bloque" role="alert">
        <?= e($errores['envio'] ?? 'La afirmación no se guardó. Revisa los campos indicados.') ?>
    </p>
<?php endif; ?>
