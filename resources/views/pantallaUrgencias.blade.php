<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Turnos - Urgencias</title>

    @include('partials.estilos-pantalla')
</head>

<body>

    <div class="pantalla">

        @include('partials.cabecera-pantalla', ['titulo' => 'Turnos · Urgencias'])

        <!-- MITAD SUPERIOR: tarjetas (módulo y consultorio) + video -->
        <div class="fila-superior">

            <div class="col-izquierda tarjetas-grandes con-turno">

                <!-- TARJETA MÓDULO (admisiones) -->
                <div class="tarjeta" data-aviso="Módulo">
                    <div class="tarjeta-cuerpo">
                        <p id="numeroTurno" class="dato-ubicacion dato-grande">-</p>
                        <p id="nombrePacienteAdmisiones" class="dato-paciente">-</p>
                    </div>
                </div>

                <!-- TARJETA CONSULTORIO (triage / consulta médica) -->
                <div class="tarjeta">
                    <div class="tarjeta-cuerpo">
                        <p id="numeroTurnoConsultorio" class="dato-turno">-</p>
                        <p id="tituloConsultorioPanel" class="dato-ubicacion">Consultorio</p>
                        <p id="nombrePacienteConsultorio" class="dato-paciente"> </p>
                    </div>
                </div>

            </div>

            <!-- VIDEO INSTITUCIONAL (siempre en mute) -->
            @include('partials.video-institucional')

        </div>

        <!-- MITAD INFERIOR: ÚLTIMOS LLAMADOS -->
        <div class="panel-tabla">
            <div class="tabla-horizontal-container">
                <table class="tabla-horizontal tabla-fichas">
                    <colgroup>
                        <col style="width: 14%">
                        <col style="width: 36%">
                        <col style="width: 34%">
                        <col style="width: 16%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Turno</th>
                            <th>Paciente</th>
                            <th>Ubicación</th>
                            <th>Hora</th>
                        </tr>
                    </thead>
                    <tbody id="tablaTurnos">
                        <!-- Se llena dinámicamente con los datos -->
                    </tbody>
                </table>
            </div>

            <p id="mensajeSinTurnos" class="mensaje-sin-turnos" style="display: none;">
                No hay pacientes llamados.
            </p>
        </div>
    </div>

    @include('partials.aviso-cambio')

    <!-- Audio con autoplay y muted inicial -->
    <!-- Audio con autoplay y muted inicial para garantizar carga -->
    <audio id="audio" preload="auto" muted>
        <source src="{{ asset('audio/audio1.mp3') }}" type="audio/mpeg">
    </audio>

    <script>
        var turnoAnterior = null;
        var audio = document.getElementById('audio');
        var sonidoListo = false;
        var ultimoTurnoConsultorio = '';

        function reproducirSonido() {
            audio.muted = false;
            audio.currentTime = 0;
            audio.play().catch(function(err) {
                console.error('Error reproduciendo audio:', err);
            });
        }

        // 🔊 Intentar cargar audio automáticamente al inicio
        window.addEventListener('load', function() {
            audio.load();
            audio.muted = false; // ya no depende del truco de mute/play/pause
            sonidoListo = true;
        });

        // Activar audio con cualquier clic en la página
        document.addEventListener('click', function activarAudio() {
            if (!sonidoListo) {
                audio.muted = false;
                audio.play().then(function() {
                    sonidoListo = true;
                    audio.pause();
                    audio.currentTime = 0;
                    console.log('Audio activado por interacción');
                }).catch(function(err) {
                    console.warn('Error activando audio:', err);
                });
                document.removeEventListener('click', activarAudio);
            }
        }, {
            once: true
        });

        /* ================================
           TURNO URGENCIAS (MÓDULO)
        ================================= */
        function obtenerTurnoUrgencias() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '/api/turnoUltimoUrgencias');

            xhr.onload = function() {
                if (xhr.status !== 200) return;

                var data = JSON.parse(xhr.responseText);

                if (!data || !data.numero_turno) {
                    document.getElementById('numeroTurno').textContent = '-';
                    document.getElementById('nombrePacienteAdmisiones').textContent = '-';
                    return;
                }

                // Reproducir sonido si cambió el turno o si fue re-llamado
                var cambioTurno =
                    turnoAnterior &&
                    turnoAnterior.numero_turno !== data.numero_turno;

                var rellamado =
                    turnoAnterior &&
                    turnoAnterior.llamado_en !== data.llamado_en &&
                    data.llamado_en !== null;

                if (cambioTurno || rellamado) {
                    console.log('Nuevo llamado detectado - Reproduciendo sonido');
                    reproducirSonido();
                }

                turnoAnterior = data;

                var nombreModulo = '-';
                if (data.modulo && typeof data.modulo === 'object' && data.modulo.nombre) {
                    nombreModulo = data.modulo.nombre;
                } else if (data.fk_modulo) {
                    nombreModulo = 'Módulo ' + data.fk_modulo;
                }
                document.getElementById('numeroTurno').textContent = nombreModulo;

                document.getElementById('nombrePacienteAdmisiones').textContent = data.paciente_urgencias || '-';
            };

            xhr.onerror = function() {
                console.error('Error al obtener turno urgencias');
            };

            xhr.send();
        }

        /* ================================
           TURNO MÉDICO URGENCIAS
        ================================= */
        function obtenerTurnoMedicoUrgencias() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '/api/turnoMedicoUrgencias');

            xhr.onload = function() {
                if (xhr.status !== 200 || !xhr.responseText) return;

                var data = JSON.parse(xhr.responseText);

                if (!data || !data.numero_turno) {
                    document.getElementById('numeroTurnoConsultorio').textContent = '-';
                    document.getElementById('nombrePacienteConsultorio').textContent = '-';
                    return;
                }

                // Guardamos el turno actual
                var turnoActual = data.numero_turno || '-';

                // ⭐ DETECTAR SI CAMBIÓ EL NÚMERO DE TURNO ⭐
                // Con llamado_en, "volver a llamar" el mismo turno también suena.
                var llamadoActual = turnoActual + '|' + (data.llamado_en || '');
                if (ultimoTurnoConsultorio !== '' && ultimoTurnoConsultorio !== llamadoActual) {
                    console.log("Cambio de turno detectado: " + turnoActual);
                    reproducirSonido();
                }

                // Actualizar el último turno consultorio
                ultimoTurnoConsultorio = llamadoActual;

                document.getElementById('numeroTurnoConsultorio').textContent = turnoActual;
                console.log('paciente_urgencias:', data.paciente_urgencias);
                var nombrePaciente = data.paciente_urgencias || '-';
                document.getElementById('nombrePacienteConsultorio').textContent = nombrePaciente;
                var tituloPanel = 'Consultorio';
                if (data.tipo === 'triage' || data.tipo === 'consulta_medica') {
                    tituloPanel = data.consultorio || tituloPanel;
                }
                document.getElementById('tituloConsultorioPanel').textContent = tituloPanel;
            };

            xhr.onerror = function() {
                console.error('Error al obtener turno de consultorio urgencias');
            };

            xhr.send();
        }

        // ============================================
        // FUNCIÓN: OBTENER PACIENTES LLAMADOS EN AREA DE URGENCIAS (TABLA HORIZONTAL)
        // ============================================
        function turnosLlamadosUrgencias() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '/api/turnosLlamadosUrgencias');

            xhr.onload = function() {
                if (xhr.status === 200) {
                    var data = JSON.parse(xhr.responseText);
                    var tbody = document.getElementById('tablaTurnos');
                    var mensaje = document.getElementById('mensajeSinTurnos');

                    if (data.length === 0) {
                        tbody.innerHTML = '';
                        mensaje.style.display = 'block';
                    } else {
                        mensaje.style.display = 'none';
                        tbody.innerHTML = '';

                        // Crear una fila por cada turno
                        data.forEach(function(t) {
                            var tr = document.createElement('tr');

                            // Columna Turno
                            var tdTurno = document.createElement('td');
                            tdTurno.style.fontWeight = 'bold';
                            tdTurno.textContent = t.numero_turno;
                            tr.appendChild(tdTurno);

                            // Columna Paciente
                            var tdPaciente = document.createElement('td');
                            tdPaciente.textContent = t.paciente_urgencias || '-';
                            tr.appendChild(tdPaciente);

                            // Columna Ubicación (Módulo o Consultorio)
                            var tdUbicacion = document.createElement('td');
                            var ubicacion = '-';

                            if (t.estado_consulta_medica === 'atendido' && t.consultorio_consulta && t
                                .consultorio_consulta.nombre) {
                                ubicacion = t.consultorio_consulta.nombre;
                            } else if (t.estado_admisiones === 'llamado' && t.modulo && t.modulo.nombre) {
                                ubicacion = t.modulo.nombre;
                            } else if (t.estado === 'llamado_medico' && t.consultorio && t.consultorio.nombre) {
                                ubicacion = t.consultorio.nombre;
                            } else if (t.modulo && t.modulo.nombre) {
                                ubicacion = t.modulo.nombre;
                            }

                            tdUbicacion.textContent = ubicacion;
                            tr.appendChild(tdUbicacion);

                            // Columna Hora
                            var tdHora = document.createElement('td');
                            var fecha = new Date(t.updated_at);
                            var horas = fecha.getHours() % 12 || 12;
                            var minutos = fecha.getMinutes().toString().padStart(2, '0');
                            var ampm = fecha.getHours() >= 12 ? 'PM' : 'AM';
                            tdHora.textContent = horas + ':' + minutos + ' ' + ampm;
                            tr.appendChild(tdHora);

                            tbody.appendChild(tr);
                        });
                    }
                }
            };

            xhr.onerror = function() {
                console.error('Error al obtener turnos llamados');
            };

            xhr.send();
        }

        // ============================================
        // EJECUCIÓN INICIAL Y ACTUALIZACIÓN PERIÓDICA
        // ============================================

        // Ejecutar al cargar
        obtenerTurnoUrgencias();
        obtenerTurnoMedicoUrgencias();
        turnosLlamadosUrgencias();

        // Actualizar cada 5 segundos
        setInterval(obtenerTurnoUrgencias, 3000);
        setInterval(obtenerTurnoMedicoUrgencias, 3000);
        setInterval(turnosLlamadosUrgencias, 3000);
    </script>

</body>

</html>
