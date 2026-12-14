import { useEffect, useState } from "react";
import logo from "../../imagenes/kiosco/logo_cabecera.webp";
import "../pages/kiosco.css";

// Misma hora que la cabecera de las pantallas (partials/cabecera-pantalla.blade.php): "h:mm AM/PM".
function formatoHora(fecha) {
  const h = fecha.getHours() % 12 || 12;
  const m = String(fecha.getMinutes()).padStart(2, "0");
  return `${h}:${m} ${fecha.getHours() >= 12 ? "PM" : "AM"}`;
}

/** Franja blanca superior con el logo y la hora, como la cabecera de las pantallas. */
export default function CabeceraKiosco() {
  const [hora, setHora] = useState(() => formatoHora(new Date()));

  useEffect(() => {
    const id = setInterval(() => setHora(formatoHora(new Date())), 20000);
    return () => clearInterval(id);
  }, []);

  return (
    <header className={`cabecera-kiosco absolute inset-x-0 top-0 flex h-[8vh] min-h-[3.5rem] items-center gap-8 bg-white font-asap shadow-cabecera pl-4`}>
      <img src={logo} alt="" className="h-10 w-auto" />
      <span className="text-kiosco-titulo font-black text-[#1f2937]">{hora}</span>
    </header>
  );
}
