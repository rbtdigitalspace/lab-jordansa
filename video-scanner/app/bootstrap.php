<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/UrlValidator.php';
require_once __DIR__ . '/HttpClient.php';
require_once __DIR__ . '/PageFetcher.php';
require_once __DIR__ . '/VideoResult.php';
require_once __DIR__ . '/VideoParser.php';
require_once __DIR__ . '/Probe.php';

ini_set('display_errors', '0');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('vscan');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

/** Escapar texto para HTML */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * URL relativa a la carpeta del proyecto.
 * Funciona aunque la carpeta se renombre o se mueva.
 */
function base_url(string $path = ''): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = rtrim($dir, '/');
    return $dir . '/' . ltrim($path, '/');
}

/** Token contra envíos falsos de formularios (CSRF) */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/**
 * Límite simple por sesión: devuelve true si todavía se permite la acción.
 */
function rate_limit(string $key, int $max, int $windowSeconds = 3600): bool
{
    $now = time();
    $hits = array_filter(
        $_SESSION['rate'][$key] ?? [],
        fn(int $t) => $t > $now - $windowSeconds
    );

    if (count($hits) >= $max) {
        $_SESSION['rate'][$key] = $hits;
        return false;
    }

    $hits[] = $now;
    $_SESSION['rate'][$key] = array_values($hits);
    return true;
}

/** Mensaje claro según el código HTTP que devolvió el sitio externo */
function explain_http_status(int $code): array
{
    if ($code === 401 || $code === 403) {
        return [
            'title' => "El sitio rechazó el acceso (HTTP {$code})",
            'text'  => 'No es un error del sistema. El sitio no permite que un servidor lea o descargue '
                     . 'su contenido. Suele pasar con redes sociales y grandes portales, que protegen '
                     . 'sus videos con sesión, cookies o enlaces temporales. Un plugin del navegador sí '
                     . 'puede porque usa tu propia sesión. Prueba con fuentes que permiten descargar, '
                     . 'como Wikimedia Commons o Internet Archive.',
        ];
    }

    if ($code === 404 || $code === 410) {
        return [
            'title' => "No se encontró el recurso (HTTP {$code})",
            'text'  => 'La dirección ya no existe o el enlace era temporal y caducó. '
                     . 'Vuelve a escanear la página para obtener enlaces nuevos.',
        ];
    }

    if ($code === 429) {
        return [
            'title' => 'Demasiadas solicitudes (HTTP 429)',
            'text'  => 'El sitio está limitando las consultas. Espera unos minutos y vuelve a intentarlo.',
        ];
    }

    if ($code >= 500) {
        return [
            'title' => "El sitio tuvo un error interno (HTTP {$code})",
            'text'  => 'El problema está en el sitio externo. Intenta más tarde.',
        ];
    }

    return [
        'title' => "El sitio respondió con el código HTTP {$code}",
        'text'  => 'No se pudo completar la operación.',
    ];
}
