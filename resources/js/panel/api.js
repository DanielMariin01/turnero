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

export async function cerrarSesion() {
    await fetch('/panel/logout', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'X-XSRF-TOKEN': tokenCsrf() },
    });
    window.location.href = '/panel/login';
}
