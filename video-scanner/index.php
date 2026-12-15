<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$pageTitle = '';
require __DIR__ . '/app/templates/header.php';
?>

<section class="hero">
    <h2>Escanear una página</h2>

    <p>
        Escribe la dirección pública de una página. El sistema busca los videos que
        declara en su HTML: etiquetas &lt;video&gt;, metadatos Open Graph y datos estructurados.
    </p>

    <form action="<?= e(base_url('scan.php')) ?>" method="post" class="scan-form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <label for="page_url">URL de la página</label>
        <input type="url" id="page_url" name="page_url"
               placeholder="https://ejemplo.com/articulo" required maxlength="2048">

        <button type="submit" class="button">Escanear página</button>
    </form>

    <div class="notice">
        La aplicación no accede a cuentas privadas, no evade DRM y no salta
        restricciones de pago o de acceso.
    </div>

    <div class="tips">
        <h3>Para tener en cuenta</h3>
        <ul>
            <li>Las redes sociales y los grandes portales suelen responder <strong>403</strong>:
                no permiten que un servidor lea su contenido. No es un error del sistema.</li>
            <li>Para probar, usa fuentes que permiten descargar, como páginas de archivo de
                <strong>Wikimedia Commons</strong> o de <strong>Internet Archive</strong>.</li>
            <li>Solo los resultados marcados como <strong>Video directo</strong> se pueden descargar.
                El streaming (m3u8/mpd) y los reproductores embebidos se abren en el navegador.</li>
        </ul>
    </div>
</section>

<?php require __DIR__ . '/app/templates/footer.php'; ?>
