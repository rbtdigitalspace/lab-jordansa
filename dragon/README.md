# Dragón Legendario 3D

Un dragón 3D animado hecho solo con código (Three.js). No usa imágenes ni modelos externos: todo se construye con formas geométricas.

## Cómo usarlo

1. Guarda `index.html` en una carpeta.
2. Ábrelo con doble clic en tu navegador (Chrome, Firefox, Edge o Safari).
3. Necesitas conexión a internet, porque la librería Three.js se carga desde cdnjs.

## Controles

| Acción | Qué hace |
|---|---|
| Arrastrar con mouse o dedo | Gira la cámara alrededor del dragón |
| Rueda del mouse | Acerca o aleja |
| No tocar nada | La cámara gira sola |

## Cómo ponerlo en tu propio index.html

Copia estas tres partes dentro de tu página:

1. **La librería**, en el `<body>` o el `<head>`:
   ```html
   <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
   ```
2. **El contenedor**, donde quieras que aparezca el dragón:
   ```html
   <div id="dragon-stage"></div>
   ```
3. **El script principal**: todo el bloque `<script> ... </script>` que está al final de `index.html`.

Y estos estilos en tu CSS:

```css
#dragon-stage { position: fixed; inset: 0; cursor: grab; }
```

### Para que ocupe solo una sección (no toda la pantalla)

Cambia el CSS del contenedor:

```css
#dragon-stage { position: relative; width: 100%; height: 500px; }
```

Después, en el script, cambia `innerWidth` e `innerHeight` por el tamaño de ese contenedor:

```js
const W = stage.clientWidth, H = stage.clientHeight;
renderer.setSize(W, H);
camera.aspect = W / H;
```

## Personalizar

Todo está en el bloque `<script>`. Busca estas partes:

| Qué quieres cambiar | Dónde buscar |
|---|---|
| Color del dragón | `scaleMat` → `color: 0x7a1020` |
| Color del vientre | `bellyMat` → `color: 0xd9a441` |
| Color de las alas | `wingMat` → `color: 0x3a0a22` |
| Color de los ojos | `eyeMat` → `color: 0xffd23a` |
| Color del fuego | `fire` → `color: 0xff7a1a` y `fireLight` |
| Fondo de la escena | `scene.background` |
| Velocidad del aleteo | `Math.sin(t * 2.2)` (sube el número para más rápido) |
| Velocidad de giro de la cámara | `rotY += 0.003` |
| Zoom inicial | `dist = 13` |
| Cantidad de fuego | `const N = 220` |

Los colores usan formato hexadecimal con `0x` delante. Por ejemplo, `0x1e90ff` es azul (un dragón de hielo) y `0x111111` es casi negro.

## Estructura del código

El script está dividido en bloques con comentarios:

- **Luces y materiales**: iluminación y colores.
- **Cuerpo, cuello y cola**: esferas que siguen una curva, con púas en el lomo.
- **Cabeza**: cráneo, hocico, mandíbula, dientes, ojos, cuernos y barbas.
- **Patas**: cuatro patas con garras.
- **Alas**: huesos y membrana, una por lado.
- **Fuego**: partículas que salen de la boca.
- **Cámara**: control con mouse y zoom.
- **Animación**: respiración, aleteo, mandíbula y fuego.

## Problemas comunes

- **Pantalla negra**: revisa tu conexión a internet y la consola del navegador (F12). Casi siempre es que no cargó Three.js.
- **Va lento en el celular**: baja `N` (partículas de fuego) a 100 y cambia `IcosahedronGeometry(r, 1)` por `IcosahedronGeometry(r, 0)`.
- **El dragón se ve muy chico o muy grande**: ajusta `dist` (más alto = más lejos).

## Créditos

Hecho con [Three.js](https://threejs.org/) r128.
