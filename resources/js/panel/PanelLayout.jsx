import { useEffect, useRef, useState } from 'react';
import { NavLink, Outlet } from 'react-router-dom';
import { cerrarSesion } from './api';
import { Icono, UsuarioContexto } from './ui';

/**
 * Menú lateral estilo AuroraQ: un carril de íconos siempre visible que se expande con la hamburguesa.
 * Cada panel nuevo se agrega aquí con su ícono (los permisos los define la API: /panel/api/yo).
 */
const MENU = [
    { id: 'consulta-externa', texto: 'Turnos consulta externa', corto: 'Consulta externa', icono: 'event_note' },
    { id: 'medico', texto: 'Médico', icono: 'medical_services' },
    { id: 'urgencias', texto: 'Urgencias (admisiones)', corto: 'Urgencias', icono: 'emergency' },
    { id: 'consulta-medica-urgencias', texto: 'Consulta médica urgencias', corto: 'Médica urgencias', icono: 'assignment_ind' },
    { id: 'consulta-medica-prepagada', texto: 'Consulta médica prepagada', corto: 'Médica prepagada', icono: 'health_and_safety' },
    { id: 'consultorio-urgencias', texto: 'Consultorio triage', icono: 'local_hospital' },
    { id: 'oncologia', texto: 'Oncología', icono: 'vaccines' },
    { id: 'pedir-cita', texto: 'Pedir cita', icono: 'edit_calendar' },
    { id: 'historial', texto: 'Historial', icono: 'history', grupo: 'Administración' },
    { id: 'reportes', texto: 'Reportes', icono: 'assessment', grupo: 'Administración' },
    { id: 'usuarios', texto: 'Usuarios', icono: 'group', grupo: 'Administración' },
    { id: 'modulos', texto: 'Módulos', icono: 'storefront', grupo: 'Administración' },
    { id: 'consultorios', texto: 'Consultorios', icono: 'meeting_room', grupo: 'Administración' },
    { id: 'videos', texto: 'Videos institucionales', corto: 'Videos', icono: 'movie', grupo: 'Administración' },
];

const inicial = (nombre) => (nombre || '?').trim().charAt(0).toUpperCase();

export default function PanelLayout({ sesion, onCambiarConsultorio, onCambiarArea }) {
    const consultorio = sesion.consultorio.actual;
    const area = sesion.area.opciones.length > 1 ? sesion.area.actual : null;
    const [abierto, setAbierto] = useState(false);
    const [usuarioAbierto, setUsuarioAbierto] = useState(false);
    const zonaUsuario = useRef(null);

    const permitidos = new Set(sesion.paneles.map((p) => p.id));
    const items = MENU.filter((i) => permitidos.has(i.id));
    // En móvil y tablet: hasta 4 paneles van en barra de pestañas; con más, en menú hamburguesa.
    const muchos = items.length > 4;

    useEffect(() => {
        const alTeclear = (e) => {
            if (e.key === 'Escape') {
                setAbierto(false);
                setUsuarioAbierto(false);
            }
        };
        const alPulsarFuera = (e) => {
            if (zonaUsuario.current && !zonaUsuario.current.contains(e.target)) setUsuarioAbierto(false);
        };
        document.addEventListener('keydown', alTeclear);
        document.addEventListener('mousedown', alPulsarFuera);
        return () => {
            document.removeEventListener('keydown', alTeclear);
            document.removeEventListener('mousedown', alPulsarFuera);
        };
    }, []);

    return (
        <div translate="no" lang="es" className="notranslate min-h-screen bg-gray-50 font-asap text-cuerpo text-tinta">
            {/* Fondo oscuro detrás del menú abierto */}
            {abierto && <div className="fixed inset-0 z-30 bg-black/50" onClick={() => setAbierto(false)} />}

            {/* Menú lateral: carril de íconos (cerrado) o con etiquetas (abierto) */}
            <aside
                aria-label="Menú principal"
                className={`fixed inset-y-0 left-0 z-40 flex-col overflow-hidden bg-primario-800 text-white shadow-xl transition-all duration-300 ease-in-out ${abierto ? 'flex w-64 max-w-[85vw]' : 'hidden w-16 desk:flex'}`}
            >
                <div className="relative flex h-20 flex-shrink-0 items-center justify-center border-b border-primario-700">
                    {abierto && (
                        <>
                            <img src="/imagenes/logoCCE.png" alt="Clínica Central del Eje" className="h-12 w-auto max-w-[170px] rounded-lg bg-white px-2 py-1 object-contain" />
                            <button type="button" onClick={() => setAbierto(false)} aria-label="Cerrar menú" className="absolute right-4 text-primario-300 transition-colors hover:text-white">
                                <Icono nombre="close" />
                            </button>
                        </>
                    )}
                </div>

                <nav className={`panel-sin-barra min-h-0 flex-1 space-y-1 overflow-y-auto overflow-x-hidden py-4 ${abierto ? 'px-4' : 'px-2'}`}>
                    {items.map((i, n) => (
                        <div key={i.id}>
                            {i.grupo && items[n - 1]?.grupo !== i.grupo && (
                                abierto ? (
                                    <div className="px-3 pb-1 pt-4 text-submenu font-bold uppercase tracking-wide text-primario-300">{i.grupo}</div>
                                ) : (
                                    <div className="mx-2 my-3 border-t border-primario-700" />
                                )
                            )}
                            <NavLink
                                to={`/panel/${i.id}`}
                                title={i.texto}
                                onClick={() => setAbierto(false)}
                                className={({ isActive }) =>
                                    `flex items-center gap-3 rounded-lg py-2.5 text-white transition-colors ${isActive ? 'bg-secundario-600' : 'hover:bg-primario-600'} ${abierto ? 'px-3' : 'justify-center'}`
                                }
                            >
                                <Icono nombre={i.icono} tamano={22} className="flex-shrink-0" />
                                {abierto && <span className="whitespace-nowrap text-menu font-medium">{i.texto}</span>}
                            </NavLink>
                        </div>
                    ))}
                </nav>

                <div className={`flex-shrink-0 border-t border-primario-700 py-4 ${abierto ? 'px-4' : 'flex justify-center px-2'}`}>
                    {abierto && <div className="mb-3 truncate text-submenu text-primario-300">{sesion.nombre}</div>}
                    <button type="button" onClick={cerrarSesion} title="Cerrar sesión" className="flex items-center gap-2 text-cuerpo text-red-300 transition-colors hover:text-red-200">
                        <Icono nombre="logout" />
                        {abierto && 'Cerrar sesión'}
                    </button>
                </div>
            </aside>

            {/* Contenido (deja espacio al carril de íconos) */}
            <div className="desk:pl-16">
                <header className="sticky top-0 z-20 border-b border-gray-100 bg-white shadow-cabecera">
                    <div className="mx-auto flex h-16 max-w-portal items-center justify-between gap-2 px-3 sm:h-20 sm:px-4 desk:px-10">
                        <div className="flex min-w-0 items-center gap-3 sm:gap-4">
                            <button type="button" onClick={() => setAbierto(true)} aria-label="Abrir menú" className={`${muchos ? 'block' : 'hidden desk:block'} text-gray-500 transition-colors hover:text-primario`}>
                                <Icono nombre="menu" tamano={28} />
                            </button>
                            <img src="/imagenes/logoCCE.png" alt="Clínica Central del Eje" className="h-10 w-auto min-w-0 object-contain sm:h-14" />
                        </div>

                        {area && (
                            <button
                                type="button"
                                onClick={onCambiarArea}
                                title="Cambiar de área"
                                className="ml-auto flex min-w-0 items-center gap-2 rounded-full bg-primario-claro px-3 py-1.5 text-submenu font-semibold text-primario transition-colors hover:bg-secundario-claro"
                            >
                                <Icono nombre="work" tamano={18} />
                                <span className="truncate">{area.titulo}</span>
                                <Icono nombre="swap_horiz" tamano={18} />
                            </button>
                        )}

                        {consultorio && (
                            <button
                                type="button"
                                onClick={onCambiarConsultorio}
                                title="Cambiar de consultorio"
                                className={`${area ? "" : "ml-auto "}flex min-w-0 items-center gap-2 rounded-full bg-secundario-claro px-3 py-1.5 text-submenu font-semibold text-secundario transition-colors hover:bg-primario-claro`}
                            >
                                <Icono nombre="meeting_room" tamano={18} />
                                <span className="truncate">{consultorio.nombre}</span>
                                <Icono nombre="swap_horiz" tamano={18} />
                            </button>
                        )}

                        <div ref={zonaUsuario} className="relative">
                            <button type="button" onClick={() => setUsuarioAbierto((v) => !v)} className="flex items-center gap-2 text-cuerpo font-medium text-gray-600 transition-colors hover:text-gray-900">
                                <span className="flex h-8 w-8 items-center justify-center rounded-full bg-primario text-submenu font-bold text-white">{inicial(sesion.nombre)}</span>
                                <span className="hidden sm:inline">{sesion.nombre}</span>
                                <Icono nombre="expand_more" />
                            </button>

                            {usuarioAbierto && (
                                <div className="absolute right-0 mt-2 w-48 overflow-hidden rounded-cabecera bg-white shadow-submenu">
                                    <button type="button" onClick={cerrarSesion} className="flex w-full items-center gap-2 px-4 py-3 text-left text-cuerpo text-tinta transition-colors hover:bg-primario-claro">
                                        <Icono nombre="logout" tamano={18} />
                                        Cerrar sesión
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </header>

                <main className={`mx-auto max-w-portal px-3 py-4 sm:px-4 sm:py-6 desk:px-10 desk:pb-6 ${muchos ? '' : 'pb-24 sm:pb-24'}`}>
                    <UsuarioContexto.Provider value={sesion.nombre}>
                        <Outlet />
                    </UsuarioContexto.Provider>
                </main>
            </div>

            {/* Barra de pestañas (móvil y tablet, hasta 4 paneles): reemplaza al menú lateral */}
            {!muchos && <nav aria-label="Menú principal" className="fixed inset-x-0 bottom-0 z-30 border-t border-primario-700 bg-primario-800 pb-[env(safe-area-inset-bottom)] shadow-submenu desk:hidden">
                <ul className="panel-sin-barra flex overflow-x-auto">
                    {items.map((i) => (
                        <li key={i.id} className="min-w-[84px] flex-1">
                            <NavLink
                                to={`/panel/${i.id}`}
                                className={({ isActive }) =>
                                    `flex flex-col items-center gap-0.5 border-t-4 px-2 pb-2 pt-1.5 text-center text-white transition-colors ${isActive ? 'border-secundario bg-secundario-600' : 'border-transparent hover:bg-primario-600'}`
                                }
                            >
                                <Icono nombre={i.icono} tamano={24} />
                                <span className="text-[11px] font-medium leading-tight">{i.corto ?? i.texto}</span>
                            </NavLink>
                        </li>
                    ))}
                </ul>
            </nav>}
        </div>
    );
}
