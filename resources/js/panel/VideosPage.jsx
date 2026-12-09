import { useCallback, useRef, useState } from 'react';
import { api, erroresDeCampos, mensajeDeError } from './api';
import { CampoTexto, Interruptor } from './formularios';
import { useSondeo } from './hooks';
import { Boton, Cargador, EncabezadoPagina, Icono, Modal, SinTurnos, useAvisos } from './ui';

const URL = '/panel/api/admin/videos';
const MAXIMO_MB = 500;

/** Videos institucionales de las pantallas: subir (MP4/WebM, hasta 500 MB), activar, reordenar, cambiar y eliminar. */
export default function VideosPage() {
    const avisar = useAvisos();
    const [videos, setVideos] = useState(null);
    const [cargando, setCargando] = useState(true);
    const [actualizado, setActualizado] = useState('');
    const [formulario, setFormulario] = useState(null); // { id|null, titulo, activo, archivo }
    const [errores, setErrores] = useState({});
    const [borrar, setBorrar] = useState(null);
    const [enviando, setEnviando] = useState(false);
    const entradaArchivo = useRef(null);

    const cargar = useCallback(async () => {
        setCargando(true);
        const r = await api(URL);
        if (r.ok) {
            setVideos(r.datos.data);
            setActualizado(new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' }));
        }
        setCargando(false);
    }, []);

    useSondeo(cargar, 10 * 60 * 1000);

    const abrir = (v) => {
        setErrores({});
        setFormulario({ id: v?.id ?? null, titulo: v?.titulo ?? '', activo: v?.activo ?? true, archivo: null });
    };

    const elegirArchivo = (e) => {
        const archivo = e.target.files?.[0] ?? null;
        if (archivo && archivo.size > MAXIMO_MB * 1024 * 1024) {
            setErrores({ archivo: `El archivo supera los ${MAXIMO_MB} MB.` });
            e.target.value = '';
            return;
        }
        setErrores({});
        setFormulario((f) => ({ ...f, archivo }));
    };

    const guardar = async () => {
        if (!formulario.id && !formulario.archivo) return setErrores({ archivo: 'Selecciona un archivo de video.' });

        const cuerpo = new FormData();
        cuerpo.append('titulo', formulario.titulo);
        cuerpo.append('activo', formulario.activo ? '1' : '0');
        if (formulario.archivo) cuerpo.append('archivo', formulario.archivo);

        setEnviando(true);
        setErrores({});
        // La edición también va por POST: PHP no recibe archivos en PUT.
        const r = await api(formulario.id ? `${URL}/${formulario.id}` : URL, { method: 'POST', body: cuerpo });
        setEnviando(false);

        if (r.ok) {
            avisar(formulario.id ? 'Video actualizado' : 'Video subido');
            setFormulario(null);
            cargar();
        } else if (r.status === 422) {
            setErrores(erroresDeCampos(r));
        } else {
            avisar(r.status === 413 ? 'El archivo es demasiado grande para el servidor.' : mensajeDeError(r), 'error');
        }
    };

    const activar = async (v) => {
        const r = await api(`${URL}/${v.id}/activo`, { method: 'PUT', body: { activo: !v.activo } });
        if (!r.ok) avisar(mensajeDeError(r), 'error');
        cargar();
    };

    const mover = async (indice, paso) => {
        const lista = [...videos];
        const destino = indice + paso;
        if (destino < 0 || destino >= lista.length) return;
        [lista[indice], lista[destino]] = [lista[destino], lista[indice]];
        setVideos(lista);
        const r = await api(`${URL}/orden`, { method: 'PUT', body: { ids: lista.map((v) => v.id) } });
        if (!r.ok) avisar(mensajeDeError(r), 'error');
        cargar();
    };

    const eliminar = async () => {
        setEnviando(true);
        const r = await api(`${URL}/${borrar.id}`, { method: 'DELETE' });
        setEnviando(false);
        setBorrar(null);
        avisar(r.ok ? 'Video eliminado' : mensajeDeError(r), r.ok ? 'ok' : 'error');
        cargar();
    };

    if (!videos) return <Cargador />;

    return (
        <section>
            <EncabezadoPagina icono="movie" titulo="Videos institucionales" subtitulo="Se muestran en las pantallas de turnos, en este orden" actualizado={actualizado} cargando={cargando} onRecargar={cargar}>
                <Boton icono="upload" onClick={() => abrir(null)}>
                    Subir video
                </Boton>
            </EncabezadoPagina>

            {videos.length === 0 ? (
                <SinTurnos texto="Aún no hay videos" />
            ) : (
                <ul className="space-y-3">
                    {videos.map((v, i) => (
                        <li key={v.id} className={`flex flex-wrap items-center gap-x-4 gap-y-3 rounded-cabecera border-l-4 bg-white p-4 shadow-cabecera ${v.activo ? 'border-green-600' : 'border-gray-300'}`}>
                            <div className="flex flex-col">
                                <button type="button" onClick={() => mover(i, -1)} disabled={i === 0} aria-label="Subir en la lista" className="text-gray-400 hover:text-primario disabled:opacity-30">
                                    <Icono nombre="keyboard_arrow_up" />
                                </button>
                                <button type="button" onClick={() => mover(i, 1)} disabled={i === videos.length - 1} aria-label="Bajar en la lista" className="text-gray-400 hover:text-primario disabled:opacity-30">
                                    <Icono nombre="keyboard_arrow_down" />
                                </button>
                            </div>
                            <span className="w-8 text-center text-xl font-bold text-primario">{i + 1}</span>
                            <div className="min-w-0 flex-1 basis-48">
                                <h3 className="truncate text-lg font-bold text-tinta">{v.titulo}</h3>
                                <p className="text-submenu text-gray-500">Subido {v.subido}</p>
                            </div>
                            <Interruptor etiqueta="Activo" valor={v.activo} onCambio={() => activar(v)} />
                            <div className="flex gap-2">
                                <Boton pequeno tono="secundario" icono="edit" onClick={() => abrir(v)}>
                                    Editar
                                </Boton>
                                <Boton pequeno tono="rojo" icono="delete" onClick={() => setBorrar(v)}>
                                    Eliminar
                                </Boton>
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            {formulario && (
                <Modal titulo={formulario.id ? 'Editar video' : 'Subir video'} icono="movie" ancho="desk:max-w-xl" onCerrar={() => !enviando && setFormulario(null)}>
                    <div className="space-y-4">
                        <CampoTexto etiqueta="Título" requerido valor={formulario.titulo} error={errores.titulo} maxLength={150} onCambio={(v) => setFormulario({ ...formulario, titulo: v })} />

                        <div>
                            <span className="mb-1.5 block text-cuerpo font-medium text-tinta">
                                Archivo de video (MP4 o WebM){!formulario.id && <span className="text-red-600"> *</span>}
                            </span>
                            <input ref={entradaArchivo} type="file" accept="video/mp4,video/webm" onChange={elegirArchivo} className="hidden" />
                            <Boton tono="borde" icono="attach_file" onClick={() => entradaArchivo.current.click()}>
                                {formulario.archivo ? 'Cambiar archivo' : formulario.id ? 'Reemplazar archivo' : 'Elegir archivo'}
                            </Boton>
                            {formulario.archivo && (
                                <p className="mt-2 break-all text-submenu text-gray-600">
                                    {formulario.archivo.name} · {(formulario.archivo.size / 1024 / 1024).toFixed(1)} MB
                                </p>
                            )}
                            {formulario.id && !formulario.archivo && <p className="mt-2 text-submenu text-gray-500">Si no eliges uno nuevo, se conserva el actual.</p>}
                            {errores.archivo && <p className="mt-1 text-submenu text-red-600">{errores.archivo}</p>}
                        </div>

                        <Interruptor etiqueta="Activo (se muestra en las pantallas)" valor={formulario.activo} onCambio={(v) => setFormulario({ ...formulario, activo: v })} />
                    </div>

                    {enviando && formulario.archivo && <p className="mt-4 text-submenu font-semibold text-primario">Subiendo el video, no cierres esta ventana…</p>}

                    <div className="mt-6 flex justify-end gap-2">
                        <Boton tono="borde" disabled={enviando} onClick={() => setFormulario(null)}>
                            Volver
                        </Boton>
                        <Boton icono="save" disabled={enviando} onClick={guardar}>
                            {enviando ? 'Guardando…' : 'Guardar'}
                        </Boton>
                    </div>
                </Modal>
            )}

            {borrar && (
                <Modal titulo="Eliminar video" icono="delete" onCerrar={() => setBorrar(null)}>
                    <p className="text-cuerpo">
                        ¿Seguro que quieres eliminar <strong>{borrar.titulo}</strong>? También se borra el archivo y no se puede deshacer.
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
