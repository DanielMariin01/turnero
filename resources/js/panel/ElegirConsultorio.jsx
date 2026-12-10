import { useState } from 'react';
import { api, cerrarSesion, mensajeDeError } from './api';
import { Boton, Cargador, Icono, useAvisos } from './ui';

/** "Consultorio 4" se muestra como un 4 grande (como el número de una mesa); los demás, con su nombre. */
const numeroDe = (nombre) => /^consultorio\s+(\d+)$/i.exec(nombre.trim())?.[1];

// Colores de la paleta del sistema; se alternan entre tarjetas.
const COLORES = ['bg-primario', 'bg-secundario', 'bg-acento', 'bg-amber-600', 'bg-green-600'];

// La animación se ve al menos este tiempo, aunque el servidor responda antes.
const ESPERA_MINIMA_MS = 1200;

/** Primera pantalla del médico: tarjetas de los consultorios de su área. */
export default function ElegirConsultorio({ sesion, onElegido, onVolver }) {
    const avisar = useAvisos();
    const [enviando, setEnviando] = useState(null);
    const { actual, grupos } = sesion.consultorio;

    const elegir = async (id) => {
        setEnviando(id);
        const [r] = await Promise.all([
            api('/panel/api/consultorio', { method: 'POST', body: { id } }),
            new Promise((listo) => setTimeout(listo, ESPERA_MINIMA_MS)),
        ]);

        if (r.ok) return onElegido(r.datos);

        setEnviando(null);
        avisar(mensajeDeError(r), 'error');
    };

    if (enviando !== null) return <Cargador pantalla texto="Ingresando al consultorio…" />;

    return (
        <div translate="no" lang="es" className="notranslate min-h-screen bg-gray-50 font-asap text-cuerpo text-tinta">
            <header className="border-b border-gray-100 bg-white shadow-cabecera">
                <div className="mx-auto flex h-16 max-w-portal items-center justify-between gap-2 px-3 sm:h-20 sm:px-4 desk:px-10">
                    <img src="/imagenes/logoCCE.png" alt="Clínica Central del Eje" className="h-10 w-auto min-w-0 object-contain sm:h-14" />
                    <Boton tono="borde" pequeno icono="logout" onClick={cerrarSesion}>
                        Cerrar sesión
                    </Boton>
                </div>
            </header>

            <main className="mx-auto max-w-portal px-3 py-5 sm:px-4 sm:py-8 desk:px-10">
                <h1 className="text-2xl font-bold text-primario">¿En qué consultorio vas a trabajar?</h1>
                <p className="mt-1 text-gray-500">{sesion.nombre}</p>

                {grupos.map((g) => (
                    <section key={g.area} className="mt-6">
                        <h2 className="mb-3 text-menu font-bold uppercase tracking-wide text-secundario">{g.titulo}</h2>
                        {g.consultorios.length === 0 ? (
                            <p className="text-gray-500">No hay consultorios creados en esta área.</p>
                        ) : (
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 desk:grid-cols-6">
                                {g.consultorios.map((c, i) => {
                                    const numero = numeroDe(c.nombre);
                                    const elegido = actual?.id === c.id;
                                    return (
                                        <button
                                            key={c.id}
                                            type="button"
                                            onClick={() => elegir(c.id)}
                                            aria-label={c.nombre}
                                            aria-pressed={elegido}
                                            className={`flex aspect-square flex-col items-center justify-center gap-1 rounded-2xl p-3 text-center text-white shadow-cabecera transition hover:-translate-y-0.5 hover:shadow-submenu hover:brightness-110 focus:outline-none focus-visible:ring-4 focus-visible:ring-primario-300 ${COLORES[i % COLORES.length]} ${elegido ? 'ring-4 ring-tinta ring-offset-2' : ''}`}
                                        >
                                            <Icono nombre={elegido ? 'check_circle' : 'meeting_room'} tamano={24} />
                                            {numero ? (
                                                <>
                                                    <span className="text-submenu font-semibold">Consultorio</span>
                                                    <span className="text-5xl font-bold leading-none">{numero}</span>
                                                </>
                                            ) : (
                                                <span className="text-lg font-bold leading-tight">{c.nombre}</span>
                                            )}
                                            {c.ubicacion && <span className="line-clamp-2 text-submenu">{c.ubicacion}</span>}
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </section>
                ))}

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
