// PNG, JPG y WebP usan el canvas del navegador; el resto pasa por FFmpeg.
const NATIVOS = { png: 'image/png', jpg: 'image/jpeg', webp: 'image/webp' };

function cargarImagen(archivo) {
  return new Promise((ok, error) => {
    const url = URL.createObjectURL(archivo);
    const img = new Image();
    img.onload = () => { URL.revokeObjectURL(url); ok(img); };
    img.onerror = () => { URL.revokeObjectURL(url); error(new Error('El navegador no puede leer esta imagen')); };
    img.src = url;
  });
}

async function convertirImagen(archivo, formato) {
  const img = await cargarImagen(archivo);
  let ancho = img.naturalWidth || 1024;
  let alto = img.naturalHeight || 1024;
  if (formato === 'ico') {
    const escala = Math.min(1, 256 / Math.max(ancho, alto));
    ancho = Math.max(1, Math.round(ancho * escala));
    alto = Math.max(1, Math.round(alto * escala));
  }

  const canvas = document.createElement('canvas');
  canvas.width = ancho;
  canvas.height = alto;
  const ctx = canvas.getContext('2d');
  if (formato === 'jpg') { // JPG no admite transparencia
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, ancho, alto);
  }
  ctx.drawImage(img, 0, 0, ancho, alto);

  const blob = await new Promise(ok => canvas.toBlob(ok, NATIVOS[formato] || 'image/png', 0.92));
  if (!blob) throw new Error('La imagen es demasiado grande');
  if (NATIVOS[formato]) return blob;
  return ejecutarFFmpeg(blob, 'entrada.png', 'salida.' + formato, [], 'image/' + formato);
}
