// Llamadas a /panel/api (sesión del login + token CSRF de la cookie XSRF-TOKEN).
function tokenCsrf() {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return m ? decodeURIComponent(m[1]) : '';
}

export async function api(url, { method = 'GET', body } = {}) {
    const respuesta = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': tokenCsrf(),
        },
        body: body ? JSON.stringify(body) : undefined,
    });

    // Sesión vencida: de vuelta al login.
    if (respuesta.status === 401 || respuesta.status === 419) {
        window.location.href = '/admin/login';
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

export async function cerrarSesion() {
    await fetch('/admin/logout', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'X-XSRF-TOKEN': tokenCsrf() },
    });
    window.location.href = '/admin/login';
}
