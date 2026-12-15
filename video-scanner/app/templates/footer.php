<?php declare(strict_types=1); ?>
</main>

<footer class="site-footer">
    <div class="container">
        <p>
            Usa esta herramienta solo con contenido cuyo uso y descarga estén permitidos.
            <?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?>
        </p>
    </div>
</footer>

<script src="<?= e(base_url('assets/js/app.js')) ?>?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
