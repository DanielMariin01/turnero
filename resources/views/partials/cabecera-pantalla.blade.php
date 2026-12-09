{{-- Cabecera común: solo el logo y la hora. --}}
<header class="cabecera">
    <img class="cabecera-logo" src="{{ asset('imagenes/logoCCE.png') }}" alt="">
    <div class="cabecera-reloj">
        <div class="cabecera-hora" id="relojHora">--:--</div>
    </div>
</header>
<script>
    (function() {
        try {
            function actualizarReloj() {
                var d = new Date();
                var h = d.getHours() % 12 || 12;
                var m = d.getMinutes().toString().padStart(2, '0');
                document.getElementById('relojHora').textContent = h + ':' + m + ' ' + (d.getHours() >= 12 ? 'PM' : 'AM');
            }
            actualizarReloj();
            setInterval(actualizarReloj, 20000);
        } catch (e) {
            console.error('Error en el reloj:', e);
        }
    })();
</script>
