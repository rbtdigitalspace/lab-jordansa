<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

// Si alguien entra directo sin enviar el formulario, vuelve al inicio
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url());
    exit;
}

$pageUrl    = trim((string) ($_POST['page_url'] ?? ''));
$errorTitle = '';
$errorText  = '';
$videos     = [];
$totalEncontrados = 0;
$pageInfo   = null;

try {
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        throw new RuntimeException('La sesión expiró. Vuelve a la página de inicio e inténtalo otra vez.');
    }

    if (!rate_limit('scan', MAX_SCANS_PER_HOUR)) {
        throw new RuntimeException('Alcanzaste el límite de escaneos por hora. Intenta más tarde.');
    }

    $pageInfo = (new PageFetcher())->fetch($pageUrl);
    $videos = (new VideoParser())->parse($pageInfo['html'], $pageInfo['effective_url']);
    $totalEncontrados = count($videos);
    $videos = array_slice($videos, 0, MAX_VIDEOS_PER_SCAN);

    // Se guardan en la sesión: la descarga solo acepta videos encontrados aquí
    $_SESSION['videos'] = [];
    foreach ($videos as $video) {
        $_SESSION['videos'][$video->id] = $video->toArray();
    }
} catch (HttpStatusException $ex) {
    $errorTitle = $ex->title;
    $errorText  = $ex->detail;
} catch (Throwable $ex) {
    $errorTitle = 'No se pudo escanear la página';
    $errorText  = $ex->getMessage();
}

$pageTitle = 'Resultados';
require __DIR__ . '/app/templates/header.php';
?>

<section class="results-page">
    <a href="<?= e(base_url()) ?>" class="back-link">← Volver</a>

    <h2>Resultados del escaneo</h2>

    <?php if ($errorTitle !== ''): ?>
        <?php require __DIR__ . '/app/templates/error-box.php'; ?>
    <?php endif; ?>

    <?php if ($pageInfo !== null): ?>
        <div class="scan-summary">
            <p>
                Página analizada:
                <a href="<?= e($pageInfo['effective_url']) ?>" target="_blank" rel="noopener noreferrer">
                    <?= e($pageInfo['effective_url']) ?>
                </a>
            </p>
            <p>Videos encontrados: <strong><?= $totalEncontrados ?></strong>
                <?php if ($totalEncontrados > count($videos)): ?>
                    (se muestran los primeros <?= count($videos) ?>)
                <?php endif; ?>
            </p>
            <?php if (count($videos) > 0): ?>
                <p class="summary-states" id="summary">
                    <span class="state state-libre">Libres: <b data-count="libre">0</b></span>
                    <span class="state state-protegido">Protegidos: <b data-count="protegido">0</b></span>
                    <span class="state state-otro">Otros: <b data-count="otro">0</b></span>
                    <span class="state state-checking">Pendientes: <b data-count="pendiente"><?= count($videos) ?></b></span>
                </p>
            <?php endif; ?>
        </div>

        <?php if (count($videos) === 0): ?>
            <div class="notice">
                No se encontraron videos en el HTML público de esta página. Es posible que el
                sitio cargue el reproductor con JavaScript, use un servicio externo o un formato
                que no se declara en el HTML.
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="video-table" data-check-url="<?= e(base_url('check.php')) ?>">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="sel-all" checked aria-label="Seleccionar todos"></th>
                            <th>#</th>
                            <th>Vista</th>
                            <th>Video</th>
                            <th>Tipo</th>
                            <th>Estado</th>
                            <th>Tamaño</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($videos as $i => $video): $n = $i + 1; ?>
                            <?php require __DIR__ . '/app/templates/video-row.php'; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <section class="colab-panel" id="colab">
                <h3>Descargar con Google Colab</h3>
                <p>
                    Genera un script de Python con los videos marcados. Usa <strong>yt-dlp</strong>,
                    una herramienta de código abierto que mantiene una comunidad en GitHub y que
                    reconoce más de mil sitios. Se ejecuta en Google Colab, no en este hosting.
                </p>

                <div class="colab-options">
                    <label>Calidad máxima
                        <select id="colab-quality">
                            <option value="360">360p</option>
                            <option value="480">480p</option>
                            <option value="720" selected>720p</option>
                            <option value="1080">1080p</option>
                        </select>
                    </label>
                    <label>Guardar en
                        <select id="colab-dest">
                            <option value="drive" selected>Google Drive (carpeta VideoScanner)</option>
                            <option value="zip">Descargar un .zip a mi equipo</option>
                        </select>
                    </label>
                    <span class="colab-count"><b id="colab-n">0</b> videos marcados</span>
                </div>

                <div class="colab-actions">
                    <button type="button" class="button" id="colab-copy">1. Copiar script</button>
                    <a class="button button-secondary" id="colab-open" href="https://colab.research.google.com/#create=true"
                       target="_blank" rel="noopener noreferrer">2. Abrir Google Colab</a>
                    <span class="colab-msg" id="colab-msg"></span>
                </div>

                <ol class="colab-steps">
                    <li>Copia el script.</li>
                    <li>Abre Google Colab: se crea un cuaderno nuevo con tu cuenta de Google.</li>
                    <li>Pega el script en la celda y presiona <kbd>Ctrl</kbd> + <kbd>Enter</kbd> (o el botón ▶).</li>
                    <li>Si elegiste Drive, autoriza el acceso cuando Colab lo pida.</li>
                </ol>

                <details>
                    <summary>Ver el script</summary>
                    <textarea id="colab-script" readonly rows="14"></textarea>
                </details>

                <div class="notice">
                    Uso responsable: descarga solo contenido propio, con licencia abierta o con permiso
                    de su autor. Algunas plataformas, como YouTube, no permiten descargar en sus
                    términos de uso, y algunos videos pueden fallar por restricciones del sitio.
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/app/templates/footer.php'; ?>
