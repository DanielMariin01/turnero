import { useEffect, useState } from 'react';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import './panel.css';
import { api } from './api';
import ColaPage from './ColaPage';
import ConsultaExternaPage from './ConsultaExternaPage';
import CrudPage from './CrudPage';
import ElegirArea from './ElegirArea';
import ElegirConsultorio from './ElegirConsultorio';
import MedicoPage from './MedicoPage';
import PanelLayout from './PanelLayout';
import VigilanteInactividad from './VigilanteInactividad';
import TurnosAdminPage from './TurnosAdminPage';
import VideosPage from './VideosPage';
import { AvisosProveedor, Cargador } from './ui';

const PAGINAS = {
    'consulta-externa': ConsultaExternaPage,
    medico: MedicoPage,
    videos: VideosPage,
};

// Catálogos administrativos (una sola pantalla) e historial/reportes (otra).
const CATALOGOS = ['usuarios', 'modulos', 'consultorios'];
const TURNOS_ADMIN = ['historial', 'reportes'];

/** Panel del personal (React). Se monta en /panel/* y usa el login de /panel/login. */
function PanelContenido() {
    const [sesion, setSesion] = useState(null);
    const [error, setError] = useState(false);
    const [cambiando, setCambiando] = useState(false);
    const [cambiandoArea, setCambiandoArea] = useState(false);

    useEffect(() => {
        api('/panel/api/yo').then((r) => (r.ok ? setSesion(r.datos) : setError(true)));
    }, []);

    if (error) return <p className="p-8 font-asap text-red-600">No se pudo cargar el panel. Recarga la página.</p>;
    if (!sesion) return <Cargador pantalla />;

    // Quien trabaja en varias áreas (admisiones que se turnan) elige una antes de ver cualquier pantalla.
    const { area } = sesion;
    if (area.requiere || cambiandoArea) {
        const elegida = (nueva) => {
            window.history.replaceState(null, '', '/panel');
            setSesion(nueva);
            setCambiandoArea(false);
        };
        return (
            <AvisosProveedor>
                <ElegirArea sesion={sesion} onElegida={elegida} onVolver={area.actual ? () => setCambiandoArea(false) : null} />
            </AvisosProveedor>
        );
    }

    // El médico elige consultorio antes de ver su cola (o cuando pide cambiarlo).
    const { consultorio } = sesion;
    if (consultorio.requiere && (!consultorio.actual || cambiando)) {
        const elegido = (nueva, modo) => {
            window.history.replaceState(null, '', `/panel/${modo ?? nueva.consultorio.inicio}`);
            setSesion(nueva);
            setCambiando(false);
        };
        return (
            <AvisosProveedor>
                <ElegirConsultorio sesion={sesion} onElegido={elegido} onVolver={consultorio.actual ? () => setCambiando(false) : null} />
            </AvisosProveedor>
        );
    }

    if (sesion.paneles.length === 0) {
        return <p className="p-8 font-asap text-tinta">Tu usuario no tiene paneles habilitados. Pide al administrador que revise tus roles.</p>;
    }

    return (
        <AvisosProveedor>
            <BrowserRouter>
                <Routes>
                    <Route path="/panel" element={<PanelLayout sesion={sesion} onCambiarConsultorio={() => setCambiando(true)} onCambiarArea={() => setCambiandoArea(true)} />}>
                        <Route index element={<Navigate to={`/panel/${sesion.paneles[0].id}`} replace />} />
                        {sesion.paneles.map((p) => {
                            const Pagina = PAGINAS[p.id];
                            return <Route key={p.id} path={p.id} element={
                                        Pagina ? <Pagina /> : CATALOGOS.includes(p.id) ? <CrudPage key={p.id} recurso={p.id} /> : TURNOS_ADMIN.includes(p.id) ? <TurnosAdminPage key={p.id} panel={p.id} /> : <ColaPage key={p.id} panel={p.id} />
                                    }
                                />;
                        })}
                        <Route path="*" element={<Navigate to="/panel" replace />} />
                    </Route>
                </Routes>
            </BrowserRouter>
        </AvisosProveedor>
    );
}

/** El panel con su vigilante de inactividad (solo hay sesión mientras se muestra algo distinto del error). */
export default function PanelApp() {
    return (
        <>
            <PanelContenido />
            <VigilanteInactividad />
        </>
    );
}
