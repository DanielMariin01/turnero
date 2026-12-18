{{-- Reproductor de videos institucionales para las pantallas. Siempre en mute y sin controles.
     Es independiente del sonido de turnos (<audio id="audio">) y no lo toca. --}}
<style>
    .video-panel {
        position: relative;
        overflow: hidden;
        min-height: 0;
        height: 100%;
        background-color: var(--primario, #5B6BB1); /* franjas laterales: mismo azul de las tarjetas */
    }

    .video-panel video {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: contain; /* el video se ve completo, sin recortar */
        pointer-events: none;
    }

    /* Fondo desenfocado: copia pequeña del propio video, estirada y difuminada detrás del video. */
    .video-panel canvas {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        filter: blur(14px) brightness(0.85);
        transform: scale(1.15); /* oculta los bordes claros que deja el desenfoque */
        pointer-events: none;
    }

    .video-panel .video-vacio {
        position: absolute;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
    }

    .video-panel .video-vacio img {
        max-width: 50%;
        max-height: 50%;
        object-fit: contain;
    }
</style>

<div class="video-panel">
    <canvas id="videoFondo" aria-hidden="true"></canvas>
    <video id="videoInstitucional" muted autoplay playsinline preload="auto"></video>
    <div class="video-vacio" id="videoVacio">
        <img src="{{ asset('imagenes/logo.png') }}" alt="">
    </div>
</div>

<script>
    (function() {
        try {
            var video = document.getElementById('videoInstitucional');
            var vacio = document.getElementById('videoVacio');
            var lista = [];
            var indice = 0;

            // El video NUNCA debe sonar.
            video.muted = true;
            video.volume = 0;
            video.addEventListener('volumechange', function() {
                if (!video.muted || video.volume !== 0) {
                    video.muted = true;
                    video.volume = 0;
                }
            });

            var fondo = document.getElementById('videoFondo');
            var ctx = fondo.getContext('2d');

            function mostrarVacio(si) {
                vacio.style.display = si ? 'flex' : 'none';
                video.style.visibility = si ? 'hidden' : 'visible';
                fondo.style.visibility = si ? 'hidden' : 'visible';
            }

            // Dibuja el fotograma actual en pequeño (llenando todo el cuadro) para el fondo desenfocado.
            function dibujarFondo() {
                try {
                    var vw = video.videoWidth, vh = video.videoHeight;
                    if (!vw || !vh || video.readyState < 2) return;
                    var panel = fondo.parentNode;
                    var cw = Math.max(16, Math.round(panel.clientWidth / 10));
                    var ch = Math.max(16, Math.round(panel.clientHeight / 10));
                    if (fondo.width !== cw || fondo.height !== ch) {
                        fondo.width = cw;
                        fondo.height = ch;
                    }
                    var escala = Math.max(cw / vw, ch / vh);
                    var w = vw * escala, h = vh * escala;
                    ctx.drawImage(video, (cw - w) / 2, (ch - h) / 2, w, h);
                } catch (e) {
                    errorFondo = (e && e.message) ? e.message : String(e);
                }
            }
            var errorFondo = '';
            setInterval(dibujarFondo, 100); // unas 10 veces por segundo, muy liviano

            // Diagnóstico: aparece solo si el fondo desenfocado no logra dibujarse (pasados 10 s con videos),
            // o siempre si la dirección lleva ?debug=1. Si el fondo se dibuja bien, no se ve nada.
            var info = null;
            var inicioPagina = new Date().getTime();
            var forzarDiag = location.search.indexOf('debug=1') !== -1;
            {
                setInterval(function() {
                    var pixel = 'n/d';
                    var alfa = -1;
                    try {
                        var d = ctx.getImageData(Math.floor(fondo.width / 2), Math.floor(fondo.height / 2), 1, 1).data;
                        pixel = d[0] + ',' + d[1] + ',' + d[2] + ',' + d[3];
                        alfa = d[3];
                    } catch (e) {
                        pixel = 'error ' + e.message;
                    }
                    var fallo = lista.length > 0 && alfa <= 0 && (new Date().getTime() - inicioPagina) > 10000;
                    if (!forzarDiag && !fallo) {
                        if (info) info.style.display = 'none';
                        return;
                    }
                    if (!info) {
                        info = document.createElement('div');
                        info.style.cssText = 'position:absolute;left:0;bottom:0;right:0;z-index:5;padding:4px 6px;' +
                            'font:12px/1.3 monospace;color:#fff;background:rgba(0,0,0,.75);word-break:break-all;';
                        fondo.parentNode.appendChild(info);
                    }
                    info.style.display = 'block';
                    var filtro = (window.CSS && CSS.supports) ? CSS.supports('filter', 'blur(1px)') : 'sin CSS.supports';
                    info.textContent = 'FONDO NO DIBUJA | filtro=' + filtro +
                        ' | video=' + video.videoWidth + 'x' + video.videoHeight + ' ready=' + video.readyState +
                        ' | canvas=' + fondo.width + 'x' + fondo.height + ' vis=' + fondo.style.visibility +
                        ' | pixel=' + pixel + ' | error=' + (errorFondo || 'ninguno') +
                        ' | ' + navigator.userAgent;
                }, 1000);
            }

            // Un solo video: se repite solo (loop). Varios: pasan en orden y el último vuelve al primero.
            function ajustarLoop() {
                video.loop = lista.length === 1;
            }

            function reproducir() {
                if (!lista.length) {
                    video.removeAttribute('src');
                    video.load();
                    mostrarVacio(true);
                    return;
                }
                mostrarVacio(false);
                ajustarLoop();
                indice = indice % lista.length;
                video.src = lista[indice].url;
                video.muted = true;
                video.play().catch(function() {});
            }

            function siguiente() {
                if (lista.length === 1 && !video.error) {
                    video.currentTime = 0;
                    video.play().catch(function() {});
                    return;
                }
                indice = (indice + 1) % lista.length;
                reproducir();
            }

            video.addEventListener('ended', siguiente);
            // Si un video falla, pasa al siguiente (con pausa para no entrar en bucle rápido).
            video.addEventListener('error', function() {
                setTimeout(siguiente, 3000);
            });

            function cargarLista() {
                var xhr = new XMLHttpRequest();
                xhr.open('GET', '/api/videos-institucionales');
                xhr.onload = function() {
                    if (xhr.status !== 200) return;
                    var nueva = JSON.parse(xhr.responseText) || [];

                    var igual = nueva.length === lista.length && nueva.every(function(v, i) {
                        return v.id === lista[i].id;
                    });
                    if (igual) return; // sin cambios: no interrumpe el video actual

                    var actualId = lista.length ? lista[indice % lista.length].id : null;
                    lista = nueva;
                    ajustarLoop();
                    var pos = lista.findIndex(function(v) {
                        return v.id === actualId;
                    });
                    if (pos >= 0) {
                        indice = pos; // el video actual sigue en la lista: no se reinicia
                        mostrarVacio(false);
                    } else {
                        indice = 0;
                        reproducir();
                    }
                };
                xhr.send();
            }

            // Vigilante: si el video quedó pausado, terminado, con error o congelado, lo vuelve a arrancar.
            // Si tras 3 intentos sigue sin avanzar, recarga la página (cubre fallos del decodificador del navegador).
            var ultimoTiempo = -1;
            var sinAvance = 0;
            var reintentos = 0;
            setInterval(function() {
                if (!lista.length) return;
                if (video.ended) {
                    siguiente();
                    return;
                }
                var avanzo = video.currentTime !== ultimoTiempo;
                ultimoTiempo = video.currentTime;
                if (!video.paused && avanzo && !video.error) {
                    sinAvance = 0;
                    reintentos = 0;
                    return;
                }
                if (video.paused && video.src && !video.error) {
                    video.muted = true;
                    video.play().catch(function() {});
                }
                sinAvance++;
                if (sinAvance >= 4) { // ~20 segundos sin avanzar
                    sinAvance = 0;
                    reintentos++;
                    if (reintentos >= 3) {
                        location.reload();
                        return;
                    }
                    reproducir(); // vuelve a pedir el archivo del video actual
                }
            }, 5000);

            mostrarVacio(true);
            cargarLista();
            setInterval(cargarLista, 60000); // revisa cambios cada minuto
        } catch (e) {
            console.error('Error en el video institucional:', e);
        }
    })();
</script>
