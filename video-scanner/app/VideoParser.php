<?php
declare(strict_types=1);


class VideoParser
{
    public function parse(string $html, string $pageUrl): array
    {
        libxml_use_internal_errors(true);

        $dom = new DOMDocument();

        // El prefijo evita que los acentos salgan mal (DOMDocument asume ISO-8859-1)
        if (!$dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new RuntimeException('No se pudo analizar el HTML.');
        }

        $xpath = new DOMXPath($dom);
        $results = [];

        $pageTitle = $this->getPageTitle($xpath);
        $defaultThumbnail = $this->getMetaThumbnail($xpath, $pageUrl);

        /*
         * 1. Etiquetas video
         */
        foreach ($xpath->query('//video') as $video) {
            $videoUrl = '';

            if ($video->hasAttribute('src')) {
                $videoUrl = $video->getAttribute('src');
            }

            if ($videoUrl === '') {
                foreach ($xpath->query('.//source', $video) as $source) {
                    if ($source->hasAttribute('src')) {
                        $videoUrl = $source->getAttribute('src');
                        break;
                    }
                }
            }

            if ($videoUrl === '') {
                continue;
            }

            $poster = $video->getAttribute('poster');

            $results[] = new VideoResult(
                $this->absoluteUrl($videoUrl, $pageUrl),
                $pageTitle,
                $this->absoluteUrl($poster ?: $defaultThumbnail, $pageUrl),
                'video',
                'html-video'
            );
        }

        /*
         * 2. Etiquetas source independientes
         */
        foreach ($xpath->query('//source[@src]') as $source) {
            $url = $source->getAttribute('src');

            if (!$this->looksLikeVideo($url, $source->getAttribute('type'))) {
                continue;
            }

            $results[] = new VideoResult(
                $this->absoluteUrl($url, $pageUrl),
                $pageTitle,
                $defaultThumbnail,
                $source->getAttribute('type') ?: 'source',
                'html-source'
            );
        }

        /*
         * 3. Metadatos Open Graph
         */
        $metaVideoKeys = [
            'og:video',
            'og:video:url',
            'og:video:secure_url'
        ];

        foreach ($metaVideoKeys as $key) {
            $nodes = $xpath->query(
                "//meta[@property='{$key}' or @name='{$key}']"
            );

            foreach ($nodes as $node) {
                $content = $node->getAttribute('content');

                if ($content === '') {
                    continue;
                }

                $results[] = new VideoResult(
                    $this->absoluteUrl($content, $pageUrl),
                    $pageTitle,
                    $defaultThumbnail,
                    'open-graph',
                    'open-graph'
                );
            }
        }

        /*
         * 4. JSON-LD VideoObject
         */
        $jsonNodes = $xpath->query(
            "//script[@type='application/ld+json']"
        );

        foreach ($jsonNodes as $node) {
            $json = trim($node->textContent);

            if ($json === '') {
                continue;
            }

            $data = json_decode($json, true);

            if (!is_array($data)) {
                continue;
            }

            $this->extractJsonLdVideos(
                $data,
                $pageUrl,
                $pageTitle,
                $defaultThumbnail,
                $results
            );
        }

        /*
         * 5. Reproductores embebidos en iframe (YouTube, Vimeo, Dailymotion…)
         *    Muchos sitios usan data-src porque cargan el iframe al hacer clic.
         */
        foreach ($xpath->query('//iframe[@src or @data-src or @data-lazy-src]') as $iframe) {
            foreach (['src', 'data-src', 'data-lazy-src'] as $attr) {
                $src = trim($iframe->getAttribute($attr));
                if ($src !== '') {
                    $this->addPlayer($this->absoluteUrl($src, $pageUrl), $pageTitle, $defaultThumbnail, 'iframe', $results);
                }
            }
        }

        /*
         * 6. Búsqueda en todo el HTML, incluidos los scripts.
         *    Detecta videos que el sitio arma con JavaScript.
         */
        $this->scanRawHtml($html, $pageUrl, $pageTitle, $defaultThumbnail, $results);

        $results = $this->uniqueResults($results);

        // Primero los videos descargables, luego streaming y al final páginas
        $orden = [VideoResult::DIRECT => 0, VideoResult::STREAM => 1, VideoResult::PAGE => 2];
        usort($results, fn($a, $b) => $orden[$a->kind] <=> $orden[$b->kind]);

        return $results;
    }

    private function extractJsonLdVideos(
        array $data,
        string $pageUrl,
        string $pageTitle,
        string $defaultThumbnail,
        array &$results
    ): void {
        if (isset($data['@graph']) && is_array($data['@graph'])) {
            foreach ($data['@graph'] as $item) {
                if (is_array($item)) {
                    $this->extractJsonLdVideos(
                        $item,
                        $pageUrl,
                        $pageTitle,
                        $defaultThumbnail,
                        $results
                    );
                }
            }
        }

        if (isset($data['itemListElement']) && is_array($data['itemListElement'])) {
            foreach ($data['itemListElement'] as $item) {
                if (is_array($item)) {
                    $this->extractJsonLdVideos(
                        $item,
                        $pageUrl,
                        $pageTitle,
                        $defaultThumbnail,
                        $results
                    );
                }
            }
        }

        $type = $data['@type'] ?? '';

        if (is_array($type)) {
            $isVideo = in_array('VideoObject', $type, true);
        } else {
            $isVideo = $type === 'VideoObject';
        }

        if (!$isVideo) {
            return;
        }

        $videoUrl = $data['contentUrl']
            ?? $data['video']
            ?? $data['embedUrl']
            ?? '';

        if (is_array($videoUrl)) {
            $videoUrl = $videoUrl['contentUrl']
                ?? $videoUrl['url']
                ?? '';
        }

        if (!is_string($videoUrl) || trim($videoUrl) === '') {
            return;
        }

        $title = $data['name']
            ?? $data['headline']
            ?? $pageTitle;

        $thumbnail = $data['thumbnailUrl']
            ?? $data['thumbnail']
            ?? $defaultThumbnail;

        if (is_array($thumbnail)) {
            $thumbnail = $thumbnail[0] ?? '';
        }

        $results[] = new VideoResult(
            $this->absoluteUrl($videoUrl, $pageUrl),
            is_string($title) ? $title : $pageTitle,
            $this->absoluteUrl((string) $thumbnail, $pageUrl),
            'json-ld',
            'json-ld'
        );
    }

    private function getPageTitle(DOMXPath $xpath): string
    {
        $title = $xpath->query('//title')->item(0);

        if (!$title) {
            return 'Video detectado';
        }

        $value = trim($title->textContent);

        return $value !== '' ? mb_substr($value, 0, 160) : 'Video detectado';
    }

    private function getMetaThumbnail(
        DOMXPath $xpath,
        string $pageUrl
    ): string {
        $keys = [
            'og:image',
            'twitter:image',
            'twitter:image:src'
        ];

        foreach ($keys as $key) {
            $nodes = $xpath->query(
                "//meta[@property='{$key}' or @name='{$key}']"
            );

            foreach ($nodes as $node) {
                $content = trim($node->getAttribute('content'));

                if ($content !== '') {
                    return $this->absoluteUrl($content, $pageUrl);
                }
            }
        }

        return '';
    }

    private function looksLikeVideo(string $url, string $mime): bool
    {
        return VideoResult::classify($url, $mime) !== VideoResult::PAGE;
    }

    private function absoluteUrl(string $url, string $baseUrl): string
    {
        return HttpClient::absolute($url, $baseUrl);
    }

    private function uniqueResults(array $results): array
    {
        $unique = [];
        $seen = [];

        foreach ($results as $result) {
            if (!$result instanceof VideoResult) {
                continue;
            }

            if (
                $result->url === '' ||
                !filter_var($result->url, FILTER_VALIDATE_URL)
            ) {
                continue;
            }

            $key = sha1($result->url);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $result;
        }

        return $unique;
    }

    /** Plataformas conocidas: se normalizan para no repetir el mismo video */
    private function addPlayer(string $url, string $pageTitle, string $thumb, string $source, array &$results): void
    {
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?(?:.*&)?v=|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            $results[] = new VideoResult(
                'https://www.youtube.com/watch?v=' . $m[1],
                $pageTitle . ' (YouTube)',
                'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg',
                'youtube',
                $source . ' · YouTube'
            );
            return;
        }

        if (preg_match('~player\.vimeo\.com/video/(\d+)|vimeo\.com/(\d+)~', $url, $m)) {
            $id = $m[1] ?: $m[2];
            $results[] = new VideoResult('https://vimeo.com/' . $id, $pageTitle . ' (Vimeo)', $thumb, 'vimeo', $source . ' · Vimeo');
            return;
        }

        if (preg_match('~dailymotion\.com/(?:embed/)?video/([A-Za-z0-9]+)|dai\.ly/([A-Za-z0-9]+)~', $url, $m)) {
            $id = $m[1] ?: $m[2];
            $results[] = new VideoResult('https://www.dailymotion.com/video/' . $id, $pageTitle . ' (Dailymotion)', $thumb, 'dailymotion', $source . ' · Dailymotion');
            return;
        }

        if (preg_match('~(?:facebook\.com/plugins/video|tiktok\.com/embed|instagram\.com/(?:p|reel)/)~', $url)) {
            $results[] = new VideoResult($url, $pageTitle . ' (red social)', $thumb, 'red-social', $source);
            return;
        }

        // Archivos de video directos dentro de un iframe
        if (VideoResult::classify($url) !== VideoResult::PAGE) {
            $results[] = new VideoResult($url, $pageTitle, $thumb, 'archivo', $source);
        }
    }

    private function scanRawHtml(string $html, string $pageUrl, string $pageTitle, string $thumb, array &$results): void
    {
        // En JSON las barras vienen escapadas: https:\/\/...
        $text = str_replace(['\\/', '\\u002F', '\\u002f'], '/', $html);

        // Reproductores conocidos
        $players = '~https?://(?:www\.)?(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?v=|shorts/)[A-Za-z0-9_-]{11}|youtu\.be/[A-Za-z0-9_-]{11}|player\.vimeo\.com/video/\d+|(?:www\.)?dailymotion\.com/(?:embed/)?video/[A-Za-z0-9]+)~i';
        if (preg_match_all($players, $text, $m)) {
            foreach (array_slice(array_unique($m[0]), 0, 50) as $url) {
                $this->addPlayer($url, $pageTitle, $thumb, 'script', $results);
            }
        }

        // IDs de YouTube en atributos data-* (fachadas que cargan el video al hacer clic)
        if (preg_match_all('~data-(?:youtube-id|video-id|ytid|embed-id)=["\']([A-Za-z0-9_-]{11})["\']~i', $text, $m)) {
            foreach (array_slice(array_unique($m[1]), 0, 50) as $id) {
                $this->addPlayer('https://youtu.be/' . $id, $pageTitle, $thumb, 'data-atributo', $results);
            }
        }

        // Archivos de video o streaming escritos dentro de scripts
        if (preg_match_all('~https?://[^\s"\'<>()\\\\]+?\.(?:mp4|webm|m4v|mov|ogv|m3u8|mpd)(?:\?[^\s"\'<>()\\\\]*)?~i', $text, $m)) {
            foreach (array_slice(array_unique($m[0]), 0, 100) as $url) {
                $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $results[] = new VideoResult($url, $pageTitle, $thumb, 'archivo', 'script');
            }
        }
    }
}
