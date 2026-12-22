import { useCallback, useMemo, useState } from 'react';
import { api, mensajeDeError } from './api';
import { conEsperaMinima, useSondeo } from './hooks';
import { Interruptor } from './formularios';
import { Boton, Buscador, Cargador, Dato, EncabezadoPagina, Etiqueta, Icono, Modal, Resumen, Selector, SinTurnos, formatoHora, horaActual, useAvisos } from './ui';

/**
 * Pantalla genérica de cola de turnos: sirve a urgencias, consulta médica (urgencias y prepagada),
 * consultorio de urgencias, oncología y pedir cita. El servidor dice qué botones existen,
 * qué formulario pide cada uno y en qué estado aparece (ver ColaController).
 */
const TONOS_BOTON = { primario: 'primario', ambar: 'ambar', exito: 'verde', peligro: 'rojo', neutro: 'borde' };

const ESTADOS = {
    en_espera: { texto: 'En espera', tono: 'ambar', icono: 'hourglass_empty', borde: 'border-amber-600' },
    pendiente: { texto: 'Pendiente', tono: 'ambar', icono: 'hourglass_empty', borde: 'border-amber-600' },
    llamado: { texto: 'Llamado', tono: 'verde', icono: 'campaign', borde: 'border-green-600' },
    asignado: { texto: 'Asignado', tono: 'verde', icono: 'meeting_room', borde: 'border-green-600' },
    facturar: { texto: 'Por facturar', tono: 'acento', icono: 'receipt_long', borde: 'border-acento' },
    llamado_facturar: { texto: 'Llamado a facturar', tono: 'acento', icono: 'campaign', borde: 'border-acento' },
    atendido: { texto: 'Atendido', tono: 'verde', icono: 'task_alt', borde: 'border-green-600' },
};
const PRIORIDADES = { Alta: 'rojo', Media: 'ambar', Baja: 'verde' };
const TRIAGE = { 1: 'rojo', 2: 'ambar', 3: 'ambar' };

export default function ColaPage({ panel }) {
    const avisar = useAvisos();
    const [turnos, setTurnos] = useState([]);
    const [def, setDef] = useState(null);
    const [cargando, setCargando] = useState(true);
    const [actualizado, setActualizado] = useState('');
    const [busqueda, setBusqueda] = useState('');
    const [soloMio, setSoloMio] = useState(false); // "Solo ver mi consultorio" (consulta médica); arranca apagado
    const [modal, setModal] = useState(null); // { turno, accion }
    const [valor, setValor] = useState('');
    const [error, setError] = useState('');
    const [enviando, setEnviando] = useState(false);
    const [fallo, setFallo] = useState('');
    const [enCurso, setEnCurso] = useState(null); // 'turno:accion' del botón que está trabajando

    const url = `/panel/api/colas/${panel}`;

    const cargar = useCallback(async () => {
        setCargando(true);
        const r = await api(`${url}/turnos${soloMio ? '?solo_mio=1' : ''}`);
        if (r.ok) {
            setTurnos(r.datos.data);
            setDef(r.datos.definicion);
            setActualizado(horaActual());
            setFallo('');
        } else {
            setFallo(mensajeDeError(r));
        }
        setCargando(false);
    }, [url, soloMio]);

    // Misma frecuencia que el panel de Filament de cada módulo.
    useSondeo(cargar, (def?.sondeo ?? 60) * 1000, [url, soloMio]);

    const visibles = useMemo(() => {
        const q = busqueda.trim().toLowerCase();
        if (!q) return turnos;
        return turnos.filter((t) => [t.documento, t.paciente, t.contrato, t.ventanilla, t.consultorio, t.turno].some((v) => (v ?? '').toString().toLowerCase().includes(q)));
    }, [turnos, busqueda]);

    const contar = (...estados) => turnos.filter((t) => estados.includes(t.estado)).length;

    const ejecutar = async (turno, accion, cuerpo) => {
        setEnviando(true);
        setError('');
        setEnCurso(`${turno.id}:${accion}`);
        const peticion = api(`${url}/turnos/${turno.id}/${accion}`, { method: 'POST', body: cuerpo });
        const r = await (def.acciones[accion].texto === 'Volver a llamar' ? conEsperaMinima(peticion) : peticion);
        setEnviando(false);
        setEnCurso(null);

        if (r.ok) {
            avisar(`${def.acciones[accion].texto}: ${def.mostrar_turno ? turno.turno : turno.paciente}`);
            setModal(null);
            cargar();
        } else if (r.status === 409) {
            avisar(mensajeDeError(r), 'error');
            setModal(null);
            cargar();
        } else {
            setError(mensajeDeError(r));
        }
    };

    const pulsar = (turno, accion) => {
        const a = def.acciones[accion];
        if (!a.campo && !a.confirmar) return ejecutar(turno, accion);
        setValor('');
        setError('');
        setModal({ turno, accion });
    };

    const enviarModal = () => {
        const a = def.acciones[modal.accion];
        if (a.campo && !valor) return setError('Selecciona una opción.');
        // Los motivos de cancelación son texto; módulos y consultorios son números.
        const esTexto = a.campo?.opciones.some((o) => !/^\d+$/.test(String(o.id)));
        ejecutar(modal.turno, modal.accion, a.campo ? { [a.campo.nombre]: esTexto ? valor : Number(valor) } : undefined);
    };

    if (fallo && !def) return <p className="font-asap text-red-600">{fallo}</p>;
    if (!def) return <Cargador />;

    const accionModal = modal && def.acciones[modal.accion];

    return (
        <section>
            <EncabezadoPagina
                icono={def.icono}
                area={def.titulo}
                actualizado={actualizado}
                cargando={cargando}
                onRecargar={cargar}
            />

            <div className="mb-5 grid grid-cols-2 gap-3 desk:grid-cols-4">
                <Resumen tono="primario" icono="groups" titulo="Total en cola" valor={turnos.filter((t) => !t.llamado).length} />
                {def.resumen_estados && <Resumen tono="ambar" icono="hourglass_empty" titulo="En espera" valor={contar('en_espera', 'pendiente')} />}
                {def.resumen_estados && <Resumen tono="verde" icono="campaign" titulo="Llamados" valor={contar('llamado', 'llamado_facturar', 'asignado') + turnos.filter((t) => t.llamado).length} />}
            </div>

            <div className="mb-5 flex flex-wrap items-center gap-x-6 gap-y-3">
                <div className="w-full sm:w-80">
                    <Buscador valor={busqueda} onCambio={setBusqueda} placeholder="Buscar paciente, documento o turno" />
                </div>
                {def.mi_consultorio && (
                    <div className="flex items-center gap-3">
                        <Interruptor etiqueta="Solo ver mi consultorio" valor={soloMio} onCambio={setSoloMio} />
                        {def.mi_consultorio.nombre && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-[#EEF0F9] px-3 py-1 text-submenu font-semibold text-primario">
                                <Icono nombre="meeting_room" tamano={14} />
                                {def.mi_consultorio.nombre}
                            </span>
                        )}
                    </div>
                )}
            </div>

            {visibles.length === 0 ? (
                cargando ? <Cargador texto="Cargando turnos…" /> : <SinTurnos texto="No hay turnos en la cola" />
            ) : (
                <div className="space-y-3">
                    {visibles.map((t) => {
                        const estado = ESTADOS[t.estado] ?? { texto: t.estado ?? '-', tono: 'gris', icono: 'help', borde: 'border-gray-300' };
                        return (
                            <article key={t.id} className={`flex flex-wrap items-center gap-x-5 gap-y-3 rounded-cabecera border-l-4 bg-white p-4 shadow-cabecera ${t.prioridad_especial ? 'border-red-600' : estado.borde}`}>
                                <div className="flex w-full flex-shrink-0 items-baseline gap-3 sm:block sm:w-24 sm:text-center">
                                    {def.mostrar_turno && <div className="text-submenu font-semibold text-gray-400">Turno</div>}
                                    {def.mostrar_turno && <div className="text-xl font-bold leading-6 text-primario">{t.turno}</div>}
                                    <div className={def.hora_grande ? 'text-xl font-bold leading-6 text-primario' : `text-submenu ${def.mostrar_turno ? 'mt-0.5 text-gray-500' : 'font-semibold text-primario'}`} title={def.etiqueta_hora}>
                                        {formatoHora(t.hora)}
                                    </div>
                                </div>

                                <div className="min-w-0 flex-1 basis-60">
                                    <h3 className="truncate text-lg font-bold text-tinta">{t.paciente}</h3>
                                    <div className="mt-1 flex flex-wrap gap-x-5 gap-y-1 text-submenu text-gray-500">
                                        <Dato icono="badge">{t.documento ?? '-'}</Dato>
                                        {t.contrato && <Dato icono="business">{t.contrato}</Dato>}
                                        {t.ventanilla && <Dato icono="support_agent">{t.ventanilla}</Dato>}
                                        {t.consultorio && <Dato icono="meeting_room">{t.consultorio}</Dato>}
                                    </div>
                                </div>

                                <div className="flex flex-wrap items-center gap-2">
                                    {t.triage != null && (
                                        <Etiqueta tono={TRIAGE[Number(t.triage)] ?? 'gris'} icono="monitor_heart">
                                            Triage {t.triage}
                                        </Etiqueta>
                                    )}
                                    {t.prioridad_especial && (
                                        <Etiqueta tono="rojo" icono="priority_high">
                                            Prioridad
                                        </Etiqueta>
                                    )}
                                    {t.prioridad && (
                                        <Etiqueta tono={PRIORIDADES[t.prioridad]} icono="flag">
                                            {t.prioridad}
                                        </Etiqueta>
                                    )}
                                    {t.llamado && (
                                        <Etiqueta tono="verde" icono="campaign">
                                            Llamado
                                        </Etiqueta>
                                    )}
                                    {def.mostrar_estado && !t.llamado && (
                                        <Etiqueta tono={estado.tono} icono={estado.icono}>
                                            {estado.texto}
                                        </Etiqueta>
                                    )}
                                    {def.mostrar_estado && t.admisiones && def.estado_campo !== 'estado_admisiones' && (
                                        <Etiqueta tono="gris" icono="badge">
                                            Admisiones: {t.admisiones}
                                        </Etiqueta>
                                    )}
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    {t.acciones.map((id) => (
                                        <Boton key={id} pequeno tono={TONOS_BOTON[def.acciones[id].tono]} icono={def.acciones[id].icono} cargando={enCurso === `${t.id}:${id}`} disabled={enCurso !== null} onClick={() => pulsar(t, id)}>
                                            {enCurso === `${t.id}:${id}` ? (def.acciones[id].texto === 'Volver a llamar' ? 'Volviendo a llamar…' : 'Cargando…') : def.acciones[id].texto}
                                        </Boton>
                                    ))}
                                </div>
                            </article>
                        );
                    })}
                </div>
            )}

            {modal && (
                <Modal titulo={accionModal.texto} icono={accionModal.icono} onCerrar={() => setModal(null)}>
                    <p className="mb-4 flex items-center gap-2 text-cuerpo font-semibold text-tinta">
                        {def.mostrar_turno && <span className="rounded-full bg-primario-claro px-2.5 py-0.5 text-submenu text-primario">{modal.turno.turno}</span>}
                        {modal.turno.paciente}
                    </p>

                    {accionModal.campo ? (
                        <Selector
                            etiqueta={accionModal.campo.etiqueta}
                            valor={valor}
                            onCambio={setValor}
                            opciones={accionModal.campo.opciones.map((o) => ({ valor: String(o.id), texto: o.nombre }))}
                            autoFocus
                        />
                    ) : (
                        <p className="text-cuerpo">{accionModal.confirmar}</p>
                    )}

                    {error && <p className="mt-2 text-submenu text-red-600">{error}</p>}

                    <div className="mt-6 flex justify-end gap-2">
                        <Boton tono="borde" onClick={() => setModal(null)}>
                            Volver
                        </Boton>
                        <Boton tono={TONOS_BOTON[accionModal.tono]} icono={accionModal.icono} disabled={enviando} onClick={enviarModal}>
                            {enviando ? 'Guardando…' : accionModal.texto}
                        </Boton>
                    </div>
                </Modal>
            )}
        </section>
    );
}
