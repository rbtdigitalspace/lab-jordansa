<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

/**
 * Muestra una página de error clara (solo si todavía no se envió el archivo).
 */
function render_error(string $errorTitle, string $errorText, int $httpCode = 400): void
{
    if (headers_sent()) {
        return;
    }
    http_response_code($httpCode);
    $pageTitle = 'No se pudo descargar';
    require __DIR__ . '/app/templates/header.php';
    echo '<section class="results-page">';
    echo '<a href="javascript:history.back()" class="back-link">← Volver a los resultados</a>';
    echo '<h2>No se pudo descargar</h2>';
    require __DIR__ . '/app/templates/error-box.php';
    echo '</section>';
    require __DIR__ . '/app/templates/footer.php';
}

/** Nombre de archivo seguro a partir del título */
function safe_filename(string $title, string $url, string $mime): string
{
    $ext = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    if (!in_array($ext, DIRECT_VIDEO_EXTENSIONS, true)) {
        $porMime = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/ogg' => 'ogv', 'video/quicktime' => 'mov', 'video/x-m4v' => 'm4v'];
        $ext = $porMime[$mime] ?? 'mp4';
    }

    $base = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title) ?: 'video';
    $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', $base);
    $base = trim(substr((string) $base, 0, 80), '-.');

    return ($base !== '' ? $base : 'video') . '.' . $ext;
}

try {
    // 1. Solo se descargan videos que aparecieron en un escaneo de esta sesión
    $id = (string) ($_GET['id'] ?? '');
    $video = $_SESSION['videos'][$id] ?? null;

    if (!preg_match('/^[a-f0-9]{16}$/', $id) || $video === null) {
        render_error(
            'El enlace de descarga expiró',
            'Vuelve a escanear la página para generar enlaces nuevos.',
            404
        );
        exit;
    }

    if ($video['kind'] !== VideoResult::DIRECT) {
        render_error(
            'Este recurso no es un archivo de video',
            'Es streaming o un reproductor. Ábrelo en el navegador.',
            400
        );
        exit;
    }

    if (ALLOWED_DOWNLOAD_HOSTS) {
        $host = strtolower((string) parse_url($video['url'], PHP_URL_HOST));
        if (!in_array($host, ALLOWED_DOWNLOAD_HOSTS, true)) {
            render_error('Dominio no permitido', 'Este sistema solo descarga de los dominios configurados.', 403);
            exit;
        }
    }

    if (!rate_limit('download', MAX_DOWNLOADS_PER_HOUR)) {
        render_error('Límite alcanzado', 'Alcanzaste el máximo de descargas por hora. Intenta más tarde.', 429);
        exit;
    }

    // Liberar la sesión para no bloquear otras pestañas mientras descarga
    session_write_close();

    // 2. Prueba: pedimos solo el primer byte para ver el estado, el tipo y el tamaño
    $probe = Probe::fetch($video['url']);

    if ($probe['status'] >= 400) {
        $info = explain_http_status($probe['status']);
        render_error($info['title'], $info['text'], 502);
        exit;
    }

    $mime = $probe['mime'];

    if (str_contains($mime, 'html') || str_contains($mime, 'json') || str_starts_with($mime, 'text/')) {
        render_error(
            'El servidor devolvió una página, no un video',
            'Suele pasar cuando el sitio pide iniciar sesión o cuando el enlace era temporal y caducó.',
            502
        );
        exit;
    }

    $size = $probe['size'];

    if ($size > MAX_DOWNLOAD_SIZE) {
        render_error(
            'El video es demasiado grande',
            'Pesa ' . round($size / 1048576) . ' MB y el máximo es ' . round(MAX_DOWNLOAD_SIZE / 1048576) . ' MB. Ábrelo en el navegador.',
            413
        );
        exit;
    }

    // 3. Descarga real: los encabezados se envían recién con el primer dato correcto
    @set_time_limit(DOWNLOAD_TIMEOUT + 30);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $filename = safe_filename((string) $video['title'], $probe['url'], $mime);
    $sent = 0;
    $remoteStatus = 0;
    $tooBig = false;

    $resp = HttpClient::request($probe['url'], [
        'timeout'  => DOWNLOAD_TIMEOUT,
        'encoding' => 'identity',
        'headers'  => ['Accept: video/*,*/*;q=0.5'],
    ], function (string $chunk, array $r) use (&$sent, &$remoteStatus, &$tooBig, $filename, $size): bool {
        $remoteStatus = $r['status'];

        if ($r['status'] < 200 || $r['status'] >= 300) {
            return false;                      // nunca guardar una página de error como video
        }

        if ($sent === 0 && !headers_sent()) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store');
            header('X-Accel-Buffering: no');
            if ($size > 0) {
                header('Content-Length: ' . $size);
            }
        }

        $sent += strlen($chunk);
        if ($sent > MAX_DOWNLOAD_SIZE) {
            $tooBig = true;
            return false;
        }

        echo $chunk;
        flush();
        return !connection_aborted();          // si el usuario cancela, se corta
    });

    if ($sent === 0) {
        if ($remoteStatus >= 400 || $resp['status'] >= 400) {
            $info = explain_http_status(max($remoteStatus, $resp['status']));
            render_error($info['title'], $info['text'], 502);
        } else {
            render_error('La descarga no pudo completarse', $resp['error'] ?: 'El servidor no envió datos.', 502);
        }
    }
    // Si $tooBig es true, el archivo queda incompleto: el tamaño no venía declarado.
} catch (Throwable $ex) {
    render_error('La descarga no pudo completarse', $ex->getMessage(), 502);
}
