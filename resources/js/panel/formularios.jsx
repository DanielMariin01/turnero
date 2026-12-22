import { Icono, Selector } from './ui';

/** Campos de formulario del panel administrativo (mismo estilo que Selector y Buscador). */
const CAJA = 'w-full rounded-md border-2 border-[#aab2d6] bg-white px-3 py-2.5 text-cuerpo text-tinta focus:border-primario focus:outline-none';

export function CampoTexto({ etiqueta, valor, onCambio, tipo = 'text', error, requerido, ...props }) {
    return (
        <label className="block">
            <span className="mb-1.5 block text-cuerpo font-medium text-tinta">
                {etiqueta}
                {requerido && <span className="text-red-600"> *</span>}
            </span>
            <input type={tipo} value={valor ?? ''} onChange={(e) => onCambio(e.target.value)} className={`${CAJA} ${error ? 'border-red-400' : ''}`} {...props} />
            {error && <span className="mt-1 block text-submenu text-red-600">{error}</span>}
        </label>
    );
}

export function Interruptor({ etiqueta, valor, onCambio }) {
    return (
        <label className="flex cursor-pointer items-center gap-3 py-1">
            <button
                type="button"
                role="switch"
                aria-checked={!!valor}
                onClick={() => onCambio(!valor)}
                className={`relative h-6 w-11 flex-shrink-0 rounded-full transition-colors ${valor ? 'bg-secundario' : 'bg-gray-300'}`}
            >
                <span className={`absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform ${valor ? 'translate-x-5' : ''}`} />
            </button>
            <span className="text-cuerpo font-medium text-tinta">{etiqueta}</span>
        </label>
    );
}

/** Varias opciones a la vez (por ejemplo, los roles de un usuario). */
export function Casillas({ etiqueta, opciones, valor = [], onCambio, error, requerido }) {
    const alternar = (id) => onCambio(valor.includes(id) ? valor.filter((v) => v !== id) : [...valor, id]);

    return (
        <fieldset>
            <legend className="mb-1.5 text-cuerpo font-medium text-tinta">
                {etiqueta}
                {requerido && <span className="text-red-600"> *</span>}
            </legend>
            <div className="flex flex-wrap gap-2">
                {opciones.map((o) => {
                    const activa = valor.includes(o.id);
                    return (
                        <button
                            key={o.id}
                            type="button"
                            aria-pressed={activa}
                            onClick={() => alternar(o.id)}
                            className={`inline-flex items-center gap-1 rounded-full border-2 px-3 py-1 text-submenu font-semibold transition-colors ${activa ? 'border-primario bg-primario text-white' : 'border-[#aab2d6] text-primario hover:bg-primario-claro'}`}
                        >
                            {activa && <Icono nombre="check" tamano={14} />}
                            {o.nombre}
                        </button>
                    );
                })}
            </div>
            {error && <span className="mt-1 block text-submenu text-red-600">{error}</span>}
        </fieldset>
    );
}

/** Roles como tarjetas seleccionables (el valor enviado sigue siendo el id del rol). */
export function TarjetasRol({ etiqueta, opciones, valor = [], onCambio, error, requerido }) {
    const alternar = (id) => onCambio(valor.includes(id) ? valor.filter((v) => v !== id) : [...valor, id]);

    return (
        <fieldset>
            <legend className="mb-1.5 flex w-full items-center justify-between text-cuerpo font-medium text-tinta">
                <span>
                    {etiqueta}
                    {requerido && <span className="text-red-600"> *</span>}
                </span>
                <span className="text-submenu font-normal text-gray-500">
                    {valor.length === 0 ? 'Ninguno seleccionado' : valor.length === 1 ? '1 seleccionado' : `${valor.length} seleccionados`}
                </span>
            </legend>
            <div className="grid grid-cols-1 gap-2 desk:grid-cols-2">
                {opciones.map((o) => {
                    const activa = valor.includes(o.id);
                    return (
                        <button
                            key={o.id}
                            type="button"
                            aria-pressed={activa}
                            onClick={() => alternar(o.id)}
                            className={`flex items-center justify-between gap-2 rounded-cabecera border-2 px-3 py-2.5 text-left text-cuerpo font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primario ${activa ? 'border-primario bg-[#EEF0F9] text-primario shadow-cabecera' : 'border-[#aab2d6] bg-white text-tinta hover:bg-[#EEF0F9]'}`}
                        >
                            <span>{o.nombre}</span>
                            <span className={`flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full border-2 ${activa ? 'border-primario bg-primario text-white' : 'border-[#aab2d6]'}`}>
                                {activa && <Icono nombre="check" tamano={12} />}
                            </span>
                        </button>
                    );
                })}
            </div>
            {error && <span className="mt-1 block text-submenu text-red-600">{error}</span>}
        </fieldset>
    );
}

/** Campo de la definición que manda el servidor (texto, número, contraseña, lista, varias opciones o sí/no). */
export function CampoDinamico({ campo, valor, onCambio, error, creando }) {
    const requerido = campo.requerido || (campo.solo_crear_requerido && creando);

    if (campo.tipo === 'booleano') return <Interruptor etiqueta={campo.etiqueta} valor={valor} onCambio={onCambio} />;
    if (campo.tipo === 'multiselect') return <TarjetasRol etiqueta={campo.etiqueta} opciones={campo.opciones} valor={valor} onCambio={onCambio} error={error} requerido={requerido} />;
    if (campo.tipo === 'select') {
        return (
            <div>
                <Selector
                    etiqueta={campo.etiqueta + (requerido ? ' *' : '')}
                    valor={valor ?? ''}
                    onCambio={onCambio}
                    opciones={campo.opciones.map((o) => ({ valor: o.id, texto: o.nombre }))}
                />
                {error && <span className="mt-1 block text-submenu text-red-600">{error}</span>}
            </div>
        );
    }

    return (
        <CampoTexto
            etiqueta={campo.etiqueta}
            valor={valor}
            onCambio={onCambio}
            error={error}
            requerido={requerido}
            tipo={campo.tipo === 'password' ? 'password' : campo.tipo === 'numero' ? 'text' : 'text'}
            inputMode={campo.tipo === 'numero' ? 'numeric' : undefined}
            autoComplete={campo.tipo === 'password' ? 'new-password' : 'off'}
        />
    );
}
