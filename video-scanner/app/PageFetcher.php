<?php
declare(strict_types=1);

/**
 * Descarga el HTML de una página pública con límite real de tamaño.
 */
class PageFetcher
{
    public function fetch(string $url): array
    {
        $html = '';
        $tooBig = false;

        $resp = HttpClient::request($url, [
            'timeout' => REQUEST_TIMEOUT,
            'headers' => [
                'Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.5',
                'Accept-Language: es,en;q=0.8',
            ],
        ], function (string $chunk, array $resp) use (&$html, &$tooBig): bool {
            if ($resp['status'] >= 400) {
                return false;         // página de error: no hace falta leerla
            }
            if (strlen($html) + strlen($chunk) > MAX_PAGE_SIZE) {
                $tooBig = true;
                return false;         // corta la descarga al pasar el límite
            }
            $html .= $chunk;
            return true;
        });

        if ($resp['status'] >= 400) {
            $info = explain_http_status($resp['status']);
            throw new HttpStatusException($info['title'], $info['text'], $resp['status']);
        }

        if ($tooBig) {
            throw new RuntimeException('La página supera el tamaño máximo permitido (8 MB).');
        }

        if ($resp['error'] !== '') {
            throw new RuntimeException('No se pudo leer la página: ' . $resp['error']);
        }

        $type = strtolower($resp['headers']['content-type'] ?? '');
        if ($type !== '' && !str_contains($type, 'html') && !str_contains($type, 'xml')) {
            throw new RuntimeException('La dirección no es una página web (tipo: ' . $type . '). Si es un video directo, ábrelo en el navegador.');
        }

        return [
            'html'          => $html,
            'status'        => $resp['status'],
            'content_type'  => $type,
            'effective_url' => $resp['url'],
        ];
    }
}

/** Error HTTP con título y explicación para el usuario */
class HttpStatusException extends RuntimeException
{
    public string $title;
    public string $detail;

    public function __construct(string $title, string $detail, int $code)
    {
        parent::__construct($title, $code);
        $this->title = $title;
        $this->detail = $detail;
    }
}
