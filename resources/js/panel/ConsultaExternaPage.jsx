import { useCallback, useMemo, useState } from 'react';
import { api, mensajeDeError } from './api';
import { useSondeo } from './hooks';
import { Boton, Insignia, Modal, Selector, Tabla, celda, filaClase, formatoHora, useAvisos } from './ui';

// Qué hace cada botón. "campo" indica qué lista pide el formulario del botón.
const ACCIONES = {
    'llamar-en-espera': { etiqueta: 'Llamar', tono: 'primario', campo: { nombre: 'fk_modulo', lista: 'modulos', etiqueta: 'Módulo' }, ok: 'Turno llamado' },
    'llamar-facturar': { etiqueta: 'Llamar a facturar', tono: 'primario', campo: { nombre: 'fk_modulo', lista: 'modulos', etiqueta: 'Módulo' }, ok: 'Turno llamado' },
    'asignar-consultorio': { etiqueta: 'Asignar consultorio', tono: 'secundario', campo: { nombre: 'fk_consultorio', lista: 'consultorios', etiqueta: 'Consultorio' }, ok: 'Consultorio asignado' },
    'volver-a-llamar': { etiqueta: 'Volver a llamar', tono: 'ambar', ok: 'Llamando de nuevo' },
    finalizar: { etiqueta: 'Finalizar atención', tono: 'verde', confirmar: '¿Está seguro de finalizar la atención?', ok: 'Turno atendido' },
    cancelar: { etiqueta: 'Cancelar', tono: 'rojo', campo: { nombre: 'observaciones', lista: 'motivos', etiqueta: 'Motivo de cancelación' }, ok: 'Turno cancelado' },
};

const ESTADOS = {
    en_espera: { texto: 'En espera', tono: 'ambar' },
    llamado: { texto: 'Llamado', tono: 'verde' },
    facturar: { texto: 'Facturar', tono: 'acento' },
    llamado_facturar: { texto: 'Llamado a facturar', tono: 'acento' },
};
const PRIORIDADES = { Alta: 'rojo', Media: 'ambar', Baja: 'verde' };

const URL = '/panel/api/consulta-externa';

export default function ConsultaExternaPage() {
    const avisar = useAvisos();
    const [turnos, setTurnos] = useState([]);
    const [cargando, setCargando] = useState(true);
    const [catalogos, setCatalogos] = useState(null);
    const [motivo, setMotivo] = useState('');
    const [busqueda, setBusqueda] = useState('');
    const [modal, setModal] = useState(null); // { turno, accion }
    const [valor, setValor] = useState('');
    const [error, setError] = useState('');
    const [enviando, setEnviando] = useState(false);

    const cargar = useCallback(async () => {
        const r = await api(`${URL}/turnos${motivo ? `?motivo=${encodeURIComponent(motivo)}` : ''}`);
        if (r.ok) setTurnos(r.datos.data);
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
        return turnos.filter((t) => [t.documento, t.paciente, t.motivo, t.ventanilla].some((v) => (v ?? '').toString().toLowerCase().includes(q)));
    }, [turnos, busqueda]);

    const opciones = (lista) => {
        if (!catalogos) return [];
        if (lista === 'motivos') return Object.entries(catalogos.motivos_cancelacion).map(([valor, texto]) => ({ valor, texto }));
        return catalogos[lista].map((o) => ({ valor: String(o.id), texto: o.nombre }));
    };

    const ejecutar = async (turno, accion, cuerpo) => {
        setEnviando(true);
        setError('');
        const r = await api(`${URL}/turnos/${turno.id}/${accion}`, { method: 'POST', body: cuerpo });
        setEnviando(false);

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
            <div className="mb-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-xl font-bold text-primario">Consulta externa</h1>
                    <p className="text-submenu text-gray-500">Turnos de hoy · se actualiza solo cada minuto</p>
                </div>

                <div className="flex flex-wrap items-end gap-3">
                    <input
                        type="search"
                        value={busqueda}
                        onChange={(e) => setBusqueda(e.target.value)}
                        placeholder="Buscar paciente o documento"
                        className="w-64 rounded-md border-2 border-[#aab2d6] bg-white px-3 py-2.5 text-cuerpo focus:border-primario focus:outline-none"
                    />
                    <div className="w-56">
                        <Selector
                            valor={motivo}
                            onCambio={setMotivo}
                            vacio="Todos los motivos"
                            opciones={catalogos ? Object.entries(catalogos.motivos_filtro).map(([valor, texto]) => ({ valor, texto })) : []}
                        />
                    </div>
                </div>
            </div>

            <Tabla
                columnas={['Documento', 'Paciente', 'Motivo', 'Ventanilla', 'Prioridad', 'Estado', 'Hora', 'Acciones']}
                cargando={cargando}
                vacio="No hay turnos en la cola."
                filas={visibles.map((t) => (
                    <tr key={t.id} className={filaClase}>
                        <td className={celda}>{t.documento ?? '-'}</td>
                        <td className={`${celda} font-semibold`}>{t.paciente}</td>
                        <td className={celda}>{t.motivo ? t.motivo[0].toUpperCase() + t.motivo.slice(1) : '-'}</td>
                        <td className={celda}>{t.ventanilla ?? '-'}</td>
                        <td className={celda}>
                            <Insignia tono={PRIORIDADES[t.prioridad]}>{t.prioridad}</Insignia>
                        </td>
                        <td className={celda}>
                            <Insignia tono={ESTADOS[t.estado]?.tono}>{ESTADOS[t.estado]?.texto ?? t.estado}</Insignia>
                        </td>
                        <td className={`${celda} whitespace-nowrap`}>{formatoHora(t.hora)}</td>
                        <td className={celda}>
                            <div className="flex flex-wrap gap-1.5">
                                {t.acciones.map((a) => (
                                    <Boton key={a} pequeno tono={ACCIONES[a].tono} onClick={() => pulsar(t, a)}>
                                        {ACCIONES[a].etiqueta}
                                    </Boton>
                                ))}
                            </div>
                        </td>
                    </tr>
                ))}
            />

            {modal && (
                <Modal titulo={`${def.etiqueta} · ${modal.turno.paciente}`} onCerrar={() => setModal(null)}>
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
                        <Boton tono={def.tono} disabled={enviando} onClick={enviarModal}>
                            {enviando ? 'Guardando…' : def.etiqueta}
                        </Boton>
                    </div>
                </Modal>
            )}
        </section>
    );
}
