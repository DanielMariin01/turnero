import { createContext, useCallback, useContext, useState } from 'react';

/* ───────────── Ícono Material Icons ───────────── */
export function Icono({ nombre, tamano = 20, className = '', ...props }) {
    return (
        // translate="no": el traductor del navegador cambiaría el nombre del ícono (menu → menú) y lo rompería.
        <span className={`material-icons notranslate select-none ${className}`} translate="no" style={{ fontSize: `${tamano}px` }} aria-hidden="true" {...props}>
            {nombre}
        </span>
    );
}

/* ───────────── Avisos (toasts) ───────────── */
const AvisosContexto = createContext(() => {});
export const useAvisos = () => useContext(AvisosContexto);

const AVISO = {
    ok: { clase: 'border-green-600 bg-verde-claro text-green-700', icono: 'check_circle' },
    error: { clase: 'border-red-600 bg-red-50 text-red-700', icono: 'error' },
    info: { clase: 'border-acento bg-acento-claro text-acento', icono: 'info' },
};

export function AvisosProveedor({ children }) {
    const [avisos, setAvisos] = useState([]);

    const avisar = useCallback((texto, tipo = 'ok') => {
        const id = Date.now() + Math.random();
        setAvisos((a) => [...a, { id, texto, tipo }]);
        setTimeout(() => setAvisos((a) => a.filter((x) => x.id !== id)), 4000);
    }, []);

    return (
        <AvisosContexto.Provider value={avisar}>
            {children}
            <div className="fixed bottom-20 right-4 z-50 flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2 desk:bottom-4" aria-live="polite">
                {avisos.map((a) => (
                    <div key={a.id} className={`flex items-start gap-2 rounded-cabecera border-l-4 px-4 py-3 text-cuerpo shadow-submenu ${AVISO[a.tipo].clase}`}>
                        <Icono nombre={AVISO[a.tipo].icono} tamano={20} />
                        <span>{a.texto}</span>
                    </div>
                ))}
            </div>
        </AvisosContexto.Provider>
    );
}

/* ───────────── Etiquetas de color (pares fondo/título de la paleta) ───────────── */
const TONOS = {
    primario: 'bg-primario-claro text-primario',
    secundario: 'bg-secundario-claro text-secundario',
    acento: 'bg-acento-claro text-acento',
    ambar: 'bg-ambar-claro text-amber-600',
    verde: 'bg-verde-claro text-green-600',
    rojo: 'bg-red-50 text-red-600',
    gris: 'bg-gray-100 text-gray-600',
};

export function Etiqueta({ tono = 'gris', icono, children }) {
    return (
        <span className={`inline-flex items-center gap-1 rounded-full px-3 py-1 text-submenu font-semibold ${TONOS[tono]}`}>
            {icono && <Icono nombre={icono} tamano={14} />}
            {children}
        </span>
    );
}

/** Tarjeta de resumen (contador) con los colores de la paleta. */
export function Resumen({ tono, icono, titulo, valor }) {
    return (
        <div className={`flex items-center gap-3 rounded-cabecera px-4 py-3 ${TONOS[tono]}`}>
            <Icono nombre={icono} tamano={30} />
            <div>
                <div className="text-2xl font-bold leading-none">{valor}</div>
                <div className="mt-1 text-submenu font-semibold">{titulo}</div>
            </div>
        </div>
    );
}

/* ───────────── Botones ───────────── */
const BOTONES = {
    primario: 'bg-primario text-white hover:bg-acento',
    secundario: 'bg-secundario text-white hover:bg-acento',
    ambar: 'bg-amber-600 text-white hover:bg-amber-700',
    verde: 'bg-green-600 text-white hover:bg-green-700',
    rojo: 'bg-red-600 text-white hover:bg-red-700',
    borde: 'border-2 border-primario text-primario hover:bg-primario hover:text-white',
};

export function Boton({ tono = 'primario', pequeno = false, icono, cargando = false, children, className = '', ...props }) {
    return (
        <button
            type="button"
            {...props}
            disabled={cargando || props.disabled}
            aria-busy={cargando}
            className={`inline-flex items-center justify-center gap-1.5 rounded-cabecera font-semibold transition-colors duration-300 disabled:opacity-60 ${
                pequeno ? 'px-3 py-2 text-submenu' : 'px-5 py-2.5 text-cuerpo'
            } ${BOTONES[tono]} ${className}`}
        >
            {(icono || cargando) && <Icono nombre={cargando ? 'sync' : icono} tamano={pequeno ? 16 : 18} className={cargando ? 'panel-girando' : ''} />}
            {children}
        </button>
    );
}

/* ───────────── Modal ───────────── */
export function Modal({ titulo, icono, children, onCerrar, ancho = 'desk:max-w-md' }) {
    return (
        <div className="panel-fondo-modal fixed inset-0 z-40 flex items-end justify-center bg-black/50 desk:items-center desk:p-4" onMouseDown={(e) => e.target === e.currentTarget && onCerrar()}>
            <div role="dialog" aria-modal="true" aria-label={titulo} className={`panel-hoja flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-2xl bg-white pb-[env(safe-area-inset-bottom)] shadow-submenu desk:max-h-full ${ancho} desk:rounded-cabecera desk:pb-0`}>
                <div className="mx-auto mt-2 h-1.5 w-12 flex-shrink-0 rounded-full bg-gray-300 desk:hidden" aria-hidden="true" />
                <div className="flex items-center gap-2 bg-primario px-5 py-3 text-white desk:mt-0">
                    {icono && <Icono nombre={icono} />}
                    <h2 className="flex-1 text-menu font-bold">{titulo}</h2>
                    <button type="button" onClick={onCerrar} aria-label="Cerrar" className="rounded-full p-1 transition-colors hover:bg-white/20">
                        <Icono nombre="close" />
                    </button>
                </div>
                <div className="overflow-y-auto p-4 sm:p-5">{children}</div>
            </div>
        </div>
    );
}

export function Selector({ etiqueta, valor, onCambio, opciones, vacio = 'Seleccione una opción', icono, ...props }) {
    return (
        <label className="block">
            {etiqueta && <span className="mb-1.5 block text-cuerpo font-medium text-tinta">{etiqueta}</span>}
            <span className="relative block">
                {icono && <Icono nombre={icono} className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />}
                <select
                    value={valor}
                    onChange={(e) => onCambio(e.target.value)}
                    className={`w-full rounded-md border-2 border-[#aab2d6] bg-white py-2.5 pr-3 text-cuerpo text-tinta focus:border-primario focus:outline-none ${icono ? 'pl-10' : 'pl-3'}`}
                    {...props}
                >
                    <option value="">{vacio}</option>
                    {opciones.map((o) => (
                        <option key={o.valor} value={o.valor}>
                            {o.texto}
                        </option>
                    ))}
                </select>
            </span>
        </label>
    );
}

export function Buscador({ valor, onCambio, placeholder }) {
    return (
        <label className="relative block">
            <Icono nombre="search" className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
            <input
                type="search"
                value={valor}
                onChange={(e) => onCambio(e.target.value)}
                placeholder={placeholder}
                className="w-full rounded-md border-2 border-[#aab2d6] bg-white py-2.5 pl-10 pr-3 text-cuerpo text-tinta focus:border-primario focus:outline-none"
            />
        </label>
    );
}

/** Encabezado de página: ícono, título, subtítulo, hora de la última actualización y botón de recarga. */
/** Nombre de quien ingresó; lo entrega PanelLayout y encabeza todos los módulos. */
export const UsuarioContexto = createContext('');

export function EncabezadoPagina({ icono, area, actualizado, cargando, onRecargar, children }) {
    const usuario = useContext(UsuarioContexto);

    return (
        <div className="mb-5 flex flex-wrap items-end justify-between gap-4">
            <div className="flex min-w-0 items-center gap-3">
                <span className="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-cabecera bg-primario-claro text-primario">
                    <Icono nombre={icono} tamano={28} />
                </span>
                <div className="min-w-0">
                    <h1 className="break-words text-xl font-bold leading-6 text-primario">{usuario}</h1>
                    <p className="text-submenu text-gray-500">{area}</p>
                </div>
            </div>

            <div className="flex w-full flex-wrap items-center gap-3 sm:w-auto">
                {children}
                <button
                    type="button"
                    onClick={onRecargar}
                    title="Actualizar ahora"
                    className="flex items-center gap-1.5 rounded-cabecera border-2 border-primario px-3 py-2 text-submenu font-semibold text-primario transition-colors duration-300 hover:bg-primario hover:text-white"
                >
                    <Icono nombre="sync" tamano={18} className={cargando ? 'panel-girando' : ''} />
                    {actualizado ? `Actualizado ${actualizado}` : 'Actualizar'}
                </button>
            </div>
        </div>
    );
}

/** Cargador animado (latido de electrocardiograma, el mismo de AuroraQ). `pantalla` lo centra en toda la ventana. */
export function Cargador({ texto = 'Cargando…', pantalla = false }) {
    return (
        <div role="status" aria-live="polite" translate="no" className={`flex flex-col items-center justify-center gap-3 ${pantalla ? 'min-h-screen bg-gray-50' : 'py-14'}`}>
            <svg viewBox="0 0 150 73" width="150" height="73" className="max-w-[60vw]" aria-hidden="true">
                <polyline points="0,45.486 38.514,45.486 44.595,33.324 50.676,45.486 57.771,45.486 62.838,55.622 71.959,9 80.067,63.729 84.122,45.486 97.297,45.486 103.379,40.419 110.473,45.486 150,45.486" fill="none" stroke="#e1e4f1" strokeWidth="3" strokeMiterlimit="10" />
                <polyline pathLength="100" className="panel-latido" points="0,45.486 38.514,45.486 44.595,33.324 50.676,45.486 57.771,45.486 62.838,55.622 71.959,9 80.067,63.729 84.122,45.486 97.297,45.486 103.379,40.419 110.473,45.486 150,45.486" fill="none" stroke="#00A09B" strokeWidth="3" strokeMiterlimit="10" />
            </svg>
            <p className="text-submenu font-semibold text-primario">{texto}</p>
        </div>
    );
}

export function SinTurnos({ texto }) {
    return (
        <div className="flex flex-col items-center gap-2 rounded-cabecera bg-primario-claro px-4 py-14 text-primario">
            <Icono nombre="inbox" tamano={48} />
            <p className="text-menu font-semibold">{texto}</p>
        </div>
    );
}

export function Dato({ icono, children }) {
    return (
        <span className="inline-flex items-center gap-1">
            <Icono nombre={icono} tamano={16} className="text-gray-400" />
            {children}
        </span>
    );
}

export function formatoHora(hora) {
    if (!hora) return '-';
    const [h, m] = hora.split(':').map(Number);
    return `${h % 12 || 12}:${String(m).padStart(2, '0')} ${h >= 12 ? 'PM' : 'AM'}`;
}

export function horaActual() {
    return new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit', hour12: true });
}
