<?php
declare(strict_types=1);

/**
 * Consulta un video pidiendo solo el primer byte.
 * Así se sabe si está libre o protegido sin descargarlo.
 */
class Probe
{
    public const LIBRE       = 'libre';
    public const PROTEGIDO   = 'protegido';
    public const NO_EXISTE   = 'no-disponible';
    public const STREAMING   = 'streaming';
    public const PAGINA      = 'pagina';
    public const ERROR       = 'error';

    /** @return array{status:int, mime:string, size:int, url:string} */
    public static function fetch(string $url, int $timeout = REQUEST_TIMEOUT): array
    {
        $resp = HttpClient::request($url, [
            'timeout'  => $timeout,
            'encoding' => 'identity',
            'headers'  => ['Range: bytes=0-0', 'Accept: video/*,*/*;q=0.5'],
        ], fn() => false);   // se corta apenas llega el primer dato

        $mime = strtolower(trim(explode(';', $resp['headers']['content-type'] ?? '')[0]));

        $size = 0;
        $range = $resp['headers']['content-range'] ?? '';
        if (preg_match('#/(\d+)$#', $range, $m)) {
            $size = (int) $m[1];
        } elseif ($resp['status'] === 200 && isset($resp['headers']['content-length'])) {
            $size = (int) $resp['headers']['content-length'];
        }

        return ['status' => $resp['status'], 'mime' => $mime, 'size' => $size, 'url' => $resp['url']];
    }

    /**
     * Traduce la respuesta a un estado entendible.
     * @return array{estado:string, etiqueta:string, detalle:string}
     */
    public static function evaluate(array $probe, string $kind): array
    {
        $s = $probe['status'];
        $mime = $probe['mime'];

        if ($s === 401 || $s === 403) {
            return ['estado' => self::PROTEGIDO, 'etiqueta' => 'Protegido', 'detalle' => "El sitio bloquea el acceso (HTTP {$s})."];
        }
        if ($s === 404 || $s === 410) {
            return ['estado' => self::NO_EXISTE, 'etiqueta' => 'No disponible', 'detalle' => "No existe o el enlace caducó (HTTP {$s})."];
        }
        if ($s === 429) {
            return ['estado' => self::ERROR, 'etiqueta' => 'Limitado', 'detalle' => 'El sitio limita las consultas (HTTP 429).'];
        }
        if ($s >= 400 || $s === 0) {
            return ['estado' => self::ERROR, 'etiqueta' => 'Error', 'detalle' => "El sitio respondió HTTP {$s}."];
        }

        $esPaginaWeb = str_contains($mime, 'html') || str_contains($mime, 'json');

        if ($kind === VideoResult::STREAM) {
            return $esPaginaWeb
                ? ['estado' => self::PROTEGIDO, 'etiqueta' => 'Protegido', 'detalle' => 'Pide sesión o el enlace caducó.']
                : ['estado' => self::STREAMING, 'etiqueta' => 'Libre (streaming)', 'detalle' => 'Accesible, pero son fragmentos: se guarda con Colab.'];
        }

        if ($kind === VideoResult::PAGE) {
            return ['estado' => self::PAGINA, 'etiqueta' => 'Reproductor', 'detalle' => 'Es una página o reproductor, no un archivo.'];
        }

        if ($esPaginaWeb || str_starts_with($mime, 'text/')) {
            return ['estado' => self::PROTEGIDO, 'etiqueta' => 'Protegido', 'detalle' => 'Devuelve una página (pide sesión o el enlace caducó).'];
        }

        return ['estado' => self::LIBRE, 'etiqueta' => 'Libre', 'detalle' => 'Se puede descargar.'];
    }
}
