// Modo de prueba del kiosco: con VITE_KIOSCO_PRUEBA=true en .env.local (solo en este equipo)
// el kiosco NO crea turnos; muestra uno de ejemplo.
export const MODO_PRUEBA = import.meta.env.VITE_KIOSCO_PRUEBA === "true";
