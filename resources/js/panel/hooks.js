import { useEffect, useRef } from 'react';

/** Espera a que `promesa` termine y a que pasen al menos `ms`, para que el usuario vea que su clic se registró. */
export async function conEsperaMinima(promesa, ms = 1500) {
    const [resultado] = await Promise.all([promesa, new Promise((listo) => setTimeout(listo, ms))]);
    return resultado;
}

/**
 * Ejecuta `cargar` al montar, cada `ms` milisegundos y al volver a la pestaña.
 * No consulta mientras la pestaña está oculta. Se reinicia si cambian `dependencias`.
 */
export function useSondeo(cargar, ms, dependencias = []) {
    const ultima = useRef(cargar);
    ultima.current = cargar;

    useEffect(() => {
        const ejecutar = () => {
            if (!document.hidden) ultima.current();
        };

        ejecutar();
        const id = setInterval(ejecutar, ms);
        document.addEventListener('visibilitychange', ejecutar);

        return () => {
            clearInterval(id);
            document.removeEventListener('visibilitychange', ejecutar);
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [ms, ...dependencias]);
}
