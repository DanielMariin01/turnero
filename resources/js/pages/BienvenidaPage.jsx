import { Navigate, useLocation, useNavigate } from "react-router-dom";
import OpcionKiosco from "../components/OpcionKiosco";
import PantallaKiosco from "../components/PantallaKiosco";
import useVolverAlInicio from "../hooks/useVolverAlInicio";
import consultaExterna from "../../imagenes/kiosco/consulta_externa.webp";
import oncologia from "../../imagenes/kiosco/oncologia.webp";
import pedirCita from "../../imagenes/kiosco/pedir_cita.webp";
import laboratorio from "../../imagenes/kiosco/laboratorio.webp";

// `motivo` es el valor que se guarda en el turno: no cambiarlo al editar el título.
const OPCIONES = [
  { titulo: "Facturación Consulta Externa", motivo: "Consulta Externa", imagen: consultaExterna },
  { titulo: "Quimioterapia", motivo: "Oncología", imagen: oncologia },
  { titulo: "Pedir Cita Oncológica", motivo: "Pedir Cita", imagen: pedirCita },
  { titulo: "Laboratorios", motivo: "Laboratorio", imagen: laboratorio },
];

/** "MARIA FERNANDA" → "Maria Fernanda". */
const formatearNombre = (texto) =>
  (texto || "")
    .toLocaleLowerCase("es")
    .replace(/(^|\s)(\S)/g, (_, espacio, letra) => espacio + letra.toLocaleUpperCase("es"));

export default function BienvenidaPage() {
  const paciente = useLocation().state?.paciente;
  const navigate = useNavigate();

  useVolverAlInicio();

  // Sin paciente (por ejemplo, al recargar o escribir la ruta) se vuelve al ingreso.
  if (!paciente) return <Navigate to="/" replace />;

  const nombre = formatearNombre([paciente.nombre, paciente.apellido].filter(Boolean).join(" "));

  const elegir = (motivo) =>
    navigate("/condicion", { state: { paciente: { ...paciente, motivo }, motivo } });

  return (
    <PantallaKiosco
      titulo={`Bienvenido(a), ${nombre}`}
      indicacion="Toque una opción para continuar"
      textoVolver="Volver al inicio"
      onVolver={() => navigate("/")}
    >
      <div className="mx-auto grid w-full max-w-sm gap-6 sm:max-w-3xl sm:grid-cols-2 desk:max-w-none desk:grid-cols-4">
        {OPCIONES.map((opcion, indice) => (
          <OpcionKiosco
            key={opcion.motivo}
            titulo={opcion.titulo}
            imagen={opcion.imagen}
            orden={indice}
            onClick={() => elegir(opcion.motivo)}
          />
        ))}
      </div>
    </PantallaKiosco>
  );
}
