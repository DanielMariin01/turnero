<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Turnos</title>
    @include('partials.estilos-pantalla')
</head>

<body>

    <div class="pantalla">

        @include('partials.cabecera-pantalla', ['titulo' => 'Turnos · Consulta Externa'])

        <!-- MITAD SUPERIOR: tarjetas (módulo y consultorio) + video -->
        <div class="fila-superior">

            <div class="col-izquierda tarjetas-grandes">

                <!-- TARJETA MÓDULO -->
                <div class="tarjeta" data-aviso="Módulo">
                    <div class="tarjeta-cuerpo">
                        <p id="numeroTurno" class="dato-turno" style="display: none;">-</p>
                        <p id="nombreModulo" class="dato-ubicacion">-</p>
                        <p id="nombrePaciente" class="dato-paciente"></p>
                    </div>
                </div>

                <!-- TARJETA CONSULTORIO -->
                <div class="tarjeta">
                    <div class="tarjeta-cuerpo">
                        <p id="numeroTurnoConsultorio" class="dato-turno" style="display: none;">-</p>
                        <p id="nombreConsultorio" class="dato-ubicacion">-</p>
                        <p id="nombrePacienteConsultorio" class="dato-paciente"></p>
                    </div>
                </div>

            </div>

            <!-- VIDEO INSTITUCIONAL (siempre en mute) -->
            @include('partials.video-institucional')

        </div>

        <!-- MITAD INFERIOR: ÚLTIMOS LLAMADOS (módulos y consultorios) -->
        <div class="panel-tabla">
            <div class="tabla-horizontal-container">
                <table class="tabla-horizontal tabla-fichas">
                    <colgroup>
                        <col style="width: 42%">
                        <col style="width: 38%">
                        <col style="width: 20%">
                    </colgroup>
                    <thead>
                        <tr>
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
        <source src="/audio/audio1.mp3" type="audio/mpeg">
    </audio>



    <script>
        var turnoAnterior = null;
        var audio = document.getElementById('audio');
        var sonidoListo = false;
        var ultimoTurnoConsultorio = null;

        function reproducirSonido() {
            audio.muted = false;
            audio.currentTime = 0;
            audio.play().catch(function(err) {
                console.error('Error reproduciendo audio:', err);
            });
        }

        // ============================================
        // FUNCIÓN 3: OBTENER TURNO ACTUAL DE CONSULTORIO
        // ============================================
        function obtenerTurnosMedicos() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '/api/turnos-medicos');

            xhr.onload = function() {
                if (xhr.status === 200) {
                    var data = JSON.parse(xhr.responseText);

                    if (data.length > 0) {
                        var turno = data[0];

                        // Guardamos el turno actual
                        var turnoActual = turno.numero_turno || '-';

                        // ⭐ DETECTAR SI CAMBIÓ EL NÚMERO DE TURNO ⭐
                        // Con llamado_en, "volver a llamar" el mismo turno también suena.
                        var llamadoActual = turnoActual + '|' + (turno.llamado_en || '');
                        if (ultimoTurnoConsultorio !== null && ultimoTurnoConsultorio !== llamadoActual) {
                            console.log("Cambio de turno detectado: " + turnoActual);

                            // REPRODUCIR AUDIO
                            try {
                                audio.muted = false;
                                audio.currentTime = 0;
                                audio.play()
                                    .then(() => console.log("Audio reproducido"))
                                    .catch(err => console.warn("No se pudo reproducir el audio:", err));
                            } catch (e) {
                                console.error("Error al reproducir el audio:", e);
                            }
                        }

                        // Actualizar el último turno consultorio
                        ultimoTurnoConsultorio = llamadoActual;

                        // Actualizar Número de Turno en pantalla
                        document.getElementById('numeroTurnoConsultorio').textContent = turnoActual;

                        // --- Nombre grande del consultorio ---
                        var nombreConsultorio = '-';
                        if (turno.consultorio && typeof turno.consultorio === 'object' && turno.consultorio.nombre) {
                            nombreConsultorio = turno.consultorio.nombre;
                        } else if (turno.consultorio && typeof turno.consultorio === 'string') {
                            nombreConsultorio = turno.consultorio;
                        } else if (turno.fk_consultorio) {
                            nombreConsultorio = 'Consultorio ' + turno.fk_consultorio;
                        }
                        document.getElementById('nombreConsultorio').textContent = nombreConsultorio;

                        // --- Nombre del paciente ---
                        var nombrePaciente = '-';
                        if (turno.paciente && turno.paciente.nombre) {
                            nombrePaciente = turno.paciente.nombre + " " + (turno.paciente.apellido || '');
                        }
                        document.getElementById('nombrePacienteConsultorio').textContent = nombrePaciente;

                    } else {
                        // No hay turnos
                        document.getElementById('numeroTurnoConsultorio').textContent = '-';
                        document.getElementById('nombreConsultorio').textContent = '-';
                        document.getElementById('nombrePacienteConsultorio').textContent = '-';
                    }
                }
            };

            xhr.onerror = function() {
                console.error('Error al obtener turno de consultorio');
            };

            xhr.send();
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



        // ============================================
        // FUNCIÓN 1: OBTENER TURNO ACTUAL
        // ============================================
        function obtenerTurno() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '/api/turno-ultimo');

            xhr.onload = function() {
                if (xhr.status === 200) {
                    var data = JSON.parse(xhr.responseText);

                    // Reproducir sonido si cambió el turno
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


                    // Actualizar Número de Turno
                    document.getElementById('numeroTurno').textContent = data.numero_turno || '-';

                    // Actualizar Nombre del Módulo
                    var nombreModulo = '-';
                    if (data.modulo && typeof data.modulo === 'object' && data.modulo.nombre) {
                        nombreModulo = data.modulo.nombre;
                    } else if (data.modulo && typeof data.modulo === 'string') {
                        nombreModulo = data.modulo;
                    } else if (data.fk_modulo) {
                        nombreModulo = 'Módulo ' + data.fk_modulo;
                    }
                    document.getElementById('nombreModulo').textContent = nombreModulo;

                    // Actualizar Nombre del Paciente
                    document.getElementById('nombrePaciente').textContent =
                        (data.nombre || '-') + ' ' + (data.apellido || '');

                    turnoAnterior = data;
                }
            };

            xhr.onerror = function() {
                console.error('Error al obtener turno');
            };

            xhr.send();
        }

        // ============================================
        // FUNCIÓN 2: OBTENER PACIENTES LLAMADOS (TABLA HORIZONTAL)
        // ============================================
        function obtenerTurnosLlamados() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '/api/turnos-llamados');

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


                            // Columna Paciente
                            var tdPaciente = document.createElement('td');
                            tdPaciente.textContent = (t.paciente && t.paciente.nombre ?
                                t.paciente.nombre + ' ' + (t.paciente.apellido || '') : '-');
                            tr.appendChild(tdPaciente);

                            // Columna Ubicación (Módulo o Consultorio)
                            var tdUbicacion = document.createElement('td');
                            var ubicacion = '-';

                            // Si fue llamado a admisiones/facturar, mostrar el módulo (ya salió del consultorio)
                            var aModulo = (t.estado === 'llamado' || t.estado === 'llamado_facturar') &&
                                ((t.modulo && t.modulo.nombre) || t.fk_modulo);

                            if (aModulo) {
                                ubicacion = (t.modulo && t.modulo.nombre) ? t.modulo.nombre : 'Módulo ' + t.fk_modulo;
                            }
                            // Priorizar Consultorio si existe
                            else if (t.consultorio && typeof t.consultorio === 'object' && t.consultorio.nombre) {
                                ubicacion = t.consultorio.nombre;
                            } else if (t.consultorio && typeof t.consultorio === 'string') {
                                ubicacion = t.consultorio;
                            } else if (t.fk_consultorio) {
                                ubicacion = 'Consultorio ' + t.fk_consultorio;
                            }
                            // Si no hay consultorio, mostrar módulo
                            else if (t.modulo && typeof t.modulo === 'object' && t.modulo.nombre) {
                                ubicacion = t.modulo.nombre;
                            } else if (t.modulo && typeof t.modulo === 'string') {
                                ubicacion = t.modulo;
                            } else if (t.fk_modulo) {
                                ubicacion = 'Módulo ' + t.fk_modulo;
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
        // FUNCIÓN 3: OBTENER TURNO ACTUAL DE CONSULTORIO
        // ============================================
        function obtenerTurnosMedicos() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '/api/turnos-medicos');

            xhr.onload = function() {
                if (xhr.status === 200) {
                    var data = JSON.parse(xhr.responseText);

                    if (data.length > 0) {
                        var turno = data[0];

                        // Guardamos el turno actual
                        var turnoActual = turno.numero_turno || '-';

                        // ⭐ DETECTAR SI CAMBIÓ EL NÚMERO DE TURNO ⭐
                        // Con llamado_en, "volver a llamar" el mismo turno también suena.
                        var llamadoActual = turnoActual + '|' + (turno.llamado_en || '');
                        if (ultimoTurnoConsultorio !== null && ultimoTurnoConsultorio !== llamadoActual) {
                            console.log("Cambio de turno detectado: " + turnoActual);

                            // REPRODUCIR AUDIO
                            try {
                                audio.muted = false;
                                audio.currentTime = 0;
                                audio.play()
                                    .then(() => console.log("Audio reproducido"))
                                    .catch(err => console.warn("No se pudo reproducir el audio:", err));
                            } catch (e) {
                                console.error("Error al reproducir el audio:", e);
                            }
                        }

                        // Actualizar el último turno consultorio
                        ultimoTurnoConsultorio = llamadoActual;

                        // Actualizar Número de Turno en pantalla
                        document.getElementById('numeroTurnoConsultorio').textContent = turnoActual;

                        // --- Nombre grande del consultorio ---
                        var nombreConsultorio = '-';
                        if (turno.consultorio && typeof turno.consultorio === 'object' && turno.consultorio.nombre) {
                            nombreConsultorio = turno.consultorio.nombre;
                        } else if (turno.consultorio && typeof turno.consultorio === 'string') {
                            nombreConsultorio = turno.consultorio;
                        } else if (turno.fk_consultorio) {
                            nombreConsultorio = 'Consultorio ' + turno.fk_consultorio;
                        }
                        document.getElementById('nombreConsultorio').textContent = nombreConsultorio;

                        // --- Nombre del paciente ---
                        var nombrePaciente = '-';
                        if (turno.paciente && turno.paciente.nombre) {
                            nombrePaciente = turno.paciente.nombre + " " + (turno.paciente.apellido || '');
                        }
                        document.getElementById('nombrePacienteConsultorio').textContent = nombrePaciente;

                    } else {
                        // No hay turnos
                        document.getElementById('numeroTurnoConsultorio').textContent = '-';
                        document.getElementById('nombreConsultorio').textContent = '-';
                        document.getElementById('nombrePacienteConsultorio').textContent = '-';
                    }
                }
            };

            xhr.onerror = function() {
                console.error('Error al obtener turno de consultorio');
            };

            xhr.send();
        }

        // ============================================
        // EJECUCIÓN INICIAL Y ACTUALIZACIÓN PERIÓDICA
        // ============================================

        // Ejecutar al cargar
        obtenerTurno();
        obtenerTurnosLlamados();
        obtenerTurnosMedicos();

        // Actualizar cada 60 segundos
        setInterval(obtenerTurno, 3000);
        setInterval(obtenerTurnosLlamados, 3000);
        setInterval(obtenerTurnosMedicos, 3000);
    </script>

</body>

</html>