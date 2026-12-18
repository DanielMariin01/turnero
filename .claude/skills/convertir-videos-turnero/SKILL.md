---
name: convertir-videos-turnero
description: Convierte los videos institucionales de las pantallas del Turnero (pantallaUrgencias) a proporción 2:1 (1280x640) sin deformarlos, con los lados rellenados por una copia desenfocada del mismo video. Úsala siempre que el usuario tenga videos nuevos para las pantallas o pida adaptarlos al tamaño del cuadro de video.
---

# Convertir videos para las pantallas del Turnero

## Por qué existe
- El cuadro del video en `pantallaUrgencias` mide ~925x462 px en una TV 1920x1080 (relación **2:1**).
- Los videos suelen llegar cuadrados (940x788, 1080x1080) o 16:9. Con `object-fit: cover` se recortaban; con `contain` sobran franjas.
- El desenfoque hecho en la pantalla (canvas) **no funciona en las TV LG webOS** (el decodificador no deja copiar el fotograma: `pixel=0,0,0,0`) y dos `<video>` a la vez saturan servidor y TV.
- Solución acordada: **dejar el desenfoque ya dentro del MP4**. La TV solo reproduce un video normal, sin carga extra.

## Medida de salida
- **1280x640**, H.264 (`yuv420p`), AAC 96k si trae audio, `faststart`. (1280 de ancho basta: el cuadro mide menos de 1000 px.)
- El video original va **centrado, a toda la altura, sin estirar ni recortar**; los lados llevan el mismo video ampliado y con `boxblur`.

## Pasos
1. **Ubicar los videos** (el usuario indica la carpeta; la última vez `C:\Users\ANALISTA.TI3\Downloads\VIDEOS TURNERO`). Listar nombre y tamaño. Los originales NUNCA se tocan ni se sobrescriben.
2. **FFmpeg:** buscar si ya hay (`Get-Command ffmpeg`). Si no, **pedir autorización explícita** para descargar `imageio-ffmpeg` (PyPI, ~30 MB) e instalarlo en un venv dentro del directorio temporal de la sesión (scratchpad), no en Windows ni en el proyecto:
   ```powershell
   python -m venv "<scratchpad>\ff\venv"
   & "<scratchpad>\ff\venv\Scripts\python.exe" -m pip install --quiet imageio-ffmpeg
   & "<scratchpad>\ff\venv\Scripts\python.exe" -I -c "import imageio_ffmpeg; print(imageio_ffmpeg.get_ffmpeg_exe())"
   ```
   (El texto rojo "new release of pip" es solo un aviso, no un error.)
3. **Carpeta de trabajo:** `C:\xampp\htdocs\turnero\videos-2x1\`, excluida de Git SIN tocar `.gitignore`:
   `Add-Content .git\info\exclude "/videos-2x1/"` (una sola vez; verificar con `git status`, debe quedar limpio).
4. **Convertir** (`$in`, `$dst` = `<nombre>-2x1.mp4`). Este filtro sirve para cualquier proporción de origen (cuadrado, 16:9, más ancho que 2:1):
   ```powershell
   $fc = "[0:v]split=2[bg][fg];[bg]scale=1280:640:force_original_aspect_ratio=increase,crop=1280:640,boxblur=25:3[b];[fg]scale=1280:640:force_original_aspect_ratio=decrease,scale=trunc(iw/2)*2:trunc(ih/2)*2[f];[b][f]overlay=(W-w)/2:(H-h)/2,format=yuv420p[v]"
   & $ff -y -hide_banner -loglevel error -i $in -filter_complex $fc -map "[v]" -map "0:a?" -c:v libx264 -preset medium -crf 23 -c:a aac -b:a 96k -movflags +faststart $dst
   ```
   Avisar que un `exit=1` tras leer medidas con `ffmpeg -i` sin salida es normal; la conversión se valida en el paso 5.
5. **Verificar:** decodificar cada salida (`ffmpeg -v error -i <f> -f null -` sin errores), comprobar 1280x640, y sacar un fotograma (`-ss 6 -frames:v 1 x.png`) para ver el resultado (Read sobre el PNG). Con 16:9 solo sobran ~70 px por lado; con cuadrados el desenfoque se nota más.
6. **Entregar copias** en la carpeta del usuario junto a los originales (`<nombre>-2x1.mp4`) y resumir en tabla: original, nuevo, peso.

## Reglas
- **No subir nada al servidor ni al panel.** Los videos se suben desde el panel del **servidor** (`http://172.16.213.59:8080/panel` → Videos), no desde el panel local: el `.env` local usa la MySQL del servidor y un video subido en local deja la fila en producción pero el archivo solo en el equipo (las pantallas dan 404 y quedan en blanco).
- Si el usuario quiere ver el video en su equipo local, hay que copiar los archivos a `storage\app\videos-institucionales\` con el nombre exacto de la columna `archivo` (ojo con `\r` al leer nombres desde un archivo con CRLF).
- Primero convertir **uno de prueba** y mostrarlo; convertir el resto solo si el usuario lo aprueba.
- Cambios de código del reproductor: solo en `resources/views/partials/video-institucional.blade.php`; no tocar lo que ya funciona (ver CLAUDE.md).
- Si el usuario quiere más/menos desenfoque, ajustar `boxblur=25:3` y reconvertir.
