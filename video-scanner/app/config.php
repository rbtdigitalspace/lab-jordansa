<?php
declare(strict_types=1);

/*
 * Configuración del Video Scanner.
 * Este archivo no tiene contraseñas, pero la carpeta /app está protegida
 * con .htaccess para que nadie lo abra desde el navegador.
 */

const APP_NAME    = 'Video Scanner';
const APP_VERSION = '2.3';

// Identificación honesta del sistema ante los sitios que visita
const USER_AGENT = 'RBT-VideoScanner/2.3 (+https://rbtdigitalspace.com; proyecto educativo)';

const MAX_PAGE_SIZE      = 8 * 1024 * 1024;    // 8 MB por página analizada
const MAX_DOWNLOAD_SIZE  = 300 * 1024 * 1024;  // 300 MB por video
const REQUEST_TIMEOUT    = 20;                 // segundos para leer una página
const DOWNLOAD_TIMEOUT   = 300;                // segundos para una descarga
const MAX_REDIRECTS      = 3;

// Límites por sesión, para que nadie use el sistema como proxy
const MAX_SCANS_PER_HOUR     = 30;
const MAX_DOWNLOADS_PER_HOUR = 10;
const MAX_CHECKS_PER_HOUR    = 300;  // verificaciones libre/protegido
const MAX_VIDEOS_PER_SCAN    = 50;   // videos listados por página

// Videos que se pueden descargar como archivo
const DIRECT_VIDEO_EXTENSIONS = ['mp4', 'webm', 'ogg', 'ogv', 'm4v', 'mov'];

// Streaming: listas de fragmentos, no archivos de video
const STREAM_EXTENSIONS = ['m3u8', 'mpd'];

const DIRECT_VIDEO_MIMES = [
    'video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-m4v'
];

const STREAM_MIMES = [
    'application/vnd.apple.mpegurl', 'application/x-mpegurl', 'application/dash+xml'
];

/*
 * Opcional: limitar las descargas a ciertos dominios.
 * Vacío = cualquier dominio público.
 * Ejemplo: ['upload.wikimedia.org', 'archive.org']
 */
const ALLOWED_DOWNLOAD_HOSTS = [];

date_default_timezone_set('America/Lima');
