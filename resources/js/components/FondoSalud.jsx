import IconosSalud from "../panel/IconosSalud";
import CabeceraKiosco from "./CabeceraKiosco";
import marcaAgua from "../../imagenes/logo.png";
import "../panel/ingreso.css";

// Las mismas manchas difusas del login del panel (panel/IngresoPage.jsx).
const MANCHAS = [
  { top: "-8rem", left: "-8rem", width: "26rem", height: "26rem", borderRadius: "60% 40% 30% 70% / 60% 30% 70% 40%" },
  { top: "-6rem", right: "-7rem", width: "22rem", height: "22rem", borderRadius: "40% 60% 70% 30% / 40% 50% 60% 50%", background: "rgba(255,255,255,.5)" },
  { bottom: "-8rem", left: "-6rem", width: "24rem", height: "24rem", borderRadius: "50% 50% 30% 70% / 50% 70% 30% 50%", background: "rgba(255,255,255,.5)" },
  { bottom: "-7rem", right: "-8rem", width: "28rem", height: "28rem", borderRadius: "70% 30% 50% 50% / 30% 60% 40% 70%" },
];

// Colores que usan los íconos.
const COLORES = { "--primario": "#5B6BB1", "--secundario": "#00A09B", "--acento": "#587EAC" };

const OCULTAR = "linear-gradient(to right, #000 0%, #000 20%, transparent 22%, transparent 78%, #000 80%, #000 100%)";
const ZONA_SIN_LOGO = { WebkitMaskImage: OCULTAR, maskImage: OCULTAR };

/** Fondo del login (celeste con manchas e íconos de salud), fijo detrás de las pantallas del kiosco. */
export default function FondoSalud({ sinCabecera = false }) {
  return (
    <div aria-hidden="true" className="pointer-events-none fixed inset-0 -z-10 overflow-hidden bg-[#E1EEFF]" style={COLORES}>
      {MANCHAS.map((estilo, i) => (
        <span key={i} className="login-blob" style={estilo} />
      ))}
      {/* Los íconos se ocultan en la franja central para que no se mezclen con el logo. */}
      <div className="absolute inset-0" style={ZONA_SIN_LOGO}>
        <IconosSalud />
      </div>
      <img src={marcaAgua} alt="" className="absolute left-1/2 top-1/2 h-[115vh] w-auto max-w-none -translate-x-1/2 -translate-y-1/2 object-contain opacity-[0.2]" />
      {!sinCabecera && <CabeceraKiosco />}
    </div>
  );
}
