document.addEventListener('DOMContentLoaded', function () {
    // Miniaturas que no cargan: se reemplazan por un aviso
    document.querySelectorAll('img').forEach(function (image) {
        image.addEventListener('error', function () {
            const placeholder = document.createElement('div');
            placeholder.className = 'no-thumbnail';
            placeholder.textContent = '—';
            image.replaceWith(placeholder);
        });
    });

    // Evitar doble envío del formulario
    const form = document.querySelector('.scan-form');
    if (form) {
        form.addEventListener('submit', function () {
            const button = form.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = true;
                button.textContent = 'Escaneando…';
            }
        });
    }

    // Verificar cada video: libre o protegido (3 a la vez)
    const table = document.querySelector('.video-table');
    if (!table) return;

    const checkUrl = table.dataset.checkUrl;
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const counts = { libre: 0, protegido: 0, otro: 0, pendiente: rows.length };

    function actualizarResumen() {
        Object.keys(counts).forEach(function (k) {
            const el = document.querySelector('[data-count="' + k + '"]');
            if (el) el.textContent = counts[k];
        });
    }

    function tamano(bytes) {
        if (!bytes) return '—';
        const mb = bytes / 1048576;
        return mb >= 1 ? mb.toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function pintar(row, data) {
        const badge = row.querySelector('.state');
        badge.className = 'state state-' + (data.estado || 'error');
        badge.textContent = data.etiqueta || 'Error';
        row.querySelector('.state-detail').textContent = data.detalle || '';
        row.querySelector('.col-size').textContent = tamano(data.size);

        const btn = row.querySelector('.btn-download');
        if (btn) {
            if (data.descargable) {
                btn.removeAttribute('aria-disabled');
            } else {
                btn.setAttribute('aria-disabled', 'true');
                btn.title = 'No se puede descargar: ' + (data.detalle || '');
            }
        }

        counts.pendiente--;
        if (data.estado === 'libre' || data.estado === 'streaming') counts.libre++;
        else if (data.estado === 'protegido') counts.protegido++;
        else counts.otro++;
        actualizarResumen();
    }

    function verificar(row) {
        return fetch(checkUrl + '?id=' + encodeURIComponent(row.dataset.id), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .catch(function () { return { estado: 'error', etiqueta: 'Sin respuesta', detalle: 'No se pudo verificar.' }; })
            .then(function (data) { pintar(row, data); });
    }

    const cola = rows.slice();
    function trabajador() {
        const row = cola.shift();
        if (!row) return Promise.resolve();
        return verificar(row).then(trabajador);
    }
    for (let i = 0; i < 3; i++) trabajador();

    // Aviso al iniciar una descarga
    table.querySelectorAll('.btn-download').forEach(function (link) {
        link.addEventListener('click', function () {
            link.textContent = 'Preparando…';
            setTimeout(function () { link.textContent = 'Descargar'; }, 8000);
        });
    });
});

/* ===== Panel de Google Colab: genera el script con los videos marcados ===== */
document.addEventListener('DOMContentLoaded', function () {
    const panel = document.getElementById('colab');
    if (!panel) return;

    const rows = Array.from(document.querySelectorAll('.video-table tbody tr'));
    const selAll = document.getElementById('sel-all');
    const quality = document.getElementById('colab-quality');
    const dest = document.getElementById('colab-dest');
    const area = document.getElementById('colab-script');
    const msg = document.getElementById('colab-msg');
    const counter = document.getElementById('colab-n');

    function seleccionadas() {
        return rows.filter(function (r) { return r.querySelector('.sel').checked; })
                   .map(function (r) { return r.dataset.url; });
    }

    function generar() {
        const urls = seleccionadas();
        const q = parseInt(quality.value, 10);
        const enDrive = dest.value === 'drive';
        const lista = urls.map(function (u) { return '    ' + JSON.stringify(u) + ','; }).join('\n');

        const lineas = [
            '# Video Scanner · RBT Digital Space',
            '# Uso responsable: solo contenido propio, con licencia abierta o con permiso del autor.',
            '%pip install -q -U yt-dlp',
            '',
            'URLS = [',
            lista,
            ']',
            'CALIDAD_MAX = ' + q,
            ''
        ];

        if (enDrive) {
            lineas.push(
                'from google.colab import drive',
                "drive.mount('/content/drive')",
                "CARPETA = '/content/drive/MyDrive/VideoScanner'"
            );
        } else {
            lineas.push("CARPETA = '/content/videos'");
        }

        lineas.push(
            '',
            'import os, yt_dlp',
            'os.makedirs(CARPETA, exist_ok=True)',
            '',
            'opciones = {',
            "    'format': f'bv*[height<={CALIDAD_MAX}][ext=mp4]+ba[ext=m4a]/b[height<={CALIDAD_MAX}]/b',",
            "    'merge_output_format': 'mp4',",
            "    'outtmpl': f'{CARPETA}/%(title).80s [%(id)s].%(ext)s',",
            "    'noplaylist': True,",
            "    'quiet': True,",
            "    'no_warnings': True,",
            '}',
            '',
            'correctos, fallidos = 0, []',
            'with yt_dlp.YoutubeDL(opciones) as ydl:',
            '    for i, url in enumerate(URLS, 1):',
            "        print(f'[{i}/{len(URLS)}] {url}')",
            '        try:',
            '            ydl.download([url])',
            '            correctos += 1',
            '        except Exception as error:',
            '            fallidos.append(url)',
            "            print('   No se pudo descargar:', str(error)[:200])",
            '',
            "print(f'\\nListo: {correctos} descargados, {len(fallidos)} con error.')"
        );

        if (enDrive) {
            lineas.push("print('Están en Google Drive, carpeta VideoScanner.')");
        } else {
            lineas.push(
                'if correctos:',
                '    import shutil',
                "    from google.colab import files",
                "    shutil.make_archive('/content/videos', 'zip', CARPETA)",
                "    files.download('/content/videos.zip')"
            );
        }

        area.value = lineas.join('\n');
        counter.textContent = urls.length;
        return urls.length;
    }

    function avisar(texto, error) {
        msg.textContent = texto;
        msg.className = 'colab-msg' + (error ? ' error' : '');
        clearTimeout(avisar.t);
        avisar.t = setTimeout(function () { msg.textContent = ''; }, 6000);
    }

    function copiar(texto) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(texto);
        }
        // Respaldo para navegadores sin portapapeles moderno
        area.closest('details').open = true;
        area.select();
        return document.execCommand('copy') ? Promise.resolve() : Promise.reject();
    }

    document.getElementById('colab-copy').addEventListener('click', function () {
        if (generar() === 0) {
            avisar('Marca al menos un video.', true);
            return;
        }
        copiar(area.value)
            .then(function () { avisar('Script copiado. Ahora abre Google Colab y pégalo.'); })
            .catch(function () {
                area.closest('details').open = true;
                area.select();
                avisar('No se pudo copiar solo: selecciona el texto y cópialo.', true);
            });
    });

    selAll.addEventListener('change', function () {
        rows.forEach(function (r) { r.querySelector('.sel').checked = selAll.checked; });
        generar();
    });
    rows.forEach(function (r) { r.querySelector('.sel').addEventListener('change', generar); });
    quality.addEventListener('change', generar);
    dest.addEventListener('change', generar);
    generar();
});
