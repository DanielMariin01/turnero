{{-- Reproductor de videos institucionales para las pantallas. Siempre en mute y sin controles.
     Es independiente del sonido de turnos (<audio id="audio">) y no lo toca. --}}
<style>
    .video-panel {
        position: relative;
        overflow: hidden;
        min-height: 0;
        height: 100%;
    }

    .video-panel video {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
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

            function mostrarVacio(si) {
                vacio.style.display = si ? 'flex' : 'none';
                video.style.visibility = si ? 'hidden' : 'visible';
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
                if (lista.length === 1) {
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

            // Vigilante: si el video quedó pausado o terminado por cualquier motivo, lo vuelve a arrancar.
            setInterval(function() {
                if (!lista.length) return;
                if (video.ended) {
                    siguiente();
                } else if (video.paused && video.src) {
                    video.muted = true;
                    video.play().catch(function() {});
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
