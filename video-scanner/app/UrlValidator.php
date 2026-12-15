<?php
declare(strict_types=1);

/**
 * Valida que una URL sea pública y segura de consultar desde el servidor.
 * Evita que alguien use el sistema para entrar a redes internas (SSRF).
 */
class UrlValidator
{
    /**
     * Devuelve los datos de la URL validada, incluida la IP pública ya
     * resuelta, para que cURL se conecte exactamente a esa IP.
     *
     * @return array{url:string, host:string, port:int, ip:string}
     */
    public static function resolve(string $url): array
    {
        $url = trim($url);

        if ($url === '') {
            throw new InvalidArgumentException('La URL está vacía.');
        }

        if (strlen($url) > 2048) {
            throw new InvalidArgumentException('La URL es demasiado larga.');
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('La URL no tiene un formato válido.');
        }

        $parts = parse_url($url);

        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('La URL está incompleta.');
        }

        $scheme = strtolower($parts['scheme']);

        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Solo se permiten direcciones http y https.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('No se permiten usuarios ni contraseñas dentro de la URL.');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));

        if (!in_array($port, [80, 443, 8080, 8443], true)) {
            throw new InvalidArgumentException('El puerto de la URL no está permitido.');
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('El dominio no está permitido.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $ips = @gethostbynamel($host) ?: [];
            if (!$ips) {
                throw new InvalidArgumentException('No se pudo encontrar el dominio. Revisa que esté bien escrito.');
            }
        }

        foreach ($ips as $ip) {
            if (self::isPrivateIp($ip)) {
                throw new InvalidArgumentException('La dirección apunta a una red privada y no está permitida.');
            }
        }

        return ['url' => $url, 'host' => $host, 'port' => $port, 'ip' => $ips[0]];
    }

    private static function isPrivateIp(string $ip): bool
    {
        return !filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }
}
