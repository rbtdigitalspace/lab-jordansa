<?php
declare(strict_types=1);

class VideoResult
{
    public const DIRECT = 'directo';    // archivo de video: se puede descargar
    public const STREAM = 'streaming';  // m3u8 / mpd: lista de fragmentos
    public const PAGE   = 'pagina';     // reproductor o página embebida

    public string $id;
    public string $kind;

    public function __construct(
        public string $url,
        public string $title = 'Video detectado',
        public string $thumbnail = '',
        public string $type = 'desconocido',
        public string $source = 'html'
    ) {
        $this->id = substr(hash('sha256', $url), 0, 16);
        $this->kind = self::classify($url, $type);
    }

    public static function classify(string $url, string $mime = ''): string
    {
        $mime = strtolower(trim($mime));
        $ext = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));

        if (in_array($ext, STREAM_EXTENSIONS, true) || in_array($mime, STREAM_MIMES, true)) {
            return self::STREAM;
        }
        if (in_array($ext, DIRECT_VIDEO_EXTENSIONS, true) || str_starts_with($mime, 'video/')) {
            return self::DIRECT;
        }
        return self::PAGE;
    }

    public function toArray(): array
    {
        return [
            'url'       => $this->url,
            'title'     => $this->title,
            'thumbnail' => $this->thumbnail,
            'type'      => $this->type,
            'source'    => $this->source,
            'kind'      => $this->kind,
        ];
    }
}
