<?php
declare(strict_types=1);

/**
 * Cliente HTTP con las protecciones del proyecto:
 * - valida cada redirección (no solo la primera URL)
 * - se conecta a la IP ya validada (evita trucos de DNS)
 * - permite cortar la descarga cuando supera un tamaño
 */
class HttpClient
{
    public const ABORTED_BY_LIMIT = 'limit';
    public const ABORTED_BY_PROBE = 'probe';

    /**
     * Sigue las redirecciones de forma manual y validada.
     *
     * @param callable|null $onBody  fn(string $chunk, array $resp): bool  (false = detener)
     * @return array{status:int, headers:array, url:string, aborted:?string, error:string}
     */
    public static function request(string $url, array $options = [], ?callable $onBody = null): array
    {
        $current = $url;

        for ($i = 0; $i <= MAX_REDIRECTS; $i++) {
            $target = UrlValidator::resolve($current);
            $resp = self::single($target, $options, $onBody);

            $isRedirect = in_array($resp['status'], [301, 302, 303, 307, 308], true);
            if (!$isRedirect || empty($resp['headers']['location'])) {
                $resp['url'] = $current;
                return $resp;
            }

            $current = self::absolute($resp['headers']['location'], $current);
        }

        throw new RuntimeException('El sitio redirige demasiadas veces.');
    }

    private static function single(array $target, array $options, ?callable $onBody): array
    {
        $resp = ['status' => 0, 'headers' => [], 'url' => $target['url'], 'aborted' => null, 'error' => ''];

        $ch = curl_init($target['url']);

        $curlOptions = [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => $options['timeout'] ?? REQUEST_TIMEOUT,
            CURLOPT_USERAGENT      => USER_AGENT,
            CURLOPT_HTTPHEADER     => $options['headers'] ?? [],
            CURLOPT_ENCODING       => $options['encoding'] ?? '',
            CURLOPT_RESOLVE        => [$target['host'] . ':' . $target['port'] . ':' . $target['ip']],
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$resp): int {
                $len = strlen($line);
                $line = trim($line);
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                    $resp['status'] = (int) $m[1];
                    $resp['headers'] = [];       // nueva respuesta (por ejemplo tras un 100 Continue)
                } elseif ($line !== '' && str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $resp['headers'][strtolower(trim($name))] = trim($value);
                }
                return $len;
            },
            CURLOPT_WRITEFUNCTION  => function ($ch, string $chunk) use (&$resp, $onBody): int {
                // En redirecciones no interesa el cuerpo
                if (in_array($resp['status'], [301, 302, 303, 307, 308], true)) {
                    return strlen($chunk);
                }
                if ($onBody !== null && $onBody($chunk, $resp) === false) {
                    $resp['aborted'] = $resp['aborted'] ?? self::ABORTED_BY_LIMIT;
                    return 0;   // corta la transferencia
                }
                return strlen($chunk);
            },
        ];

        if (defined('CURLOPT_PROTOCOLS_STR')) {
            $curlOptions[CURLOPT_PROTOCOLS_STR] = 'http,https';
        } else {
            $curlOptions[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }

        curl_setopt_array($ch, $curlOptions);
        $ok = curl_exec($ch);

        if ($ok === false && $resp['aborted'] === null) {
            $resp['error'] = curl_error($ch);
        }

        curl_close($ch);

        if ($resp['status'] === 0 && $resp['error'] !== '') {
            throw new RuntimeException('No se pudo conectar con el sitio: ' . $resp['error']);
        }

        return $resp;
    }

    public static function absolute(string $url, string $base): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (str_starts_with($url, '//')) {
            return (parse_url($base, PHP_URL_SCHEME) ?: 'https') . ':' . $url;
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }

        $b = parse_url($base);
        if (!$b || empty($b['scheme']) || empty($b['host'])) {
            return $url;
        }

        $origin = $b['scheme'] . '://' . $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');

        if (str_starts_with($url, '/')) {
            return $origin . $url;
        }
        if (str_starts_with($url, '?')) {
            return $origin . ($b['path'] ?? '/') . $url;
        }

        $path = $b['path'] ?? '/';
        $dir = str_ends_with($path, '/') ? $path : rtrim(str_replace('\\', '/', dirname($path)), '/') . '/';

        // Resolver ./ y ../
        $segments = [];
        foreach (explode('/', $dir . $url) as $seg) {
            if ($seg === '..') {
                array_pop($segments);
            } elseif ($seg !== '.') {
                $segments[] = $seg;
            }
        }

        return $origin . '/' . ltrim(implode('/', $segments), '/');
    }
}
