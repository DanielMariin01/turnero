import { useCallback, useMemo, useState } from 'react';
import { api, mensajeDeError } from './api';
import { conEsperaMinima, useSondeo } from './hooks';
import { Boton, Buscador, Cargador, Dato, EncabezadoPagina, Etiqueta, Modal, Resumen, Selector, SinTurnos, formatoHora, horaActual, useAvisos } from './ui';

// Qué hace cada botón. "campo" indica qué lista pide el formulario del botón.
const ACCIONES = {
    'llamar-en-espera': { etiqueta: 'Llamar', icono: 'campaign', tono: 'primario', campo: { nombre: 'fk_modulo', lista: 'modulos', etiqueta: 'Módulo' }, ok: 'Turno llamado' },
    'llamar-facturar': { etiqueta: 'Llamar a facturar', icono: 'receipt_long', tono: 'primario', campo: { nombre: 'fk_modulo', lista: 'modulos', etiqueta: 'Módulo' }, ok: 'Turno llamado' },
    'asignar-consultorio': { etiqueta: 'Asignar consultorio', icono: 'meeting_room', tono: 'secundario', campo: { nombre: 'fk_consultorio', lista: 'consultorios', etiqueta: 'Consultorio' }, ok: 'Consultorio asignado' },
    'volver-a-llamar': { etiqueta: 'Volver a llamar', icono: 'replay', tono: 'ambar', ok: 'Llamando de nuevo' },
    finalizar: { etiqueta: 'Finalizar atención', icono: 'task_alt', tono: 'verde', confirmar: '¿Está seguro de finalizar la atención?', ok: 'Turno atendido' },
    cancelar: { etiqueta: 'Cancelar', icono: 'cancel', tono: 'rojo', campo: { nombre: 'observaciones', lista: 'motivos', etiqueta: 'Motivo de cancelación' }, ok: 'Turno cancelado' },
};

// Color de cada estado (pares fondo/título de la paleta) y borde de la tarjeta.
const ESTADOS = {
    en_espera: { texto: 'En espera', tono: 'ambar', icono: 'hourglass_empty', borde: 'border-amber-600' },
    llamado: { texto: 'Llamado', tono: 'verde', icono: 'campaign', borde: 'border-green-600' },
    facturar: { texto: 'Por facturar', tono: 'acento', icono: 'receipt_long', borde: 'border-acento' },
    llamado_facturar: { texto: 'Llamado a facturar', tono: 'acento', icono: 'campaign', borde: 'border-acento' },
};
const PRIORIDADES = { Alta: 'rojo', Media: 'ambar', Baja: 'verde' };

const URL = '/panel/api/consulta-externa';
const MOTIVOS = {
    'consulta externa': { tono: 'primario', icono: 'medical_services' },
    laboratorio: { tono: 'acento', icono: 'science' },
    'pendiente para facturar': { tono: 'ambar', icono: 'receipt_long' },
};

export default function ConsultaExternaPage() {
    const avisar = useAvisos();
    const [turnos, setTurnos] = useState([]);
    const [cargando, setCargando] = useState(true);
    const [actualizado, setActualizado] = useState('');
    const [catalogos, setCatalogos] = useState(null);
    const [motivo, setMotivo] = useState('');
    const [busqueda, setBusqueda] = useState('');
    const [modal, setModal] = useState(null); // { turno, accion }
    const [valor, setValor] = useState('');
    const [error, setError] = useState('');
    const [enviando, setEnviando] = useState(false);
    const [enCurso, setEnCurso] = useState(null); // 'turno:accion' del botón que está trabajando

    const cargar = useCallback(async () => {
        setCargando(true);
        const r = await api(`${URL}/turnos${motivo ? `?motivo=${encodeURIComponent(motivo)}` : ''}`);
        if (r.ok) {
            setTurnos(r.datos.data);
            setActualizado(horaActual());
        }
        setCargando(false);
    }, [motivo]);

    // Misma frecuencia que el panel de Filament (cada 60 s) y se recarga al instante tras cada acción.
    useSondeo(cargar, 60000, [motivo]);

    useSondeo(
        async () => {
            if (catalogos) return;
            const r = await api(`${URL}/catalogos`);
            if (r.ok) setCatalogos(r.datos);
        },
        5000,
        [!!catalogos],
    );

    const visibles = useMemo(() => {
        const q = busqueda.trim().toLowerCase();
        if (!q) return turnos;
        return turnos.filter((t) => [t.documento, t.paciente, t.motivo, t.ventanilla, t.turno].some((v) => (v ?? '').toString().toLowerCase().includes(q)));
    }, [turnos, busqueda]);

    const contar = (...estados) => turnos.filter((t) => estados.includes(t.estado)).length;

    const opciones = (lista) => {
        if (!catalogos) return [];
        if (lista === 'motivos') return Object.entries(catalogos.motivos_cancelacion).map(([valor, texto]) => ({ valor, texto }));
        return catalogos[lista].map((o) => ({ valor: String(o.id), texto: o.nombre }));
    };

    const ejecutar = async (turno, accion, cuerpo) => {
        setEnviando(true);
        setError('');
        setEnCurso(`${turno.id}:${accion}`);
        const peticion = api(`${URL}/turnos/${turno.id}/${accion}`, { method: 'POST', body: cuerpo });
        const r = await (accion === 'volver-a-llamar' ? conEsperaMinima(peticion) : peticion);
        setEnviando(false);
        setEnCurso(null);

        if (r.ok) {
            avisar(ACCIONES[accion].ok);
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
        const def = ACCIONES[accion];
        if (!def.campo && !def.confirmar) return ejecutar(turno, accion);
        setValor('');
        setError('');
        setModal({ turno, accion });
    };

    const enviarModal = () => {
        const def = ACCIONES[modal.accion];
        if (def.campo && !valor) return setError('Selecciona una opción.');
        ejecutar(modal.turno, modal.accion, def.campo ? { [def.campo.nombre]: def.campo.nombre === 'observaciones' ? valor : Number(valor) } : undefined);
    };

    const def = modal && ACCIONES[modal.accion];

    return (
        <section>
            <EncabezadoPagina
                icono="event_note"
                area="Consulta externa · Admisiones"
                actualizado={actualizado}
                cargando={cargando}
                onRecargar={cargar}
            />

            <div className="mb-5 grid grid-cols-2 gap-3 desk:grid-cols-4">
                <Resumen tono="primario" icono="groups" titulo="Total en cola" valor={turnos.length} />
                <Resumen tono="ambar" icono="hourglass_empty" titulo="En espera" valor={contar('en_espera')} />
                <Resumen tono="verde" icono="campaign" titulo="Llamados" valor={contar('llamado', 'llamado_facturar')} />
                <Resumen tono="acento" icono="receipt_long" titulo="Por facturar" valor={contar('facturar')} />
            </div>

            <div className="mb-5 flex flex-wrap gap-3">
                <div className="w-full sm:w-72">
                    <Buscador valor={busqueda} onCambio={setBusqueda} placeholder="Buscar paciente, documento o turno" />
                </div>
                <div className="w-full sm:w-60">
                    <Selector
                        icono="filter_list"
                        valor={motivo}
                        onCambio={setMotivo}
                        vacio="Todos los motivos"
                        opciones={catalogos ? Object.entries(catalogos.motivos_filtro).map(([valor, texto]) => ({ valor, texto })) : []}
                    />
                </div>
            </div>

            {visibles.length === 0 ? (
                cargando ? <Cargador texto="Cargando turnos…" /> : <SinTurnos texto="No hay turnos en la cola" />
            ) : (
                <div className="space-y-3">
                    {visibles.map((t) => {
                        const estado = ESTADOS[t.estado] ?? { texto: t.estado, tono: 'gris', icono: 'help', borde: 'border-gray-300' };
                        return (
                            <article key={t.id} className={`flex flex-wrap items-center gap-x-5 gap-y-3 rounded-cabecera border-l-4 bg-white p-4 shadow-cabecera ${estado.borde}`}>
                                <div className="flex w-full flex-shrink-0 items-baseline gap-3 sm:block sm:w-24 sm:text-center">
                                    <div className="text-xl font-bold leading-6 text-primario">{formatoHora(t.hora)}</div>
                                </div>

                                <div className="min-w-0 flex-1 basis-60">
                                    <h3 className="truncate text-lg font-bold text-tinta">{t.paciente}</h3>
                                    <div className="mt-1 flex flex-wrap gap-x-5 gap-y-1 text-submenu text-gray-500">
                                        <Dato icono="badge">{t.documento ?? '-'}</Dato>
                                        {t.ventanilla && <Dato icono="support_agent">{t.ventanilla}</Dato>}
                                    </div>
                                </div>

                                <div className="flex flex-wrap items-center gap-2">
                                    {t.motivo && (
                                        <Etiqueta tono={MOTIVOS[t.motivo.toLowerCase()]?.tono ?? 'gris'} icono={MOTIVOS[t.motivo.toLowerCase()]?.icono ?? 'label'}>
                                            {t.motivo[0].toUpperCase() + t.motivo.slice(1)}
                                        </Etiqueta>
                                    )}
                                    <Etiqueta tono={PRIORIDADES[t.prioridad]} icono="flag">
                                        {t.prioridad}
                                    </Etiqueta>
                                    <Etiqueta tono={estado.tono} icono={estado.icono}>
                                        {estado.texto}
                                    </Etiqueta>
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    {t.acciones.map((a) => (
                                        <Boton key={a} pequeno tono={ACCIONES[a].tono} icono={ACCIONES[a].icono} cargando={enCurso === `${t.id}:${a}`} disabled={enCurso !== null} onClick={() => pulsar(t, a)}>
                                            {enCurso === `${t.id}:${a}` ? (a === 'volver-a-llamar' ? 'Volviendo a llamar…' : 'Cargando…') : ACCIONES[a].etiqueta}
                                        </Boton>
                                    ))}
                                </div>
                            </article>
                        );
                    })}
                </div>
            )}

            {modal && (
                <Modal titulo={def.etiqueta} icono={def.icono} onCerrar={() => setModal(null)}>
                    <p className="mb-4 flex items-center gap-2 text-cuerpo font-semibold text-tinta">
                        {modal.turno.paciente}
                    </p>

                    {def.campo ? (
                        <Selector etiqueta={def.campo.etiqueta} valor={valor} onCambio={setValor} opciones={opciones(def.campo.lista)} autoFocus />
                    ) : (
                        <p className="text-cuerpo">{def.confirmar}</p>
                    )}

                    {error && <p className="mt-2 text-submenu text-red-600">{error}</p>}

                    <div className="mt-6 flex justify-end gap-2">
                        <Boton tono="borde" onClick={() => setModal(null)}>
                            Volver
                        </Boton>
                        <Boton tono={def.tono} icono={def.icono} disabled={enviando} onClick={enviarModal}>
                            {enviando ? 'Guardando…' : def.etiqueta}
                        </Boton>
                    </div>
                </Modal>
            )}
        </section>
    );
}
