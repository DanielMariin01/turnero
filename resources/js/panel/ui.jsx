import { createContext, useCallback, useContext, useState } from 'react';

/* ───────────── Avisos (toasts) ───────────── */
const AvisosContexto = createContext(() => {});
export const useAvisos = () => useContext(AvisosContexto);

export function AvisosProveedor({ children }) {
    const [avisos, setAvisos] = useState([]);

    const avisar = useCallback((texto, tipo = 'ok') => {
        const id = Date.now() + Math.random();
        setAvisos((a) => [...a, { id, texto, tipo }]);
        setTimeout(() => setAvisos((a) => a.filter((x) => x.id !== id)), 4000);
    }, []);

    const colores = {
        ok: 'border-green-600 text-green-700',
        error: 'border-red-600 text-red-700',
        info: 'border-acento text-acento',
    };

    return (
        <AvisosContexto.Provider value={avisar}>
            {children}
            <div className="fixed right-4 top-4 z-50 flex w-80 flex-col gap-2" aria-live="polite">
                {avisos.map((a) => (
                    <div key={a.id} className={`rounded-cabecera border-l-4 bg-white px-4 py-3 text-cuerpo shadow-submenu ${colores[a.tipo]}`}>
                        {a.texto}
                    </div>
                ))}
            </div>
        </AvisosContexto.Provider>
    );
}

/* ───────────── Insignias ───────────── */
const TONOS = {
    verde: 'bg-green-100 text-green-700',
    ambar: 'bg-amber-100 text-amber-700',
    rojo: 'bg-red-100 text-red-700',
    acento: 'bg-acento-claro text-acento',
    gris: 'bg-gray-100 text-gray-600',
};

export function Insignia({ tono = 'gris', children }) {
    return <span className={`inline-block rounded-full px-2.5 py-0.5 text-submenu font-semibold ${TONOS[tono]}`}>{children}</span>;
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

export function Boton({ tono = 'primario', pequeno = false, className = '', ...props }) {
    return (
        <button
            type="button"
            {...props}
            className={`rounded-cabecera font-semibold transition-colors duration-300 disabled:opacity-60 ${
                pequeno ? 'px-3 py-1.5 text-submenu' : 'px-5 py-2.5 text-cuerpo'
            } ${BOTONES[tono]} ${className}`}
        />
    );
}

/* ───────────── Modal ───────────── */
export function Modal({ titulo, children, onCerrar }) {
    return (
        <div className="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" onMouseDown={(e) => e.target === e.currentTarget && onCerrar()}>
            <div role="dialog" aria-modal="true" aria-label={titulo} className="w-full max-w-md rounded-cabecera bg-white p-6 shadow-submenu">
                <h2 className="mb-4 text-lg font-bold text-primario">{titulo}</h2>
                {children}
            </div>
        </div>
    );
}

export function Selector({ etiqueta, valor, onCambio, opciones, vacio = 'Seleccione una opción', ...props }) {
    return (
        <label className="block">
            {etiqueta && <span className="mb-1.5 block text-cuerpo font-medium text-tinta">{etiqueta}</span>}
            <select
                value={valor}
                onChange={(e) => onCambio(e.target.value)}
                className="w-full rounded-md border-2 border-[#aab2d6] bg-white px-3 py-2.5 text-cuerpo text-tinta focus:border-primario focus:outline-none"
                {...props}
            >
                <option value="">{vacio}</option>
                {opciones.map((o) => (
                    <option key={o.valor} value={o.valor}>
                        {o.texto}
                    </option>
                ))}
            </select>
        </label>
    );
}

/* ───────────── Tabla ───────────── */
export function Tabla({ columnas, filas, vacio, cargando }) {
    return (
        <div className="overflow-x-auto rounded-cabecera shadow-cabecera">
            <table className="w-full border-collapse bg-white text-left text-cuerpo">
                <thead>
                    <tr className="bg-primario text-white">
                        {columnas.map((c) => (
                            <th key={c} className="whitespace-nowrap px-4 py-3 font-semibold">
                                {c}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {filas.length === 0 && (
                        <tr>
                            <td colSpan={columnas.length} className="px-4 py-10 text-center text-gray-500">
                                {cargando ? 'Cargando…' : vacio}
                            </td>
                        </tr>
                    )}
                    {filas}
                </tbody>
            </table>
        </div>
    );
}

export const celda = 'px-4 py-3 align-middle text-tinta';
export const filaClase = 'border-b border-gray-200 hover:bg-primario-claro';

export function formatoHora(hora) {
    if (!hora) return '-';
    const [h, m] = hora.split(':').map(Number);
    return `${h % 12 || 12}:${String(m).padStart(2, '0')} ${h >= 12 ? 'PM' : 'AM'}`;
}
