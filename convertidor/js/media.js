// Motor FFmpeg (WebAssembly). Se descarga solo la primera vez que se necesita.
// Este núcleo solo admite una conversión por instancia, por eso se crea una nueva cada vez.
function crearFFmpeg() {
  return FFmpeg.createFFmpeg({
    mainName: 'main',
    corePath: 'https://cdn.jsdelivr.net/npm/@ffmpeg/core-st@0.11.1/dist/ffmpeg-core.js'
  });
}

async function ejecutarFFmpeg(blob, entrada, salida, args, tipo) {
  const ffmpeg = crearFFmpeg();
  await ffmpeg.load();
  ffmpeg.FS('writeFile', entrada, await FFmpeg.fetchFile(blob));
  try {
    await ffmpeg.run('-i', entrada, ...args, salida);
    const datos = ffmpeg.FS('readFile', salida); // falla si no se generó
    return new Blob([datos.slice()], { type: tipo });
  } finally {
    for (const f of [entrada, salida]) {
      try { ffmpeg.FS('unlink', f); } catch (e) { /* no existía */ }
    }
  }
}

function mp4aMp3(archivo, bitrate) {
  return ejecutarFFmpeg(archivo, 'entrada.mp4', 'salida.mp3',
    ['-vn', '-c:a', 'libmp3lame', '-b:a', bitrate], 'audio/mpeg');
}
