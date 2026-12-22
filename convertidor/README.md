# Convertidor de imágenes y MP4 a MP3

Convierte archivos en el navegador, sin subirlos a ningún servidor.

- Imágenes a PNG, JPG, WebP, GIF, BMP, TIFF, TGA e ICO
- Video MP4 a MP3 (128, 192 o 320 kbps)

## Uso local
    python -m http.server 8000
Abre http://localhost:8000. Se necesita internet para cargar FFmpeg desde jsDelivr.

## Publicar en GitHub Pages
Settings → Pages → Deploy from a branch → `main` / `(root)`.

## Estructura
    index.html
    css/styles.css
    js/app.js     interfaz
    js/image.js   imágenes
    js/media.js   FFmpeg y MP3

## Limitaciones
- La entrada de imagen depende del navegador (HEIC y RAW normalmente no funcionan).
- Los GIF animados se convierten como imagen fija.
- Videos muy grandes pueden agotar la memoria.
