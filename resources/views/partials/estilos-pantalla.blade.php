{{-- Estilos compartidos de las pantallas de turnos (consulta externa y urgencias).
     Todo se mide en vh/vw para que la pantalla horizontal quede completa, sin scroll. --}}
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<style>
    /* Paleta: fondo #EEF0F9 · primario #5B6BB1 · secundario #00A09B · acento #587EAC */
    :root {
        --pagina: #ffffff; /* fondo de la pantalla */
        --fondo: #EEF0F9; /* fondo de tarjetas, cabecera y tabla */
        --primario: #5B6BB1;
        --primario-oscuro: #46528C;
        --secundario: #00A09B;
        --secundario-texto: #00807C; /* secundario más oscuro para texto, mejor lectura */
        --acento: #587EAC;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html,
    body {
        height: 100%;
        overflow: hidden;
    }

    body {
        background-color: var(--pagina);
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        font-family: Arial, sans-serif;
        color: #1f2937;
    }

    /* Estructura: cabecera + mitad superior (tarjetas y video) + mitad inferior (tabla) */
    .pantalla {
        height: 100vh;
        display: grid;
        grid-template-rows: 8vh 1fr 1fr;
        gap: 1.6vh;
        padding: 1.6vh 1.2vw;
    }

    .pantalla>* {
        min-height: 0;
    }

    /* CABECERA */
    .cabecera {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 2vw; /* la hora va al lado del logo */
        /* Sin marco: logo y hora van directo sobre el fondo blanco */
        padding: 0 1.5vw;
    }

    .cabecera-logo {
        height: 5.4vh;
        width: auto;
    }

    .cabecera-titulo {
        font-size: 3.6vh;
        font-weight: 800;
        color: var(--primario);
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .cabecera-reloj {
        text-align: right;
        line-height: 1.1;
    }

    .cabecera-hora {
        font-size: 4vh;
        font-weight: 900;
        color: #1f2937;
    }

    .cabecera-fecha {
        font-size: 1.9vh;
        color: #6b7280;
        text-transform: capitalize;
    }

    /* MITAD SUPERIOR */
    .fila-superior {
        display: grid;
        grid-template-columns: 1fr 1fr;
        grid-template-rows: minmax(0, 1fr); /* la fila no crece por el contenido: nunca invade la tabla */
        gap: 1.2vw;
    }

    .col-izquierda {
        display: grid;
        grid-template-columns: 1fr 1fr;
        grid-template-rows: minmax(0, 1fr);
        gap: 1.2vw;
    }

    /* TARJETAS (módulo / consultorio) */
    .tarjeta {
        background-color: var(--primario);
        border-radius: 2px; /* xs */
        border: 0.3vh solid var(--primario);
        overflow: hidden;
        min-height: 0;
        display: flex;
        flex-direction: column;
    }

    .tarjeta-titulo {
        background-color: var(--primario-oscuro);
        color: #ffffff;
        text-transform: uppercase;
        letter-spacing: 0.15em;
        font-weight: 800;
        font-size: 2.8vh;
        padding: 1.2vh 0.8vw;
        text-align: center;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .tarjeta-cuerpo {
        flex: 1;
        min-height: 0;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 1.4vh;
        padding: 1.2vh 1vw;
        text-align: center;
    }

    .dato-turno {
        background-color: var(--primario-oscuro);
        color: #ffffff;
        border-radius: 2px; /* xs */
        padding: 1vh 1.6vw;
        font-size: 8vh;
        font-weight: 900;
        line-height: 1;
        max-width: 100%;
    }

    .dato-ubicacion {
        font-size: min(5.6vh, 3.3vw); /* el límite en vw evita que palabras largas se corten */
        font-weight: 800;
        color: #ffffff;
        line-height: 1.1;
        word-break: break-word;
    }

    .dato-grande {
        font-size: min(7vh, 3.6vw);
    }

    .dato-paciente {
        font-size: 4.4vh;
        font-weight: 700;
        color: #ffffff;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        line-height: 1.15;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        word-break: break-word;
    }

    /* MITAD INFERIOR: ÚLTIMOS LLAMADOS */
    .panel-tabla {
        /* Sin marco: la tabla va directo sobre el fondo blanco de la pantalla */
        background-color: transparent;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .tabla-horizontal-container {
        flex: 1;
        min-height: 0;
        overflow: hidden;
    }

    .tabla-horizontal {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .tabla-horizontal th {
        background-color: var(--primario);
        color: #ffffff;
        padding: 1vh 1vw;
        font-size: 3.2vh;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        text-align: center;
    }

    .tabla-horizontal td {
        padding: 1.5vh 1vw;
        font-size: 4.1vh;
        text-align: center;
        border-bottom: 0.2vh solid #D5D9EE;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .tabla-horizontal tbody tr:nth-child(even) {
        background-color: #E1E5F4;
    }

    .tabla-horizontal tbody tr:first-child td {
        font-weight: 800;
        color: var(--primario);
    }

    /* Consulta externa: tarjetas sin encabezado, con letra más grande */
    .tarjetas-grandes .dato-ubicacion {
        font-size: min(6.6vh, 3.3vw);
    }

    .tarjetas-grandes .dato-paciente {
        font-size: 5.2vh;
        -webkit-line-clamp: 3;
    }

    /* Urgencias: la tarjeta del consultorio muestra además el número de turno, así que va más compacta */
    .con-turno .dato-turno {
        font-size: 6vh;
        padding: 0.6vh 1.2vw;
    }

    .con-turno .tarjeta-cuerpo {
        gap: 1vh;
    }

    .con-turno .dato-paciente {
        font-size: 4.6vh;
    }

    /* Tabla "fichas" (consulta externa): cada celda en color primario, redondeada y separada */
    .tabla-fichas {
        border-collapse: separate;
        border-spacing: 4px;
    }

    .tabla-fichas th,
    .tabla-fichas td {
        border: none;
        border-radius: 4px; /* sm */
        padding: 0.9vh 1vw;
    }

    .tabla-fichas th {
        background-color: var(--primario-oscuro);
        color: #ffffff;
        font-size: 3.2vh;
    }

    .tabla-fichas tbody tr,
    .tabla-fichas tbody tr:nth-child(even) {
        background-color: transparent;
    }

    .tabla-fichas td,
    .tabla-fichas tbody tr:first-child td {
        background-color: var(--primario);
        color: #ffffff;
        font-weight: 700;
        font-size: 4vh;
    }

    .mensaje-sin-turnos {
        text-align: center;
        color: #9ca3af;
        padding: 2vh;
        font-size: 3vh;
    }
</style>
