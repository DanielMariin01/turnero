import { useCallback, useEffect, useState } from 'react';
import { api, erroresDeCampos, mensajeDeError } from './api';
import { CampoTexto } from './formularios';
import { useSondeo } from './hooks';
import { Boton, Buscador, Cargador, EncabezadoPagina, Etiqueta, Icono, Modal, Selector, SinTurnos, formatoHora, useAvisos } from './ui';

const URL = '/panel/api/admin/turnos';
const PRIORIDADES = { Alta: 'rojo', Media: 'ambar', Baja: 'verde' };
const ESTADOS = {
    en_espera: ['En espera', 'ambar'], llamado: ['Llamado', 'verde'], asignado: ['Asignado', 'verde'], facturar: ['Facturar', 'acento'],
    llamado_facturar: ['Llamado facturar', 'acento'], atendido: ['Atendido', 'primario'], no_atendido: ['No atendido', 'rojo'],
};
const VACIOS = { buscar: '', documento: '', desde: '', hasta: '', estado: '' };

const fecha = (f) => (f ? f.slice(0, 10).split('-').reverse().join('/') : '-');

/**
 * Historial (consulta y edición de turnos) y Reportes (consulta con todas las horas).
 * La lista se pagina en el servidor porque la tabla de turnos es muy grande.
 */
export default function TurnosAdminPage({ panel }) {
    const avisar = useAvisos();
    const [filtros, setFiltros] = useState(VACIOS);
    const [aplicados, setAplicados] = useState(VACIOS); // los filtros se aplican 0,4 s después de dejar de escribir
    const [pagina, setPagina] = useState(1);
    const [porPagina, setPorPagina] = useState(10);
    const [resultado, setResultado] = useState(null);
    const [cargando, setCargando] = useState(true);
    const [fallo, setFallo] = useState('');
    const [edicion, setEdicion] = useState(null);
    const [catalogos, setCatalogos] = useState(null);
    const [errores, setErrores] = useState({});
    const [enviando, setEnviando] = useState(false);

    useEffect(() => {
        const t = setTimeout(() => {
            setAplicados(filtros);
            setPagina(1);
        }, 400);
        return () => clearTimeout(t);
    }, [filtros]);

    const cargar = useCallback(async () => {
        setCargando(true);
        const params = new URLSearchParams({ pagina, por_pagina: porPagina });
        Object.entries(aplicados).forEach(([k, v]) => v && params.set(k, v));
        const r = await api(`${URL}/${panel}?${params}`);
        if (r.ok) {
            setResultado(r.datos);
            setFallo('');
        } else {
            setFallo(mensajeDeError(r));
        }
        setCargando(false);
    }, [panel, aplicados, pagina, porPagina]);

    // Se actualiza al cambiar un filtro o de página, y cada 2 minutos.
    useSondeo(cargar, 120000, [panel, aplicados, pagina, porPagina]);

    const abrirEdicion = async (fila) => {
        if (!catalogos) {
            const r = await api(`${URL}/${panel}/catalogos`);
            if (!r.ok) return avisar(mensajeDeError(r), 'error');
            setCatalogos(r.datos);
        }
        setErrores({});
        setEdicion({ id: fila.id, turno: fila.turno, fk_modulo: fila.fk_modulo ?? '', fk_consultorio: fila.fk_consultorio ?? '', estado: ESTADOS[fila.estado] && fila.estado !== 'atendido' && fila.estado !== 'no_atendido' ? fila.estado : '', observaciones: fila.observaciones ?? '' });
    };

    const guardar = async () => {
        setEnviando(true);
        const cuerpo = {
            fk_modulo: edicion.fk_modulo === '' ? null : Number(edicion.fk_modulo),
            fk_consultorio: edicion.fk_consultorio === '' ? null : Number(edicion.fk_consultorio),
            estado: edicion.estado,
            observaciones: edicion.observaciones,
        };
        const r = await api(`${URL}/${panel}/${edicion.id}`, { method: 'PUT', body: cuerpo });
        setEnviando(false);

        if (r.ok) {
            avisar('Turno actualizado correctamente');
            setEdicion(null);
            cargar();
        } else if (r.status === 422) {
            setErrores(erroresDeCampos(r));
        } else {
            avisar(mensajeDeError(r), 'error');
        }
    };

    if (fallo && !resultado) return <p className="font-asap text-red-600">{fallo}</p>;
    if (!resultado) return <Cargador />;

    const { data, paginacion, definicion } = resultado;
    const esHistorial = panel === 'historial';

    const celda = (fila, col) => {
        const v = fila[col.campo];
        if (col.tipo === 'fecha') return fecha(v);
        if (col.tipo === 'hora') return v ? formatoHora(v) : '-';
        if (col.tipo === 'prioridad') return v ? <Etiqueta tono={PRIORIDADES[v] ?? 'gris'} icono="flag">{v}</Etiqueta> : '-';
        if (col.tipo === 'estado') {
            const [texto, tono] = ESTADOS[v] ?? [v, 'gris'];
            return <Etiqueta tono={tono}>{texto}</Etiqueta>;
        }
        return v || '-';
    };

    const hayFiltros = Object.values(filtros).some(Boolean);

    return (
        <section>
            <EncabezadoPagina
                icono={esHistorial ? 'history' : 'assessment'}
                titulo={esHistorial ? 'Historial de turnos' : 'Reportes'}
                subtitulo={`${esHistorial ? 'Consulta y corrige los turnos' : 'Todos los turnos con sus horas de atención'} · ${paginacion.total} turnos`}
                actualizado=""
                cargando={cargando}
                onRecargar={cargar}
            />

            <div className="mb-5 grid gap-3 sm:grid-cols-2 desk:grid-cols-5">
                <div className="sm:col-span-2 desk:col-span-1">
                    <Buscador valor={filtros.buscar} onCambio={(v) => setFiltros({ ...filtros, buscar: v })} placeholder="Buscar paciente, turno…" />
                </div>
                <CampoTexto etiqueta="" valor={filtros.documento} placeholder="Número de documento" maxLength={20} onCambio={(v) => setFiltros({ ...filtros, documento: v })} />
                <CampoTexto etiqueta="" tipo="date" valor={filtros.desde} title="Fecha desde" aria-label="Fecha desde" onCambio={(v) => setFiltros({ ...filtros, desde: v })} />
                <CampoTexto etiqueta="" tipo="date" valor={filtros.hasta} title="Fecha hasta" aria-label="Fecha hasta" onCambio={(v) => setFiltros({ ...filtros, hasta: v })} />
                <Selector icono="filter_list" valor={filtros.estado} onCambio={(v) => setFiltros({ ...filtros, estado: v })} vacio="Todos los estados" opciones={definicion.estados.map((e) => ({ valor: e.id, texto: e.nombre }))} />
            </div>
            {hayFiltros && (
                <button type="button" onClick={() => setFiltros(VACIOS)} className="mb-4 inline-flex items-center gap-1 text-submenu font-semibold text-primario hover:underline">
                    <Icono nombre="filter_alt_off" tamano={16} /> Quitar filtros
                </button>
            )}

            {data.length === 0 ? (
                cargando ? <Cargador texto="Cargando turnos…" /> : <SinTurnos texto="No hay turnos con esos filtros" />
            ) : (
                <>
                    {/* Tablet y escritorio: tabla con desplazamiento horizontal */}
                    <div className="hidden overflow-x-auto rounded-cabecera bg-white shadow-cabecera sm:block">
                        <table className="w-full whitespace-nowrap text-left text-submenu">
                            <thead className="bg-primario-claro font-bold uppercase tracking-wide text-primario">
                                <tr>
                                    {definicion.columnas.map((c) => (
                                        <th key={c.campo} className="px-3 py-3">{c.etiqueta}</th>
                                    ))}
                                    {definicion.editable && <th className="px-3 py-3 text-right">Acciones</th>}
                                </tr>
                            </thead>
                            <tbody>
                                {data.map((f) => (
                                    <tr key={f.id} className="border-t border-gray-100 hover:bg-gray-50">
                                        {definicion.columnas.map((c) => (
                                            <td key={c.campo} className="max-w-[16rem] truncate px-3 py-2.5 text-tinta" title={typeof f[c.campo] === 'string' ? f[c.campo] : undefined}>
                                                {celda(f, c)}
                                            </td>
                                        ))}
                                        {definicion.editable && (
                                            <td className="px-3 py-2 text-right">
                                                <Boton pequeno tono="secundario" icono="edit" onClick={() => abrirEdicion(f)}>Editar</Boton>
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Móvil: una tarjeta por turno */}
                    <div className="space-y-3 sm:hidden">
                        {data.map((f) => (
                            <article key={f.id} className="rounded-cabecera border-l-4 border-primario bg-white p-4 shadow-cabecera">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <div className="text-submenu font-semibold text-gray-400">{fecha(f.fecha)}</div>
                                        <h3 className="text-lg font-bold text-tinta">{f.paciente}</h3>
                                    </div>
                                    {celda(f, { campo: 'estado', tipo: 'estado' })}
                                </div>
                                <dl className="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 text-submenu">
                                    {definicion.columnas.filter((c) => !['fecha', 'paciente', 'estado'].includes(c.campo)).map((c) => (
                                        <div key={c.campo} className="min-w-0">
                                            <dt className="font-semibold text-gray-400">{c.etiqueta}</dt>
                                            <dd className="break-words text-tinta">{celda(f, c)}</dd>
                                        </div>
                                    ))}
                                </dl>
                                {definicion.editable && (
                                    <Boton pequeno tono="secundario" icono="edit" className="mt-3" onClick={() => abrirEdicion(f)}>Editar</Boton>
                                )}
                            </article>
                        ))}
                    </div>
                </>
            )}

            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 text-submenu text-gray-600">
                <label className="flex items-center gap-2">
                    Por página
                    <select value={porPagina} onChange={(e) => { setPorPagina(Number(e.target.value)); setPagina(1); }} className="rounded-md border-2 border-[#aab2d6] bg-white px-2 py-1">
                        {[5, 10, 20].map((n) => <option key={n} value={n}>{n}</option>)}
                    </select>
                </label>
                <div className="flex items-center gap-2">
                    <Boton pequeno tono="borde" icono="chevron_left" disabled={paginacion.pagina <= 1} onClick={() => setPagina(paginacion.pagina - 1)}>Anterior</Boton>
                    <span className="font-semibold">Página {paginacion.pagina} de {paginacion.ultima}</span>
                    <Boton pequeno tono="borde" disabled={paginacion.pagina >= paginacion.ultima} onClick={() => setPagina(paginacion.pagina + 1)}>Siguiente<Icono nombre="chevron_right" tamano={16} /></Boton>
                </div>
            </div>

            {edicion && catalogos && (
                <Modal titulo={`Editar turno ${edicion.turno}`} icono="edit" ancho="desk:max-w-xl" onCerrar={() => setEdicion(null)}>
                    <div className="space-y-4">
                        <Selector etiqueta="Ventanilla" valor={String(edicion.fk_modulo)} onCambio={(v) => setEdicion({ ...edicion, fk_modulo: v })} opciones={catalogos.modulos.map((m) => ({ valor: String(m.id), texto: m.nombre }))} vacio="Sin ventanilla" />
                        <Selector etiqueta="Consultorio" valor={String(edicion.fk_consultorio)} onCambio={(v) => setEdicion({ ...edicion, fk_consultorio: v })} opciones={catalogos.consultorios.map((m) => ({ valor: String(m.id), texto: m.nombre }))} vacio="Sin consultorio" />
                        <Selector etiqueta="Estado" valor={edicion.estado} onCambio={(v) => setEdicion({ ...edicion, estado: v })} opciones={catalogos.estados.map((e) => ({ valor: e.id, texto: e.nombre }))} vacio="Conservar el estado actual" />
                        <label className="block">
                            <span className="mb-1.5 block text-cuerpo font-medium text-tinta">Observaciones</span>
                            <textarea rows={3} value={edicion.observaciones} onChange={(e) => setEdicion({ ...edicion, observaciones: e.target.value })} className="w-full rounded-md border-2 border-[#aab2d6] bg-white px-3 py-2.5 text-cuerpo text-tinta focus:border-primario focus:outline-none" />
                        </label>
                        {Object.values(errores)[0] && <p className="text-submenu text-red-600">{Object.values(errores)[0]}</p>}
                    </div>
                    <div className="mt-6 flex justify-end gap-2">
                        <Boton tono="borde" onClick={() => setEdicion(null)}>Volver</Boton>
                        <Boton icono="save" disabled={enviando} onClick={guardar}>{enviando ? 'Guardando…' : 'Guardar'}</Boton>
                    </div>
                </Modal>
            )}
        </section>
    );
}
