import { useCallback, useMemo, useState } from 'react';
import { api, erroresDeCampos, mensajeDeError } from './api';
import { CampoDinamico } from './formularios';
import { useSondeo } from './hooks';
import { Boton, Buscador, Cargador, EncabezadoPagina, Etiqueta, Icono, Modal, SinTurnos, useAvisos } from './ui';

/** Un campo con `visible_si` solo se muestra cuando otro campo (lista) contiene el valor indicado. */
const campoVisible = (c, valores) => !c.visible_si || (valores[c.visible_si.campo] ?? []).includes(c.visible_si.contiene);

/**
 * Lista + formulario de un catálogo administrativo (usuarios, módulos, consultorios).
 * El servidor manda las columnas y los campos (ver RecursoController), así que una sola pantalla sirve a los tres.
 */
export default function CrudPage({ recurso }) {
    const avisar = useAvisos();
    const [datos, setDatos] = useState(null);
    const [def, setDef] = useState(null);
    const [cargando, setCargando] = useState(true);
    const [actualizado, setActualizado] = useState('');
    const [busqueda, setBusqueda] = useState('');
    const [formulario, setFormulario] = useState(null); // { id|null, valores }
    const [errores, setErrores] = useState({});
    const [borrar, setBorrar] = useState(null);
    const [enviando, setEnviando] = useState(false);
    const [fallo, setFallo] = useState('');
    const [porPagina, setPorPagina] = useState(10); // 0 = todos (solo se pagina el listado de usuarios)
    const [pagina, setPagina] = useState(1);
    const paginar = recurso === 'usuarios';

    const url = `/panel/api/admin/recursos/${recurso}`;

    const cargar = useCallback(async () => {
        setCargando(true);
        const r = await api(url);
        if (r.ok) {
            setDatos(r.datos.data);
            setDef(r.datos.definicion);
            setActualizado(new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' }));
            setFallo('');
        } else {
            setFallo(mensajeDeError(r));
        }
        setCargando(false);
    }, [url]);

    // Estos catálogos casi no cambian: se cargan al entrar y con el botón de actualizar.
    useSondeo(cargar, 10 * 60 * 1000, [url]);

    const visibles = useMemo(() => {
        const q = busqueda.trim().toLowerCase();
        if (!datos || !q) return datos ?? [];
        return datos.filter((f) => Object.values(f).some((v) => (Array.isArray(v) ? v.join(' ') : String(v ?? '')).toLowerCase().includes(q)));
    }, [datos, busqueda]);

    // La búsqueda ya filtra todos los registros; al buscar o cambiar el tamaño se vuelve a la primera página.
    const totalPaginas = paginar && porPagina > 0 ? Math.max(1, Math.ceil(visibles.length / porPagina)) : 1;
    const paginaActual = Math.min(pagina, totalPaginas);
    const filas = paginar && porPagina > 0 ? visibles.slice((paginaActual - 1) * porPagina, paginaActual * porPagina) : visibles;

    const abrir = (fila) => {
        const valores = {};
        def.campos.forEach((c) => {
            if (fila) valores[c.nombre] = fila[c.nombre] ?? (c.tipo === 'multiselect' ? [] : '');
            else valores[c.nombre] = c.tipo === 'booleano' ? (c.defecto ?? false) : c.tipo === 'multiselect' ? [] : '';
        });
        setErrores({});
        setFormulario({ id: fila?.id ?? null, valores });
    };

    const guardar = async () => {
        setEnviando(true);
        setErrores({});
        const cuerpo = { ...formulario.valores };
        def.campos.filter((c) => !campoVisible(c, cuerpo)).forEach((c) => delete cuerpo[c.nombre]); // lo oculto no se envía
        const r = await api(formulario.id ? `${url}/${formulario.id}` : url, { method: formulario.id ? 'PUT' : 'POST', body: cuerpo });
        setEnviando(false);

        if (r.ok) {
            avisar(formulario.id ? 'Cambios guardados' : `Se creó el ${def.singular}`);
            setFormulario(null);
            cargar();
        } else if (r.status === 422) {
            setErrores(erroresDeCampos(r));
        } else {
            avisar(mensajeDeError(r), 'error');
        }
    };

    const eliminar = async () => {
        setEnviando(true);
        const r = await api(`${url}/${borrar.id}`, { method: 'DELETE' });
        setEnviando(false);
        setBorrar(null);

        if (r.ok) {
            avisar(`Se eliminó el ${def.singular}`);
            cargar();
        } else {
            avisar(mensajeDeError(r), 'error');
        }
    };

    if (fallo && !def) return <p className="font-asap text-red-600">{fallo}</p>;
    if (!def) return <Cargador />;

    const valorCelda = (fila, col) => {
        const v = fila[col.campo];
        if (col.tipo === 'booleano') return <Etiqueta tono={v ? 'verde' : 'gris'} icono={v ? 'check_circle' : 'cancel'}>{v ? 'Sí' : 'No'}</Etiqueta>;
        return v || '-';
    };

    const nombreFila = (f) => f.name ?? f.nombre;

    return (
        <section>
            <EncabezadoPagina icono={def.icono} area={`Administración · ${def.titulo} · ${datos.length} registrados`} actualizado={actualizado} cargando={cargando} onRecargar={cargar}>
                <Boton icono="add" onClick={() => abrir(null)}>
                    Nuevo {def.singular}
                </Boton>
            </EncabezadoPagina>

            <div className="mb-5 w-full sm:w-80">
                <Buscador
                    valor={busqueda}
                    onCambio={(v) => {
                        setBusqueda(v);
                        setPagina(1);
                    }}
                    placeholder="Buscar"
                />
            </div>

            {visibles.length === 0 ? (
                <SinTurnos texto="No hay registros" />
            ) : (
                <>
                    {/* Tablet y escritorio: tabla */}
                    <div className="hidden overflow-x-auto rounded-cabecera bg-white shadow-cabecera sm:block">
                        <table className="w-full text-left text-cuerpo">
                            <thead className="bg-primario-claro text-submenu font-bold uppercase tracking-wide text-primario">
                                <tr>
                                    {def.columnas.map((c) => (
                                        <th key={c.campo} className="px-4 py-3">
                                            {c.etiqueta}
                                        </th>
                                    ))}
                                    <th className="px-4 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                {filas.map((f) => (
                                    <tr key={f.id} className="border-t border-gray-100 hover:bg-gray-50">
                                        {def.columnas.map((c) => (
                                            <td key={c.campo} className="px-4 py-3 text-tinta">
                                                {valorCelda(f, c)}
                                            </td>
                                        ))}
                                        <td className="whitespace-nowrap px-4 py-3 text-right">
                                            <Boton pequeno tono="secundario" icono="edit" onClick={() => abrir(f)}>
                                                Editar
                                            </Boton>{' '}
                                            <Boton pequeno tono="rojo" icono="delete" onClick={() => setBorrar(f)} aria-label={`Eliminar ${nombreFila(f)}`}>
                                                Eliminar
                                            </Boton>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Móvil: tarjetas */}
                    <div className="space-y-3 sm:hidden">
                        {filas.map((f) => (
                            <article key={f.id} className="rounded-cabecera border-l-4 border-primario bg-white p-4 shadow-cabecera">
                                <h3 className="text-lg font-bold text-tinta">{nombreFila(f)}</h3>
                                <dl className="mt-2 space-y-1 text-submenu text-gray-600">
                                    {def.columnas.slice(1).map((c) => (
                                        <div key={c.campo} className="flex gap-2">
                                            <dt className="w-24 flex-shrink-0 font-semibold text-gray-400">{c.etiqueta}</dt>
                                            <dd className="min-w-0 break-words">{valorCelda(f, c)}</dd>
                                        </div>
                                    ))}
                                </dl>
                                <div className="mt-3 flex gap-2">
                                    <Boton pequeno tono="secundario" icono="edit" onClick={() => abrir(f)}>
                                        Editar
                                    </Boton>
                                    <Boton pequeno tono="rojo" icono="delete" onClick={() => setBorrar(f)}>
                                        Eliminar
                                    </Boton>
                                </div>
                            </article>
                        ))}
                    </div>

                    {paginar && (
                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3 text-cuerpo text-gray-600">
                            <label className="flex items-center gap-2">
                                Ver
                                <select
                                    value={porPagina}
                                    onChange={(e) => {
                                        setPorPagina(Number(e.target.value));
                                        setPagina(1);
                                    }}
                                    className="rounded-md border-2 border-[#aab2d6] bg-white px-2 py-1 text-tinta focus:border-primario focus:outline-none"
                                >
                                    <option value={5}>5</option>
                                    <option value={10}>10</option>
                                    <option value={15}>15</option>
                                    <option value={0}>Todos</option>
                                </select>
                                usuarios
                            </label>
                            {porPagina > 0 && totalPaginas > 1 && (
                                <div className="flex items-center gap-2">
                                    <Boton pequeno tono="borde" disabled={paginaActual <= 1} onClick={() => setPagina(paginaActual - 1)}>
                                        Anterior
                                    </Boton>
                                    <span>
                                        Página {paginaActual} de {totalPaginas}
                                    </span>
                                    <Boton pequeno tono="borde" disabled={paginaActual >= totalPaginas} onClick={() => setPagina(paginaActual + 1)}>
                                        Siguiente
                                    </Boton>
                                </div>
                            )}
                        </div>
                    )}
                </>
            )}

            {formulario && (
                <Modal titulo={`${formulario.id ? 'Editar' : 'Nuevo'} ${def.singular}`} icono={formulario.id ? 'edit' : 'add'} ancho="desk:max-w-xl" onCerrar={() => setFormulario(null)}>
                    <div className="space-y-4">
                        {def.campos.filter((c) => campoVisible(c, formulario.valores)).map((c) => (
                            <CampoDinamico
                                key={c.nombre}
                                campo={c}
                                creando={!formulario.id}
                                valor={formulario.valores[c.nombre]}
                                error={errores[c.nombre]}
                                onCambio={(v) => setFormulario({ ...formulario, valores: { ...formulario.valores, [c.nombre]: v } })}
                            />
                        ))}
                        {formulario.id && def.campos.some((c) => c.tipo === 'password' && campoVisible(c, formulario.valores)) && <p className="text-submenu text-gray-500">Deja la contraseña vacía para conservar la actual.</p>}
                    </div>
                    <div className="mt-6 flex justify-end gap-2">
                        <Boton tono="borde" onClick={() => setFormulario(null)}>
                            Volver
                        </Boton>
                        <Boton icono="save" disabled={enviando} onClick={guardar}>
                            {enviando ? 'Guardando…' : 'Guardar'}
                        </Boton>
                    </div>
                </Modal>
            )}

            {borrar && (
                <Modal titulo={`Eliminar ${def.singular}`} icono="delete" onCerrar={() => setBorrar(null)}>
                    <p className="text-cuerpo">
                        ¿Seguro que quieres eliminar <strong>{nombreFila(borrar)}</strong>? Esta acción no se puede deshacer.
                    </p>
                    <div className="mt-6 flex justify-end gap-2">
                        <Boton tono="borde" onClick={() => setBorrar(null)}>
                            Volver
                        </Boton>
                        <Boton tono="rojo" icono="delete" disabled={enviando} onClick={eliminar}>
                            {enviando ? 'Eliminando…' : 'Eliminar'}
                        </Boton>
                    </div>
                </Modal>
            )}
        </section>
    );
}
