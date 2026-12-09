{{-- Aviso de cambio de turno: cuando cambia el contenido de una tarjeta (módulo o consultorio),
     una copia grande de esa tarjeta sale al centro, ocupa casi toda la pantalla y vuelve a entrar.
     Solo observa el DOM: no toca la lógica de consulta ni el sonido. --}}
<style>
    /* Contenedor del aviso: ocupa casi toda la pantalla y reparte sus tarjetas en fila. */
    .aviso-contenedor {
        position: fixed;
        left: 4vw;
        top: 5vh;
        width: 92vw;
        height: 90vh;
        z-index: 1000;
        pointer-events: none;
        display: flex;
        gap: 2vw;
    }

    .aviso-contenedor .aviso-tarjeta {
        flex: 1;
        min-width: 0;
        height: 100%;
        border-radius: 2px; /* xs */
        border: 0.6vh solid #ffffff;
    }

    .aviso-tarjeta .tarjeta-titulo {
        font-size: 6vh;
        padding: 2vh 1vw;
    }

    .aviso-tarjeta {
        position: relative;
    }

    /* La etiqueta (solo "Módulo") va fija arriba para no desplazar el contenido de la tarjeta;
       así el módulo y el consultorio quedan alineados cuando salen juntos. */
    .aviso-tarjeta .aviso-etiqueta {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        font-size: 6vh;
        font-weight: 800;
        letter-spacing: 0.15em;
        text-transform: uppercase;
        color: #ffffff;
        padding-top: 4vh;
        text-align: center;
    }

    .aviso-tarjeta .tarjeta-cuerpo {
        gap: 3vh;
    }

    .aviso-tarjeta .dato-turno {
        font-size: 16vh;
    }

    .aviso-tarjeta .dato-ubicacion,
    .aviso-tarjeta .dato-grande {
        font-size: min(16vh, 8vw);
    }

    .aviso-tarjeta .dato-paciente {
        font-size: 9vh;
        -webkit-line-clamp: 3;
    }

    /* Dos tarjetas a la vez (módulo y consultorio llamados al mismo tiempo): letras un poco menores. */
    .aviso-contenedor.dos .tarjeta-titulo,
    .aviso-contenedor.dos .aviso-etiqueta {
        font-size: 4.6vh;
    }

    .aviso-contenedor.dos .dato-turno {
        font-size: 11vh;
    }

    .aviso-contenedor.dos .dato-ubicacion,
    .aviso-contenedor.dos .dato-grande {
        font-size: min(11vh, 4.6vw);
    }

    .aviso-contenedor.dos .dato-paciente {
        font-size: 6.4vh;
    }
</style>

<script>
    (function() {
        try {
            if (!Element.prototype.animate) return;

            var ESPERA_INICIAL = 5000; // ignora la carga inicial de datos
            var PERMANENCIA = 5000; // tiempo visible desde el último cambio
            var inicio = Date.now();
            var tarjetas = [].slice.call(document.querySelectorAll('.tarjeta'));
            var firmas = new Map();

            var contenedor = null; // cajón visible (puede tener 1 o 2 tarjetas)
            var paneles = new Map(); // tarjeta original -> copia que se muestra
            var saliendo = false;
            var pendientes = []; // cambios que llegan mientras el cajón se está yendo
            var temporizador = null;
            var origen = ''; // transform desde/hacia el lugar de la primera tarjeta

            function firma(t) {
                return (t.innerText || '').replace(/\s+/g, ' ').trim();
            }

            function tieneValor(f) {
                return f.replace(/[-\s]/g, '').length > 0;
            }

            function copiar(t) {
                var el = t.cloneNode(true);
                el.removeAttribute('id');
                [].slice.call(el.querySelectorAll('[id]')).forEach(function(n) {
                    n.removeAttribute('id');
                });
                el.classList.add('aviso-tarjeta');
                el.style.order = tarjetas.indexOf(t); // mismo orden que en la pantalla: módulo, consultorio

                // Sin encabezado propio (consulta externa): se agrega una etiqueta con el tipo de tarjeta.
                if (!el.querySelector('.tarjeta-titulo') && t.getAttribute('data-aviso')) {
                    var et = document.createElement('div');
                    et.className = 'aviso-etiqueta';
                    et.textContent = t.getAttribute('data-aviso');
                    el.insertBefore(et, el.firstChild);
                }
                return el;
            }

            function calcularOrigen(t) {
                var r = t.getBoundingClientRect();
                var dx = (r.left + r.width / 2) - window.innerWidth / 2;
                var dy = (r.top + r.height / 2) - window.innerHeight / 2;
                return 'translate(' + dx + 'px,' + dy + 'px) scale(0.2)';
            }

            function marcarCantidad() {
                contenedor.classList.toggle('dos', paneles.size > 1);
            }

            function programarSalida() {
                clearTimeout(temporizador);
                temporizador = setTimeout(salir, PERMANENCIA);
            }

            function abrir(t) {
                origen = calcularOrigen(t);
                contenedor = document.createElement('div');
                contenedor.className = 'aviso-contenedor';
                var el = copiar(t);
                paneles.set(t, el);
                contenedor.appendChild(el);
                marcarCantidad();
                document.body.appendChild(contenedor);

                contenedor.animate([
                    { transform: origen, opacity: 0, easing: 'cubic-bezier(0.2, 0.9, 0.3, 1.1)' },
                    { transform: 'translate(0, 0) scale(1)', opacity: 1 }
                ], { duration: 650, fill: 'forwards' });
                programarSalida();
            }

            function salir() {
                if (!contenedor) return;
                saliendo = true;
                var anim = contenedor.animate([
                    { transform: 'translate(0, 0) scale(1)', opacity: 1, easing: 'ease-in' },
                    { transform: origen, opacity: 0 }
                ], { duration: 600, fill: 'forwards' });
                anim.onfinish = function() {
                    contenedor.remove();
                    contenedor = null;
                    paneles.clear();
                    saliendo = false;
                    var lista = pendientes;
                    pendientes = [];
                    lista.forEach(mostrar);
                };
            }

            function mostrar(t) {
                if (saliendo) {
                    if (pendientes.indexOf(t) === -1) pendientes.push(t);
                    return;
                }
                if (!contenedor) {
                    abrir(t);
                    return;
                }
                // Ya hay un cajón visible: la tarjeta se une (o se actualiza) sin esperar.
                var nuevo = copiar(t);
                if (paneles.has(t)) {
                    contenedor.replaceChild(nuevo, paneles.get(t));
                    paneles.set(t, nuevo);
                } else {
                    paneles.set(t, nuevo);
                    contenedor.appendChild(nuevo);
                    nuevo.animate([
                        { opacity: 0, transform: 'scale(0.85)' },
                        { opacity: 1, transform: 'scale(1)' }
                    ], { duration: 450, easing: 'ease-out' });
                }
                marcarCantidad();
                programarSalida(); // los dos quedan visibles al menos PERMANENCIA desde el último cambio
            }

            tarjetas.forEach(function(t) {
                firmas.set(t, firma(t));
            });

            var observador = new MutationObserver(function(muts) {
                var afectadas = [];
                muts.forEach(function(m) {
                    var n = m.target.nodeType === 1 ? m.target : m.target.parentElement;
                    var t = n && n.closest ? n.closest('.tarjeta') : null;
                    if (t && afectadas.indexOf(t) === -1) afectadas.push(t);
                });
                afectadas.forEach(function(t) {
                    if (t.classList.contains('aviso-tarjeta')) return;
                    var f = firma(t);
                    if (f === firmas.get(t)) return; // el sondeo reescribe el mismo valor: no es un cambio
                    firmas.set(t, f);
                    if (Date.now() - inicio < ESPERA_INICIAL || !tieneValor(f)) return;
                    mostrar(t);
                });
            });

            tarjetas.forEach(function(t) {
                observador.observe(t, { childList: true, subtree: true, characterData: true });
            });
        } catch (e) {
            console.error('Error en el aviso de cambio de turno:', e);
        }
    })();
</script>
