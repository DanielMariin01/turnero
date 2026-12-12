import { useLocation, useNavigate } from "react-router-dom";
import PantallaKiosco from "../components/PantallaKiosco";
import useVolverAlInicio from "../hooks/useVolverAlInicio";

// Tiempo sin tocar la pantalla antes de volver al inicio (el mismo que ya tenía).
const ESPERA_MS = 2000;

// Texto legible de la condición guardada en el turno.
const CONDICIONES = {
  gestante: "Gestante",
  movilidad_reducida: "Movilidad Reducida",
  adulto_mayor: "Adulto Mayor",
  "acompañado_con_un_menor": "Acompañado por un menor",
  ninguna: "Ninguna",
};

const INDICACIONES = {
  "Consulta Externa": "Por favor, dirígete a Consulta Externa",
  "Oncología": "Por favor, dirígete al área de Oncología",
};

function Dato({ etiqueta, valor }) {
  return (
    <div className="rounded-cabecera bg-primario-claro px-4 py-1">
      <dt className="text-kiosco-nota text-tinta">{etiqueta}</dt>
      <dd className="text-kiosco-menu font-bold text-primario">{valor}</dd>
    </div>
  );
}

/** Chulo verde que confirma que el turno se generó. */
function IconoListo() {
  return (
    <svg viewBox="0 0 80 80" aria-hidden="true" className="mx-auto mb-2 h-20 w-20">
      <circle cx="40" cy="40" r="40" className="fill-green-600" />
      <path d="M23 41l12 12 22-25" fill="none" stroke="#fff" strokeWidth="8" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  );
}

export default function TurnoPage() {
  const turno = useLocation().state?.turno;
  const navigate = useNavigate();

  useVolverAlInicio(ESPERA_MS);

  const volver = () => navigate("/");

  if (!turno) {
    return (
      <PantallaKiosco
        titulo="No encontramos la información de tu turno"
        indicacion="Intenta nuevamente o acércate a recepción para recibir ayuda."
        textoVolver="Volver al inicio"
        onVolver={volver}
      />
    );
  }

  const paciente = turno.paciente
    ? `${turno.paciente.nombre} ${turno.paciente.apellido}`
    : "Sin nombre registrado";

  return (
    <PantallaKiosco
      titulo="¡Tu turno está listo!"
      indicacion={INDICACIONES[turno.motivo] ?? "Por favor, dirígete al área correspondiente"}
      textoVolver="Volver al inicio"
      onVolver={volver}
      icono={<IconoListo />}
      resumen={
        <section className="mt-4 flex flex-col overflow-hidden rounded-2xl border-2 border-primario desk:flex-row">
          <div className="flex flex-col items-center justify-center bg-primario p-4 text-white desk:w-1/2">
            <p className="text-kiosco-titulo">Tu turno es</p>
            <p className="text-7xl font-bold sm:text-8xl">{turno.numero_turno}</p>
          </div>

          <dl className="flex flex-col gap-2 p-3 desk:w-1/2">
            <Dato etiqueta="Paciente" valor={paciente} />
            <Dato etiqueta="Motivo" valor={turno.motivo} />
            <Dato etiqueta="Condición" valor={CONDICIONES[turno.condicion] ?? turno.condicion ?? "Ninguna"} />
          </dl>
        </section>
      }
    />
  );
}
