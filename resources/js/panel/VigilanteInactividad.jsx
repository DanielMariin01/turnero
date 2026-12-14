import { useEffect, useRef, useState } from 'react';
import { cerrarPorInactividad } from './api';
import { Boton, Icono } from './ui';

// Tiempo sin tocar el panel antes de cerrar la sesión (el sondeo automático de las colas no cuenta).
const LIMITE_MS = 30 * 60 * 1000;
// Cuánto antes se avisa con la cuenta regresiva.
const AVISO_MS = 60 * 1000;
// Última actividad real, compartida entre pestañas: si trabajan en una, la otra no cierra la sesión.
const LLAVE = 'turnero_ultima_actividad';

const EVENTOS = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll', 'wheel'];

const ultima = () => Number(localStorage.getItem(LLAVE)) || Date.now();

/** Cierra la sesión tras un rato sin actividad, avisando antes con una cuenta regresiva. */
export default function VigilanteInactividad() {
    const [restante, setRestante] = useState(null);
    const avisando = useRef(false);

    const marcar = () => localStorage.setItem(LLAVE, String(Date.now()));

    useEffect(() => {
        marcar();
        let ultimaMarca = 0;
        const alActuar = () => {
            // Con el aviso a la vista solo cuenta pulsar "Seguir trabajando"; moverse no lo descarta.
            if (avisando.current) return;
            const ahora = Date.now();
            if (ahora - ultimaMarca > 1000) {
                ultimaMarca = ahora;
                marcar();
            }
        };
        EVENTOS.forEach((e) => window.addEventListener(e, alActuar, { passive: true, capture: true }));

        const reloj = setInterval(() => {
            const inactivo = Date.now() - ultima();
            if (inactivo >= LIMITE_MS) {
                clearInterval(reloj);
                cerrarPorInactividad();
            } else if (inactivo >= LIMITE_MS - AVISO_MS) {
                avisando.current = true;
                setRestante(Math.ceil((LIMITE_MS - inactivo) / 1000));
            } else {
                avisando.current = false;
                setRestante(null);
            }
        }, 1000);

        return () => {
            clearInterval(reloj);
            EVENTOS.forEach((e) => window.removeEventListener(e, alActuar, { capture: true }));
        };
    }, []);

    if (restante === null) return null;

    const seguir = () => {
        avisando.current = false;
        marcar();
        setRestante(null);
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div role="alertdialog" aria-modal="true" aria-label="Sesión por cerrarse" className="w-full max-w-md overflow-hidden rounded-cabecera bg-white text-center shadow-submenu">
                <div className="px-6 pb-2 pt-6">
                    <span className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                        <Icono nombre="schedule" tamano={40} />
                    </span>
                    <h2 className="mt-3 text-menu font-bold text-tinta">¿Sigues ahí?</h2>
                    <p className="mt-1 text-cuerpo text-gray-600">
                        Por falta de actividad, tu sesión se cerrará en <strong className="text-tinta">{restante} s</strong>.
                    </p>
                </div>
                <div className="flex flex-col gap-2 px-6 pb-6 pt-4 sm:flex-row sm:justify-center">
                    <Boton icono="check" onClick={seguir} autoFocus>
                        Seguir trabajando
                    </Boton>
                    <Boton tono="borde" icono="logout" onClick={cerrarPorInactividad}>
                        Cerrar sesión
                    </Boton>
                </div>
            </div>
        </div>
    );
}
