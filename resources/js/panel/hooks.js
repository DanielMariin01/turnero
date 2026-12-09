import { useEffect, useRef } from 'react';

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
