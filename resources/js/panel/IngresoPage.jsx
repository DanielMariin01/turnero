import { useState } from 'react';
import './panel.css';
import './ingreso.css';
import { api, erroresDeCampos, mensajeDeError } from './api';
import { conEsperaMinima } from './hooks';
import IconosSalud from './IconosSalud';
import { Cargador } from './ui';

const BLOBS = [
    { top: '-8rem', left: '-8rem', width: '26rem', height: '26rem', borderRadius: '60% 40% 30% 70% / 60% 30% 70% 40%' },
    { top: '-6rem', right: '-7rem', width: '22rem', height: '22rem', borderRadius: '40% 60% 70% 30% / 40% 50% 60% 50%', background: 'rgba(255,255,255,.5)' },
    { bottom: '-8rem', left: '-6rem', width: '24rem', height: '24rem', borderRadius: '50% 50% 30% 70% / 50% 70% 30% 50%', background: 'rgba(255,255,255,.5)' },
    { bottom: '-7rem', right: '-8rem', width: '28rem', height: '28rem', borderRadius: '70% 30% 50% 50% / 30% 60% 40% 70%' },
];

/** Ingreso al panel: número de documento y, solo para administradores, la contraseña. */
export default function IngresoPage({ aviso }) {
    // Llegan aquí tras cerrarse la sesión por falta de actividad.
    const porInactividad = new URLSearchParams(window.location.search).get('motivo') === 'inactividad';
    const [cedula, setCedula] = useState('');
    const [password, setPassword] = useState('');
    const [requierePassword, setRequierePassword] = useState(false);
    const [errores, setErrores] = useState({});
    const [enviando, setEnviando] = useState(false);
    const [entrando, setEntrando] = useState(false);

    // Si cambian el documento se vuelve al primer paso.
    const cambiarCedula = (valor) => {
        setCedula(valor);
        setRequierePassword(false);
        setPassword('');
        setErrores({});
    };

    const ingresar = async (e) => {
        e.preventDefault();
        setEnviando(true);
        setErrores({});

        const r = await api('/panel/api/ingresar', { method: 'POST', body: { cedula, password: requierePassword ? password : '' } }).catch(() => null);

        if (r?.ok && r.datos.requiere_password) {
            setRequierePassword(true);
        } else if (r?.ok) {
            setEntrando(true);
            await conEsperaMinima(Promise.resolve(), 1200);
            window.location.href = '/panel';
            return;
        } else if (r) {
            const porCampo = erroresDeCampos(r);
            setErrores(Object.keys(porCampo).length ? porCampo : { cedula: mensajeDeError(r) });
        }
        setEnviando(false);
    };

    if (entrando) return <Cargador pantalla texto="Ingresando…" />;

    return (
        <div className="login-fondo">
            <div className="login-decor" aria-hidden="true">
                {BLOBS.map((estilo, i) => (
                    <span key={i} className="login-blob" style={estilo} />
                ))}
                <IconosSalud />
            </div>

            <div className="login-contenedor">
                <div className="login-tarjeta">
                    <aside className="login-ilustracion">
                        <div>
                            <img src="/imagenes/login/imagenLogin.png" alt="" />
                        </div>
                    </aside>

                    <main className="login-panel">
                        <div className="login-panel-interior">
                            <img className="login-logo" src="/imagenes/login/logo2.png" alt="Clínica Central del Eje" />

                            <p className="login-bienvenida">Bienvenido, por favor ingresar su número de documento.</p>

                            {porInactividad && (
                                <div role="status" style={{ display: 'flex', alignItems: 'center', gap: '.75rem', marginBottom: '.75rem', padding: '.625rem .875rem', border: '1px solid #FCD34D', borderRadius: '8px', background: '#FFFBEB', color: '#92400E', fontSize: '14px', lineHeight: '20px' }}>
                                    <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor" aria-hidden="true" style={{ flexShrink: 0, color: '#D97706' }}>
                                        <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16Zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7Z" />
                                    </svg>
                                    <span><strong>Tu sesión se cerró por inactividad.</strong> Ingresa de nuevo para continuar.</span>
                                </div>
                            )}

                            {aviso && (
                                <p className="login-error" role="alert" style={{ marginBottom: '.75rem', textAlign: 'center' }}>
                                    {aviso}
                                </p>
                            )}

                            <form onSubmit={ingresar}>
                                <label className="login-etiqueta" htmlFor="cedula">
                                    Usuario
                                </label>
                                <div className="login-campo">
                                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4Zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4Z" />
                                    </svg>
                                    <input id="cedula" className="login-input" type="text" inputMode="numeric" autoComplete="username" placeholder="Número de documento" maxLength={20} value={cedula} onChange={(e) => cambiarCedula(e.target.value)} autoFocus required />
                                </div>
                                {errores.cedula && <p className="login-error" role="alert">{errores.cedula}</p>}

                                {requierePassword && (
                                    <>
                                        <label className="login-etiqueta" htmlFor="password" style={{ marginTop: '.75rem' }}>
                                            Contraseña
                                        </label>
                                        <div className="login-campo">
                                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M18 8h-1V6a5 5 0 0 0-10 0v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2Zm-6 9a2 2 0 1 1 0-4 2 2 0 0 1 0 4Zm3.1-9H8.9V6a3.1 3.1 0 0 1 6.2 0v2Z" />
                                            </svg>
                                            <input id="password" className="login-input" type="password" autoComplete="current-password" placeholder="••••••••" value={password} onChange={(e) => setPassword(e.target.value)} autoFocus required />
                                        </div>
                                        {errores.password && <p className="login-error" role="alert">{errores.password}</p>}
                                    </>
                                )}

                                <div className="login-acciones">
                                    <button type="submit" className="login-boton" disabled={enviando}>
                                        {enviando ? 'Ingresando…' : 'Login'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </main>
                </div>
            </div>
        </div>
    );
}
