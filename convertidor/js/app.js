const $ = id => document.getElementById(id);
const entrada = $('archivos'), zona = $('zona'), boton = $('convertir');
const estado = $('estado'), lista = $('lista');
let archivos = [];
let ocupado = false;

function elegir(nuevos) {
  if (ocupado) return;
  archivos = [...nuevos];
  boton.disabled = !archivos.length;
  estado.textContent = archivos.length ? `Archivos elegidos: ${archivos.length}` : '';
}

entrada.addEventListener('change', () => elegir(entrada.files));
['dragover', 'dragleave', 'drop'].forEach(tipo => zona.addEventListener(tipo, e => {
  e.preventDefault();
  zona.classList.toggle('activa', tipo === 'dragover');
  if (tipo === 'drop') elegir(e.dataTransfer.files);
}));

boton.addEventListener('click', async () => {
  ocupado = true;
  boton.disabled = true;
  lista.querySelectorAll('a').forEach(a => URL.revokeObjectURL(a.href));
  lista.replaceChildren();

  for (const archivo of archivos) {
    estado.textContent = `Convirtiendo ${archivo.name}… (la primera vez puede tardar)`;
    const fila = document.createElement('li');
    fila.textContent = archivo.name;
    lista.append(fila);
    try {
      const esVideo = archivo.type === 'video/mp4' || /\.mp4$/i.test(archivo.name);
      const ext = esVideo ? 'mp3' : $('formato').value;
      const blob = esVideo
        ? await mp4aMp3(archivo, $('bitrate').value)
        : await convertirImagen(archivo, ext);
      const enlace = document.createElement('a');
      enlace.href = URL.createObjectURL(blob);
      enlace.download = archivo.name.replace(/\.[^.]+$/, '') + '.' + ext;
      enlace.textContent = 'Descargar ' + ext.toUpperCase();
      fila.append(enlace);
    } catch (error) {
      console.error(error);
      fila.append(esperado(error));
    }
  }
  estado.textContent = 'Proceso terminado';
  ocupado = false;
  boton.disabled = false;
});

function esperado(error) {
  const aviso = document.createElement('span');
  aviso.textContent = 'No se pudo convertir (¿archivo dañado, sin audio o muy grande?)';
  aviso.title = error.message || String(error);
  return aviso;
}
