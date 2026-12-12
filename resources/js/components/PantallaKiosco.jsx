import { MODO_PRUEBA } from "../modoPrueba";
import "../pages/kiosco.css";

/**
 * Estructura común del kiosco: título, opciones y botón para regresar.
 * `icono` va sobre el título y `resumen` dentro de la misma tarjeta del título.
 */
export default function PantallaKiosco({ titulo, indicacion, textoVolver, onVolver, icono, resumen, children }) {
  return (
    <main className="flex min-h-screen w-full max-w-portal flex-col justify-center gap-5 p-4 font-asap sm:p-5">
      {MODO_PRUEBA && (
        <p className="fixed right-0 top-0 z-50 rounded-bl-cabecera bg-red-600 px-3 py-1 text-cuerpo font-bold text-white">
          MODO PRUEBA: no se crean turnos
        </p>
      )}

      <header className={`rounded-2xl bg-white px-4 py-4 text-center shadow-submenu ${resumen ? "mx-auto w-full max-w-4xl" : ""}`}>
        {icono}
        <h1 className="text-kiosco-titulo font-bold text-primario">{titulo}</h1>
        <p className="mt-1 text-kiosco-cuerpo text-tinta">{indicacion}</p>
        {resumen}
      </header>

      {children}

      <button
        type="button"
        onClick={onVolver}
        className="mx-auto rounded-2xl border-2 border-primario bg-white px-10 py-4 text-kiosco-menu font-bold text-primario shadow-cabecera active:bg-primario-claro"
      >
        {textoVolver}
      </button>
    </main>
  );
}
