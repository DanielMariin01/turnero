import { NavLink, Outlet } from 'react-router-dom';
import { cerrarSesion } from './api';

export default function PanelLayout({ sesion }) {
    return (
        <div className="min-h-screen bg-white font-asap text-cuerpo text-tinta">
            <header className="border-b-4 border-secundario bg-primario text-white shadow-cabecera">
                <div className="mx-auto flex max-w-portal flex-wrap items-center gap-x-6 gap-y-2 px-6 py-3 desk:px-[60px]">
                    <img src="/imagenes/logoCCE.png" alt="Clínica Central del Eje" className="h-10 w-auto rounded-cabecera bg-white p-1" />

                    <nav className="flex flex-1 flex-wrap gap-1" aria-label="Paneles">
                        {sesion.paneles.map((p) => (
                            <NavLink
                                key={p.id}
                                to={`/panel/${p.id}`}
                                className={({ isActive }) =>
                                    `rounded-cabecera px-4 py-2 text-menu font-semibold transition-colors duration-300 ${isActive ? 'bg-white text-primario' : 'text-white hover:bg-white/20'}`
                                }
                            >
                                {p.nombre}
                            </NavLink>
                        ))}
                    </nav>

                    <div className="flex items-center gap-4 text-topbar">
                        <span>{sesion.nombre}</span>
                        <button type="button" onClick={cerrarSesion} className="rounded-cabecera border border-white/70 px-3 py-1.5 font-semibold transition-colors duration-300 hover:bg-white hover:text-primario">
                            Salir
                        </button>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-portal px-6 py-6 desk:px-[60px]">
                <Outlet />
            </main>
        </div>
    );
}
