import React, { Suspense, lazy } from "react";
import ReactDOM from "react-dom/client";
import "../css/app.css";
import AppRouter from "./router";
import PantallaTurnos from "./components/PantallaTurnos";

// Panel del personal (se carga aparte: el kiosco no descarga nada de esto)
const PanelApp = lazy(() => import("./panel/PanelApp"));
const IngresoPage = lazy(() => import("./panel/IngresoPage"));

// Componente principal
function App() {
  return (
    <div className="min-h-screen flex flex-col justify-center items-center bg-clinica from-blue-50 to-white">
      < AppRouter/>
    </div>
  );
}

// Renderiza la aplicación en el div con id="root"
const esPanel = window.location.pathname.startsWith("/panel");
// El ingreso va aparte: aún no hay sesión que consultar.
const esIngreso = window.location.pathname === "/panel/login";
const raiz = document.getElementById("root");

ReactDOM.createRoot(raiz).render(
  <React.StrictMode>
    {esIngreso ? (
      <Suspense fallback={null}>
        <IngresoPage aviso={raiz.dataset.errorIngreso} />
      </Suspense>
    ) : esPanel ? (
      <Suspense fallback={null}>
        <PanelApp />
      </Suspense>
    ) : (
      <App />
    )}
  

  </React.StrictMode>
);




