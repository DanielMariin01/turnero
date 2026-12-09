import { useCallback, useMemo, useState } from 'react';
import { api, mensajeDeError } from './api';
import { useSondeo } from './hooks';
import { Boton, Buscador, Cargador, Dato, EncabezadoPagina, Icono, Resumen, Selector, SinTurnos, formatoHora, horaActual, useAvisos } from './ui';

const URL = '/panel/api/medico';

/**
 * Panel del médico: solo "Llamar". Al llamar a un paciente, el anterior del mismo consultorio
 * pasa solo a facturar (lo hace el servidor), por eso no hay botones de facturar ni cancelar.
 */
export default function MedicoPage() {
    const avisar = useAvisos();
    const [turnos, setTurnos] = useState([]);
    const [consultorios, setConsultorios] = useState([]);
    const [consultorio, setConsultorio] = useState('');
    const [busqueda, setBusqueda] = useState('');
    const [cargando, setCargando] = useState(true);
    const [actualizado, setActualizado] = useState('');
    const [llamando, setLlamando] = useState(null);

    const cargar = useCallback(async () => {
        setCargando(true);
        const r = await api(`${URL}/turnos${consultorio ? `?fk_consultorio=${consultorio}` : ''}`);
        if (r.ok) {
            setTurnos(r.datos.data);
            setConsultorios(r.datos.consultorios);
            setActualizado(horaActual());
        }
        setCargando(false);
    }, [consultorio]);

    // Misma frecuencia que el panel de Filament (cada 5 s).
    useSondeo(cargar, 5000, [consultorio]);

    const visibles = useMemo(() => {
        const q = busqueda.trim().toLowerCase();
        return q ? turnos.filter((t) => [t.paciente, t.turno, t.consultorio].some((v) => (v ?? '').toString().toLowerCase().includes(q))) : turnos;
    }, [turnos, busqueda]);

    const llamar = async (turno) => {
        setLlamando(turno.id);
        const r = await api(`${URL}/turnos/${turno.id}/llamar`, { method: 'POST' });
        setLlamando(null);

        if (r.ok) avisar(`Se llamó a ${turno.paciente}`);
        else avisar(mensajeDeError(r), 'error');
        cargar();
    };

    return (
        <section>
            <EncabezadoPagina
                icono="medical_services"
                titulo="Médico"
                subtitulo="Pacientes asignados a consultorio · se actualiza solo cada 5 segundos"
                actualizado={actualizado}
                cargando={cargando}
                onRecargar={cargar}
            />

            <div className="mb-5 grid grid-cols-2 gap-3 desk:grid-cols-4">
                <Resumen tono="primario" icono="groups" titulo="Pacientes asignados" valor={turnos.length} />
            </div>

            <div className="mb-5 flex flex-wrap gap-3">
                <div className="w-full sm:w-72">
                    <Buscador valor={busqueda} onCambio={setBusqueda} placeholder="Buscar paciente o turno" />
                </div>
                <div className="w-full sm:w-64">
                    <Selector icono="meeting_room" valor={consultorio} onCambio={setConsultorio} vacio="Todos los consultorios" opciones={consultorios.map((c) => ({ valor: String(c.id), texto: c.nombre }))} />
                </div>
            </div>

            {visibles.length === 0 ? (
                cargando ? <Cargador texto="Cargando pacientes…" /> : <SinTurnos texto="No hay pacientes asignados" />
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 desk:grid-cols-3">
                    {visibles.map((t) => (
                        <article key={t.id} className="flex flex-col gap-3 rounded-cabecera border-l-4 border-primario bg-white p-4 shadow-cabecera">
                            <div className="flex items-start justify-between gap-2">
                                <div className="min-w-0">
                                    <div className="text-submenu font-semibold text-gray-400">Turno</div>
                                    <div className="text-xl font-bold leading-6 text-primario">{t.turno}</div>
                                </div>
                                <span className="inline-flex items-center gap-1 rounded-full bg-secundario-claro px-3 py-1 text-submenu font-semibold text-secundario">
                                    <Icono nombre="meeting_room" tamano={14} />
                                    {t.consultorio ?? '-'}
                                </span>
                            </div>

                            <h3 className="truncate text-lg font-bold text-tinta">{t.paciente}</h3>

                            <div className="text-submenu text-gray-500">
                                <Dato icono="schedule">Asignado a las {formatoHora(t.hora)}</Dato>
                            </div>

                            <Boton disabled={llamando === t.id} icono="campaign" onClick={() => llamar(t)} className="mt-auto w-full">
                                {llamando === t.id ? 'Llamando…' : 'Llamar'}
                            </Boton>
                        </article>
                    ))}
                </div>
            )}
        </section>
    );
}
