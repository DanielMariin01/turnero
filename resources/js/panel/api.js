// Llamadas a /panel/api (sesión del login + token CSRF de la cookie XSRF-TOKEN).
function tokenCsrf() {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return m ? decodeURIComponent(m[1]) : '';
}

export async function api(url, { method = 'GET', body } = {}) {
    // Con FormData (subida de archivos) el navegador pone solo el Content-Type.
    const esArchivo = typeof FormData !== 'undefined' && body instanceof FormData;
    const respuesta = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            ...(esArchivo ? {} : { 'Content-Type': 'application/json' }),
            'X-XSRF-TOKEN': tokenCsrf(),
        },
        body: body ? (esArchivo ? body : JSON.stringify(body)) : undefined,
    });

    // Sesión vencida: de vuelta al login.
    if (respuesta.status === 401 || respuesta.status === 419) {
        window.location.href = '/panel/login';
        throw new Error('Sesión vencida');
    }

    let datos = null;
    try {
        datos = await respuesta.json();
    } catch {
        // respuesta sin cuerpo
    }

    return { ok: respuesta.ok, status: respuesta.status, datos };
}

/** Primer mensaje de error legible de una respuesta de la API. */
export function mensajeDeError(resultado) {
    const d = resultado?.datos;
    if (d?.errors) return Object.values(d.errors).flat()[0];
    return d?.message || 'No se pudo completar la acción.';
}

/** Errores por campo de una respuesta 422: { campo: 'mensaje' }. */
export function erroresDeCampos(resultado) {
    const e = resultado?.datos?.errors ?? {};
    return Object.fromEntries(Object.entries(e).map(([k, v]) => [k.replace(/\.\d+$/, ''), v[0]]));
}

/** Cierre automático por falta de actividad: el ingreso muestra el aviso con su ícono. */
export async function cerrarPorInactividad() {
    await fetch('/panel/logout', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'X-XSRF-TOKEN': tokenCsrf() },
    }).catch(() => {});
    window.location.href = '/panel/login?motivo=inactividad';
}

// La animación de cierre se ve al menos este tiempo, aunque el servidor responda antes.
const ESPERA_CIERRE_MS = 1000;

/** Pantalla completa con el latido de "Cargando" (el mismo de Cargador) mientras se cierra la sesión. */
function mostrarCierreDeSesion() {
    if (document.getElementById('cierre-sesion')) return;

    const capa = document.createElement('div');
    capa.id = 'cierre-sesion';
    capa.setAttribute('role', 'status');
    capa.setAttribute('aria-live', 'polite');
    capa.setAttribute('translate', 'no');
    capa.style.cssText = 'position:fixed;inset:0;z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;background:#f9fafb;font-family:Asap,sans-serif;';
    const latido = '0,45.486 38.514,45.486 44.595,33.324 50.676,45.486 57.771,45.486 62.838,55.622 71.959,9 80.067,63.729 84.122,45.486 97.297,45.486 103.379,40.419 110.473,45.486 150,45.486';
    capa.innerHTML = `
        <svg viewBox="0 0 150 73" width="150" height="73" style="max-width:60vw" aria-hidden="true">
            <polyline points="${latido}" fill="none" stroke="#e1e4f1" stroke-width="3" stroke-miterlimit="10" />
            <polyline pathLength="100" class="panel-latido" points="${latido}" fill="none" stroke="#00A09B" stroke-width="3" stroke-miterlimit="10" />
        </svg>
        <p style="margin:0;font-size:12px;line-height:16px;font-weight:600;color:#5B6BB1">Cerrando sesión…</p>`;
    document.body.appendChild(capa);
}

export async function cerrarSesion() {
    mostrarCierreDeSesion();
    await Promise.all([
        fetch('/panel/logout', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'text/html', 'X-XSRF-TOKEN': tokenCsrf() },
        }),
        new Promise((listo) => setTimeout(listo, ESPERA_CIERRE_MS)),
    ]);
    window.location.href = '/panel/login';
}
