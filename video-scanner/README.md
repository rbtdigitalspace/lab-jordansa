# Video Scanner v2

Piloto del Hub de Innovación RBT Digital Space. Analiza una página pública y lista
los videos que declara en su HTML (`<video>`, `<source>`, Open Graph y JSON-LD).

## Instalación en Hostinger

1. Sube la carpeta `video-scanner` completa a la raíz de tu subdominio
   (`public_html/video-scanner`).
2. Abre `https://tu-subdominio.rbtdigitalspace.com/video-scanner/`.
3. Agrega el enlace en el portal de proyectos (`index.html` de la raíz).

No necesita base de datos. Requiere PHP 8.0 o superior con cURL y DOM
(vienen activos en Hostinger).

## Estructura

```
video-scanner/
├── index.php         formulario
├── scan.php          escaneo y resultados
├── download.php      descarga de videos directos
├── check.php         verifica si cada video está libre o protegido (JSON)
├── .htaccess
├── app/              código interno (bloqueado desde el navegador)
│   ├── config.php    límites y opciones
│   ├── bootstrap.php sesión, utilidades, mensajes de error
│   ├── UrlValidator.php
│   ├── HttpClient.php
│   ├── PageFetcher.php
│   ├── VideoParser.php
│   ├── VideoResult.php
│   ├── Probe.php     consulta el primer byte y clasifica
│   └── templates/
├── assets/           css y js
└── docs/schema.sql   tablas opcionales para guardar historial
```

## Tabla libre / protegido (v2.1)

Los resultados se muestran en una tabla. Cada video se verifica pidiendo solo
su primer byte (3 a la vez) y se marca como **Libre**, **Protegido**,
**No disponible**, **Libre (streaming)** o **Reproductor**. El botón Descargar
se activa solo en los videos libres. Arriba hay un resumen con los totales.

## Detección ampliada (v2.2)

Además de `<video>`, Open Graph y JSON-LD, ahora detecta:

- Reproductores en `iframe` (también con `data-src`, cuando cargan al hacer clic):
  YouTube, Vimeo, Dailymotion y redes sociales.
- IDs de YouTube en atributos como `data-youtube-id`.
- Enlaces a videos (.mp4, .m3u8…) escritos dentro de los scripts de la página.

Si el sitio pide el video a su servidor después de cargar la página (con
JavaScript), no aparece en el HTML y el escáner no lo puede ver.

## Descargar con Google Colab (v2.3)

Debajo de la tabla hay un panel que arma un script de Python con los videos
marcados (casillas de la primera columna). El script usa **yt-dlp**, una
herramienta de código abierto mantenida por su comunidad en GitHub.

1. **Copiar script**.
2. **Abrir Google Colab** (crea un cuaderno nuevo).
3. Pegar en la celda y ejecutar con Ctrl + Enter.
4. Los videos quedan en Google Drive (carpeta VideoScanner) o se bajan en un .zip.

La descarga ocurre en Colab, no en el hosting. Úsalo solo con contenido propio,
con licencia abierta o con permiso del autor; algunas plataformas, como YouTube,
no permiten descargar en sus términos de uso.

## Qué cambió respecto a la v1

- **Errores claros**: un 403 explica que el sitio bloquea el acceso automático,
  en lugar de un mensaje técnico.
- **Nunca guarda una página de error como video**: antes de descargar se revisa
  el código HTTP y el tipo de contenido.
- **Descarga por identificador** (`download.php?id=...`): solo se pueden bajar
  videos encontrados en un escaneo de la misma sesión. Evita que el hosting se use
  como proxy abierto y que el firewall de Hostinger bloquee URLs en los parámetros.
- **Clasificación**: video directo (descargable), streaming m3u8/mpd y
  reproductor o página (solo se abren en el navegador).
- **Límite de tamaño real** al leer páginas (8 MB) y videos (300 MB).
- **Redirecciones validadas** una por una y conexión a la IP ya verificada.
- **Rutas relativas**: funciona en cualquier carpeta, sin rutas escritas a mano.
- **Protección CSRF** del formulario y límite de escaneos y descargas por hora.
- Se corrigieron los acentos en los títulos.

## Por qué algunos sitios responden 403

El servidor pide la página desde una IP de centro de datos, sin sesión ni cookies.
Las redes sociales y los grandes portales lo bloquean a propósito. Un plugin del
navegador sí puede porque usa la sesión del usuario. No es un error del sistema y
no se debe intentar saltar esa protección.

Para probar, usa páginas de archivo de Wikimedia Commons o de Internet Archive.

## Configuración

En `app/config.php`:

- `MAX_DOWNLOAD_SIZE`: tamaño máximo por video.
- `MAX_SCANS_PER_HOUR` y `MAX_DOWNLOADS_PER_HOUR`: límites por sesión.
- `ALLOWED_DOWNLOAD_HOSTS`: lista opcional de dominios permitidos para descargar.

## Uso responsable

Solo para contenido cuyo uso y descarga estén permitidos (licencias abiertas,
dominio público o contenido propio).
