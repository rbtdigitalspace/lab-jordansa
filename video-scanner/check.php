<?php
declare(strict_types=1);

/**
 * Verifica un video encontrado en el escaneo y responde en JSON
 * si está libre o protegido. Lo llama assets/js/app.js fila por fila.
 */
require __DIR__ . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$id = (string) ($_GET['id'] ?? '');
$video = $_SESSION['videos'][$id] ?? null;

if (!preg_match('/^[a-f0-9]{16}$/', $id) || $video === null) {
    responder(['estado' => 'error', 'etiqueta' => 'Expirado', 'detalle' => 'Vuelve a escanear la página.'], 404);
}

if (!rate_limit('check', MAX_CHECKS_PER_HOUR)) {
    responder(['estado' => 'error', 'etiqueta' => 'Límite', 'detalle' => 'Demasiadas verificaciones. Intenta más tarde.'], 429);
}

// Liberar la sesión: así varias filas se verifican al mismo tiempo
session_write_close();

try {
    $probe = Probe::fetch($video['url'], 10);
    $resultado = Probe::evaluate($probe, $video['kind']);
    $resultado['size'] = $probe['size'];
    $resultado['descargable'] = $resultado['estado'] === Probe::LIBRE && $video['kind'] === VideoResult::DIRECT;
    responder($resultado);
} catch (Throwable $ex) {
    responder(['estado' => 'error', 'etiqueta' => 'Sin respuesta', 'detalle' => $ex->getMessage(), 'size' => 0, 'descargable' => false]);
}
