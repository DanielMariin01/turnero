import { useState } from 'react';
import FondoSalud from '../components/FondoSalud';
import { api, cerrarSesion, mensajeDeError } from './api';
import { Boton, Cargador, Icono, useAvisos } from './ui';

const ICONOS = {
    urgencias: 'emergency',
    consulta_externa: 'event_note',
    quimioterapia: 'vaccines',
    admisiones_oncologia: 'edit_calendar',
};

// Colores de la paleta del sistema; se alternan entre tarjetas.
const COLORES = ['bg-primario', 'bg-secundario', 'bg-acento', 'bg-amber-600', 'bg-green-600'];

// La animación se ve al menos este tiempo, aunque el servidor responda antes.
const ESPERA_MINIMA_MS = 1000;

/** Pantalla "¿Dónde vas a trabajar hoy?": una tarjeta por cada área que los roles del usuario permiten. */
export default function ElegirArea({ sesion, onElegida, onVolver }) {
    const avisar = useAvisos();
    const [enviando, setEnviando] = useState(null);
    const { actual, opciones } = sesion.area;

    const elegir = async (id) => {
        if (id === actual?.id) return onVolver?.();

        setEnviando(id);
        const [r] = await Promise.all([
            api('/panel/api/area', { method: 'POST', body: { area: id } }),
            new Promise((listo) => setTimeout(listo, ESPERA_MINIMA_MS)),
        ]);

        if (r.ok) return onElegida(r.datos);

        setEnviando(null);
        avisar(mensajeDeError(r), 'error');
    };

    if (enviando !== null) return <Cargador pantalla texto="Ingresando al área…" />;

    return (
        <div translate="no" lang="es" className="notranslate relative isolate min-h-screen font-asap text-cuerpo text-tinta">
            <FondoSalud sinCabecera />
            <header className="border-b border-gray-100 bg-white shadow-cabecera">
                <div className="mx-auto flex h-16 max-w-portal items-center justify-between gap-2 px-3 sm:h-20 sm:px-4 desk:px-10">
                    <img src="/imagenes/logoCCE.png" alt="Clínica Central del Eje" className="h-10 w-auto min-w-0 object-contain sm:h-14" />
                    <Boton tono="borde" pequeno icono="logout" onClick={cerrarSesion}>
                        Cerrar sesión
                    </Boton>
                </div>
            </header>

            <main className="mx-auto max-w-portal px-3 py-5 sm:px-4 sm:py-8 desk:px-10">
                <h1 className="text-2xl font-bold text-primario">¿Dónde vas a trabajar hoy?</h1>
                <p className="mt-1 text-gray-500">{sesion.nombre}. Solo verás las pantallas del área que elijas.</p>

                <div className="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 desk:grid-cols-4">
                    {opciones.map((a, i) => {
                        const elegida = actual?.id === a.id;
                        return (
                            <button
                                key={a.id}
                                type="button"
                                onClick={() => elegir(a.id)}
                                aria-pressed={elegida}
                                className={`flex min-h-40 flex-col items-center justify-center gap-3 rounded-2xl p-5 text-center text-white shadow-cabecera transition hover:-translate-y-0.5 hover:shadow-submenu hover:brightness-110 focus:outline-none focus-visible:ring-4 focus-visible:ring-primario-800 ${COLORES[i % COLORES.length]} ${elegida ? 'ring-4 ring-tinta ring-offset-2' : ''}`}
                            >
                                <Icono nombre={elegida ? 'check_circle' : ICONOS[a.id] ?? 'work'} tamano={40} />
                                <span className="text-2xl font-bold leading-tight">{a.titulo}</span>
                                {elegida && <span className="text-submenu font-semibold">Área actual</span>}
                            </button>
                        );
                    })}
                </div>

                {onVolver && (
                    <div className="mt-8">
                        <Boton tono="borde" icono="arrow_back" onClick={onVolver}>
                            Volver
                        </Boton>
                    </div>
                )}
            </main>
        </div>
    );
}
