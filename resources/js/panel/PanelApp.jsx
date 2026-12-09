import { useEffect, useState } from 'react';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import './panel.css';
import { api } from './api';
import ColaPage from './ColaPage';
import ConsultaExternaPage from './ConsultaExternaPage';
import MedicoPage from './MedicoPage';
import PanelLayout from './PanelLayout';
import { AvisosProveedor } from './ui';

const PAGINAS = {
    'consulta-externa': ConsultaExternaPage,
    medico: MedicoPage,
};

/** Panel del personal (React). Se monta en /panel/* y comparte la sesión del login de /admin. */
export default function PanelApp() {
    const [sesion, setSesion] = useState(null);
    const [error, setError] = useState(false);

    useEffect(() => {
        api('/panel/api/yo').then((r) => (r.ok ? setSesion(r.datos) : setError(true)));
    }, []);

    if (error) return <p className="p-8 font-asap text-red-600">No se pudo cargar el panel. Recarga la página.</p>;
    if (!sesion) return <p className="p-8 font-asap text-gray-500">Cargando…</p>;

    if (sesion.paneles.length === 0) {
        return <p className="p-8 font-asap text-tinta">Tu usuario no tiene paneles habilitados en esta versión. Usa el panel de administración.</p>;
    }

    return (
        <AvisosProveedor>
            <BrowserRouter>
                <Routes>
                    <Route path="/panel" element={<PanelLayout sesion={sesion} />}>
                        <Route index element={<Navigate to={`/panel/${sesion.paneles[0].id}`} replace />} />
                        {sesion.paneles.map((p) => {
                            const Pagina = PAGINAS[p.id];
                            return <Route key={p.id} path={p.id} element={Pagina ? <Pagina /> : <ColaPage key={p.id} panel={p.id} />} />;
                        })}
                        <Route path="*" element={<Navigate to="/panel" replace />} />
                    </Route>
                </Routes>
            </BrowserRouter>
        </AvisosProveedor>
    );
}
