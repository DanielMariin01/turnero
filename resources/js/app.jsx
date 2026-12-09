import React, { Suspense, lazy } from "react";
import ReactDOM from "react-dom/client";
import "../css/app.css";
import AppRouter from "./router";
import PantallaTurnos from "./components/PantallaTurnos";

// Panel del personal (se carga aparte: el kiosco no descarga nada de esto)
const PanelApp = lazy(() => import("./panel/PanelApp"));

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

ReactDOM.createRoot(document.getElementById("root")).render(
  <React.StrictMode>
    {esPanel ? (
      <Suspense fallback={null}>
        <PanelApp />
      </Suspense>
    ) : (
      <App />
    )}
  

  </React.StrictMode>
);




